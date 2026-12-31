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
    let layoutFrame = 0;


    // ==========================================
    // ضبط ارتفاع المحادثة ولوحة المفاتيح
    // ==========================================

    function isNearBottom() {

        return messages.scrollHeight -
            messages.scrollTop -
            messages.clientHeight <= 40;

    }


    function syncLayoutHeight() {

        const isMobile = mobile.matches;

        document.documentElement.classList.toggle(
            'sa-mobile-chat-page', isMobile
        );

        document.body.classList.toggle(
            'sa-mobile-chat-page', isMobile
        );

        const viewport = window.visualViewport;

        const viewportHeight =
            viewport?.height || window.innerHeight;

        if (isMobile) {

            const followBottom =
                isNearBottom() ||
                document.activeElement === requestInput;

            const top = viewport?.offsetTop || 0;

            const available = Math.max(0, viewportHeight);

            container.style.setProperty(
                '--sa-visible-top', top + 'px'
            );

            container.style.setProperty(
                '--sa-visible-height', available + 'px'
            );

            container.classList.toggle(
                'sa-compact-viewport', available < 250
            );

            if (followBottom) {

                scrollBottom();

            } else {

                requestAnimationFrame(updateScrollState);

            }

            return;
        }

        // المحافظة على تصميم الكمبيوتر

        container.style.removeProperty('--sa-visible-top');
        container.style.removeProperty('--sa-visible-height');

        container.classList.remove('sa-compact-viewport');

        const footer = document.querySelector('footer.footer');

        const rect = container.getBoundingClientRect();

        const padding =
            parseFloat(getComputedStyle(container).paddingBottom) || 0;

        const available =
            viewportHeight -
            (rect.top + window.scrollY) -
            (footer?.offsetHeight || 0) -
            padding * 2;

        layout.style.setProperty(
            '--sa-height',
            Math.max(340, available) + 'px'
        );

        if (!menu.hidden) positionMenu();

    }


    function scheduleLayoutHeight() {

        if (layoutFrame) return;

        layoutFrame = requestAnimationFrame(() => {

            layoutFrame = 0;

            syncLayoutHeight();

        });

    }


    // ==========================================
    // الرجوع إلى الصفحة السابقة على الجوال
    // ==========================================

    const exitLink = document.getElementById('saExit');


    function validReturnUrl(raw) {

        if (!raw) return null;

        try {

            const url = new URL(raw, window.location.href);

            const currentPath =
                window.location.pathname.replace(/\/+$/, '');

            const targetPath =
                url.pathname.replace(/\/+$/, '');

            if (

                url.origin !== window.location.origin ||

                targetPath === currentPath ||

                targetPath.startsWith(currentPath + '/') ||

                /(?:^|\/)(?:login|logout)(?:\/|$)/i.test(targetPath)

            ) return null;

            return url.href;

        } catch {

            return null;

        }

    }


    const entryState = window.history.state;

    const savedReturn = validReturnUrl(
        entryState?.niceAssistantReturnUrl
    );

    const referrer = validReturnUrl(document.referrer);

    const returnUrl = savedReturn || referrer;

    const returnViaHistory = savedReturn

        ? Boolean(entryState.niceAssistantReturnViaHistory)

        : Boolean(referrer && window.history.length > 1);


    function rememberChatReturn() {

        if (!mobile.matches || !exitLink) return;

        if (!returnUrl) return;

        exitLink.href = returnUrl;

        try {

            window.history.replaceState({

                ...window.history.state,

                niceAssistantReturnUrl: returnUrl,

                niceAssistantReturnViaHistory: returnViaHistory

            }, '', window.location.href);

        } catch {

            // يبقى رابط الرجوع صالحاً

        }

    }

    rememberChatReturn();


    exitLink?.addEventListener('click', event => {

        if (

            !mobile.matches ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey

        ) return;

        event.preventDefault();

        let canGoBack = window.history.length > 1;

        if (
            window.navigation?.entries &&
            window.navigation.currentEntry
        ) {

            const previous = window.navigation.entries()
                [window.navigation.currentEntry.index - 1];

            canGoBack = Boolean(
                previous &&
                validReturnUrl(previous.url) === returnUrl
            );

        }

        if (

            returnViaHistory &&
            canGoBack &&
            !window.history.state?.niceStoreImageViewer

        ) {

            window.history.back();

        } else {

            window.location.replace(exitLink.href);

        }

    });


    // ==========================================
    // التحكم بالقائمة الجانبية Drawer
    // ==========================================

    const chatPanel = layout.querySelector('.sa-chat');


    function syncMobileDrawer() {

        const open = mobile.matches && !menu.hidden;

        if (chatPanel) chatPanel.inert = open;

        if (open) {

            menu.setAttribute('role', 'dialog');
            menu.setAttribute('aria-modal', 'true');

        } else {

            menu.removeAttribute('role');
            menu.removeAttribute('aria-modal');

        }

    }


    function positionMenu() {

        const bounds = layout.getBoundingClientRect();

        const trigger = menuButton.getBoundingClientRect();

        const width = menu.offsetWidth;

        menu.style.left = Math.max(

            12,

            Math.min(
                trigger.left - bounds.left,
                bounds.width - width - 12
            )

        ) + 'px';

        menu.style.top =
            (trigger.bottom - bounds.top + 10) + 'px';

    }


    function closeMenu(restoreFocus = false) {

        menu.hidden = true;

        syncMobileDrawer();

        menuButton.setAttribute('aria-expanded', 'false');

        overlay.hidden =
            !layout.classList.contains('sa-mobile-plan');

        if (restoreFocus) menuButton.focus();

    }


    function closeMobilePlan(restoreFocus = false) {

        layout.classList.remove('sa-mobile-plan');

        overlay.hidden = menu.hidden;

        if (restoreFocus) menuButton.focus();

    }


    function syncPlan() {

        layout.classList.toggle(

            'sa-plan-closed',

            !desktopPlanOpen && !mobile.matches

        );

        const open = mobile.matches

            ? layout.classList.contains('sa-mobile-plan')

            : desktopPlanOpen;

        menuPlan.setAttribute('aria-expanded', String(open));

        sidebar.setAttribute('aria-hidden', String(!open));

    }


    menuButton.addEventListener('click', () => {

        if (!menu.hidden) {

            closeMenu(true);

            return;

        }

        closeMobilePlan();

        syncPlan();

        menu.hidden = false;

        overlay.hidden = false;

        menuButton.setAttribute('aria-expanded', 'true');

        if (!mobile.matches) {

            positionMenu();

        } else {

            requestInput.blur();

            menu.style.removeProperty('left');

            menu.style.removeProperty('top');

            document.getElementById('saHistory').open = true;

        }

        syncMobileDrawer();

        document.getElementById('saMenuClose').focus();

    });


    document.getElementById('saMenuClose')
        .addEventListener('click', () => closeMenu(true));


    menuPlan.addEventListener('click', () => {

        closeMenu();

        if (mobile.matches) {

            layout.classList.add('sa-mobile-plan');

            overlay.hidden = false;

        } else {

            desktopPlanOpen = true;

        }

        syncPlan();

        document.getElementById('saPlanClose').focus();

    });


    document.getElementById('saPlanClose')
        .addEventListener('click', () => {

            if (mobile.matches) {

                closeMobilePlan(true);

            } else {

                desktopPlanOpen = false;

                menuButton.focus();

            }

            syncPlan();

        });


    overlay.addEventListener('click', () => {

        closeMenu(true);

        closeMobilePlan();

        syncPlan();

    });


    document.addEventListener('keydown', event => {

        if (event.key !== 'Escape') return;

        if (!menu.hidden) {

            closeMenu(true);

        } else if (

            layout.classList.contains('sa-mobile-plan')

        ) {

            closeMobilePlan(true);

            syncPlan();

        }

    });


    // ==========================================
    // تصفية الطلبات المقترحة
    // ==========================================

    menu.addEventListener('click', event => {

        const filter = event.target.closest('.sa-filter');

        if (!filter) return;

        menu.querySelectorAll('.sa-filter')
            .forEach(button => {

                button.setAttribute(

                    'aria-pressed',

                    String(button === filter)

                );

            });

        menu.querySelectorAll('.sa-prompt')
            .forEach(button => {

                button.hidden =

                    filter.dataset.filter !== 'all' &&

                    button.dataset.category !== filter.dataset.filter;

            });

    });


    // ==========================================
    // مراقبة حجم الشاشة ولوحة المفاتيح
    // ==========================================

    function onViewportChange() {

        rememberChatReturn();

        closeMenu();

        closeMobilePlan();

        syncPlan();

        syncLayoutHeight();

    }


    mobile.addEventListener('change', onViewportChange);

    window.addEventListener('resize', scheduleLayoutHeight);

    window.addEventListener('pageshow', scheduleLayoutHeight);


    window.visualViewport?.addEventListener(
        'resize',
        scheduleLayoutHeight
    );


    window.visualViewport?.addEventListener('scroll', () => {

        if (mobile.matches) scheduleLayoutHeight();

    });


    requestInput.addEventListener('focus', () => {

        if (!mobile.matches) return;

        scrollBottom();

        scheduleLayoutHeight();

    });


    requestInput.addEventListener('blur', () => {

        if (mobile.matches) scheduleLayoutHeight();

    });


    if ('ResizeObserver' in window) {

        const pageObserver =
            new ResizeObserver(scheduleLayoutHeight);

        const footer = document.querySelector('footer.footer');

        const header = document.getElementById('header');

        if (footer) pageObserver.observe(footer);

        if (header) pageObserver.observe(header);

    }


    syncPlan();

    syncLayoutHeight();

    scheduleLayoutHeight();


    const welcomeTemplate = messages.innerHTML;

    const emptyPlanTemplate = planContainer.innerHTML;

    let selectedImage = null;

    let previewUrl = null;

    let isLoading = false;

    let requestEpoch = 0;

    const messageImageUrls = new Set();


    // ==========================================
    // سجل المحادثات داخل SessionStorage
    // ==========================================

    const historyList = document.getElementById('saHistoryList');

    const historyCount = document.getElementById('saHistoryCount');

    const storageWarning = document.getElementById('saStorageWarning');

    const storagePrefix = 'nice.smart-assistant.history.';

    const storageKey =
        storagePrefix + container.dataset.historyScope;


    function emptyHistory() {

        return {

            version: 1,

            activeId: null,

            conversations: []

        };

    }


    function showStorageWarning(text = '') {

        storageWarning.textContent = text;

        storageWarning.hidden = !text;

    }


    function loadHistory() {

        try {

            for (let i = sessionStorage.length - 1; i >= 0; i--) {

                const key = sessionStorage.key(i);

                if (

                    key &&
                    key.startsWith(storagePrefix) &&
                    key !== storageKey

                ) {

                    sessionStorage.removeItem(key);

                }

            }

            const raw = sessionStorage.getItem(storageKey);

            if (!raw) return emptyHistory();

            const data = JSON.parse(raw);

            if (

                !data ||
                data.version !== 1 ||
                !Array.isArray(data.conversations)

            ) {

                throw new Error('Invalid conversation history');

            }

            data.conversations = data.conversations.filter(

                item =>

                    item &&

                    typeof item.id === 'string' &&

                    Array.isArray(item.messages)

            );

            if (

                !data.conversations.some(
                    item => item.id === data.activeId
                )

            ) {

                data.activeId = null;

            }

            return data;

        } catch (error) {

            showStorageWarning(
                'تعذر قراءة سجل المحادثات من المتصفح.'
            );

            return emptyHistory();

        }

    }


    let historyState = loadHistory();


    function persistHistory() {

        try {

            sessionStorage.setItem(

                storageKey,

                JSON.stringify(historyState)

            );

            showStorageWarning();

            return true;

        } catch (error) {

            showStorageWarning(
                'تعذر حفظ السجل. قد تكون مساحة التخزين ممتلئة أو غير متاحة. احذف محادثات قديمة عند الحاجة.'
            );

            return false;

        }

    }


    function activeConversation() {

        return historyState.conversations.find(

            item => item.id === historyState.activeId

        ) || null;

    }


    // ==========================================
    // إنشاء محادثة جديدة
    // ==========================================

    function createConversation(firstMessage) {

        const now = new Date().toISOString();

        const title = Array.from(

            firstMessage.replace(/\s+/g, ' ').trim()

        ).slice(0, 55).join('');

        const id =

            typeof crypto !== 'undefined' &&

            typeof crypto.randomUUID === 'function'

                ? crypto.randomUUID()

                : Date.now().toString(36) +
                    '-' +
                    Math.random().toString(36).slice(2);

        const conversation = {

            id,

            title: title || 'محادثة جديدة',

            createdAt: now,

            updatedAt: now,

            messages: [],

            planning: null,

            status: {

                text: 'بانتظار إرسال طلب',

                state: ''

            },

            pending: false

        };

        historyState.conversations.unshift(conversation);

        historyState.activeId = conversation.id;

        return conversation;

    }


    function updateConversation(conversation) {

        conversation.updatedAt =
            new Date().toISOString();

        persistHistory();

        renderHistory();

    }


    function formatHistoryDate(value) {

        const date = new Date(value);

        return Number.isNaN(date.getTime())

            ? ''

            : date.toLocaleString('ar', {

                month: 'short',

                day: 'numeric',

                hour: '2-digit',

                minute: '2-digit'

            });

    }


    function historyAction(
        icon,
        label,
        action,
        extraClass = ''
    ) {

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


    // ==========================================
    // نوافذ تعديل وحذف المحادثات
    // ==========================================

    async function historyDialog(options, danger = false) {

        if (

            !window.Swal ||

            typeof window.Swal.fire !== 'function'

        ) {

            showStorageWarning(
                'تعذر تحميل نافذة الخيارات. حدّث الصفحة ثم حاول مرة أخرى.'
            );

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

                confirmButton: danger

                    ? 'sa-swal-confirm sa-swal-danger'

                    : 'sa-swal-confirm',

                cancelButton: 'sa-swal-cancel',

                validationMessage: 'sa-swal-validation'

            },

            ...options

        });

    }


    // ==========================================
    // عرض المحادثات السابقة
    // ==========================================

    function renderHistory() {

        historyList.replaceChildren();

        const chats = [...historyState.conversations]
            .sort((a, b) =>

                String(b.updatedAt || '')
                    .localeCompare(String(a.updatedAt || ''))

            );

        historyCount.textContent = chats.length

            ? '(' + chats.length + ')'

            : '';

        if (!chats.length) {

            const empty = document.createElement('div');

            empty.className = 'sa-history-empty';

            empty.textContent = 'لا توجد محادثات سابقة.';

            historyList.appendChild(empty);

            return;

        }

        for (const chat of chats) {

            const row = document.createElement('div');

            row.className = 'sa-history-row' +

                (chat.id === historyState.activeId ? ' active' : '');

            const open = document.createElement('button');

            open.type = 'button';

            open.className = 'sa-history-open';

            open.disabled = isLoading;

            open.setAttribute(

                'aria-current',

                chat.id === historyState.activeId

                    ? 'true'

                    : 'false'

            );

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


            // فتح المحادثة

            open.addEventListener('click', () => {

                if (isLoading) return;

                historyState.activeId = chat.id;

                persistHistory();

                restoreConversation();

                closeMenu();

                requestInput.focus();

            });


            // إعادة تسمية المحادثة

            const rename = historyAction(

                'bi-pencil',

                'إعادة تسمية المحادثة',

                async () => {

                    if (isLoading) return;

                    const result = await historyDialog({

                        title: 'تعديل اسم المحادثة',

                        input: 'text',

                        inputValue: chat.title || '',

                        inputPlaceholder: 'اكتب اسم المحادثة',

                        inputAttributes: {

                            maxlength: '100',

                            dir: 'rtl',

                            'aria-label': 'اسم المحادثة'

                        },

                        inputValidator: value =>

                            !value.trim()

                                ? 'يرجى كتابة اسم المحادثة.'

                                : undefined,

                        confirmButtonText: 'حفظ'

                    });

                    if (

                        !result.isConfirmed ||

                        isLoading ||

                        !historyState.conversations.includes(chat)

                    ) return;

                    const name =
                        String(result.value || '').trim();

                    if (!name) return;

                    chat.title =
                        Array.from(name).slice(0, 100).join('');

                    updateConversation(chat);

                }

            );


            // حذف المحادثة

            const remove = historyAction(

                'bi-trash',

                'حذف المحادثة',

                async () => {

                    if (isLoading) return;

                    const result = await historyDialog({

                        title: 'حذف المحادثة؟',

                        text: 'سيتم حذف هذه المحادثة من سجل المتصفح فقط، دون حذف أي بيانات من المتجر.',

                        icon: 'warning',

                        iconColor: '#cb3945',

                        confirmButtonText: 'حذف',

                        focusCancel: true

                    }, true);

                    if (

                        !result.isConfirmed ||

                        isLoading ||

                        !historyState.conversations.includes(chat)

                    ) return;

                    historyState.conversations =
                        historyState.conversations.filter(

                            item => item.id !== chat.id

                        );

                    if (historyState.activeId === chat.id) {

                        historyState.activeId = null;

                        restoreConversation();

                    }

                    persistHistory();

                    renderHistory();

                },

                'delete'

            );

            row.append(open, rename, remove);

            historyList.appendChild(row);

        }

    }


    // ==========================================
    // تحرير روابط الصور
    // ==========================================

    function releaseMessageImages() {

        messageImageUrls.forEach(

            url => URL.revokeObjectURL(url)

        );

        messageImageUrls.clear();

    }


    // ==========================================
    // استعادة المحادثات
    // ==========================================

    function restoreConversation() {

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

                if (

                    !item ||

                    !['user', 'bot'].includes(item.role) ||

                    typeof item.text !== 'string'

                ) continue;

                const thumbnail =

                    typeof item.thumbnail === 'string' &&

                    /^data:image\/jpeg;base64,[A-Za-z0-9+/=]+$/
                        .test(item.thumbnail)

                        ? item.thumbnail

                        : null;

                const message = addMessage(

                    item.role,

                    item.text,

                    thumbnail,

                    !!item.error

                );

                if (item.hadImage && !thumbnail) {

                    const unavailable =
                        document.createElement('div');

                    unavailable.className =
                        'sa-image-unavailable';

                    unavailable.textContent =
                        'لم يتم حفظ معاينة الصورة.';

                    message.querySelector('.sa-bubble')
                        .prepend(unavailable);

                }

            }

            if (chat.pending) {

                chat.pending = false;

                chat.status = {

                    text: 'النتيجة غير مؤكدة',

                    state: 'error'

                };

                const warning = {

                    role: 'bot',

                    text: 'غادرت الصفحة قبل استلام النتيجة. قد تكون العملية نُفذت؛ تحقق منها في المتجر قبل إعادة إرسال الطلب.',

                    error: true

                };

                chat.messages.push(warning);

                addMessage('bot', warning.text, null, true);

                persistHistory();

            }

            if (Array.isArray(chat.planning)) {

                renderPlan(chat.planning);

            }

            if (

                chat.status &&

                typeof chat.status.text === 'string'

            ) {

                const state =

                    ['loading', 'done', 'error']
                        .includes(chat.status.state)

                        ? chat.status.state

                        : '';

                setStatus(chat.status.text, state);

            }

        }

        renderHistory();

        scrollBottom();

    }


    // ==========================================
    // حفظ نسخة مصغرة من الصورة في السجل
    // ==========================================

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


            const timer = setTimeout(

                () => finish(null),

                2000

            );


            img.onload = () => {

                if (finished) return;

                try {

                    const ratio = Math.min(

                        1,

                        360 / Math.max(
                            img.naturalWidth,
                            img.naturalHeight
                        )

                    );

                    const canvas =
                        document.createElement('canvas');

                    canvas.width = Math.max(
                        1,
                        Math.round(img.naturalWidth * ratio)
                    );

                    canvas.height = Math.max(
                        1,
                        Math.round(img.naturalHeight * ratio)
                    );

                    const ctx = canvas.getContext('2d');

                    if (!ctx) return finish(null);

                    ctx.fillStyle = '#ffffff';

                    ctx.fillRect(
                        0, 0, canvas.width, canvas.height
                    );

                    ctx.drawImage(
                        img, 0, 0, canvas.width, canvas.height
                    );

                    const data =
                        canvas.toDataURL('image/jpeg', 0.65);

                    finish(

                        data.startsWith('data:image/jpeg;base64,')

                            ? data

                            : null

                    );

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
    // تغيير ارتفاع حقل الكتابة
    // ==========================================

    function resizeTextarea() {

        const followBottom =
            mobile.matches && isNearBottom();

        requestInput.style.height = 'auto';

        const height = Math.min(

            Math.max(requestInput.scrollHeight, 40),

            150

        );

        requestInput.style.height = height + 'px';

        if (followBottom) {

            scrollBottom();

        } else {

            requestAnimationFrame(updateScrollState);

        }

    }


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


    function setLoading(value) {

        isLoading = value;

        clearButton.disabled = value;

        attachButton.disabled = value;

        removeImageButton.disabled = value;

        requestInput.readOnly = value;

        menu.querySelectorAll('.sa-prompt')
            .forEach(button => {

                button.disabled = value;

            });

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
    // عارض الصور الكامل وزر الرجوع
    // ==========================================

    const imageViewerHistoryKey = 'niceStoreImageViewer';

    let imageViewer = null;

    let imageViewerEntry = null;

    let imageViewerBackPending = false;

    let imageViewerReturnFocus = null;

    let lastImageViewer = null;


    function getImageViewer() {

        if (imageViewer) return imageViewer;

        const dialog = document.createElement('dialog');

        dialog.className = 'sa-image-viewer';

        dialog.setAttribute(
            'aria-label',
            'عارض الصورة'
        );

        dialog.innerHTML = `
            <button type="button"
                    class="sa-image-viewer-close"
                    aria-label="رجوع إلى المحادثة">

                <i class="bi bi-x-lg sa-image-viewer-x-icon"
                   aria-hidden="true"></i>

                <i class="bi bi-arrow-right sa-image-viewer-back-icon"
                   aria-hidden="true"></i>

            </button>

            <div class="sa-image-viewer-stage">

                <img class="sa-image-viewer-photo"
                     alt="الصورة المرفقة كاملة">

            </div>
        `;

        document.body.appendChild(dialog);

        const photo = dialog.querySelector(
            '.sa-image-viewer-photo'
        );

        const close = dialog.querySelector(
            '.sa-image-viewer-close'
        );

        const stage = dialog.querySelector(
            '.sa-image-viewer-stage'
        );


        close.addEventListener(
            'click',
            closeImageViewer
        );


        dialog.addEventListener('cancel', event => {

            event.preventDefault();

            closeImageViewer();

        });


        // إغلاق الصورة بالنقر على الخلفية في الكمبيوتر

        dialog.addEventListener('click', event => {

            if (mobile.matches) return;

            if (

                event.target === dialog ||

                event.target === stage

            ) {

                closeImageViewer();

            } else if (

                event.target === photo &&

                photo.naturalWidth &&

                photo.naturalHeight

            ) {

                const rect = photo.getBoundingClientRect();

                const scale = Math.min(

                    rect.width / photo.naturalWidth,

                    rect.height / photo.naturalHeight

                );

                const left = rect.left +

                    (rect.width - photo.naturalWidth * scale) / 2;

                const top = rect.top +

                    (rect.height - photo.naturalHeight * scale) / 2;

                if (

                    event.clientX < left ||

                    event.clientX > left + photo.naturalWidth * scale ||

                    event.clientY < top ||

                    event.clientY > top + photo.naturalHeight * scale

                ) {

                    closeImageViewer();

                }

            }

        });


        imageViewer = {

            dialog,

            photo,

            close

        };

        return imageViewer;

    }


    function showImageViewer(record) {

        const viewer = getImageViewer();

        if (viewer.dialog.open) return;

        // إخفاء لوحة المفاتيح عند عرض الصورة

        if (document.activeElement === requestInput) {

            requestInput.blur();

        }

        imageViewerReturnFocus = record.trigger;

        viewer.photo.src = record.url;

        viewer.dialog.showModal();

        viewer.close.focus({

            preventScroll: true

        });

    }


    function openImageViewer(url, trigger) {

        if (

            imageViewerBackPending ||

            imageViewer?.dialog.open

        ) return;

        const record = {

            token:

                Date.now().toString(36) +

                Math.random().toString(36).slice(2),

            url,

            trigger

        };

        showImageViewer(record);

        lastImageViewer = record;

        try {

            // زر الرجوع في الهاتف يغلق الصورة

            const state = Object.assign(

                {},

                window.history.state || {}

            );

            state[imageViewerHistoryKey] = record.token;

            window.history.pushState(

                state,

                '',

                window.location.href

            );

            imageViewerEntry = record.token;

        } catch (error) {

            imageViewerEntry = null;

        }

    }


    function hideImageViewer(restoreFocus = true) {

        if (!imageViewer?.dialog.open) return;

        const trigger = imageViewerReturnFocus;

        imageViewer.dialog.close();

        imageViewer.photo.removeAttribute('src');

        imageViewerEntry = null;

        imageViewerReturnFocus = null;

        if (restoreFocus && trigger?.isConnected) {

            trigger.focus({

                preventScroll: true

            });

        }

    }


    function closeImageViewer() {

        if (!imageViewer?.dialog.open) return;

        const ownsEntry =

            imageViewerEntry !== null &&

            window.history.state?.[imageViewerHistoryKey] ===
                imageViewerEntry;

        hideImageViewer();

        if (ownsEntry) {

            imageViewerBackPending = true;

            window.history.back();

        }

    }


    window.addEventListener('popstate', event => {

        imageViewerBackPending = false;

        const token =
            event.state?.[imageViewerHistoryKey];

        if (imageViewer?.dialog.open) {

            if (token !== imageViewerEntry) {

                hideImageViewer();

            }

        } else if (

            token &&

            token === lastImageViewer?.token &&

            lastImageViewer.trigger?.isConnected

        ) {

            showImageViewer(lastImageViewer);

            imageViewerEntry = token;

        }

    });


    window.addEventListener('pagehide', () => {

        hideImageViewer(false);

        imageViewerBackPending = false;

        lastImageViewer = null;

    });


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


        // ==========================================
        // عرض الصورة داخل الرسالة
        // ==========================================

        if (image) {

            bubble.classList.add('has-image');

            const imageButton =
                document.createElement('button');

            imageButton.type = 'button';

            imageButton.className = 'sa-image-open';

            imageButton.title = 'عرض الصورة كاملة';

            imageButton.setAttribute(
                'aria-label',
                'عرض الصورة كاملة'
            );

            const img = document.createElement('img');

            const imageUrl = typeof image === 'string'

                ? image

                : URL.createObjectURL(image);

            if (typeof image !== 'string') {

                messageImageUrls.add(imageUrl);

            }

            img.alt = 'الصورة المرفقة';

            img.className = 'sa-message-image';


            img.addEventListener('load', function () {

                // تحديد حجم مناسب للصور الطويلة

                if (img.naturalWidth && img.naturalHeight) {

                    const previewRatio = Math.max(

                        2 / 3,

                        img.naturalWidth / img.naturalHeight

                    );

                    bubble.style.setProperty(

                        '--sa-image-preview-ratio',

                        String(previewRatio)

                    );

                }

                const distance =

                    messages.scrollHeight -

                    messages.scrollTop -

                    messages.clientHeight;

                if (

                    distance <= Math.max(
                        40,
                        img.offsetHeight + 40
                    )

                ) {

                    scrollBottom();

                }

            }, { once: true });


            // فتح عارض الصور عند الضغط على الصورة

            imageButton.addEventListener('click', () => {

                openImageViewer(

                    imageUrl,

                    imageButton

                );

            });

            img.src = imageUrl;

            imageButton.appendChild(img);

            bubble.appendChild(imageButton);

        }


        // عرض النص أسفل الصورة

        const content = document.createElement('div');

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

        message.classList.add('is-typing');

        bubble.classList.add('sa-typing-bubble');

        bubble.setAttribute(

            'aria-label',

            'المساعد يكتب الرد'

        );

        bubble.innerHTML =
            '<div class="sa-typing" aria-hidden="true"><span></span><span></span><span></span></div>';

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

        const button =
            event.target.closest('.sa-suggestion');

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

        const executionEpoch = ++requestEpoch;

        const conversation =

            activeConversation() ||

            createConversation(request);


        // إرسال آخر رسائل المحادثة للمساعد

        const history = conversation.messages

            .filter(m =>

                m &&

                typeof m.text === 'string' &&

                m.text.trim() &&

                !m.error

            )

            .slice(-8)

            .map(m => ({

                role: m.role === 'user'

                    ? 'user'

                    : 'assistant',

                text: m.text.slice(0, 1500)

            }));

        formData.append(

            'history',

            JSON.stringify(history)

        );


        const userMessage = {

            role: 'user',

            text: request,

            thumbnail: null,

            hadImage: !!image

        };

        conversation.messages.push(userMessage);

        conversation.pending = true;

        conversation.planning = null;

        conversation.status = {

            text: 'جاري معالجة الطلب...',

            state: 'loading'

        };

        updateConversation(conversation);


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

            // حفظ معاينة الصورة في سجل المحادثات

            if (image) {

                try {

                    const thumbnail = await makeThumbnail(image);

                    if (executionEpoch !== requestEpoch) return;

                    userMessage.thumbnail = thumbnail;

                    persistHistory();

                } catch (error) {

                    // عدم إيقاف رفع الصورة عند تعذر حفظ المعاينة

                }

            }

            if (executionEpoch !== requestEpoch) return;


            // إرسال الطلب إلى الكنترولر

            const response = await fetch(

                container.dataset.streamUrl,

                {

                    method: 'POST',

                    headers: {

                        'Accept': 'text/event-stream',

                        'X-CSRF-TOKEN':
                            form.querySelector('input[name="_token"]').value

                    },

                    body: formData

                }

            );

            if (executionEpoch !== requestEpoch) return;

            if (!response.ok || !response.body) {

                const data =
                    await response.json().catch(() => null);

                throw new Error(

                    data?.message ||

                    'تعذر معالجة الطلب.'

                );

            }


            // ==========================================
            // استقبال الرد تدريجياً Streaming
            // ==========================================

            const reader = response.body.getReader();

            const decoder = new TextDecoder();

            let buffer = '';

            let botText = '';

            let botContent = null;

            let planning = [];

            let hadError = false;


            function ensureBot() {

                if (!botContent) {

                    typing.remove();

                    botContent = addMessage('bot', '')
                        .querySelector('.sa-message-text');

                }

            }


            // كتابة الرد تدريجياً

            async function typeText(text) {

                ensureBot();

                for (let i = 0; i < text.length; i += 3) {

                    if (executionEpoch !== requestEpoch) return;

                    botText += text.slice(i, i + 3);

                    botContent.textContent = botText;

                    scrollBottom();

                    await new Promise(

                        resolve => setTimeout(resolve, 15)

                    );

                }

            }


            // معالجة الأحداث القادمة من الخادم

            async function handleEvent(event) {

                if (event.type === 'status') {

                    setStatus(event.text, 'loading');

                } else if (event.type === 'plan') {

                    planning = Array.isArray(event.steps)

                        ? event.steps

                        : [];

                    renderPlan(planning);

                } else if (event.type === 'step') {

                    setStatus(

                        'جاري تنفيذ الخطوة ' +

                        event.index +

                        ': ' +

                        event.name,

                        'loading'

                    );

                } else if (event.type === 'text') {

                    await typeText(event.text || '');

                } else if (event.type === 'error') {

                    hadError = true;

                    await typeText(

                        (event.text || 'حدث خطأ.') + '\n'

                    );

                }

            }


            // قراءة البث وتقسيمه إلى أحداث

            let finished = false;

            while (!finished) {

                const { value, done } = await reader.read();

                if (done) break;

                buffer += decoder.decode(

                    value,

                    { stream: true }

                );

                let pos;

                while ((pos = buffer.indexOf('\n\n')) !== -1) {

                    const raw = buffer.slice(0, pos);

                    buffer = buffer.slice(pos + 2);

                    if (!raw.startsWith('data: ')) continue;

                    let event;

                    try {

                        event = JSON.parse(raw.slice(6));

                    } catch (e) {

                        continue;

                    }

                    if (event.type === 'done') {

                        finished = true;

                        break;

                    }

                    await handleEvent(event);

                    if (executionEpoch !== requestEpoch) return;

                }

            }

            reader.cancel().catch(() => {});

            if (executionEpoch !== requestEpoch) return;

            typing.remove();

            botText = botText.trim() ||

                'لم تصل نتيجة من المساعد.';

            ensureBot();

            botContent.textContent = botText;

            if (hadError) {

                botContent.parentElement.classList.add('sa-error');

            }

            const finalText = hadError

                ? 'تعذر معالجة الطلب'

                : 'تم استلام النتيجة';

            const finalState = hadError

                ? 'error'

                : 'done';

            setStatus(finalText, finalState);


            // حفظ رد المساعد

            conversation.messages.push({

                role: 'bot',

                text: botText,

                error: hadError

            });

            conversation.planning = planning.map(step => ({

                step_name: String(step?.step_name || '')

            }));

            conversation.status = {

                text: finalText,

                state: finalState

            };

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

            setStatus(

                'تعذر معالجة الطلب',

                'error'

            );

            conversation.messages.push({

                role: 'bot',

                text: error.message ||

                    'حدث خطأ أثناء الاتصال بالمساعد الذكي.',

                error: true

            });

            conversation.planning = [];

            conversation.status = {

                text: 'تعذر معالجة الطلب',

                state: 'error'

            };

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

        const resizeObserver =
            new ResizeObserver(function () {

                updateScrollState();

            });

        resizeObserver.observe(messages);

    }


    // ==========================================
    // تحرير روابط الصور عند مغادرة الصفحة
    // ==========================================

    window.addEventListener('pagehide', function (event) {

        if (isLoading) requestEpoch++;

        if (event.persisted) return;

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

        }

        messageImageUrls.forEach(url => {

            URL.revokeObjectURL(url);

        });

    });


    // ==========================================
    // استعادة السجل عند العودة إلى الصفحة
    // ==========================================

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