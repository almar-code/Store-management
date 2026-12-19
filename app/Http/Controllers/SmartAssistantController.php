<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

class SmartAssistantController extends Controller
{
    // عرض صفحة المحادثة

    public function chat()
    {
        return view('SmartAssistant.chat');
    }


    // إرسال الطلب إلى المساعد الذكي

    public function send(Request $request)
    {
        $validated = $request->validate([

            'request' => 'required|string|max:5000',

            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',

        ]);

        // المستخدم المسجل دخوله

        $user = $request->user();

        if (!$user) {

            return response()->json([

                'message' => 'يجب تسجيل الدخول أولاً.'

            ], 401);

        }

        // التحقق من وجود صلاحية إدارية نشطة

        $hasPermission = $user->userPermissions()

            ->where('is_active', 1)

            ->whereIn('permission_id', [1, 2, 3])

            ->exists();

        if (!$hasPermission) {

            return response()->json([

                'message' => 'لا تمتلك صلاحية استخدام المساعد الذكي.'

            ], 403);

        }

        // إعدادات الاتصال

        $apiUrl = config('services.smart_assistant.url');

        $apiKey = config('services.smart_assistant.key');

        if (!$apiUrl || !$apiKey) {

            return response()->json([

                'message' => 'إعدادات المساعد الذكي غير مكتملة.'

            ], 503);

        }

        try {

            // إعداد طلب الاتصال

            $http = Http::withHeaders([

                'X-API-Key' => $apiKey,

                'Accept' => 'application/json',

            ])

                ->connectTimeout(30)

                ->timeout(180)

                ->asMultipart();


            // إرفاق الصورة إن وجدت

            if ($request->hasFile('image')) {

                $image = $request->file('image');

                $http = $http->attach(

                    'image',

                    file_get_contents($image->getRealPath()),

                    $image->getClientOriginalName(),

                    [
                        'Content-Type' => $image->getMimeType()
                    ]

                );

            }


            // إرسال الطلب ومعرف المستخدم الفعلي

            $response = $http->post(

                rtrim($apiUrl, '/') . '/agent',

                [

                    'request' => $validated['request'],

                    'user_id' => (string) $user->user_id,

                    // يطلب من المساعد عدم الاتصال بهذه الاستضافة لرفع الصورة،
                    // لأن عملية PHP هذه ما زالت تنتظر الرد ولا تتوفر عملية أخرى
                    // على الاستضافة المجانية. يرجع المساعد اسم الصورة ونحفظها هنا.

                    'defer_image_upload' => 'true',

                ]

            );


            // التحقق من نجاح الاتصال

            if (!$response->successful()) {

                Log::warning('Smart Assistant API error', [

                    'status' => $response->status(),

                    'user_id' => $user->user_id,

                ]);

                return response()->json([

                    'message' => 'تعذر معالجة الطلب بواسطة المساعد الذكي.'

                ], 502);

            }


            // قراءة استجابة API

            $data = $response->json();

            if (

                !is_array($data) ||

                !isset($data['result']) ||

                !is_string($data['result'])

            ) {

                return response()->json([

                    'message' => 'استجابة المساعد الذكي غير صالحة.'

                ], 502);

            }


            // حفظ الصورة بالاسم الذي ولّده المساعد وخزّنه في قاعدة البيانات

            if ($request->hasFile('image')) {

                $this->storeDeferredImages(

                    $request->file('image'),

                    is_array($data['images'] ?? null) ? $data['images'] : [],

                    $user->user_id

                );

            }


            // إرجاع الخطة والنتيجة

            return response()->json([

                'planning' => is_array($data['planning'] ?? null)

                    ? $data['planning']

                    : [],

                'result' => $data['result'],

            ]);


        } catch (ConnectionException $e) {

            Log::warning('Smart Assistant connection failed', [

                'user_id' => $user->user_id,

            ]);

            return response()->json([

                'message' => 'تعذر الاتصال بالمساعد أو انتهت مهلة الانتظار. تحقق من نتيجة العملية قبل إعادة إرسال الطلب.'

            ], 504);


        } catch (\Throwable $e) {

            Log::error('Smart Assistant error', [

                'user_id' => $user->user_id,

                'exception' => get_class($e),

            ]);

            return response()->json([

                'message' => 'حدث خطأ أثناء معالجة الطلب.'

            ], 500);

        }
    }


    // حفظ الصورة المرفوعة في مجلد نوعها بالاسم الذي أرجعه المساعد
    // (نفس المجلدات المستخدمة في Api\ProductController::uploadProductImage)

    private function storeDeferredImages($image, array $images, $userId): void
    {
        $folders = [

            'product' => 'products',

            'subcategory' => 'subcategory',

            'advertisement' => 'Advertisement',

        ];

        foreach ($images as $item) {

            $type = is_array($item) ? ($item['type'] ?? null) : null;

            $name = is_array($item) ? ($item['image_name'] ?? null) : null;

            // قبول الاسم فقط بالصيغة التي يولدها المساعد، لمنع أي مسار غير متوقع

            if (

                !is_string($type) || !isset($folders[$type]) ||

                !is_string($name) ||

                !preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp|gif)$/', $name)

            ) {

                Log::warning('Smart Assistant returned invalid image entry', [

                    'user_id' => $userId,

                ]);

                continue;

            }

            try {

                $destinationPath = public_path('storage/uploads/' . $folders[$type]);

                if (!file_exists($destinationPath)) {

                    mkdir($destinationPath, 0755, true);

                }

                // نسخ بدل النقل، حتى يمكن حفظ نفس الصورة لأكثر من نوع في طلب واحد

                copy($image->getRealPath(), $destinationPath . '/' . $name);

            } catch (\Throwable $e) {

                Log::error('Smart Assistant image save failed', [

                    'user_id' => $userId,

                    'type' => $type,

                    'exception' => get_class($e),

                ]);

            }

        }
    }
}
