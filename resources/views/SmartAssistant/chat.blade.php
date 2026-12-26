@extends('Layouts.master')

@section('link')
<style>

/* الواجهة الجديدة مع المحافظة على مكونات Laravel الحالية */
.sa-container {
    --sa-color: #008870;
    --sa-ink: #203d37;
    --sa-muted: #82948e;
    --sa-line: #e0ebe7;
    --sa-soft: #edf6f3;
    width: 100%;
    max-width: 1540px;
    margin: 0 auto;
    padding: 14px 18px;
    direction: rtl;
    box-sizing: border-box;
}
.sa-container *, .sa-container *::before, .sa-container *::after { box-sizing: border-box; }
.sa-container [hidden] { display: none !important; }
.sa-layout {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1fr) clamp(220px, 26%, 310px);
    gap: 16px;
    height: var(--sa-height, calc(100dvh - var(--footer-height, 60px) - 100px));
    min-height: 340px;
    background: linear-gradient(135deg, #eff9f6, #f8fbfa 55%, #e8f4ef);
    border-radius: 20px;
}
.sa-layout.sa-plan-closed { grid-template-columns: minmax(0, 1fr); }
.sa-layout.sa-plan-closed .sa-sidebar { display: none; }
.sa-card {
    position: relative;
    min-width: 0; min-height: 0;
    background: #fff;
    border: 1px solid #e1ece8;
    border-radius: 17px;
    box-shadow: 0 5px 22px rgba(17, 78, 64, .07);
}
.sa-chat {
    display: flex;
    flex-direction: column;
    padding: 0 !important;
    overflow: hidden;
}
.sa-header, .sa-side-header {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    background: linear-gradient(135deg, #eaf6f2 0%, #f5faf8 45%, #fff 80%);
}
.sa-header::before, .sa-side-header::before {
    content: "";
    position: absolute;
    z-index: -1;
    top: -45px; left: -20px;
    width: 220px; height: 85px;
    transform: rotate(-17deg);
    border-radius: 50%;
    background: rgba(144, 209, 191, .13);
    pointer-events: none;
}
.sa-header {
    flex-shrink: 0;
    display: flex; align-items: center; justify-content: space-between;
    padding: 13px 17px;
    border-bottom: 1px solid var(--sa-line);
    border-radius: 16px 16px 0 0;
    gap: 12px;
}
.sa-brand { display: flex; align-items: center; gap: 11px; min-width: 0; }
.sa-brand > div:last-child { min-width: 0; }
.sa-logo {
    height: 46px; width: 46px; flex: 0 0 46px;
    display: grid; place-items: center;
    border-radius: 13px;
    color: #fff;
    background: linear-gradient(145deg, #0ca084, #008870);
    font-size: 24px;
    box-shadow: 0 3px 12px rgba(0,136,112,.15);
}
.sa-brand h5 { margin: 0 0 3px; color: var(--sa-ink); font-size: 16px; font-weight: 700; direction: ltr; text-align: right; }
.sa-brand small { display: block; color: var(--sa-muted); font-size: 11px; line-height: 1.4; overflow-wrap: anywhere; }
.sa-actions { display: flex; gap: 8px; align-items: center; flex-shrink: 0; }
.sa-icon-btn {
    width: 36px; height: 36px; border-radius: 50%;
    border: 1px solid #e0ebe7; background: #fff;
    display: inline-flex; align-items: center; justify-content: center;
    color: var(--sa-color); font-size: 17px; cursor: pointer;
    box-shadow: 0 2px 6px rgba(33,79,67,.05);
}
.sa-icon-btn:hover, .sa-icon-btn[aria-expanded="true"] { background: #e6f4ee; border-color: #b7dacf; }
.sa-icon-btn:disabled { opacity: .45; cursor: not-allowed; }
.sa-container button:focus-visible { outline: 2px solid var(--sa-color); outline-offset: 2px; }
.sa-messages {
    flex: 1 1 0; min-height: 0;
    display: flex; flex-direction: column; gap: 19px;
    overflow-y: auto; overflow-x: hidden;
    padding: 20px 21px;
    overscroll-behavior: contain;
    scrollbar-width: thin; scrollbar-color: #d7e5df transparent;
    background: #fff;
}
.sa-welcome { margin: auto; max-width: 540px; width: 100%; padding: 12px 0; text-align: center; }
.sa-welcome-icon { width: 68px; height: 68px; display: grid; place-items: center; margin: 0 auto 15px; border-radius: 20px; font-size: 32px; color: var(--sa-color); background: var(--sa-soft); }
.sa-welcome h2 { font-size: 22px; color: var(--sa-ink); font-weight: 700; margin: 0 0 10px; }
.sa-welcome p { color: #70837c; font-size: 13px; line-height: 1.8; margin-bottom: 0; }
.sa-suggestions { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 9px; margin-top: 20px; }
.sa-suggestions .sa-suggestion { background: #f7fbf9; border: 1px solid var(--sa-line); border-radius: 12px; color: var(--sa-ink); padding: 12px; text-align: right; cursor: pointer; font-size: 13px; }
.sa-suggestions .sa-suggestion i { color: var(--sa-color); margin-left: 6px; }
.sa-suggestions .sa-suggestion:hover { border-color: var(--sa-color); background: var(--sa-soft); }
.sa-message { display: flex; align-items: flex-start; gap: 9px; min-width: 0; max-width: 90%; flex-shrink: 0; }
.sa-message.user { align-self: flex-start; }
.sa-message.bot { align-self: flex-end; flex-direction: row-reverse; }
.sa-avatar { width: 30px; height: 30px; flex: 0 0 30px; display: grid; place-items: center; border-radius: 50%; color: var(--sa-color); background: #e6f4ee; font-size: 16px; }
.sa-bubble { min-width: 0; max-width: 100%; padding: 10px 14px; border-radius: 14px; color: #243c33; font-size: 14px; line-height: 1.8; white-space: pre-wrap; overflow-wrap: anywhere; }
.sa-message.user .sa-bubble { background: linear-gradient(145deg, #089578, #007c66); color: #fff; border-top-right-radius: 5px; }
.sa-message.bot .sa-bubble { background: #edf3f1; border-top-left-radius: 5px; }
.sa-message .sa-bubble.has-image { width: calc(var(--sa-image-width, 220px) + 24px); max-width: 100%; padding: 10px 12px; }
.sa-message-image { display: block; width: 100%; height: auto; max-width: 100%; margin: 0 0 7px; border-radius: 7px; }
.sa-bubble.has-image .sa-message-text { width: 100%; min-width: 0; overflow-wrap: anywhere; word-break: normal; }
.sa-error { color: #b42318 !important; background: #fff2f2 !important; }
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



/* المقاسات والحواف الفعلية لحقل الكتابة الحالي */
.sa-composer { position: sticky; bottom: 0; width: 100%; flex: 0 0 auto; padding: 8px 15px 12px; margin: auto 0 0; box-sizing: border-box; }
.sa-composer form { max-width: none; width: 100%; margin: 0 !important; padding: 0 !important; }
.sa-input-box { width: 100%; min-height: 60px; padding: 8px 12px; border-radius: 15px; background: #fff; border: 1px solid #dce5e0; box-shadow: none; }
.sa-note { margin: 0 0 8px; padding: 0; font-size: 11px; }
.sa-sidebar { display: flex; flex-direction: column; overflow: hidden; background: #fbfdfc; }
.sa-side-header { display: flex; align-items: center; gap: 10px; padding: 18px 16px; border-radius: 16px 16px 0 0; border-bottom: 1px solid var(--sa-line); flex-shrink: 0; }
.sa-side-header i { color: var(--sa-color); font-size: 19px; }
.sa-side-header strong { color: var(--sa-ink); font-size: 15px; }
.sa-side-header .sa-icon-btn { margin-inline-start: auto; width: 28px; height: 28px; box-shadow: none; }
.sa-side-header .sa-icon-btn i { font-size: 16px; }
.sa-plan { flex: 1 1 0; min-height: 0; overflow-y: auto; padding: 11px 12px; scrollbar-width: thin; }
.sa-empty-plan { color: #82958e; text-align: center; font-size: 12px; line-height: 1.8; padding: 25px 6px; }
.sa-empty-plan i { display: block; margin-bottom: 8px; color: #9dc5b8; font-size: 25px; }
.sa-step { display: flex; gap: 9px; align-items: flex-start; background: #eaf5f1; padding: 12px 10px; border-radius: 10px; margin-bottom: 9px; min-width: 0; }
.sa-step-number { display: grid; place-items: center; width: 28px; height: 28px; flex: 0 0 28px; color: var(--sa-color); background: #d4eee5; border-radius: 50%; font-size: 12px; font-weight: 700; }
.sa-step-text { font-size: 13px; line-height: 1.7; color: #344840; min-width: 0; overflow-wrap: anywhere; }
.sa-status { padding: 13px; margin: 10px 12px 12px; border: 1px solid #e2ece7; background: #f0f7f4; border-radius: 12px; flex-shrink: 0; }
.sa-status-label { color: #648479; font-size: 12px; margin-bottom: 7px; font-weight: 600; }
.sa-status-value { display: flex; gap: 7px; align-items: center; color: #435b51; font-size: 12px; overflow-wrap: anywhere; }
.sa-dot { flex: 0 0 8px; width: 8px; height: 8px; border-radius: 50%; background: #aab5af; }
.sa-dot.loading { background: #e9ad37; animation: sa-pulse 1s infinite; }
.sa-dot.done { background: var(--sa-color); }
.sa-dot.error { background: #dc3545; }
.sa-typing { display: flex; align-items: center; gap: 5px; padding: 5px; }
.sa-typing span { height: 7px; width: 7px; border-radius: 50%; background: var(--sa-color); animation: sa-pulse 1s infinite; }
.sa-typing span:nth-child(2) { animation-delay: .15s; }
.sa-typing span:nth-child(3) { animation-delay: .3s; }
@keyframes sa-pulse { 0%,100% { opacity: .35; } 50% { opacity: 1; } }

/* قائمة الخيارات على الكمبيوتر / Bottom Sheet على الجوال */
.sa-overlay { position: absolute; inset: 0; z-index: 20; border-radius: 17px; background: transparent; }
.sa-menu {
    position: absolute; z-index: 25; top: 67px; left: auto; right: auto;
    width: min(358px, calc(100% - 24px)); max-height: calc(100% - 85px);
    min-height: 0; overflow-y: auto; overscroll-behavior: contain;
    padding: 14px; background: #fff; border: 1px solid var(--sa-line);
    border-radius: 14px; box-shadow: 0 12px 36px rgba(15,76,58,.17);
}
.sa-menu-header { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: var(--sa-ink); font-weight: 700; font-size: 15px; margin-bottom: 10px; }
.sa-menu-header .sa-icon-btn { width: 28px; height: 28px; box-shadow: none; }
.sa-menu-plan, .sa-prompt { display: flex; align-items: center; gap: 9px; width: 100%; border: 1px solid #e6efeb; background: #f5faf8; border-radius: 9px; padding: 10px; color: var(--sa-ink); text-align: right; cursor: pointer; font-size: 13px; }
.sa-menu-plan i:first-child, .sa-prompt i:first-child { color: var(--sa-color); }
.sa-menu-plan .bi-chevron-left, .sa-prompt .bi-chevron-left { margin-inline-start: auto; color: #82958e; font-size: 12px; }
.sa-menu-plan:hover, .sa-prompt:hover { border-color: #b5dacd; background: #eaf5f0; }
.sa-menu h6 { font-size: 13px; color: var(--sa-ink); font-weight: 700; margin: 15px 0 9px; }
.sa-filters { display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 9px; }
.sa-filter { border: 1px solid #dcebe5; border-radius: 20px; background: #fff; color: #52665c; font-size: 11px; padding: 5px 9px; cursor: pointer; }
.sa-filter[aria-pressed="true"] { background: var(--sa-color); border-color: var(--sa-color); color: #fff; }
.sa-prompts { display: flex; flex-direction: column; gap: 6px; }
.sa-prompt span { min-width: 0; flex: 1; overflow-wrap: anywhere; }
.sa-prompt:disabled { opacity: .5; cursor: not-allowed; }
/* سجل المحادثات داخل قائمة الثلاث نقاط */
.sa-history { margin: 11px 0 0; border-top: 1px solid var(--sa-line); padding-top: 10px; }
.sa-history summary { display: flex; align-items: center; gap: 8px; list-style: none; cursor: pointer; color: var(--sa-ink); font-size: 13px; font-weight: 700; padding: 6px 2px; }
.sa-history summary::-webkit-details-marker { display: none; }
.sa-history summary > i:first-child { color: var(--sa-color); }
.sa-history summary .bi-chevron-down { margin-inline-start: auto; font-size: 11px; color: var(--sa-muted); transition: transform .2s; }
.sa-history[open] summary .bi-chevron-down { transform: rotate(180deg); }
.sa-history-count { font-size: 11px; color: var(--sa-muted); font-weight: 400; }
.sa-history-list { display: flex; flex-direction: column; gap: 5px; max-height: 220px; overflow-y: auto; padding: 3px 1px; scrollbar-width: thin; }
.sa-history-row { display: flex; gap: 3px; align-items: center; border: 1px solid var(--sa-line); border-radius: 9px; background: #f9fcfb; padding: 4px; min-width: 0; }
.sa-history-row.active { border-color: #9acfbf; background: #eaf5f1; }
.sa-history-open { display: flex; align-items: center; gap: 7px; padding: 5px; flex: 1; min-width: 0; border: 0; border-radius: 6px; background: transparent; color: var(--sa-ink); text-align: right; cursor: pointer; }
.sa-history-open > i { flex-shrink: 0; color: var(--sa-color); }
.sa-history-label { min-width: 0; flex: 1; }
.sa-history-title { display: block; font-size: 12px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
.sa-history-time { display: block; font-size: 10px; color: var(--sa-muted); margin-top: 3px; }
.sa-history-action { display: grid; place-items: center; color: #647d73; width: 27px; height: 27px; flex-shrink: 0; border: 0; border-radius: 6px; background: transparent; cursor: pointer; font-size: 13px; }
.sa-history-action:hover { background: #e0eee8; }
.sa-history-action.delete:hover { background: #ffeded; color: #b42318; }
.sa-history-action:disabled, .sa-history-open:disabled { opacity: .5; cursor: not-allowed; }
.sa-history-empty { text-align: center; font-size: 12px; color: var(--sa-muted); padding: 12px 5px; }
.sa-storage-warning { flex-shrink: 0; padding: 7px 12px; margin: 0; background: #fff5e3; color: #82550e; border-bottom: 1px solid #f3dfb9; font-size: 12px; line-height: 1.7; }
.sa-image-unavailable { font-size: 11px; margin-bottom: 6px; opacity: .85; }
/* نوافذ سجل المحادثات: تستخدم مكتبة SweetAlert2 المحملة في Layouts.master */
.sa-swal-popup {
    direction: rtl;
    border-radius: 18px !important;
    border: 1px solid #e0ebe7;
    box-shadow: 0 16px 56px rgba(19, 62, 49, .15) !important;
    font-family: inherit;
    max-width: calc(100vw - 28px);
}
.sa-swal-title { font-size: 19px !important; color: #203d37 !important; font-weight: 700 !important; padding: 5px 0 0 !important; }
.sa-swal-text { color: #667d73 !important; font-size: 14px !important; line-height: 1.8 !important; padding: 8px 0 0 !important; }
.sa-swal-input {
    box-sizing: border-box !important;
    width: 100% !important;
    height: 45px !important;
    margin: 15px 0 0 !important;
    padding: 8px 12px !important;
    border: 1px solid #d5e5dd !important;
    border-radius: 10px !important;
    background: #f9fcfb !important;
    color: #203d37 !important;
    font-size: 14px !important;
    text-align: right !important;
    box-shadow: none !important;
}
.sa-swal-input:focus { border-color: #008870 !important; background: #fff !important; box-shadow: 0 0 0 3px rgba(0,136,112,.1) !important; }
.sa-swal-confirm, .sa-swal-cancel {
    padding: 10px 24px;
    min-width: 90px;
    margin: 4px;
    border: 1px solid transparent;
    border-radius: 10px;
    font-family: inherit;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
}
.sa-swal-confirm { background: #008870; color: #fff; }
.sa-swal-confirm:hover { background: #00765f; }
.sa-swal-confirm.sa-swal-danger { background: #cb3945; }
.sa-swal-confirm.sa-swal-danger:hover { background: #b42330; }
.sa-swal-cancel { background: #f2f6f4; border-color: #dce8e1; color: #52665c; }
.sa-swal-cancel:hover { background: #e7f0eb; }
.sa-swal-confirm:focus-visible, .sa-swal-cancel:focus-visible { outline: 2px solid #008870; outline-offset: 3px; }
.sa-swal-validation { font-size: 12px !important; border-radius: 8px; }
@media (max-width: 480px) {
    .sa-swal-title { font-size: 17px !important; }
    .sa-swal-text { font-size: 13px !important; }
    .sa-swal-confirm, .sa-swal-cancel { min-width: 82px; padding: 10px 17px; }
}
.sa-sheet-handle { display: none; }
.admin-assistant, .smart-assistant-floating { display: none !important; }

/* الهاتف: المحادثة فقط، والخطة عند الطلب */
@media(max-width: 991px) {
    .sa-container { padding: 8px 9px; }
    .sa-layout, .sa-layout.sa-plan-closed { grid-template-columns: minmax(0,1fr); gap: 0; min-height: 270px; }
    .sa-card { border-radius: 13px; }
    .sa-header { padding: 10px 11px; border-radius: 12px 12px 0 0; gap: 8px; }
    .sa-brand { gap: 8px; }
    .sa-logo { height: 38px; width: 38px; flex-basis: 38px; border-radius: 50%; font-size: 21px; }
    .sa-brand h5 { font-size: 14px; }
    .sa-brand small { font-size: 10px; }
    .sa-actions { gap: 6px; }
    .sa-icon-btn { width: 32px; height: 32px; font-size: 16px; }
    .sa-messages { padding: 14px 11px; gap: 15px; }
    .sa-message { max-width: 95%; gap: 6px; }
    .sa-avatar { width: 25px; height: 25px; flex-basis: 25px; font-size: 14px; }
    .sa-bubble { font-size: 13px; padding: 8px 11px; }
    .sa-message .sa-bubble.has-image { width: calc(min(var(--sa-image-width, 220px), 180px) + 20px); padding: 9px 10px; }
    .sa-welcome h2 { font-size: 20px; }
    .sa-suggestions .sa-suggestion { font-size: 12px; padding: 10px; }
    .sa-composer { padding: 6px 10px 10px; }
    .sa-input-box { gap: 8px; min-height: 60px; }
    .sa-send, .sa-attach { width: 36px; height: 36px; }
    .sa-note { font-size: 10px; }
    .sa-overlay { background: rgba(17,56,46,.24); }
    .sa-menu, .sa-sidebar {
        position: absolute; z-index: 25; left: 0 !important; right: 0 !important; top: auto; bottom: 0;
        width: 100%; max-height: 77%; border-radius: 19px 19px 13px 13px;
        box-shadow: 0 -7px 30px rgba(18,68,54,.15);
    }
    .sa-sidebar { height: min(440px, 76%); display: none; }
    .sa-layout.sa-mobile-plan .sa-sidebar { display: flex; }
    .sa-sheet-handle { display: block; width: 35px; height: 4px; background: #c9dcd4; border-radius: 3px; margin: 0 auto 12px; }
    .sa-menu { padding: 12px 14px 16px; }
}
@media(max-width: 350px) {
    .sa-brand h5 { font-size: 12px; }
    .sa-brand small { font-size: 9px; }
    .sa-actions { gap: 4px; }
    .sa-logo { width: 32px; height: 32px; flex-basis: 32px; font-size: 18px; }
    .sa-note { font-size: 9px; }
}
@media(prefers-reduced-motion: reduce) {
    .sa-container *, .sa-container *::before, .sa-container *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; }
}

</style>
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

<div class="sa-container" id="saContainer" dir="rtl">
    <div class="sa-layout" id="saLayout">
        <section class="sa-card sa-chat">
            <div class="sa-header">
                <div class="sa-brand">
                    <div class="sa-logo"><i class="bi bi-robot" aria-hidden="true"></i></div>
                    <div>
                        <h5>Nice AI Assistant</h5>
                        <small>{{ !empty($userPrivileges) ? implode(' | ', $userPrivileges) : 'المساعد الذكي' }}</small>
                    </div>
                </div>
                <div class="sa-actions">
                    <button type="button" class="sa-icon-btn" id="saClear" title="محادثة جديدة" aria-label="محادثة جديدة"><i class="bi bi-plus-lg"></i></button>
                    <button type="button" class="sa-icon-btn" id="saMenuButton" title="خيارات المساعد" aria-label="خيارات المساعد" aria-expanded="false" aria-controls="saMenu"><i class="bi bi-three-dots-vertical"></i></button>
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


    const container = document.getElementById('saContainer');
    const layout = document.getElementById('saLayout');
    const menuButton = document.getElementById('saMenuButton');
    const menu = document.getElementById('saMenu');
    const overlay = document.getElementById('saOverlay');
    const sidebar = document.getElementById('saSidebar');
    const menuPlan = document.getElementById('saMenuPlan');
    const mobile = window.matchMedia('(max-width: 991px)');
    let desktopPlanOpen = true;

    function syncLayoutHeight() {
        const footer = document.querySelector('footer.footer');
        const rect = container.getBoundingClientRect();
        const viewportHeight = window.visualViewport?.height || window.innerHeight;
        const padding = parseFloat(getComputedStyle(container).paddingBottom) || 0;
        const available = viewportHeight - (rect.top + window.scrollY)
            - (footer?.offsetHeight || 0) - padding * 2;
        layout.style.setProperty('--sa-height', Math.max(mobile.matches ? 270 : 340, available) + 'px');
        if (!menu.hidden && !mobile.matches) positionMenu();
    }

    function positionMenu() {
        const bounds = layout.getBoundingClientRect();
        const trigger = menuButton.getBoundingClientRect();
        const width = menu.offsetWidth;
        menu.style.left = Math.max(12, Math.min(trigger.left - bounds.left, bounds.width - width - 12)) + 'px';
        menu.style.top = (trigger.bottom - bounds.top + 10) + 'px';
    }

    function closeMenu(restoreFocus = false) {
        menu.hidden = true;
        menuButton.setAttribute('aria-expanded', 'false');
        overlay.hidden = !layout.classList.contains('sa-mobile-plan');
        if (restoreFocus) menuButton.focus();
    }

    function closeMobilePlan(restoreFocus = false) {
        layout.classList.remove('sa-mobile-plan');
        overlay.hidden = menu.hidden;
        if (restoreFocus) menuButton.focus();
    }

    function syncPlan() {
        layout.classList.toggle('sa-plan-closed', !desktopPlanOpen && !mobile.matches);
        const open = mobile.matches ? layout.classList.contains('sa-mobile-plan') : desktopPlanOpen;
        menuPlan.setAttribute('aria-expanded', String(open));
        sidebar.setAttribute('aria-hidden', String(!open));
    }

    menuButton.addEventListener('click', () => {
        if (!menu.hidden) { closeMenu(true); return; }
        closeMobilePlan();
        syncPlan();
        menu.hidden = false;
        overlay.hidden = false;
        menuButton.setAttribute('aria-expanded', 'true');
        if (!mobile.matches) positionMenu();
        else { menu.style.removeProperty('left'); menu.style.removeProperty('top'); }
        document.getElementById('saMenuClose').focus();
    });
    document.getElementById('saMenuClose').addEventListener('click', () => closeMenu(true));
    menuPlan.addEventListener('click', () => {
        closeMenu();
        if (mobile.matches) {
            layout.classList.add('sa-mobile-plan');
            overlay.hidden = false;
        } else {
            // فتح اللوحة عند اختيار خطة التنفيذ؛ زر X يغلقها.
            desktopPlanOpen = true;
        }
        syncPlan();
        document.getElementById('saPlanClose').focus();
    });
    document.getElementById('saPlanClose').addEventListener('click', () => {
        if (mobile.matches) closeMobilePlan(true);
        else { desktopPlanOpen = false; menuButton.focus(); }
        syncPlan();
    });
    overlay.addEventListener('click', () => {
        closeMenu(true);
        closeMobilePlan();
        syncPlan();
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (!menu.hidden) closeMenu(true);
        else if (layout.classList.contains('sa-mobile-plan')) {
            closeMobilePlan(true);
            syncPlan();
        }
    });
    menu.addEventListener('click', event => {
        const filter = event.target.closest('.sa-filter');
        if (!filter) return;
        menu.querySelectorAll('.sa-filter').forEach(button => {
            button.setAttribute('aria-pressed', String(button === filter));
        });
        menu.querySelectorAll('.sa-prompt').forEach(button => {
            button.hidden = filter.dataset.filter !== 'all' && button.dataset.category !== filter.dataset.filter;
        });
    });
    function onViewportChange() {
        closeMenu();
        closeMobilePlan();
        syncPlan();
        syncLayoutHeight();
    }
    mobile.addEventListener('change', onViewportChange);
    window.addEventListener('resize', syncLayoutHeight);
    window.visualViewport?.addEventListener('resize', syncLayoutHeight);
    if ('ResizeObserver' in window) {
        const pageObserver = new ResizeObserver(syncLayoutHeight);
        const footer = document.querySelector('footer.footer');
        const header = document.getElementById('header');
        if (footer) pageObserver.observe(footer);
        if (header) pageObserver.observe(header);
    }
    syncPlan();
    syncLayoutHeight();
    requestAnimationFrame(syncLayoutHeight);

    const welcomeTemplate = messages.innerHTML;

    const emptyPlanTemplate = planContainer.innerHTML;


    let selectedImage = null;

    let previewUrl = null;

    let isLoading = false;
    let requestEpoch = 0;


    const messageImageUrls = new Set();

    // ==========================================
    // سجل المحادثات المؤقت في SessionStorage
    // ==========================================

    const historyList = document.getElementById('saHistoryList');
    const historyCount = document.getElementById('saHistoryCount');
    const storageWarning = document.getElementById('saStorageWarning');
    const storagePrefix = 'nice.smart-assistant.history.';
    const storageKey = storagePrefix + @json($saHistoryScope);

    function emptyHistory() {
        return { version: 1, activeId: null, conversations: [] };
    }

    function showStorageWarning(text = '') {
        storageWarning.textContent = text;
        storageWarning.hidden = !text;
    }

    function loadHistory() {
        try {
            // إزالة سجلات جلسات الدخول القديمة فقط، وعدم مسح SessionStorage لبقية المشروع.
            for (let i = sessionStorage.length - 1; i >= 0; i--) {
                const key = sessionStorage.key(i);
                if (key && key.startsWith(storagePrefix) && key !== storageKey) {
                    sessionStorage.removeItem(key);
                }
            }

            const raw = sessionStorage.getItem(storageKey);
            if (!raw) return emptyHistory();
            const data = JSON.parse(raw);
            if (!data || data.version !== 1 || !Array.isArray(data.conversations)) {
                throw new Error('Invalid conversation history');
            }

            data.conversations = data.conversations.filter(item =>
                item && typeof item.id === 'string' && Array.isArray(item.messages)
            );
            if (!data.conversations.some(item => item.id === data.activeId)) {
                data.activeId = null;
            }
            return data;

        } catch (error) {
            showStorageWarning('تعذر قراءة سجل المحادثات من المتصفح.');
            return emptyHistory();
        }
    }

    let historyState = loadHistory();

    function persistHistory() {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(historyState));
            showStorageWarning();
            return true;
        } catch (error) {
            // لا نحذف المحادثات تلقائياً، بل ننبه المدير إلى أن بعضها غير محفوظ.
            showStorageWarning('تعذر حفظ السجل. قد تكون مساحة التخزين ممتلئة أو غير متاحة. احذف محادثات قديمة عند الحاجة.');
            return false;
        }
    }

    function activeConversation() {
        return historyState.conversations.find(item => item.id === historyState.activeId) || null;
    }

    function createConversation(firstMessage) {
        const now = new Date().toISOString();
        const title = Array.from(firstMessage.replace(/\s+/g, ' ').trim()).slice(0, 55).join('');
        const id = typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
            ? crypto.randomUUID()
            : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
        const conversation = {
            id,
            title: title || 'محادثة جديدة',
            createdAt: now,
            updatedAt: now,
            messages: [],
            planning: null,
            status: { text: 'بانتظار إرسال طلب', state: '' },
            pending: false
        };
        historyState.conversations.unshift(conversation);
        historyState.activeId = conversation.id;
        return conversation;
    }

    function updateConversation(conversation) {
        conversation.updatedAt = new Date().toISOString();
        persistHistory();
        renderHistory();
    }

    function formatHistoryDate(value) {
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? '' : date.toLocaleString('ar', {
            month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
        });
    }

    function historyAction(icon, label, action, extraClass = '') {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sa-history-action ' + extraClass;
        btn.title = label;
        btn.setAttribute('aria-label', label);
        btn.disabled = isLoading;
        const i = document.createElement('i');
        i.className = 'bi ' + icon;
        i.setAttribute('aria-hidden', 'true');
        btn.appendChild(i);
        btn.addEventListener('click', action);
        return btn;
    }

    // نافذة داخل واجهة نايس بدلاً من prompt / confirm الخاصين بالمتصفح.
    async function historyDialog(options, danger = false) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
            showStorageWarning('تعذر تحميل نافذة الخيارات. حدّث الصفحة ثم حاول مرة أخرى.');
            return { isConfirmed: false };
        }

        return window.Swal.fire({
            width: 420,
            padding: '22px',
            background: '#ffffff',
            heightAuto: false,
            showCancelButton: true,
            cancelButtonText: 'إلغاء',
            buttonsStyling: false,
            reverseButtons: true,
            customClass: {
                popup: 'sa-swal-popup',
                title: 'sa-swal-title',
                htmlContainer: 'sa-swal-text',
                input: 'sa-swal-input',
                confirmButton: danger ? 'sa-swal-confirm sa-swal-danger' : 'sa-swal-confirm',
                cancelButton: 'sa-swal-cancel',
                validationMessage: 'sa-swal-validation'
            },
            ...options
        });
    }

    function renderHistory() {
        historyList.replaceChildren();
        const chats = [...historyState.conversations].sort((a, b) =>
            String(b.updatedAt || '').localeCompare(String(a.updatedAt || ''))
        );
        historyCount.textContent = chats.length ? '(' + chats.length + ')' : '';

        if (!chats.length) {
            const empty = document.createElement('div');
            empty.className = 'sa-history-empty';
            empty.textContent = 'لا توجد محادثات سابقة.';
            historyList.appendChild(empty);
            return;
        }

        for (const chat of chats) {
            const row = document.createElement('div');
            row.className = 'sa-history-row' + (chat.id === historyState.activeId ? ' active' : '');
            const open = document.createElement('button');
            open.type = 'button';
            open.className = 'sa-history-open';
            open.disabled = isLoading;
            open.setAttribute('aria-current', chat.id === historyState.activeId ? 'true' : 'false');
            const icon = document.createElement('i');
            icon.className = 'bi bi-chat-left-text';
            const label = document.createElement('span');
            label.className = 'sa-history-label';
            const title = document.createElement('span');
            title.className = 'sa-history-title';
            title.textContent = chat.title || 'محادثة';
            title.title = title.textContent;
            const time = document.createElement('small');
            time.className = 'sa-history-time';
            time.textContent = formatHistoryDate(chat.updatedAt);
            label.append(title, time);
            open.append(icon, label);
            open.addEventListener('click', () => {
                if (isLoading) return;
                historyState.activeId = chat.id;
                persistHistory();
                restoreConversation();
                closeMenu();
                requestInput.focus();
            });

            const rename = historyAction('bi-pencil', 'إعادة تسمية المحادثة', async () => {
                if (isLoading) return;
                const result = await historyDialog({
                    title: 'تعديل اسم المحادثة',
                    input: 'text',
                    inputValue: chat.title || '',
                    inputPlaceholder: 'اكتب اسم المحادثة',
                    inputAttributes: { maxlength: '100', dir: 'rtl', 'aria-label': 'اسم المحادثة' },
                    inputValidator: value => !value.trim() ? 'يرجى كتابة اسم المحادثة.' : undefined,
                    confirmButtonText: 'حفظ'
                });

                if (!result.isConfirmed || isLoading || !historyState.conversations.includes(chat)) return;
                const name = String(result.value || '').trim();
                if (!name) return;
                chat.title = Array.from(name).slice(0, 100).join('');
                updateConversation(chat);
            });

            const remove = historyAction('bi-trash', 'حذف المحادثة', async () => {
                if (isLoading) return;
                const result = await historyDialog({
                    title: 'حذف المحادثة؟',
                    text: 'سيتم حذف هذه المحادثة من سجل المتصفح فقط، دون حذف أي بيانات من المتجر.',
                    icon: 'warning',
                    iconColor: '#cb3945',
                    confirmButtonText: 'حذف',
                    focusCancel: true
                }, true);

                if (!result.isConfirmed || isLoading || !historyState.conversations.includes(chat)) return;
                historyState.conversations = historyState.conversations.filter(item => item.id !== chat.id);
                if (historyState.activeId === chat.id) {
                    historyState.activeId = null;
                    restoreConversation();
                }
                persistHistory();
                renderHistory();
            }, 'delete');
            row.append(open, rename, remove);
            historyList.appendChild(row);
        }
    }

    function releaseMessageImages() {
        messageImageUrls.forEach(url => URL.revokeObjectURL(url));
        messageImageUrls.clear();
    }

    function restoreConversation() {
        // عرض السجل فقط. لا نستدعي API ولا نعيد تنفيذ أي طلب قديم.
        releaseMessageImages();
        messages.innerHTML = welcomeTemplate;
        planContainer.innerHTML = emptyPlanTemplate;
        requestInput.value = '';
        removeImage();
        resizeTextarea();
        updateSendButton();
        setStatus('بانتظار إرسال طلب');

        const chat = activeConversation();
        if (chat) {
            for (const item of chat.messages) {
                if (!item || !['user', 'bot'].includes(item.role) || typeof item.text !== 'string') continue;
                const thumbnail = typeof item.thumbnail === 'string' &&
                    /^data:image\/jpeg;base64,[A-Za-z0-9+/=]+$/.test(item.thumbnail)
                    ? item.thumbnail : null;
                const message = addMessage(item.role, item.text, thumbnail, !!item.error);
                if (item.hadImage && !thumbnail) {
                    const unavailable = document.createElement('div');
                    unavailable.className = 'sa-image-unavailable';
                    unavailable.textContent = 'لم يتم حفظ معاينة الصورة.';
                    message.querySelector('.sa-bubble').prepend(unavailable);
                }
            }

            if (chat.pending) {
                // عند المغادرة أثناء المعالجة لا نعرف هل اكتمل طلب التعديل أم لا.
                chat.pending = false;
                chat.status = { text: 'النتيجة غير مؤكدة', state: 'error' };
                const warning = {
                    role: 'bot',
                    text: 'غادرت الصفحة قبل استلام النتيجة. قد تكون العملية نُفذت؛ تحقق منها في المتجر قبل إعادة إرسال الطلب.',
                    error: true
                };
                chat.messages.push(warning);
                addMessage('bot', warning.text, null, true);
                persistHistory();
            }

            if (Array.isArray(chat.planning)) renderPlan(chat.planning);
            if (chat.status && typeof chat.status.text === 'string') {
                const state = ['loading', 'done', 'error'].includes(chat.status.state) ? chat.status.state : '';
                setStatus(chat.status.text, state);
            }
        }
        renderHistory();
        scrollBottom();
    }

    // حفظ نسخة مصغرة للعرض فقط. الملف الأصلي يبقى كما هو عند رفعه إلى Laravel.
    function makeThumbnail(file) {
        if (!file) return Promise.resolve(null);
        return new Promise(resolve => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            let finished = false;

            function finish(result) {
                if (finished) return;
                finished = true;
                clearTimeout(timer);
                URL.revokeObjectURL(url);
                resolve(result);
            }

            const timer = setTimeout(() => finish(null), 2000);
            img.onload = () => {
                if (finished) return;
                try {
                    const ratio = Math.min(1, 360 / Math.max(img.naturalWidth, img.naturalHeight));
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.max(1, Math.round(img.naturalWidth * ratio));
                    canvas.height = Math.max(1, Math.round(img.naturalHeight * ratio));
                    const ctx = canvas.getContext('2d');
                    if (!ctx) return finish(null);
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    const data = canvas.toDataURL('image/jpeg', 0.65);
                    finish(data.startsWith('data:image/jpeg;base64,') ? data : null);
                } catch (error) {
                    finish(null);
                }
            };
            img.onerror = () => finish(null);
            img.src = url;
        });
    }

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
        menu.querySelectorAll('.sa-prompt').forEach(button => { button.disabled = value; });
        renderHistory();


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

            bubble.classList.add('has-image');
            const img = document.createElement('img');

            const imageUrl = typeof image === 'string' ? image : URL.createObjectURL(image);

            if (typeof image !== 'string') messageImageUrls.add(imageUrl);


            img.src = imageUrl;

            img.alt = 'الصورة المرفقة';

            img.className = 'sa-message-image';


            img.addEventListener('load', function () {
                // تحديد عرض الصورة الفعلي دون قصها، وربط عرض النص بعرضها.
                if (img.naturalWidth && img.naturalHeight) {
                    const imageWidth = Math.max(64, Math.min(220, img.naturalWidth, 240 * img.naturalWidth / img.naturalHeight));
                    bubble.style.setProperty('--sa-image-width', imageWidth + 'px');
                }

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

        content.className = 'sa-message-text';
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

    container.addEventListener('click', function (event) {

        const button = event.target.closest('.sa-suggestion');


        if (!button || isLoading) return;


        requestInput.value = button.dataset.prompt;
        closeMenu();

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


        // حفظ الطلب قبل إرساله واستحداث محادثة في أول رسالة فقط.
        const executionEpoch = ++requestEpoch;
        const conversation = activeConversation() || createConversation(request);
        // إرسال آخر رسائل المحادثة حتى يتذكر المساعد السياق
        const history = conversation.messages
            .filter(m => m && typeof m.text === 'string' && m.text.trim() && !m.error)
            .slice(-8)
            .map(m => ({ role: m.role === 'user' ? 'user' : 'assistant', text: m.text.slice(0, 1500) }));
        formData.append('history', JSON.stringify(history));
        const userMessage = { role: 'user', text: request, thumbnail: null, hadImage: !!image };
        conversation.messages.push(userMessage);
        conversation.pending = true;
        conversation.planning = null;
        conversation.status = { text: 'جاري معالجة الطلب...', state: 'loading' };
        updateConversation(conversation);

        // عرض رسالة المستخدم بنفس آلية العرض الحالية.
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
            if (image) {
                try {
                    const thumbnail = await makeThumbnail(image);
                    if (executionEpoch !== requestEpoch) return;
                    userMessage.thumbnail = thumbnail;
                    persistHistory();
                } catch (error) {
                    // تعذر حفظ نسخة العرض لا يمنع رفع الصورة الأصلية.
                }
            }

            if (executionEpoch !== requestEpoch) return;
            const response = await fetch(
                @json(route('smart-assistant.stream')),
                {
                    method: 'POST',
                    headers: {
                        'Accept': 'text/event-stream',
                        'X-CSRF-TOKEN': @json(csrf_token())
                    },
                    body: formData
                }
            );
            if (executionEpoch !== requestEpoch) return;
            if (!response.ok || !response.body) {
                const data = await response.json().catch(() => null);
                throw new Error(data?.message || 'تعذر معالجة الطلب.');
            }
            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let buffer = '';
            let botText = '';
            let botContent = null;
            let planning = [];
            let hadError = false;

            // إنشاء فقاعة الرد مرة واحدة
            function ensureBot() {
                if (!botContent) {
                    typing.remove();
                    botContent = addMessage('bot', '').querySelector('.sa-message-text');
                }
            }

            // كتابة النص تدريجياً (تأثير الكتابة)
            async function typeText(text) {
                ensureBot();
                for (let i = 0; i < text.length; i += 3) {
                    if (executionEpoch !== requestEpoch) return;
                    botText += text.slice(i, i + 3);
                    botContent.textContent = botText;
                    scrollBottom();
                    await new Promise(resolve => setTimeout(resolve, 15));
                }
            }

            async function handleEvent(event) {
                if (event.type === 'status') {
                    setStatus(event.text, 'loading');
                } else if (event.type === 'plan') {
                    planning = Array.isArray(event.steps) ? event.steps : [];
                    renderPlan(planning);
                } else if (event.type === 'step') {
                    setStatus('جاري تنفيذ الخطوة ' + event.index + ': ' + event.name, 'loading');
                } else if (event.type === 'text') {
                    await typeText(event.text || '');
                } else if (event.type === 'error') {
                    hadError = true;
                    await typeText((event.text || 'حدث خطأ.') + '\n');
                }
            }

            // قراءة البث وتقسيمه إلى أحداث
            let finished = false;
            while (!finished) {
                const { value, done } = await reader.read();
                if (done) break;
                buffer += decoder.decode(value, { stream: true });
                let pos;
                while ((pos = buffer.indexOf('\n\n')) !== -1) {
                    const raw = buffer.slice(0, pos);
                    buffer = buffer.slice(pos + 2);
                    if (!raw.startsWith('data: ')) continue;
                    let event;
                    try { event = JSON.parse(raw.slice(6)); } catch (e) { continue; }
                    if (event.type === 'done') { finished = true; break; }
                    await handleEvent(event);
                    if (executionEpoch !== requestEpoch) return;
                }
            }
            reader.cancel().catch(() => {});
            if (executionEpoch !== requestEpoch) return;

            typing.remove();
            botText = botText.trim() || 'لم تصل نتيجة من المساعد.';
            ensureBot();
            botContent.textContent = botText;
            if (hadError) botContent.parentElement.classList.add('sa-error');
            const finalText = hadError ? 'تعذر معالجة الطلب' : 'تم استلام النتيجة';
            const finalState = hadError ? 'error' : 'done';
            setStatus(finalText, finalState);
            conversation.messages.push({ role: 'bot', text: botText, error: hadError });
            conversation.planning = planning.map(step => ({ step_name: String(step?.step_name || '') }));
            conversation.status = { text: finalText, state: finalState };
            conversation.pending = false;
            updateConversation(conversation);

        } catch (error) {

            if (executionEpoch !== requestEpoch) return;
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

            conversation.messages.push({
                role: 'bot',
                text: error.message || 'حدث خطأ أثناء الاتصال بالمساعد الذكي.',
                error: true
            });
            conversation.planning = [];
            conversation.status = { text: 'تعذر معالجة الطلب', state: 'error' };
            conversation.pending = false;
            updateConversation(conversation);


        } finally {

            if (executionEpoch === requestEpoch) {
                setLoading(false);
                requestInput.focus();
                scrollBottom();
            }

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

        // لا نحذف المحادثة السابقة؛ نجعل الصفحة جاهزة لمحادثة جديدة.
        historyState.activeId = null;
        persistHistory();
        restoreConversation();
        closeMenu();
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
        // منع استجابة طلب قديم من الكتابة فوق سجل تم فتحه لاحقاً.
        if (isLoading) requestEpoch++;

        if (event.persisted) return;


        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

        }


        messageImageUrls.forEach(url => {

            URL.revokeObjectURL(url);

        });

    });


    // استعادة السجل عند الرجوع إلى صفحة محفوظة في ذاكرة المتصفح.
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            historyState = loadHistory();
            setLoading(false);
            restoreConversation();
        }
    });

    // ==========================================
    // التهيئة الأولية
    // ==========================================

    restoreConversation();

    resizeTextarea();

    updateSendButton();

    updateScrollState();


})();

</script>

@endsection

