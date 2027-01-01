{{--
    قائمة الفلاتر الموحدة: أيقونة بجانب البحث تفتح لوحة الفلاتر.

    الاستخدام بعد مربع البحث مباشرة:
    @include('Layouts.partials.filters', ['title' => '...', 'filters' => [...], 'sorts' => [...]])

    أنواع الفلاتر:
    select  : قائمة منسدلة (اختيار واحد)     options = [القيمة => النص]
    checks  : مربعات مع العدد (أكثر من واحد)  options = [القيمة => ['label' => ..., 'parent' => ...]]
              'dropdown' => 'كل الفئات' : تظهر كقائمة منسدلة، والنص هو عنوانها قبل الاختيار
              'pills' => true : تظهر كأزرار صغيرة بدون عدد
              color داخل الخيار : دائرة اللون بجانب الاسم
    range   : من - إلى (رقم)
    segment : أزرار متجاورة (اختيار واحد)     options = [القيمة => النص]
    period  : اليوم / 7 أيام / 30 يوم          قيمة العنصر = التاريخ timestamp

    كل عنصر في القائمة يحمل بياناته في: data-row="{{ json_encode([...]) }}"
--}}
<div class="flt" id="flt">
    <button type="button" class="flt-btn" id="fltBtn" aria-expanded="false" aria-controls="fltPanel" title="الفلاتر">
        <i class="bi bi-funnel"></i>
        <span class="flt-btn-text">الفلاتر</span>
        <span class="flt-badge" id="fltBadge" hidden></span>
    </button>

    <div class="flt-panel" id="fltPanel" role="dialog" aria-label="{{ $title }}">
        <div class="flt-head">
            <span><i class="bi bi-sliders"></i> {{ $title }}</span>
            <button type="button" data-flt-close aria-label="إغلاق"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="flt-body">
            @foreach ($filters as $key => $filter)
                <div class="flt-group" data-key="{{ $key }}" data-type="{{ $filter['type'] }}"
                    data-label="{{ $filter['label'] }}" data-parent="{{ $filter['parent'] ?? '' }}">
                    <div class="flt-label">
                        <span id="flt-l-{{ $key }}">{{ $filter['label'] }}</span>
                    </div>

                    @if ($filter['type'] === 'select')
                        <select class="flt-input" aria-labelledby="flt-l-{{ $key }}">
                            <option value="">{{ $filter['all'] ?? 'الكل' }}</option>
                            @foreach ($filter['options'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    @elseif ($filter['type'] === 'checks')
                        @isset($filter['dropdown'])
                            <button type="button" class="flt-input flt-drop" data-all="{{ $filter['dropdown'] }}" aria-expanded="false" aria-describedby="flt-l-{{ $key }}"></button>
                        @endisset
                        <div role="group" aria-labelledby="flt-l-{{ $key }}" @class(['flt-pills' => !empty($filter['pills']), 'flt-list' => isset($filter['dropdown'])])>
                            @foreach ($filter['options'] as $value => $option)
                                <label class="flt-check" data-in="{{ $option['parent'] ?? '' }}">
                                    <input type="checkbox" value="{{ $value }}">
                                    @isset($option['color'])
                                        <span class="flt-dot" style="background: {{ $option['color'] }}"></span>
                                    @endisset
                                    <span class="flt-check-name">{{ $option['label'] }}</span>
                                    <span class="flt-check-count"></span>
                                </label>
                            @endforeach
                        </div>
                        <button type="button" class="flt-more" hidden></button>
                    @elseif ($filter['type'] === 'range')
                        <div class="flt-range">
                            <input type="text" inputmode="decimal" autocomplete="off" class="flt-input" data-side="min" placeholder="من" aria-label="{{ $filter['label'] }} من">
                            <span>–</span>
                            <input type="text" inputmode="decimal" autocomplete="off" class="flt-input" data-side="max" placeholder="إلى" aria-label="{{ $filter['label'] }} إلى">
                        </div>
                        <div class="flt-error" role="alert" hidden>الحد الأدنى أكبر من الحد الأعلى.</div>
                    @elseif (in_array($filter['type'], ['segment', 'period']))
                        @php
                            $options = $filter['options'] ?? [
                                now()->startOfDay()->timestamp => 'اليوم',
                                now()->subDays(6)->startOfDay()->timestamp => '7 أيام',
                                now()->subDays(29)->startOfDay()->timestamp => '30 يوم',
                            ];
                        @endphp
                        <div class="flt-segment" role="group" aria-labelledby="flt-l-{{ $key }}">
                            <button type="button" value="">الكل</button>
                            @foreach ($options as $value => $label)
                                <button type="button" value="{{ $value }}">{{ $label }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            @if (!empty($sorts))
                <div class="flt-group">
                    <div class="flt-label"><span id="flt-l-sort">الترتيب</span></div>
                    <select class="flt-input" id="fltSort" aria-labelledby="flt-l-sort">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="flt-foot">
            <button type="button" class="flt-apply" id="fltApply" data-flt-close></button>
            <button type="button" class="flt-reset" data-flt-reset>مسح</button>
        </div>
    </div>
</div>

<style>
    .flt { position: relative; flex: 0 0 auto; direction: rtl; text-align: right; }
    .flt-hidden { display: none !important; }

    .flt-btn { display: inline-flex; align-items: center; gap: 7px; height: 38px; padding: 0 14px; border: 1px solid #008870; border-radius: 7px; background: #fff; color: #008870; font-size: .88rem; font-weight: 700; white-space: nowrap; transition: background .2s, color .2s; }
    .flt-btn:hover, .flt-btn.on, .flt.open .flt-btn { background: #008870; color: #fff; }
    .flt-badge { min-width: 20px; height: 20px; padding: 0 5px; line-height: 20px; border-radius: 6px; background: #fff; color: #00695c; font-size: .74rem; text-align: center; }

    .flt-panel { display: none; position: absolute; top: calc(100% + 10px); left: 0; z-index: 1070; width: 320px; max-height: min(640px, calc(100vh - 200px)); flex-direction: column; background: #fff; border: 1px solid #dce8e5; border-radius: 14px; box-shadow: 0 16px 44px rgba(0, 60, 50, .2); }
    .flt.open .flt-panel { display: flex; }

    .flt-head { display: flex; align-items: center; justify-content: space-between; margin: 0 16px; padding: 14px 0 12px; border-bottom: 1px solid #e6eeec; font-weight: 700; color: #1f2d2b; }
    .flt-head i { color: #008870; margin-inline-end: 4px; }
    .flt-head button { border: 0; background: none; padding: 4px; line-height: 1; }
    .flt-head button i { color: #5f6d6a; margin: 0; }

    .flt-body { overflow-y: auto; overscroll-behavior: contain; padding: 14px 16px; display: grid; gap: 16px; }
    .flt-label { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 7px; font-size: .88rem; font-weight: 700; color: #1f2d2b; }

    .flt-input { width: 100%; height: 40px; padding: 0 12px; border: 1px solid #cfdcd9; border-radius: 9px; background-color: #fff; color: #1f2d2b; font-size: .88rem; }
    select.flt-input { padding-left: 34px; appearance: none; cursor: pointer; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%23008870' stroke-width='2' d='m3 6 5 5 5-5'/%3E%3C/svg%3E") no-repeat left 12px center / 12px; }
    .flt-input:focus { outline: 2px solid rgba(0, 136, 112, .35); border-color: #008870; }
    .flt-input.on { border-color: #008870; background-color: #eef8f5; }

    .flt-check { display: flex; align-items: center; gap: 9px; padding: 5px 0; margin: 0; font-size: .86rem; color: #1f2d2b; cursor: pointer; }
    .flt-check input { width: 17px; height: 17px; flex-shrink: 0; margin: 0; accent-color: #008870; cursor: pointer; }
    .flt-check-name { flex: 1; min-width: 0; overflow-wrap: anywhere; }
    .flt-check-count { font-size: .78rem; color: #5f6d6a; }
    .flt-check.empty .flt-check-name, .flt-check.empty .flt-check-count { color: #8a9593; }
    .flt-dot { width: 15px; height: 15px; flex-shrink: 0; border-radius: 50%; border: 1px solid rgba(0, 0, 0, .2); }

    .flt-drop { display: flex; align-items: center; gap: 7px; padding-left: 34px; text-align: right; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%23008870' stroke-width='2' d='m3 6 5 5 5-5'/%3E%3C/svg%3E") no-repeat left 12px center / 12px; }
    .flt-drop.on { border-color: #008870; background-color: #eef8f5; }
    .flt-drop-text { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .flt-list { display: none; margin-top: 5px; padding: 5px; max-height: 210px; overflow-y: auto; overscroll-behavior: contain; border: 1px solid #cfdcd9; border-radius: 9px; box-shadow: 0 6px 18px rgba(0, 60, 50, .1); }
    .flt-drop[aria-expanded=true] + .flt-list { display: block; }
    .flt-list .flt-check { padding: 7px 8px; border-radius: 7px; }
    .flt-list .flt-check:hover { background: #f1f7f5; }
    .flt-list .flt-check:has(:checked) { background: #e0f2f1; color: #00594e; font-weight: 700; }

    .flt-pills { display: flex; flex-wrap: wrap; gap: 7px; }
    .flt-pills .flt-check { position: relative; gap: 6px; padding: 5px 10px; border: 1px solid #cfdcd9; border-radius: 8px; font-size: .82rem; }
    .flt-pills .flt-check input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; }
    .flt-pills .flt-check-count { display: none; }
    .flt-pills .flt-check:has(:checked) { border-color: #008870; background: #e0f2f1; color: #00594e; font-weight: 700; }
    .flt-pills .flt-check:has(:focus-visible) { outline: 2px solid rgba(0, 136, 112, .45); }
    .flt-more { border: 0; background: none; padding: 4px 0; color: #008870; font-size: .82rem; font-weight: 700; }

    .flt-range { display: flex; align-items: center; gap: 8px; color: #5f6d6a; }
    .flt-range input { text-align: center; }
    .flt-range input::placeholder { color: #8a9593; }

    .flt-error { margin-top: 7px; font-size: .8rem; color: #c62828; }
    .flt-input.bad, .flt-input.bad:focus { border-color: #c62828; outline-color: rgba(198, 40, 40, .25); }

    .flt-segment { display: flex; gap: 3px; padding: 3px; border-radius: 10px; background: #edf4f2; }
    .flt-segment button { flex: 1 1 auto; border: 0; border-radius: 8px; background: none; padding: 7px 6px; font-size: .8rem; color: #4b5956; white-space: nowrap; }
    .flt-segment button.on { background: #008870; color: #fff; font-weight: 700; }

    .flt-foot { display: flex; gap: 8px; margin: 0 16px; padding: 12px 0 14px; border-top: 1px solid #e6eeec; }
    .flt-foot button { height: 42px; border-radius: 9px; font-size: .88rem; font-weight: 700; }
    .flt-apply { flex: 1; border: 0; background: #008870; color: #fff; }
    .flt-apply:hover { background: #00695c; }
    .flt-apply:disabled { background: #a9c9c3; cursor: not-allowed; }
    .flt-reset { padding: 0 20px; border: 1px solid #cfdcd9; background: #fff; color: #1f2d2b; }

    .flt-link { border: 0; background: none; color: #c62828; font-size: .82rem; font-weight: 700; text-decoration: underline; }

    .flt-none { direction: rtl; text-align: center; padding: 48px 20px; margin: 0 8px; background: #fff; border: 1px solid #e6eeec; border-radius: 14px; color: #1f2d2b; }
    .flt-none > i { display: block; font-size: 2.4rem; color: #9cc9c3; margin-bottom: 10px; }

    @media (max-width: 1199px) { .flt-btn { height: 32px; padding: 0 10px; } }
    .at-page .flt-btn, .op-page .flt-btn { height: 40px; border-radius: 10px; }

    /* الجوال: اللوحة تنزل تحت شريط البحث بعرضه */
    @media (max-width: 767px) {
        .flt-btn-text { display: none; }
        .flt { position: static; }
        .controls-container:has(.flt), .op-actions:has(.flt) { position: relative; }
        .flt-panel { top: calc(100% + 8px); left: 0; right: 0; width: auto; }
        .flt-body { gap: 13px; padding: 12px 16px; }
        .flt-input { font-size: 16px; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const VISIBLE_CHECKS = 5;
    const VISIBLE_PILLS = 8;
    const root = document.getElementById('flt');
    const btn = document.getElementById('fltBtn');
    const sort = document.getElementById('fltSort');
    const items = [...document.querySelectorAll('[data-row]')]
        .map((el, i) => ({ el, order: i, data: JSON.parse(el.dataset.row) }));
    const groups = [...root.querySelectorAll('.flt-group[data-key]')]
        .map(el => ({ el, key: el.dataset.key, type: el.dataset.type, parent: el.dataset.parent, expanded: false }));
    const byKey = Object.fromEntries(groups.map(g => [g.key, g]));
    const storeKey = 'filters:' + location.pathname;

    // ===== رسالة عدم وجود نتائج (تظهر مكان القائمة) =====
    const none = document.createElement('div');
    none.className = 'flt-none flt-hidden';
    none.innerHTML = '<i class="bi bi-search"></i>لا توجد نتائج مطابقة<div class="mt-2"><button type="button" class="flt-link" data-flt-reset>مسح الفلاتر</button></div>';
    // الصفحة الفارغة تبقى برسالتها الأصلية
    const list = items[0]?.el.closest('.table-container, .op-table-card') || items[0]?.el.parentNode;
    list?.after(none);

    // ===== الأرقام: يقبل العربية والفاصلة =====
    function toNumber(text) {
        const clean = text.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[٬,\s]/g, '').replace('٫', '.');
        return clean === '' || isNaN(clean) ? null : Number(clean);
    }

    const inputs = g => [...g.el.querySelectorAll('input')];

    // ===== قراءة وكتابة قيمة الفلتر (null = غير مستخدم) =====
    function read(g) {
        if (g.type === 'select') return g.el.querySelector('select').value || null;
        if (g.type === 'segment' || g.type === 'period') return g.value || null;
        if (g.type === 'checks') {
            const values = inputs(g).filter(i => i.checked).map(i => i.value);
            return values.length ? values : null;
        }
        const [min, max] = inputs(g).map(i => toNumber(i.value));
        // «من» لا يقبل أن يكون أكبر من «إلى»
        g.invalid = min !== null && max !== null && min > max;
        return g.invalid || (min === null && max === null) ? null : [min, max];
    }

    function write(g, value) {
        if (g.type === 'select') {
            const select = g.el.querySelector('select');
            select.value = value ?? '';
            if (select.selectedIndex < 0) select.value = '';
        } else if (g.type === 'segment' || g.type === 'period') {
            const known = [...g.el.querySelectorAll('button')].some(b => b.value === value);
            g.value = known ? value : '';
        } else if (g.type === 'checks') {
            inputs(g).forEach(i => i.checked = (value || []).includes(i.value));
        } else {
            inputs(g).forEach((input, i) => input.value = value?.[i] ?? '');
        }
    }

    // ===== المطابقة =====
    const values = (item, key) => [].concat(item.data[key] ?? []).map(String);

    function matches(item, state, except) {
        return groups.every(g => {
            const value = state[g.key];
            if (value === null || g.key === except) return true;
            if (g.type === 'range') {
                const n = Number(item.data[g.key]);
                return (value[0] === null || n >= value[0]) && (value[1] === null || n <= value[1]);
            }
            if (g.type === 'period') return Number(item.data[g.key]) >= Number(value);
            return [].concat(value).some(v => values(item, g.key).includes(v));
        });
    }

    // البحث والتبويبات الموجودة في الصفحة تخفي العنصر بـ style.display أو hidden
    const inSearch = item => item.el.style.display !== 'none' && !item.el.hidden;

    // ===== الفئات: تتبع القسم المختار مع عدد كل فئة =====
    function updateChecks(g, state) {
        const parent = g.parent ? state[g.parent] : null;
        const pool = items.filter(i => inSearch(i) && matches(i, state, g.key));
        let shown = 0, available = 0;

        g.rows.forEach(row => {
            const allowed = !parent || row.dataset.in === parent;
            const input = row.querySelector('input');
            const count = pool.filter(i => values(i, g.key).includes(input.value)).length;
            row.querySelector('.flt-check-count').textContent = count;
            row.classList.toggle('empty', count === 0);
            if (allowed) available++;
            const visible = allowed && (g.expanded || input.checked || shown < g.limit);
            if (visible) shown++;
            row.classList.toggle('flt-hidden', !visible);
        });

        if (g.drop) updateDrop(g);

        const more = g.el.querySelector('.flt-more');
        more.hidden = available <= g.limit;
        more.textContent = g.expanded ? 'عرض أقل' : `عرض الكل (${available})`;
        g.el.classList.toggle('flt-hidden', available === 0);
    }

    // ===== عنوان القائمة المنسدلة: أسماء الخيارات المختارة =====
    function updateDrop(g) {
        const chosen = g.rows.filter(row => row.querySelector('input').checked);
        const text = document.createElement('span');
        text.className = 'flt-drop-text';
        text.textContent = chosen.map(row => row.querySelector('.flt-check-name').textContent).join('، ') || g.drop.dataset.all;
        const dots = chosen.map(row => row.querySelector('.flt-dot')).filter(Boolean).slice(0, 4).map(dot => dot.cloneNode());
        g.drop.replaceChildren(...dots, text);
        g.drop.classList.toggle('on', chosen.length > 0);
    }

    function closeDrops(except) {
        groups.forEach(g => { if (g.drop && g.drop !== except) g.drop.setAttribute('aria-expanded', false); });
    }

    // ===== أعداد تبويبات الحالة تتبع الفلاتر =====
    function updateTabs(state) {
        const pool = items.filter(i => matches(i, state));
        document.querySelectorAll('.op-tab[data-filter]').forEach(tab => {
            const status = tab.dataset.filter;
            tab.querySelector('.count').textContent = status === 'all' ? pool.length
                : pool.filter(i => (i.el.dataset.status ?? i.el.dataset.state) === status).length;
        });
    }

    // ===== ترقيم الصفوف الظاهرة بعد الترتيب =====
    function renumber() {
        let n = 0;
        document.querySelectorAll('[data-row] .at-num').forEach(num => {
            const row = num.closest('[data-row]');
            if (num.textContent.startsWith('#') || row.classList.contains('flt-hidden') || row.style.display === 'none') return;
            num.textContent = ++n;
        });
    }

    let fresh = false;
    const save = state => sessionStorage.setItem(storeKey, JSON.stringify({ state, sort: sort?.value }));

    // ===== الترتيب =====
    function applySort() {
        if (!sort) return;
        const [key, dir] = sort.value.split(':');
        const sign = dir === 'desc' ? -1 : 1;
        [...items].sort((a, b) => {
            const x = a.data[key], y = b.data[key];
            const diff = typeof x === 'string' ? x.localeCompare(y, 'ar') : x - y;
            return diff * sign || a.order - b.order;
        }).forEach(item => item.el.parentNode.append(item.el));
        renumber();
    }

    // ===== التطبيق =====
    function apply() {
        // إلغاء الفئات التي لا تتبع القسم المختار
        groups.filter(g => g.type === 'checks' && g.parent).forEach(g => {
            const parent = read(byKey[g.parent]);
            if (parent) inputs(g).forEach(i => { if (i.closest('label').dataset.in !== parent) i.checked = false; });
        });

        const state = Object.fromEntries(groups.map(g => [g.key, read(g)]));
        let total = 0;
        items.forEach(item => {
            const ok = matches(item, state);
            item.el.classList.toggle('flt-hidden', !ok);
            if (ok && inSearch(item)) total++;
        });

        groups.forEach(g => {
            if (g.type === 'checks') updateChecks(g, state);
            if (g.type === 'select') g.el.querySelector('select').classList.toggle('on', state[g.key] !== null);
            if (g.type === 'range') {
                inputs(g).forEach(i => {
                    i.classList.toggle('on', toNumber(i.value) !== null);
                    i.classList.toggle('bad', g.invalid);
                });
                g.el.querySelector('.flt-error').hidden = !g.invalid;
            }
            if (g.type === 'segment' || g.type === 'period') g.el.querySelectorAll('.flt-segment button').forEach(b => {
                const on = b.value === (g.value || '');
                b.classList.toggle('on', on);
                b.setAttribute('aria-pressed', on);
            });
        });

        const active = groups.filter(g => state[g.key] !== null).length;
        const invalid = groups.some(g => g.invalid);
        const badge = document.getElementById('fltBadge');
        badge.hidden = !active;
        badge.textContent = active;
        btn.classList.toggle('on', active > 0);
        const applyBtn = document.getElementById('fltApply');
        applyBtn.disabled = invalid;
        applyBtn.textContent = invalid || !active ? 'عرض النتائج' : total ? `عرض النتائج (${total})` : 'لا توجد نتائج';
        list?.classList.toggle('flt-hidden', total === 0);
        updateTabs(state);
        renumber();
        none.classList.toggle('flt-hidden', total > 0);
        none.querySelector('[data-flt-reset]').hidden = !active;

        save(state);
    }

    function reset() {
        groups.forEach(g => write(g, null));
        apply();
    }

    function toggle(open) {
        root.classList.toggle('open', open);
        if (!open) return closeDrops();
        // ارتفاع اللوحة حسب المساحة المتبقية تحت الزر
        const panel = document.getElementById('fltPanel');
        const space = window.innerHeight - panel.getBoundingClientRect().top - 12;
        panel.style.maxHeight = Math.min(640, Math.max(340, space)) + 'px';
        btn.setAttribute('aria-expanded', open);
    }

    // ===== تجهيز الحقول =====
    groups.forEach(g => {
        if (g.type === 'checks') {
            const pills = g.el.querySelector('.flt-pills');
            g.drop = g.el.querySelector('.flt-drop');
            g.drop?.addEventListener('click', () => {
                const open = g.drop.getAttribute('aria-expanded') !== 'true';
                closeDrops();
                g.drop.setAttribute('aria-expanded', open);
                if (open) g.drop.nextElementSibling.scrollIntoView({ block: 'nearest' });
            });
            g.limit = g.drop ? Infinity : pills ? VISIBLE_PILLS : VISIBLE_CHECKS;
            // الخيارات التي فيها عناصر أكثر تظهر أولاً، والأزرار الصغيرة تبقى بترتيبها
            const count = row => items.filter(i => values(i, g.key).includes(row.querySelector('input').value)).length;
            g.rows = [...g.el.querySelectorAll('.flt-check')].map(row => [row, count(row)]).sort((a, b) => pills ? 0 : b[1] - a[1]).map(r => r[0]);
            g.rows.forEach(row => row.parentNode.append(row));
            g.el.querySelector('.flt-more').addEventListener('click', () => { g.expanded = !g.expanded; apply(); });
        }
        if (g.type === 'range') {
            inputs(g).forEach(i => i.addEventListener('input', apply));
        }
        if (g.type === 'segment' || g.type === 'period') {
            g.el.querySelectorAll('.flt-segment button').forEach(b =>
                b.addEventListener('click', () => { g.value = b.value; apply(); }));
        }
    });

    root.addEventListener('change', e => {
        if (e.target === sort) { applySort(); apply(); return; }
        if (e.target.matches('select, [type=checkbox]')) apply();
    });

    // إعادة الحساب عندما يغيّر البحث أو التبويب العناصر الظاهرة
    const watcher = new MutationObserver(apply);
    items.forEach(i => watcher.observe(i.el, { attributes: true, attributeFilter: ['style', 'hidden', 'data-state'] }));

    btn.addEventListener('click', () => toggle(!root.classList.contains('open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') toggle(false); });
    document.addEventListener('click', e => {
        if (e.target.closest('[data-flt-reset]')) return reset();
        if (e.target.closest('[data-flt-close]')) return toggle(false);
        if (!e.composedPath().includes(root)) toggle(false);
        // الضغط خارج القائمة المنسدلة يقفلها
        if (!e.target.closest('.flt-drop, .flt-list')) closeDrops();
        // زر التحديث أو رابط الصفحة نفسها: تبدأ بدون فلاتر
        const link = e.target.closest('a[href]');
        if (link && link.pathname === location.pathname && !link.hash && link.getAttribute('href') !== '#') fresh = true;
    });

    // ===== الفلاتر ترجع بعد التعديل أو الحذف فقط، وتحديث الصفحة يمسحها =====
    const from = document.referrer.startsWith(location.origin) ? new URL(document.referrer).pathname : '';
    const nav = performance.getEntriesByType('navigation')[0]?.type;
    const returned = from === location.pathname || /^\/(edit|add|create|assign|size|colors|orderDetails|ads\/|backup-restores\/)/i.test(from);
    groups.forEach(g => write(g, null));
    if (sort) sort.selectedIndex = 0;
    if (nav === 'back_forward' || (nav !== 'reload' && returned)) {
        try {
            const saved = JSON.parse(sessionStorage.getItem(storeKey));
            if (saved) {
                groups.forEach(g => write(g, saved.state[g.key]));
                if (sort && [...sort.options].some(o => o.value === saved.sort)) sort.value = saved.sort;
            }
        } catch (e) { /* بيانات قديمة غير صالحة */ }
    }

    addEventListener('pagehide', () => { if (fresh) sessionStorage.removeItem(storeKey); });

    applySort();
    apply();
});
</script>
