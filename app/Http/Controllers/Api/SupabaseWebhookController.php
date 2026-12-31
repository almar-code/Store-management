<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\StripeService;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SupabaseWebhookController extends Controller
{
    public function profileUpdated(
        Request $request,
        SupabaseService $supabase
    ): JsonResponse {

        try {
            // 1. التحقق من سر الـ Webhook
            $secret = $request->header('X-Webhook-Secret');

            if (
                empty($secret) ||
                !hash_equals(
                    (string) config('services.supabase.webhook_secret'),
                    $secret
                )
            ) {
                Log::warning('Supabase Webhook unauthorized request.');

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // 2. تسجيل البيانات القادمة من Supabase
            $data = $request->all();

            Log::info('Supabase profile webhook received', $data);

            // حذف الحساب: Supabase يرسل البيانات في old_record و record تكون null
            if (($data['type'] ?? null) === 'DELETE') {
                return $this->profileDeleted($data['old_record']['id'] ?? null, $supabase);
            }

            // 3. الحصول على سجل العميل
            $record = $data['record'] ?? null;

            if (!$record || empty($record['id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profile record is missing.',
                ], 422);
            }

            $supabaseId = $record['id'];

            // 4. جلب بيانات المستخدم من Supabase Auth
            $user = $supabase->getUserById($supabaseId);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Supabase user not found.',
                ], 404);
            }

            $email = $user['email'] ?? null;

            if (empty($email)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer email is missing.',
                ], 422);
            }

            // 5. إنشاء العميل أو تحديثه
            $customer = Customer::updateOrCreate(
                [
                    'supabase_id' => $supabaseId,
                ],
                [
                    'name' => $record['user_name'] ?? 'Customer',
                    'email' => $email,
                    'phone' => $record['phone_number'] ?? null,
                    'profile_image' => $record['avatar_url'] ?? null,
                ]
            );

            // التأكد من الـ Primary Key سواء كان id أو customer_id
            $customerId = $customer->id ?? $customer->customer_id;

            Log::info('Customer synchronized successfully.', [
                'customer_id' => $customerId,
                'supabase_id' => $supabaseId,
                'email' => $email,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Customer synchronized successfully.',
                'customer_id' => $customerId,
            ]);

        } catch (Throwable $e) {
            // التقاط أي خطأ برلمجي وتسجيله فوراً في الـ Logs
            Log::error('Supabase Webhook Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * العميل حذف حسابه نهائيا من Supabase
     * نحذف بياناته الشخصية ونبقي سجله مجهولا حتى لا تنحذف طلباته من التقارير
     */
    private function profileDeleted(?string $supabaseId, SupabaseService $supabase): JsonResponse
    {
        if (empty($supabaseId)) {
            return response()->json([
                'success' => false,
                'message' => 'Profile record is missing.',
            ], 422);
        }

        // حماية: لو انحذف صف profiles فقط والحساب ما زال موجودا لا نحذف شيئا
        if ($supabase->getUserById($supabaseId)) {
            Log::warning('Profile row deleted but the user still exists, ignored.', [
                'supabase_id' => $supabaseId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User still exists, nothing deleted.',
            ]);
        }

        $customer = Customer::where('supabase_id', $supabaseId)->first();

        // غير موجود او انحذف سابقا
        if (!$customer) {
            return response()->json([
                'success' => true,
                'message' => 'Customer already deleted.',
            ]);
        }

        $customerId = $customer->customer_id;
        $stripeId = $customer->stripe_customer_id;

        DB::transaction(function () use ($customer, $customerId) {
            // checkout_sessions قبل العناوين لأنها تمنع حذف العنوان المرتبط بها
            $tables = [
                'checkout_sessions',
                'carts', // cart_items تنحذف معها تلقائيا
                'favorites',
                'customer_notifications',
                'customer_payment_methods',
                'product_comments',
                'video_comments',
            ];

            foreach ($tables as $table) {
                DB::table($table)->where('customer_id', $customerId)->delete();
            }

            // نبقي عنوان الطلب الذي لم يكتمل حتى يمكن توصيله
            $activeAddresses = DB::table('orders')
                ->where('customer_id', $customerId)
                ->whereIn('status', ['pending', 'processing', 'ready', 'shipped'])
                ->whereNotNull('address_id')
                ->pluck('address_id');

            DB::table('customer_addresses')
                ->where('customer_id', $customerId)
                ->whereNotIn('address_id', $activeAddresses)
                ->delete();

            // الايميل فريد في الجدول، تغييره يسمح للعميل بالتسجيل بنفس الايميل مرة ثانية
            $customer->update([
                'supabase_id' => null,
                'name' => 'عميل محذوف',
                'email' => 'deleted_' . $customerId . '@deleted.local',
                'phone' => null,
                'profile_image' => null,
            ]);
        });

        // Stripe بعد قاعدة البيانات، وفشله لا يلغي الحذف
        if ($stripeId) {
            try {
                app(StripeService::class)->deleteCustomer($stripeId);
                $customer->update(['stripe_customer_id' => null]);
            } catch (Throwable $e) {
                Log::error('Stripe customer delete failed: ' . $e->getMessage(), [
                    'customer_id' => $customerId,
                ]);
            }
        }

        Log::info('Customer account deleted.', ['customer_id' => $customerId]);

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully.',
        ]);
    }
}
