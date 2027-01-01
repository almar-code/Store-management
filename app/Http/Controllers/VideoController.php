<?php

namespace App\Http\Controllers;
use App\Models\Video;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\VideoStat;
class VideoController extends Controller
{
        // جلب الريلز على دفعات
    // GET /api/get-all-videos?page=1&per_page=6&seed=123
    public function getVideosApi(Request $request)
    {
        try {
            $perPage = min((int) $request->input('per_page', 6), 20);
            $seed = (int) $request->input('seed', 1);

            // نفس الترتيب العشوائي في كل الدفعات
            $videos = Video::with(['product', 'stats'])
                ->withCount('comments')
                ->inRandomOrder($seed)
                ->paginate($perPage);

            return response()->json([
                'status' => true,
                'data' => $videos->getCollection()->map(fn ($v) => $this->formatVideo($v)),
                'meta' => [
                    'current_page' => $videos->currentPage(),
                    'last_page'    => $videos->lastPage(),
                    'total'        => $videos->total(),
                    'total_views'  => (int) VideoStat::sum('views_count'),
                    'total_likes'  => (int) VideoStat::sum('likes_count'),
                ],
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب الفيديوهات',
            ], 500);
        }
    }

    // جلب ريل واحد
    public function getVideoApi($id)
    {
        $video = Video::with(['product', 'stats'])->withCount('comments')->find($id);

        if (!$video) {
            return response()->json(['status' => false], 404);
        }

        return response()->json(['status' => true, 'data' => $this->formatVideo($video)]);
    }

    // شكل بيانات الريل
    private function formatVideo(Video $video): array
    {
        $product = $video->product;
        $stats = $video->stats;

        return [
            'video_id'        => $video->video_id,
            'video_path'      => $video->video_path,
            'product_image'   => $product?->p_image,
            'product_id'      => $video->product_id,
            'product_name'    => $product?->p_name,
            'product_name_en' => $product?->p_name_en,
            'product_price'   => $product?->p_price,
            'likes_count'     => $stats->likes_count ?? 0,
            'saves_count'     => $stats->saves_count ?? 0,
            'shares_count'    => $stats->shares_count ?? 0,
            'views_count'     => $stats->views_count ?? 0,
            'comments_count'  => $video->comments_count,
        ];
    }

    public function AddVideoToProduct($productID)
    {
        try {
            $productName = Product::findOrFail($productID)->p_name;
            return view('Videos.add_video', compact('productName', 'productID'));

        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء جلب المنتج  ');
        }
    }
    public function AddVideo()
    {
        try {

            return view('Videos.add_video');

        } catch (\Exception $e) {

            return redirect()->back()->with('error', 'حدث خطأ أثناء فتح الصفحة');

        }
    }
    public function store(Request $request, $productID = null)
    {
        // هل اختار المستخدم النشر على إنستغرام؟
        $publishToInstagram = $request->boolean('publish_instagram');

        // توحيد الأسطر حتى يكون عدد الحروف مطابقاً للعداد في الصفحة
        $request->merge([
            'instagram_caption' => trim(str_replace("\r\n", "\n", (string) $request->input('instagram_caption'))),
        ]);

        // 1. التحقق من البيانات (إنستغرام يقبل MP4 و MOV فقط)
        $request->validate([
            'video_file' => 'required|mimes:' . ($publishToInstagram ? 'mp4,mov,qt' : 'mp4,mov,ogg,qt') . '|max:51200', // حد أقصى 50 ميجا
            'instagram_caption' => $publishToInstagram ? 'required|string|max:2200' : 'nullable',
        ], [
            'video_file.required' => 'الرجاء اختيار ملف فيديو',
            'video_file.mimes'    => $publishToInstagram
                ? 'إنستغرام يقبل فيديو بصيغة MP4 أو MOV فقط'
                : 'الرجاء اختيار ملف فيديو صالح',
            'video_file.max'      => 'حجم الفيديو يجب ألا يتجاوز 50 ميجا',
            'video_file.uploaded' => 'لم يكتمل رفع الفيديو، قد يكون حجمه أكبر من المسموح',
            'instagram_caption.required' => 'اكتب معلومات الريلز التي ستظهر في إنستغرام',
            'instagram_caption.max'      => 'وصف إنستغرام يجب ألا يتجاوز 2200 حرف',
        ]);

        try {
            // 2. حفظ ملف الفيديو
            $videoFile = $request->file('video_file');

            // اسم إنجليزي فريد، لأن إنستغرام يرفض الروابط التي فيها حروف عربية
            $extension = strtolower($videoFile->getClientOriginalExtension());
            if (!in_array($extension, ['mp4', 'mov', 'ogg', 'qt'], true)) {
                $extension = 'mp4';
            }
            $videoName = time() . '_' . Str::lower(Str::random(8)) . '.' . $extension;

            // نقل الملف إلى المجلد المطلوب في public
            $videoFile->move(public_path('storage/uploads/videos'), $videoName);

            // 3. تخزين البيانات في قاعدة البيانات
            Video::create([
                'video_path' => $videoName,
                'product_id' => $productID, // سيأخذ القيمة إذا وُجدت أو يظل null
            ]);
        } catch (\Throwable $th) {
            return redirect()->back()->withInput()->with('error', 'حدث خطأ أثناء إضافة الفيديو: ' . $th->getMessage());
        }

        // 4. اختار "لا": يُحفظ الفيديو في المتجر فقط
        if (!$publishToInstagram) {
            return redirect()->back()->with('success', 'تم إضافة الفيديو بنجاح');
        }

        // 5. اختار "نعم": نرسل الفيديو مع الوصف الذي كتبه إلى n8n
        if ($this->sendToInstagram($videoName, $request->input('instagram_caption'))) {
            return redirect()->back()->with('success', 'تم إضافة الفيديو وإرساله للنشر على إنستغرام');
        }

        return redirect()->back()->with('error', 'تم حفظ الفيديو في المتجر، لكن تعذر إرساله إلى إنستغرام');
    }

    // إرسال الفيديو والوصف إلى n8n، وترجع true إذا استلم n8n الطلب
    private function sendToInstagram(string $videoName, string $caption): bool
    {
        try {
            $videoUrl = rtrim(config('app.url'), '/') . '/storage/uploads/videos/' . $videoName;

            $response = Http::timeout(15)->post(config('services.n8n.instagram_webhook'), [
                'video_url' => $videoUrl,
                'caption'   => $caption,
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('n8n Instagram Webhook Error: HTTP ' . $response->status());
        } catch (\Throwable $webhookException) {
            Log::error('n8n Instagram Webhook Error: ' . $webhookException->getMessage());
        }

        return false;
    }

    public function index()
    {
        // جلب الفيديوهات مع بيانات المنتج المرتبط بها لتحسين الأداء
        $videos = Video::with(['product', 'stats'])->orderBy('created_at', 'desc')->get();

        return view('Videos.videos', compact('videos'));
    }
    public function destroy($id)
    {
        try {
            $video = Video::findOrFail($id);

            // مسار الملف في المجلد
            $filePath = public_path('storage/uploads/videos/' . $video->video_path);

            // حذف الملف الفيزيائي من السيرفر إذا وجد
            if (File::exists($filePath)) {
                File::delete($filePath);
            }

            // حذف السجل من قاعدة البيانات
            $video->delete();

            return redirect()->back()->with('success', 'تم حذف الفيديو بنجاح');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء محاولة الحذف');
        }
    }
}
