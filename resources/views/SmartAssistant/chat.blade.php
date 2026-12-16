
@extends('Layouts.master')

@section('link')

<style>

    .sa-container {
        --sa-color: var(--accent-color, #008870);
        max-width: 1320px;
        margin: 20px auto;
        padding: 0 18px;
        direction: rtl;
    }

    .sa-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        gap: 18px;
        height: calc(100dvh - var(--footer-height, 60px) - 145px);
        min-height: 450px;
    }

    .sa-card {
        background: #fff;
        border: 1px solid #e9eeec;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, .035);
        overflow: hidden;
        min-height: 0;
    }


    /* المحادثة */

    .sa-chat {
        display: flex;
        flex-direction: column;
        min-height: 0;
        position: relative;
    }

    .sa-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 17px 22px;
        border-bottom: 1px solid #edf0ef;
        flex-shrink: 0;
    }

    .sa-brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sa-logo {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: var(--sa-color);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }

    .sa-brand h5 {
        margin: 0 0 4px;
        font-size: 16px;
        font-weight: 700;
        color: #202b28;
    }

    .sa-brand small {
        color: #87918e;
        font-size: 11px;
    }

    .sa-icon-btn {
        width: 38px;
        height: 38px;
        border: 1px solid #e7ecea;
        border-radius: 10px;
        background: #fff;
        color: #66736e;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: .2s;
    }

    .sa-icon-btn:hover {
        color: var(--sa-color);
        background: #f0f8f5;
    }

    .sa-icon-btn:disabled {
        opacity: .5;
        cursor: not-allowed;
    }


    /* منطقة الرسائل */

    .sa-messages {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 25px;
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-height: 0;
        overscroll-behavior: contain;
        scrollbar-width: thin;
        scrollbar-color: #dce5e0 transparent;
    }

    .sa-messages::-webkit-scrollbar {
        width: 5px;
    }

    .sa-messages::-webkit-scrollbar-thumb {
        background: #dce5e0;
        border-radius: 10px;
    }


    /* واجهة الترحيب */

    .sa-welcome {
        margin: auto;
        width: 100%;
        max-width: 580px;
        text-align: center;
        padding: 20px 0;
    }

    .sa-welcome-icon {
        width: 80px;
        height: 80px;
        border-radius: 24px;
        background: color-mix(
            in srgb,
            var(--sa-color),
            white 90%
        );
        color: var(--sa-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 38px;
        margin: 0 auto 22px;
    }

    .sa-welcome h2 {
        font-size: 25px;
        font-weight: 700;
        color: #25332e;
        margin-bottom: 12px;
    }

    .sa-welcome p {
        color: #89938f;
        font-size: 13px;
        line-height: 1.9;
    }

    .sa-suggestions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-top: 26px;
    }

    .sa-suggestion {
        text-align: right;
        border: 1px solid #e6ece9;
        border-radius: 13px;
        background: #fff;
        padding: 17px;
        color: #44514c;
        font-size: 13px;
        transition: .2s;
        cursor: pointer;
    }

    .sa-suggestion i {
        display: block;
        color: var(--sa-color);
        font-size: 22px;
        margin-bottom: 12px;
    }

    .sa-suggestion:hover {
        border-color: var(--sa-color);
        background: #f7fbf9;
        transform: translateY(-2px);
    }


    /* رسائل المستخدم والمساعد */

    .sa-message {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        max-width: 90%;
        flex-shrink: 0;
    }

    .sa-message.user {
        align-self: flex-start;
    }

    .sa-message.bot {
        align-self: flex-end;
        flex-direction: row-reverse;
    }

    .sa-avatar {
        width: 34px;
        height: 34px;
        border-radius: 11px;
        background: #edf5f1;
        color: var(--sa-color);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-bubble {
        padding: 14px 17px;
        border-radius: 14px;
        font-size: 14px;
        line-height: 1.9;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        min-width: 0;
    }

    .sa-message.user .sa-bubble {
        background: var(--sa-color);
        color: #fff;
        border-top-right-radius: 3px;
    }

    .sa-message.bot .sa-bubble {
        background: #f4f7f5;
        color: #35423c;
        border-top-left-radius: 3px;
    }

    .sa-message-image {
        display: block;
        max-width: 220px;
        width: 100%;
        max-height: 240px;
        object-fit: contain;
        border-radius: 10px;
        margin-bottom: 10px;
    }

    .sa-error {
        color: #b42318 !important;
        background: #fff2f2 !important;
    }


    /* منطقة كتابة الطلب */

    .sa-composer {
        flex-shrink: 0;
        margin-top: auto;
        padding: 8px 22px 16px;
        background: #fff;
        border: none;
        position: relative;
    }

    .sa-composer form {
        width: 100%;
        max-width: 850px;
        margin: 0 auto;
    }


    /* التنبيه فوق حقل الكتابة */

    .sa-note {
        text-align: center;
        font-size: 11px;
        line-height: 20px;
        color: #929d97;
        margin: 0 0 8px;
        opacity: 1;
        visibility: visible;
        transition:
            opacity .2s ease,
            visibility .2s ease;
    }

    .sa-note.is-hidden {
        opacity: 0;
        visibility: hidden;
    }


    /* حقل الكتابة */

    .sa-input-box {
        display: flex;
        align-items: flex-end;
        gap: 12px;
        width: 100%;
        min-height: 62px;
        padding: 10px 12px;
        border: 1px solid #e3e7e5;
        border-radius: 32px;
        background: #f7f8f8;
        box-shadow: 0 3px 12px rgba(0, 0, 0, .035);
        transition:
            border-color .2s ease,
            background .2s ease;
        box-sizing: border-box;
    }

    .sa-input-box:focus-within {
        border-color: var(--sa-color);
        background: #fff;
    }

    .sa-input-box textarea {
        display: block;
        flex: 1;
        width: 100%;
        min-width: 0;
        min-height: 40px;
        max-height: 150px;
        padding: 9px 0;
        margin: 0;
        border: none;
        outline: none;
        resize: none;
        background: transparent;
        box-shadow: none;
        font-size: 14px;
        line-height: 22px;
        color: #25332e;
        box-sizing: border-box;
        overflow-y: auto;
    }

    .sa-input-box textarea:focus {
        outline: none;
        border: none;
        box-shadow: none;
    }

    .sa-input-box textarea::placeholder {
        color: #a0aaa5;
    }


    /* زر إرفاق الصور */

    .sa-attach {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border: none;
        border-radius: 50%;
        background: transparent;
        color: #53615b;
        font-size: 22px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: .2s ease;
    }

    .sa-attach:hover:not(:disabled) {
        background: #e8eeeb;
        color: var(--sa-color);
    }


    /* زر الإرسال */

    .sa-send {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border: none;
        border-radius: 50%;
        background: var(--sa-color);
        color: #fff;
        font-size: 23px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: .2s ease;
    }

    .sa-send:hover:not(:disabled) {
        transform: scale(1.05);
    }

    .sa-send:active:not(:disabled) {
        transform: scale(.95);
    }

    .sa-send:disabled,
    .sa-attach:disabled {
        opacity: .45;
        cursor: not-allowed;
    }


    /* معاينة الصورة المرفقة */

    .sa-preview {
        position: relative;
        display: inline-block;
        margin: 0 12px 10px;
    }

    .sa-preview[hidden] {
        display: none !important;
    }

    .sa-preview img {
        width: 85px;
        height: 85px;
        border-radius: 12px;
        object-fit: cover;
        border: 1px solid #e1e8e4;
    }

    .sa-preview button {
        position: absolute;
        top: -6px;
        left: -6px;
        border: none;
        border-radius: 50%;
        width: 23px;
        height: 23px;
        background: #35423c;
        color: #fff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }


    /* زر النزول إلى آخر المحادثة */

    .sa-scroll-bottom {
        position: absolute;
        top: -45px;
        left: 50%;
        transform: translateX(-50%);
        width: 34px;
        height: 34px;
        border: 1px solid #e2e8e5;
        border-radius: 50%;
        background: #fff;
        color: #53615b;
        box-shadow: 0 3px 12px rgba(0, 0, 0, .08);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 2;
        transition: .2s;
    }

    .sa-scroll-bottom[hidden] {
        display: none !important;
    }

    .sa-scroll-bottom:hover {
        background: #f1f6f3;
        color: var(--sa-color);
    }


    /* خطة التنفيذ */

    .sa-sidebar {
        display: flex;
        flex-direction: column;
    }

    .sa-side-header {
        padding: 20px;
        border-bottom: 1px solid #edf0ef;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .sa-side-header i {
        color: var(--sa-color);
        font-size: 21px;
    }

    .sa-side-header strong {
        font-size: 15px;
        color: #35423c;
    }

    .sa-plan {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        min-height: 0;
        scrollbar-width: thin;
    }

    .sa-empty-plan {
        text-align: center;
        color: #9ba6a0;
        font-size: 12px;
        padding: 35px 5px;
        line-height: 1.9;
    }

    .sa-empty-plan i {
        display: block;
        font-size: 30px;
        margin-bottom: 12px;
        color: #c2cec8;
    }

    .sa-step {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 15px 0;
        border-bottom: 1px solid #edf0ef;
    }

    .sa-step-number {
        width: 29px;
        height: 29px;
        border-radius: 50%;
        background: #eaf5ef;
        color: var(--sa-color);
        font-size: 12px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-step-text {
        font-size: 12px;
        line-height: 1.8;
        color: #4b5952;
        overflow-wrap: anywhere;
    }


    /* حالة الطلب */

    .sa-status {
        border-top: 1px solid #edf0ef;
        padding: 18px 20px;
        flex-shrink: 0;
    }

    .sa-status-label {
        color: #87948c;
        font-size: 11px;
        margin-bottom: 9px;
    }

    .sa-status-value {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        color: #526059;
    }

    .sa-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #aab5af;
        flex-shrink: 0;
    }

    .sa-dot.loading {
        background: #e9ad37;
        animation: sa-pulse 1s infinite;
    }

    .sa-dot.done {
        background: var(--sa-color);
    }

    .sa-dot.error {
        background: #dc3545;
    }


    /* مؤشر انتظار الرد */

    .sa-typing {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 5px;
    }

    .sa-typing span {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--sa-color);
        animation: sa-pulse 1s infinite;
    }

    .sa-typing span:nth-child(2) {
        animation-delay: .15s;
    }

    .sa-typing span:nth-child(3) {
        animation-delay: .3s;
    }

    @keyframes sa-pulse {
        0%, 100% {
            opacity: .35;
        }

        50% {
            opacity: 1;
        }
    }


    /* إخفاء زر الروبوت داخل صفحة المحادثة */

    .admin-assistant,
    .smart-assistant-floating {
        display: none !important;
    }


    /* الشاشات الصغيرة */

    @media (max-width: 991px) {

        .sa-layout {
            grid-template-columns: minmax(0, 1fr);
            height: auto;
        }

        .sa-chat {
            height: calc(
                100dvh - var(--footer-height, 60px) - 115px
            );
            min-height: 450px;
        }

        .sa-sidebar {
            min-height: 230px;
            max-height: 360px;
        }

        .sa-container {
            padding: 0 10px;
            margin: 12px auto;
        }

        .sa-messages {
            padding: 15px;
        }

        .sa-message {
            max-width: 95%;
        }

        .sa-header {
            padding: 13px;
        }

        .sa-composer {
            padding: 6px 10px 12px;
        }

        .sa-input-box {
            min-height: 54px;
            padding: 7px 8px;
            gap: 8px;
        }

        .sa-send,
        .sa-attach {
            width: 36px;
            height: 36px;
        }

        .sa-note {
            font-size: 10px;
        }

        .sa-welcome h2 {
            font-size: 21px;
        }

        .sa-suggestion {
            padding: 12px;
            font-size: 11px;
        }

    }
    /* تثبيت المحادثة */

    .sa-chat {
        display: flex;
        flex-direction: column;
        position: relative;
        height: 100%;
        min-height: 0;
        padding: 0 !important;
    }

    /* منطقة الرسائل */

    .sa-messages {
        flex: 1 1 0;
        min-height: 0;
        overflow-y: auto;
    }

    /* تثبيت منطقة الكتابة في نهاية الصندوق */

    .sa-composer {
        position: sticky;
        bottom: 0;
        flex: 0 0 auto;
        margin-top: auto;
        margin-bottom: 0;
        padding: 8px 15px 12px;
        width: 100%;
        background: #fff;
        box-sizing: border-box;
    }

    /* إزالة المسافات الإضافية */

    .sa-composer form {
        width: 100%;
        max-width: none;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* إعادة حواف حقل الكتابة للتصميم الأول */

    .sa-input-box {
        width: 100%;
        min-height: 60px;
        border-radius: 15px;
        padding: 8px 12px;
        background: #fff;
        border: 1px solid #dce5e0;
        box-shadow: none;
    }

    /* التنبيه */

    .sa-note {
        margin: 0 0 8px;
        padding: 0;
        font-size: 11px;
    }

    @media (max-width: 991px) {
        .sa-chat {
            height: calc(100dvh - var(--footer-height, 60px) - 115px);
            min-height: 450px;
        }

        .sa-composer {
            padding: 6px 10px 10px;
        }
    }

</style>

@endsection


@section('content')

<div class="sa-container">

    <div class="sa-layout">

        {{-- المحادثة --}}

        <section class="sa-card sa-chat">

            {{-- رأس المحادثة --}}

            <div class="sa-header">

                <div class="sa-brand">

                    <div class="sa-logo">
                        <i class="bi bi-robot"></i>
                    </div>

                    <div>

                        <h5>Nice AI Assistant</h5>

                        <small>
                            {{ !empty($userPrivileges)
                                ? implode(' | ', $userPrivileges)
                                : 'المساعد الذكي' }}
                        </small>

                    </div>

                </div>

                <button type="button"
                        class="sa-icon-btn"
                        id="saClear"
                        title="محادثة جديدة"
                        aria-label="محادثة جديدة">

                    <i class="bi bi-plus-lg"></i>

                </button>

            </div>


            {{-- محتوى المحادثة --}}

            <div class="sa-messages"
                 id="saMessages"
                 role="log"
                 aria-live="polite">

                <div class="sa-welcome" id="saWelcome">

                    <div class="sa-welcome-icon">
                        <i class="bi bi-robot"></i>
                    </div>

                    <h2>
                        مرحباً، {{ auth()->user()->full_name }}
                    </h2>

                    <p>
                        كيف يمكنني مساعدتك في إدارة المتجر اليوم؟
                        <br>
                        يمكنك الاستعلام عن البيانات وتنفيذ المهام
                        وفقاً لصلاحياتك.
                    </p>

                    <div class="sa-suggestions">

                        <button type="button"
                                class="sa-suggestion"
                                data-prompt="اعرض جميع المنتجات الموجودة في المتجر">

                            <i class="bi bi-box-seam"></i>

                            عرض المنتجات

                        </button>

                        <button type="button"
                                class="sa-suggestion"
                                data-prompt="اعرض الأقسام والفئات الموجودة في المتجر">

                            <i class="bi bi-grid"></i>

                            الأقسام والفئات

                        </button>

                        <button type="button"
                                class="sa-suggestion"
                                data-prompt="اعرض أحدث الطلبات الموجودة في المتجر">

                            <i class="bi bi-bag-check"></i>

                            متابعة الطلبات

                        </button>

                        <button type="button"
                                class="sa-suggestion"
                                data-prompt="اعرض الخصومات الحالية على المنتجات">

                            <i class="bi bi-percent"></i>

                            الخصومات الحالية

                        </button>

                    </div>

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


        {{-- خطة التنفيذ --}}

        <aside class="sa-card sa-sidebar">

            <div class="sa-side-header">

                <i class="bi bi-list-task"></i>

                <strong>خطة التنفيذ</strong>

            </div>

            <div class="sa-plan" id="saPlan">

                <div class="sa-empty-plan">

                    <i class="bi bi-diagram-3"></i>

                    ستظهر خطة التنفيذ هنا
                    بعد معالجة طلبك.

                </div>

            </div>


            {{-- حالة الطلب --}}

            <div class="sa-status">

                <div class="sa-status-label">

                    حالة الطلب

                </div>

                <div class="sa-status-value"
                     aria-live="polite">

                    <span class="sa-dot" id="saDot"></span>

                    <span id="saStatus">

                        بانتظار إرسال طلب

                    </span>

                </div>

            </div>

        </aside>

    </div>

</div>

@endsection


@section('jsfile')

<script>

(function () {

    const form = document.getElementById('saForm');

    const messages = document.getElementById('saMessages');

    const requestInput = document.getElementById('saRequest');

    const imageInput = document.getElementById('saImage');

    const preview = document.getElementById('saPreview');

    const previewImage = document.getElementById('saPreviewImage');

    const sendButton = document.getElementById('saSend');

    const clearButton = document.getElementById('saClear');

    const attachButton = document.getElementById('saAttach');

    const removeImageButton = document.getElementById('saRemoveImage');

    const planContainer = document.getElementById('saPlan');

    const statusText = document.getElementById('saStatus');

    const statusDot = document.getElementById('saDot');

    const note = document.getElementById('saNote');

    const scrollBottomButton = document.getElementById('saScrollBottom');


    const welcomeTemplate = messages.innerHTML;

    const emptyPlanTemplate = planContainer.innerHTML;


    let selectedImage = null;

    let previewUrl = null;

    let isLoading = false;


    const messageImageUrls = new Set();


    // ==========================================
    // التمرير إلى آخر المحادثة
    // ==========================================

    function scrollBottom(smooth = false) {

        messages.scrollTo({

            top: messages.scrollHeight,

            behavior: smooth ? 'smooth' : 'auto'

        });

        requestAnimationFrame(updateScrollState);

    }


    // ==========================================
    // إخفاء التنبيه أثناء التمرير للأعلى
    // ==========================================

    function updateScrollState() {

        const distanceFromBottom =

            messages.scrollHeight -

            messages.scrollTop -

            messages.clientHeight;


        const isAwayFromBottom = distanceFromBottom > 30;


        note.classList.toggle(

            'is-hidden',

            isAwayFromBottom

        );


        scrollBottomButton.hidden = !isAwayFromBottom;

    }


    messages.addEventListener(

        'scroll',

        updateScrollState,

        { passive: true }

    );


    scrollBottomButton.addEventListener('click', function () {

        scrollBottom(true);

    });


    // ==========================================
    // تغيير ارتفاع حقل الكتابة تلقائياً
    // ==========================================

    function resizeTextarea() {

        requestInput.style.height = 'auto';

        const height = Math.min(

            Math.max(requestInput.scrollHeight, 40),

            150

        );

        requestInput.style.height = height + 'px';

        requestAnimationFrame(updateScrollState);

    }


    // ==========================================
    // تفعيل وتعطيل زر الإرسال
    // ==========================================

    function updateSendButton() {

        sendButton.disabled =

            isLoading ||

            !requestInput.value.trim();

    }


    requestInput.addEventListener('input', function () {

        resizeTextarea();

        updateSendButton();

    });


    // ==========================================
    // تغيير حالة الطلب
    // ==========================================

    function setStatus(text, state = '') {

        statusText.textContent = text;

        statusDot.className = 'sa-dot';

        if (state) {

            statusDot.classList.add(state);

        }

    }


    // ==========================================
    // حالة الانتظار
    // ==========================================

    function setLoading(value) {

        isLoading = value;

        clearButton.disabled = value;

        attachButton.disabled = value;

        removeImageButton.disabled = value;

        requestInput.readOnly = value;


        sendButton.innerHTML = value

            ? '<span class="spinner-border spinner-border-sm"></span>'

            : '<i class="bi bi-arrow-up"></i>';


        updateSendButton();


        if (!value) {

            resizeTextarea();

        }

    }


    // ==========================================
    // إضافة رسالة إلى المحادثة
    // ==========================================

    function addMessage(

        role,

        text,

        image = null,

        error = false

    ) {

        document.getElementById('saWelcome')?.remove();


        const message = document.createElement('div');

        message.className = 'sa-message ' + role;


        const avatar = document.createElement('div');

        avatar.className = 'sa-avatar';


        avatar.innerHTML = role === 'user'

            ? '<i class="bi bi-person"></i>'

            : '<i class="bi bi-robot"></i>';


        const bubble = document.createElement('div');

        bubble.className = 'sa-bubble';


        if (error) {

            bubble.classList.add('sa-error');

        }


        // إضافة الصورة إن وجدت

        if (image) {

            const img = document.createElement('img');

            const imageUrl = URL.createObjectURL(image);


            messageImageUrls.add(imageUrl);


            img.src = imageUrl;

            img.alt = 'الصورة المرفقة';

            img.className = 'sa-message-image';


            img.addEventListener('load', function () {

                const distance =

                    messages.scrollHeight -

                    messages.scrollTop -

                    messages.clientHeight;

                if (distance < 250) {

                    scrollBottom();

                }

            }, { once: true });


            bubble.appendChild(img);

        }


        const content = document.createElement('div');


        // عرض النص بطريقة آمنة

        content.textContent = text;


        bubble.appendChild(content);

        message.appendChild(avatar);

        message.appendChild(bubble);

        messages.appendChild(message);


        scrollBottom();


        return message;

    }


    // ==========================================
    // مؤشر كتابة المساعد
    // ==========================================

    function showTyping() {

        const message = addMessage('bot', '');

        const bubble = message.querySelector('.sa-bubble');


        bubble.innerHTML = `

            <div class="sa-typing">

                <span></span>

                <span></span>

                <span></span>

            </div>

        `;


        scrollBottom();


        return message;

    }


    // ==========================================
    // عرض خطة التنفيذ
    // ==========================================

    function renderPlan(steps) {

        planContainer.replaceChildren();


        if (!Array.isArray(steps) || steps.length === 0) {

            const empty = document.createElement('div');

            empty.className = 'sa-empty-plan';

            empty.textContent =

                'لا توجد خطوات تنفيذ لهذا الطلب.';


            planContainer.appendChild(empty);

            return;

        }


        steps.forEach((step, index) => {

            const item = document.createElement('div');

            item.className = 'sa-step';


            const number = document.createElement('span');

            number.className = 'sa-step-number';

            number.textContent = index + 1;


            const text = document.createElement('div');

            text.className = 'sa-step-text';

            text.textContent = step?.step_name || '';


            item.appendChild(number);

            item.appendChild(text);

            planContainer.appendChild(item);

        });

    }


    // ==========================================
    // فتح اختيار الصور
    // ==========================================

    attachButton.addEventListener('click', function () {

        if (!isLoading) {

            imageInput.click();

        }

    });


    // ==========================================
    // اختيار الصورة
    // ==========================================

    imageInput.addEventListener('change', function () {

        const file = imageInput.files[0];

        if (!file || isLoading) return;


        const allowedTypes = [

            'image/jpeg',

            'image/png',

            'image/webp'

        ];


        if (!allowedTypes.includes(file.type)) {

            imageInput.value = '';

            alert('يرجى اختيار صورة JPG أو PNG أو WEBP.');

            return;

        }


        if (file.size > 10 * 1024 * 1024) {

            imageInput.value = '';

            alert('حجم الصورة يجب ألا يتجاوز 10 MB.');

            return;

        }


        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

        }


        selectedImage = file;

        previewUrl = URL.createObjectURL(file);


        previewImage.src = previewUrl;

        preview.hidden = false;


        requestInput.focus();

        updateSendButton();

        requestAnimationFrame(updateScrollState);

    });


    // ==========================================
    // إزالة الصورة
    // ==========================================

    function removeImage() {

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

        }


        previewUrl = null;

        selectedImage = null;

        imageInput.value = '';


        previewImage.removeAttribute('src');

        preview.hidden = true;


        updateSendButton();

        requestAnimationFrame(updateScrollState);

    }


    removeImageButton.addEventListener('click', function () {

        if (!isLoading) {

            removeImage();

        }

    });


    // ==========================================
    // الطلبات المقترحة
    // ==========================================

    messages.addEventListener('click', function (event) {

        const button = event.target.closest('.sa-suggestion');


        if (!button || isLoading) return;


        requestInput.value = button.dataset.prompt;


        resizeTextarea();

        updateSendButton();

        requestInput.focus();

    });


    // ==========================================
    // إرسال الطلب إلى Laravel
    // ==========================================

    form.addEventListener('submit', async function (event) {

        event.preventDefault();


        const request = requestInput.value.trim();


        if (!request || isLoading) return;


        const image = selectedImage;

        const formData = new FormData();


        formData.append('request', request);


        if (image) {

            formData.append('image', image);

        }


        // عرض رسالة المستخدم

        addMessage('user', request, image);


        // تفريغ حقل الكتابة

        requestInput.value = '';

        removeImage();

        resizeTextarea();


        // بدء الانتظار

        setLoading(true);

        setStatus('جاري معالجة الطلب...', 'loading');


        planContainer.innerHTML = `

            <div class="sa-empty-plan">

                <div class="spinner-border spinner-border-sm mb-3"></div>

                <br>

                جاري تحليل الطلب ومعالجته...

            </div>

        `;


        const typing = showTyping();


        try {

            const response = await fetch(

                @json(route('smart-assistant.send')),

                {

                    method: 'POST',

                    headers: {

                        'Accept': 'application/json',

                        'X-CSRF-TOKEN': @json(csrf_token())

                    },

                    body: formData

                }

            );


            const data = await response.json().catch(() => null);


            typing.remove();


            if (!response.ok) {

                throw new Error(

                    data?.message ||

                    'تعذر معالجة الطلب.'

                );

            }


            if (!data || typeof data.result !== 'string') {

                throw new Error(

                    'استجابة المساعد الذكي غير صالحة.'

                );

            }


            // عرض خطة التنفيذ

            renderPlan(data.planning);


            // عرض نتيجة المساعد

            addMessage(

                'bot',

                data.result || 'لم تصل نتيجة من المساعد.'

            );


            setStatus('تم استلام النتيجة', 'done');


        } catch (error) {

            typing.remove();


            addMessage(

                'bot',

                error.message ||

                'حدث خطأ أثناء الاتصال بالمساعد الذكي.',

                null,

                true

            );


            renderPlan([]);

            setStatus('تعذر معالجة الطلب', 'error');


        } finally {

            setLoading(false);

            requestInput.focus();

            scrollBottom();

        }

    });


    // ==========================================
    // الإرسال باستخدام Enter
    // ==========================================

    requestInput.addEventListener('keydown', function (event) {

        if (

            event.key === 'Enter' &&

            !event.shiftKey &&

            !event.isComposing

        ) {

            event.preventDefault();


            if (!isLoading && requestInput.value.trim()) {

                form.requestSubmit();

            }

        }

    });


    // ==========================================
    // بدء محادثة جديدة
    // ==========================================

    clearButton.addEventListener('click', function () {

        if (isLoading) return;


        messageImageUrls.forEach(url => {

            URL.revokeObjectURL(url);

        });


        messageImageUrls.clear();


        messages.innerHTML = welcomeTemplate;

        planContainer.innerHTML = emptyPlanTemplate;


        requestInput.value = '';


        removeImage();

        resizeTextarea();

        updateSendButton();


        setStatus('بانتظار إرسال طلب');


        scrollBottom();

        requestInput.focus();

    });


    // ==========================================
    // مراقبة تغير حجم المحادثة
    // ==========================================

    if ('ResizeObserver' in window) {

        const resizeObserver = new ResizeObserver(function () {

            updateScrollState();

        });

        resizeObserver.observe(messages);

    }


    // ==========================================
    // تحرير روابط الصور عند مغادرة الصفحة
    // ==========================================

    window.addEventListener('pagehide', function (event) {

        if (event.persisted) return;


        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

        }


        messageImageUrls.forEach(url => {

            URL.revokeObjectURL(url);

        });

    });


    // ==========================================
    // التهيئة الأولية
    // ==========================================

    resizeTextarea();

    updateSendButton();

    updateScrollState();


})();

</script>

@endsection
