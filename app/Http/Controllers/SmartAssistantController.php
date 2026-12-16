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
}
