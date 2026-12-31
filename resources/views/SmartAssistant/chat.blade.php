@extends('Layouts.master')

@section('link')
    <link rel="stylesheet" href="{{ asset('assets/css/smart-assistant.css') }}?v=20261231.3">
@endsection

@section('content')
@php
    // مفتاح خاص بالمستخدم وجلسة الدخول، دون تخزين معرف الجلسة أو CSRF الخام.
    $saHistoryScope = hash('sha256', (string) auth()->id() . '|' . csrf_token());

    // اقتراحات حسب الصلاحيات المشتركة من AppServiceProvider.
    // هذه الاقتراحات لا تمنح أي صلاحيات إضافية ولا تنفذ أية عملية تلقائياً.
    $saGroups = [];
    if ($isStoreManager ?? false) {
        $saGroups['products'] = ['label' => 'المنتجات', 'items' => [
            ['icon' => 'bi-box-seam', 'text' => 'اعرض جميع المنتجات الموجودة في المتجر'],
            ['icon' => 'bi-percent', 'text' => 'اعرض الخصومات الحالية على المنتجات'],
            ['icon' => 'bi-box', 'text' => 'اعرض المنتجات التي ليس عليها خصومات'],
        ]];
        $saGroups['inventory'] = ['label' => 'المخزون', 'items' => [
            ['icon' => 'bi-grid', 'text' => 'اعرض الأقسام والفئات الموجودة في المتجر'],
            ['icon' => 'bi-boxes', 'text' => 'اعرض عدد المنتجات في كل فئة'],
            ['icon' => 'bi-palette', 'text' => 'اعرض الألوان والمقاسات المتوفرة لكل منتج'],
        ]];
    }
    if ($isSalesManager ?? false) {
        $saGroups['sales'] = ['label' => 'المبيعات', 'items' => [
            ['icon' => 'bi-bag-check', 'text' => 'اعرض أحدث الطلبات الموجودة في المتجر'],
            ['icon' => 'bi-clock-history', 'text' => 'اعرض الطلبات المعلقة'],
            ['icon' => 'bi-graph-up', 'text' => 'اعرض المنتجات الأكثر مبيعاً هذا الشهر'],
            ['icon' => 'bi-cash-stack', 'text' => 'اعرض ملخص المدفوعات اليوم'],
        ]];
    }
    if ($isAdmin ?? false) {
        $saGroups['reports'] = ['label' => 'التقارير', 'items' => [
            ['icon' => 'bi-bar-chart', 'text' => 'اعرض ملخص الطلبات والمبيعات اليوم'],
            ['icon' => 'bi-graph-up-arrow', 'text' => 'اعرض أداء المنتجات خلال الشهر الحالي'],
            ['icon' => 'bi-clipboard-data', 'text' => 'اعرض عدد المنتجات والأقسام والفئات'],
        ]];
        $saGroups['users'] = ['label' => 'المستخدمون', 'items' => [
            ['icon' => 'bi-person-check', 'text' => 'اعرض أسماء المستخدمين وصلاحياتهم النشطة دون بيانات حساسة'],
        ]];
    }
@endphp

