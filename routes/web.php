<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\SizeController;
use App\Http\Controllers\ColorsController;
use App\Http\Controllers\AdsController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProductPerformanceController;
use App\Http\Controllers\StorePaymentAccountController;
use App\Http\Controllers\PaymentsController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\BackupRestoreController;
use App\Http\Controllers\OrderDashboardController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\MarketingDashboardController;
use App\Http\Controllers\ProductDashboardController;
use App\Http\Controllers\SmartAssistantController;

use Illuminate\Http\Request;
Route::middleware(['auth'])->group(function () {
Route::get('/', function () {
    return view('welcome');
});

Route::get('/addsection', [SectionController::class, 'AddSection'])->middleware('check.permission:مدير المخزن');// صفحة إضافة قسم
Route::get('/sections',[SectionController::class,'Sections'])->middleware('check.permission:مدير المخزن'); // عرض الأقسام
Route::post('/add-section',[SectionController::class,'store']);// إضافة قسم
Route::get('/edit-section/{id}',[SectionController::class,'edit']);// تحميل نفس الصفحة الاضافة لكن مع بيانات القسم للتعديل
Route::post('/update-section/{id}',[SectionController::class,'update']);// تعديل القسم
Route::get('/delete-section/{id}',[SectionController::class,'destroy']);// حذف قسم


Route::get('/addcategorie', [CategorieController::class, 'AddCategorie'])->middleware('check.permission:مدير المخزن');
Route::get('/categorieManagement', [CategorieController::class, 'CategorieManagement'])->middleware('check.permission:مدير المخزن');
Route::post('/add-categorie', [CategorieController::class, 'store']);
Route::get('/edit-categorie/{id}', [CategorieController::class, 'edit']);
Route::post('/update-categorie/{id}',[CategorieController::class,'update']);
Route::get('/delete-categorie/{id}',[CategorieController::class,'destroy']);

Route::get('addproduct', [ProductController::class, 'AddProduct'])->middleware('check.permission:مدير المخزن');
Route::get('products', [ProductController::class, 'Products'])->middleware('check.permission:مدير المخزن');
Route::post('/add-product',[ProductController::class,'store']);// إضافة منتج
Route::get('/edit-product/{id}',[ProductController::class,'edit']);// تحميل نفس الصفحة الاضافة لكن مع بيانات المنتج للتعديل
Route::post('/update-product/{id}',[ProductController::class,'update']);// تعديل المنتج
Route::get('/delete-product/{id}',[ProductController::class,'destroy']);// حذف منتج
Route::get('/products/check-name', [ProductController::class, 'checkName'])->middleware('check.permission:مدير المخزن');
Route::post('/products/analyze-image', [ProductController::class, 'analyzeImage'])->middleware('check.permission:مدير المخزن');

Route::get('orders', [OrdersController::class, 'Orders'])->middleware('check.permission:مدير المبيعات');
Route::get('orderDetails/{orderID}', [OrdersController::class, 'OrderDetails']);
Route::post('/order/update-status/{id}', [OrdersController::class,'updateStatus'])->name('order.updateStatus');


Route::get('addDiscount', [DiscountController::class, 'AddDiscount']);
Route::get('discounts', [DiscountController::class, 'index']);

Route::get('addPermission/{id}', [PermissionController::class, 'AddPermission'])->middleware('check.permission:مدير المتجر');
Route::get('permission', [PermissionController::class, 'Permissions'])->middleware('check.permission:مدير المتجر');
Route::post('/add-permission/{id}', [PermissionController::class, 'store']);
Route::get('/edit-permission/{userID}/{permissionID}', [PermissionController::class, 'edit']);
Route::post('/update-permission/{userID}/{permissionID}', [PermissionController::class, 'update'])->name('permission.update');
Route::post('/update-permission-status/{userID}/{permissionID}', [PermissionController::class, 'updateStatus'])->name('permission.updateStatus');
Route::get('/delete-permission/{userID}/{permissionID}', [PermissionController::class, 'destroy']);

Route::get('users', [UserController::class, 'Users'])->middleware('check.permission:مدير المتجر');
Route::get('addUser', [UserController::class, 'AddUser'])->middleware('check.permission:مدير المتجر');
Route::post('/add-user', [UserController::class, 'store']);
Route::get('/edit-user/{id}', [UserController::class, 'edit']);
Route::post('/update-user/{id}', [UserController::class, 'update']);
Route::get('/delete-user/{id}', [UserController::class, 'destroy']);

Route::get('addDiscount/{id}', [DiscountController::class, 'AddDiscount']);
Route::post('/add-discount/{id}', [DiscountController::class, 'store']);
Route::get('/delete-discount/{id}', [DiscountController::class, 'destroy']);
Route::get('/edit-discount/{id}', [DiscountController::class, 'edit']);
Route::post('/update-discount/{id}', [DiscountController::class, 'update']);
Route::get('addsize/{id}', [SizeController::class, 'Addsize']);
Route::get('sizeManagement/{id}', [SizeController::class, 'SizeManagement']);
Route::post('/add-size/{id}', [SizeController::class, 'store']);
Route::get('/edit-size/{id}', [SizeController::class, 'edit']);
Route::post('/update-size/{id}', [SizeController::class, 'update']);
Route::get('/delete-size/{id}', [SizeController::class, 'destroy']);


Route::get('addColor/{id}', [ColorsController::class, 'AddColor']);
Route::post('/add-color/{id}', [ColorsController::class, 'store']);
Route::post('/update-color/{id}', [ColorsController::class, 'update']);
Route::get('/edit-color/{id}', [ColorsController::class, 'edit']);
Route::get('colors/{id}', [ColorsController::class, 'Colors']);
Route::get('/delete-color/{id}',[ColorsController::class,'destroy']);

// Route::get('addads', [AdsController::class, 'AddAds'])->middleware('check.permission:مدير المخزن');
// Route::post('/add-ads', [AdsController::class, 'store'])->middleware('check.permission:مدير المخزن');
// Route::get('/ads', [AdsController::class, 'Ads']);
// Route::get('/update-ads/{id}', [AdsController::class, 'update']);
// Route::get('/delete-ads/{id}', [AdsController::class, 'destroy']);

// -------------------------------------------------------------------------
// نظام إدارة الإعلانات (العادية وبرابط)
// -------------------------------------------------------------------------
Route::get('/ads', [AdsController::class, 'Ads']);                             // عرض قائمة الإعلانات
Route::get('/add-ads', [AdsController::class, 'AddAds']);                       // صفحة إضافة إعلان خاص
Route::get('/add-ads-link', [AdsController::class, 'AddAdsLink']);              // صفحة إضافة إعلان برابط
Route::get('/add-ads-general', [AdsController::class, 'AddAdsGeneral']);        // صفحة إضافة إعلان عام
Route::post('/add-ads', [AdsController::class, 'store']);                       // حفظ الإعلان الجديد (خاص أو عام أو برابط)
Route::get('/update-ads/{id}', [AdsController::class, 'update']);               // تبديل حالة الإعلان (نشط / غير نشط)
Route::post('/update-ads/{id}', [AdsController::class, 'update']);              // تفعيل إعلان منتهي بمدة جديدة
Route::get('/delete-ads/{id}', [AdsController::class, 'destroy']);              // حذف الإعلان وصورته نهائياً


// -------------------------------------------------------------------------
// ربط الإعلانات بالمنتجات والعروض العامة (من صفحة المنتجات)
// -------------------------------------------------------------------------

// 1. إعلان خاص بمنتج معين (نوع product)
Route::get('/create-ad/{id}', [AdsController::class, 'createProductAd']);
Route::post('/create-ad/{id}', [AdsController::class, 'storeProductAd']);

// 2. إضافة المنتج إلى عرض عام (عبر الجدول الوسيط advertisement_product)
Route::get('/assign-general-ad/{id}', [AdsController::class, 'assignGeneralAdForm']);
Route::post('/assign-general-ad/{id}', [AdsController::class, 'storeGeneralAdAssignment']);


// -------------------------------------------------------------------------
// إدارة المنتجات المرتبطة بالإعلانات العامة (زر العين في قائمة الإعلانات)
// -------------------------------------------------------------------------

// عرض المنتجات المرتبطة بإعلان عام معين
Route::get('/ads/{id}/products', [AdsController::class, 'showGeneralAdProducts']);

// إزالة منتج معين من العرض العام (الجدول الوسيط)
Route::get('/ads/{adsId}/products/{productId}/remove', [AdsController::class, 'removeProductFromGeneralAd']);


Route::get('customers', [CustomerController::class, 'Customers'])->middleware('check.permission:مدير المبيعات');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');
// الفيديوهات
Route::get('add_videoToProduct/{id}', [VideoController::class, 'AddVideoToProduct']);
Route::get('add_video', [VideoController::class, 'AddVideo']);
Route::post('/add-video/{productID?}', [VideoController::class, 'store'])->where('productID', '[0-9]+');
Route::get('/videos', [VideoController::class, 'index'])->name('video.index');
Route::get('/delete-video/{id}', [VideoController::class, 'destroy'])->name('video.delete');
// التقارير

// التقارير
Route::prefix('reports')->group(function () {
    // التقارير المحفوظة
    Route::get('/', [ReportController::class, 'index'])->name('reports.index');

    // صفحة التقرير المخصص
    Route::get('/custom', [ReportController::class, 'custom'])->name('reports.custom');

    // صفحة التقارير الجاهزة
    Route::get('/ready', [ReportController::class, 'ready'])->name('reports.ready');
    // داشبورد الطلبات والإيرادات، وداشبورد العملاء
    Route::get('/dashboard', [OrderDashboardController::class, 'index'])->name('reports.dashboard')->middleware('check.permission:مدير المتجر');
    Route::get('/customers', [CustomerDashboardController::class, 'index'])->name('reports.customers')->middleware('check.permission:مدير المتجر'); 
    Route::get('/marketing', [MarketingDashboardController::class, 'index'])->name('reports.marketing')->middleware('check.permission:مدير المتجر');
    Route::get('/products', [ProductDashboardController::class, 'index'])->name('reports.products')->middleware('check.permission:مدير المتجر');
       // إنشاء تقرير
    Route::post('/generate', [ReportController::class, 'generate'])->name('report.generate');

    // حفظ تقرير
    Route::post('/save', [ReportController::class, 'save'])->name('reports.save');
    Route::delete('/requests/{id}', [ReportController::class, 'destroyRequest'])->whereNumber('id')->name('reports.requests.delete');
    Route::delete('/requests', [ReportController::class, 'clearRequests'])->name('reports.requests.clear');
    // حذف تقرير محفوظ
    Route::get('/delete/{id}', [ReportController::class, 'destroy'])
        ->whereNumber('id')
        ->name('reports.delete');
});
// أداء المنتجات
Route::get('/product-performance', [ProductPerformanceController::class, 'index'])->name('product-performance')->middleware('check.permission:مدير المتجر');
Route::post('/product-performance/refresh', [ProductPerformanceController::class, 'refresh'])->name('product-performance.refresh')->middleware('check.permission:مدير المتجر');
Route::post('/product-performance/ai-report', [ProductPerformanceController::class, 'aiReport'])->name('product-performance.ai-report')->middleware('check.permission:مدير المتجر');
// حسابات الدفع
Route::get('store_payment_accounts', [StorePaymentAccountController::class, 'index'])->middleware('check.permission:مدير المتجر');
Route::get('addStorePaymentAccount', [StorePaymentAccountController::class, 'create'])->middleware('check.permission:مدير المتجر');
Route::post('/add-store-payment-account', [StorePaymentAccountController::class, 'store']);
Route::get('/edit-store-payment-account/{id}', [StorePaymentAccountController::class, 'edit']);
Route::post('/update-store-payment-account/{id}', [StorePaymentAccountController::class, 'update']);
Route::get('/update-account/{id}', [StorePaymentAccountController::class, 'updateactive']);
Route::get('/delete-store-payment-account/{id}', [StorePaymentAccountController::class, 'destroy']);

// مراجعة المدفوعات
Route::get('payments', [PaymentsController::class, 'index'])->middleware('check.permission:مدير المبيعات');
Route::post('/payments/{id}/verify', [PaymentsController::class, 'verify'])->middleware('check.permission:مدير المبيعات');
// إشعارات لوحة الإدارة
Route::get('/notifications/feed', [AdminNotificationController::class, 'feed']);
Route::get('/notifications/{id}/open', [AdminNotificationController::class, 'open']);
Route::post('/notifications/read-all', [AdminNotificationController::class, 'readAll']);
// النسخ الاحتياطي
// النسخ الاحتياطي
Route::get('addbackups', [BackupController::class, 'create'])->middleware('check.permission:مدير المتجر');
Route::post('/add-backup', [BackupController::class, 'store'])->middleware('check.permission:مدير المتجر');
Route::get('backups/{type}', [BackupController::class, 'index'])
    ->whereIn('type', ['daily', 'weekly', 'monthly', 'yearly'])
    ->middleware('check.permission:مدير المتجر');
Route::get('backupsettings', [BackupController::class, 'settings'])->middleware('check.permission:مدير المتجر');
Route::post('/update-backup-settings', [BackupController::class, 'updateSettings'])->middleware('check.permission:مدير المتجر');
Route::get('/backup-download/{file}', [BackupController::class, 'download'])
    ->where('file', '[A-Za-z0-9\-_.]+')
    ->middleware('check.permission:مدير المتجر');

    // استرجاع النسخ
Route::get('/restore-backup/{file}', [BackupRestoreController::class, 'confirm'])
    ->where('file', '[A-Za-z0-9\-_.]+')
    ->middleware('check.permission:مدير المتجر');
Route::post('/restore-backup/{file}', [BackupRestoreController::class, 'store'])
    ->where('file', '[A-Za-z0-9\-_.]+')
    ->middleware('check.permission:مدير المتجر');
Route::get('backup-restores', [BackupRestoreController::class, 'index'])->middleware('check.permission:مدير المتجر');
Route::get('backup-restores/{restore}', [BackupRestoreController::class, 'show'])
    ->whereNumber('restore')
    ->middleware('check.permission:مدير المتجر');

    // المساعد الذكي

Route::get('/smart-assistant', [
    SmartAssistantController::class,
    'chat'
])->name('smart-assistant.chat');

Route::post('/smart-assistant/send', [
    SmartAssistantController::class,
    'send'
])->middleware('throttle:10,1')
  ->name('smart-assistant.send');
  
Route::post('/smart-assistant/stream', [
    SmartAssistantController::class,
    'stream'
])->middleware('throttle:10,1')
  ->name('smart-assistant.stream');


});

// حالة الاسترجاع، تعمل أثناء استيراد الجداول
Route::get('backup-restores/{restore}/progress', [BackupRestoreController::class, 'progress'])
    ->whereNumber('restore')
    ->middleware('signed')
    // بدون جلسة حتى لا يقرأ جدول المستخدمين أثناء الاستيراد
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->name('restore.progress');

// أضف ->name('login') في نهاية السطر
Route::get('/login', [LoginController::class, 'Login'])->name('login');
Route::post('/login-user', [LoginController::class, 'Examine'])->name('login-user');
Route::post('/verify-telegram-user', [LoginController::class, 'VerifyTelegramUser'])
    ->name('verify-telegram-user')
    ->middleware('throttle:5,1');

    // صفحات عامة لفيسبوك والمتاجر
// صفحات عامة لفيسبوك والمتاجر
Route::get('/privacy-policy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/data-deletion', [LegalController::class, 'dataDeletion'])->name('legal.deletion');