<div class="sa-container" id="saContainer" dir="rtl"
     data-history-scope="{{ $saHistoryScope }}"
     data-stream-url="{{ route('smart-assistant.stream', [], false) }}">
    <div class="sa-layout" id="saLayout">
        <section class="sa-card sa-chat">
            <div class="sa-header">
                <div class="sa-brand">
                    {{-- الرجوع إلى الصفحة السابقة على الجوال فقط --}}
                    <a href="{{ url('/') }}" class="sa-icon-btn sa-exit-btn" id="saExit" title="رجوع" aria-label="الرجوع إلى الصفحة السابقة"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <div class="sa-logo"><i class="bi bi-robot" aria-hidden="true"></i></div>
                    <div>
                        <h5>Nice AI Assistant</h5>
                        <small>{{ !empty($userPrivileges) ? implode(' | ', $userPrivileges) : 'المساعد الذكي' }}</small>
                    </div>
                </div>
                <div class="sa-actions">
                    <button type="button" class="sa-icon-btn" id="saClear" title="محادثة جديدة" aria-label="محادثة جديدة"><i class="bi bi-plus-lg"></i></button>
                    <button type="button" class="sa-icon-btn" id="saMenuButton" title="خيارات المساعد" aria-label="خيارات المساعد" aria-expanded="false" aria-controls="saMenu"><i class="bi bi-three-dots-vertical sa-menu-icon-desktop" aria-hidden="true"></i><i class="bi bi-list sa-menu-icon-mobile" aria-hidden="true"></i></button>
                </div>
            </div>

            <p class="sa-storage-warning" id="saStorageWarning" role="status" hidden></p>
            <div class="sa-messages" id="saMessages" role="log" aria-live="polite">
                <div class="sa-welcome" id="saWelcome">
                    <div class="sa-welcome-icon"><i class="bi bi-robot"></i></div>
                    <h2>مرحباً، {{ auth()->user()->full_name }}</h2>
                    <p>كيف يمكنني مساعدتك في إدارة المتجر اليوم؟<br>يمكنك الاستعلام عن البيانات وتنفيذ المهام وفقاً لصلاحياتك.</p>
                    
                </div>
            </div>
            {{-- منطقة كتابة الطلب --}}

            <div class="sa-composer" id="saComposer">

                {{-- زر النزول للأسفل --}}

                <button type="button"
                        class="sa-scroll-bottom"
                        id="saScrollBottom"
                        title="الانتقال إلى آخر رسالة"
                        aria-label="الانتقال إلى آخر رسالة"
                        hidden>

                    <i class="bi bi-arrow-down"></i>

                </button>


                {{-- التنبيه --}}

                <p class="sa-note" id="saNote">

                    قد يرتكب المساعد الذكي أخطاء، يرجى مراجعة نتائج العمليات.

                </p>


                <form id="saForm">

                    @csrf


                    {{-- معاينة الصورة --}}

                    <div id="saPreview"
                         class="sa-preview"
                         hidden>

                        <img id="saPreviewImage"
                             alt="الصورة المرفقة">

                        <button type="button"
                                id="saRemoveImage"
                                aria-label="إزالة الصورة">

                            <i class="bi bi-x"></i>

                        </button>

                    </div>


                    {{-- حقل الكتابة --}}

                    <div class="sa-input-box">

                        <input type="file"
                               id="saImage"
                               name="image"
                               accept="image/jpeg,image/png,image/webp"
                               hidden>


                        {{-- زر إرفاق صورة --}}

                        <button type="button"
                                id="saAttach"
                                class="sa-attach"
                                title="إرفاق صورة"
                                aria-label="إرفاق صورة">

                            <i class="bi bi-plus-lg"></i>

                        </button>


                        {{-- كتابة الطلب --}}

                        <textarea id="saRequest"
                                  name="request"
                                  maxlength="5000"
                                  placeholder="اكتب طلبك هنا..."
                                  aria-label="طلب المساعد الذكي"
                                  rows="1"
                                  required></textarea>


                        {{-- زر الإرسال --}}

                        <button type="submit"
                                class="sa-send"
                                id="saSend"
                                title="إرسال"
                                aria-label="إرسال"
                                disabled>

                            <i class="bi bi-arrow-up"></i>

                        </button>

                    </div>

                </form>

            </div>


        </section>
        <aside class="sa-card sa-sidebar" id="saSidebar" aria-labelledby="saPlanTitle">
            <div class="sa-side-header">
                <i class="bi bi-list-task"></i>
                <strong id="saPlanTitle">خطة التنفيذ</strong>
                <button type="button" class="sa-icon-btn" id="saPlanClose" aria-label="إخفاء خطة التنفيذ" title="إخفاء خطة التنفيذ"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="sa-plan" id="saPlan" aria-live="polite">
                <div class="sa-empty-plan"><i class="bi bi-diagram-3"></i>ستظهر خطة التنفيذ هنا بعد معالجة طلبك.</div>
            </div>
            <div class="sa-status">
                <div class="sa-status-label"><i class="bi bi-clipboard-check"></i> حالة الطلب</div>
                <div class="sa-status-value" aria-live="polite"><span class="sa-dot" id="saDot"></span><span id="saStatus">بانتظار إرسال طلب</span></div>
            </div>
        </aside>

        <div class="sa-overlay" id="saOverlay" hidden></div>
        <section class="sa-menu" id="saMenu" aria-label="خيارات المساعد" hidden>
            <span class="sa-sheet-handle" aria-hidden="true"></span>
            <div class="sa-menu-header">
                <span>خيارات المساعد</span>
                <button type="button" class="sa-icon-btn" id="saMenuClose" title="إغلاق" aria-label="إغلاق"><i class="bi bi-x"></i></button>
            </div>
            <button type="button" class="sa-menu-plan" id="saMenuPlan" aria-controls="saSidebar">
                <i class="bi bi-list-task"></i><span>خطة التنفيذ</span><i class="bi bi-chevron-left"></i>
            </button>
            <details class="sa-history" id="saHistory">
                <summary><i class="bi bi-chat-left-text"></i><span>المحادثات السابقة</span><span class="sa-history-count" id="saHistoryCount"></span><i class="bi bi-chevron-down"></i></summary>
                <div class="sa-history-list" id="saHistoryList"></div>
            </details>
            @if (!empty($saGroups))
                <h6>الطلبات المقترحة</h6>
                <div class="sa-filters" aria-label="تصنيف الطلبات المقترحة">
                    <button type="button" class="sa-filter" data-filter="all" aria-pressed="true">الكل</button>
                    @foreach ($saGroups as $key => $group)
                        <button type="button" class="sa-filter" data-filter="{{ $key }}" aria-pressed="false">{{ $group['label'] }}</button>
                    @endforeach
                </div>
                <div class="sa-prompts">
                    @foreach ($saGroups as $key => $group)
                        @foreach ($group['items'] as $item)
                            <button type="button" class="sa-prompt sa-suggestion" data-category="{{ $key }}" data-prompt="{{ $item['text'] }}"><i class="bi {{ $item['icon'] }}"></i><span>{{ $item['text'] }}</span><i class="bi bi-chevron-left"></i></button>
                        @endforeach
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

@section('jsfile')
    <script src="{{ asset('assets/js/smart-assistant.js') }}?v=20261231.3"></script>
@endsection
