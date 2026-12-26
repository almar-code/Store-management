@extends('Layouts.master')

@section('link')
<link href="{{ asset('assets/css/chart.css') }}?v={{ time() }}" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .dash .grid-layout { overflow: visible; }
    .dash .bottom-grid { grid-template-columns: 1.73fr 1fr; }
    .dash .panel { min-width: 0; transition: box-shadow .2s; }
    .dash .panel:hover { box-shadow: 0 8px 24px rgba(0, 0, 0, .12); }
    .dash .shimmer-text { width: 70px; }
    .dash .donut-wrap, .dash .circle { position: relative; }
    .dash .circle { flex: none; width: 80px; height: 80px; }
    .dash .session-circles, .dash .circle-box { gap: 12px; }
    .dash .chart-sm.named { height: 120px; }
    .dash .bottom-grid.even { grid-template-columns: 1fr 1fr; }
    .dash .pill { display: flex; align-items: center; gap: 12px; margin-top: 14px; font-size: 14px; }
    .dash .pill > :first-child { flex: none; width: 100px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dash .pill .bar { flex: 1; min-width: 0; height: 26px; margin: 0; background: none; }
    .dash .pill span { min-width: max-content; padding: 0 12px; border-radius: 13px; color: #fff; font-size: 12px; line-height: 26px; text-align: left; white-space: nowrap; }
    .dash .pill:hover span { filter: brightness(.92); }
    .dash .back { border: 0; background: none; color: #6c5ce7; font-weight: 700; cursor: pointer; }
    .dash .acq-box { color: #fff; font-size: 26px; transition: transform .2s; }
    .dash .acq-row:hover .acq-box { transform: scale(1.08); }

    .dash .tab { padding: 0; border: 0; background: none; transition: color .2s; }
    .dash .tab:hover, .dash .channel-item:hover, .dash select:hover { color: #6c5ce7; }
    .dash .bar span, .dash .channel-item { transition: width .6s, color .2s; }
    .dash .channel-item + .bar { margin-top: 6px; }
    .dash select { max-width: 130px; border: 0; padding: 0; color: #636e72; background: none; cursor: pointer; }
    .dash input { position: relative; border: 0; padding: 0; background: none; cursor: pointer; }
    .dash input::-webkit-calendar-picker-indicator { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }

    @media (max-width: 768px) {
        .dash .bottom-grid.even { grid-template-columns: minmax(0, 1fr); }
        .dash .top-header { padding: 0 16px; }
        .dash .header-top, .dash .header-bottom { flex-wrap: wrap; margin-top: 0; }
        .dash .header-top { border: 0; }
        .dash .right-info { width: 100%; gap: 12px; }
        .dash .info-box { flex: 1; min-width: 0; }
        .dash input { width: 100%; }
        .dash input, .dash select { font-size: 16px; }
        .dash .tab { font-size: 14px; padding: 6px 0; }
        .dash .half > div { width: 100%; }
        .dash .meta-row { justify-content: space-between; }
        .dash .meta-value { font-size: 18px; }
    }
</style>
@endsection

@section('content')
@php
    $textShimmer = '<span class="shimmer shimmer-text"></span>';
    $rowsShimmer = str_repeat('<div class="channel-item">' . $textShimmer . '</div><div class="bar"></div>', 5);
@endphp
<div class="wrapper dash" dir="rtl">
    <form class="top-header" id="filters">
        <div class="header-top">
            <div class="left-title">
                <div class="section-title" style="margin-bottom: 0">
                    <h3 style="font-size: 20px">العملاء <span class="orange-text">وتفاعلاتهم</span></h3>
                </div>
                <p id="updated" style="font-size: 14px" role="status">جاري تحميل البيانات</p>
            </div>
            <div class="right-info">
                <label class="info-box"><span class="label">تاريخ البدء</span><input type="date" class="value" name="from"></label>
                <div class="divider"></div>
                <label class="info-box"><span class="label">تاريخ الانتهاء</span><input type="date" class="value" name="to"></label>
                <div class="divider"></div>
                <button type="button" class="export-btn" id="refresh" aria-label="تحديث"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
        </div>
        <div class="header-bottom">
            <div class="tabs">
                @foreach (['day' => 'اليوم', 'week' => 'الاسبوع', 'month' => 'الشهر', 'year' => 'السنة'] as $key => $label)
                    <button type="button" class="tab {{ $key === 'year' ? 'active' : '' }}" data-period="{{ $key }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="actions">
                <select name="country" aria-label="الدولة"><option value="">كل الدول</option></select>
                <select name="city" aria-label="المدينة" disabled><option value="">كل المدن</option></select>
            </div>
        </div>
    </form>

    <div class="grid-layout">
        <div class="panel">
            <div style="display: flex; justify-content: space-between">
                <div class="heading" id="placesTitle">العملاء حسب الدولة</div>
                <button type="button" class="back" id="back" hidden>كل الدول</button>
            </div>
            <div class="meta-row">
                @foreach ([['total', 'كل العملاء', '#14b8a6'], ['orders', 'الطلبات', '#0984e3'], ['average', 'متوسط إنفاق العميل', '#9b92aa'], ['revenue', 'الإيرادات', '#6c5ce7']] as [$key, $label, $color])
                    <div>
                        <div class="meta-title">{{ $label }}</div>
                        <div class="meta-value" style="color: {{ $color }}" data-card="{{ $key }}">{!! $textShimmer !!}</div>
                    </div>
                @endforeach
            </div>
            <div class="chart-lg"><canvas id="places"></canvas><span class="shimmer shimmer-bars"></span></div>
        </div>

        <div class="panel panel-split">
            <div class="half">
                <div style="flex: 1; min-width: 0">
                    <div class="metric-top">
                        <div class="metric-number" data-card="new">{!! $textShimmer !!}</div>
                        <div class="metric-change" id="change" dir="ltr"></div>
                    </div>
                    <div class="description">العملاء الجدد</div>
                    <div class="chart-sm named"><canvas id="new"></canvas><span class="shimmer shimmer-line"></span></div>
                </div>
                <div style="flex: 1; min-width: 0">
                    <div class="metric-number" data-card="buyers">{!! $textShimmer !!}</div>
                    <div class="description">العملاء الذين طلبوا</div>
                    <div class="chart-sm named"><canvas id="buyers"></canvas><span class="shimmer shimmer-line"></span></div>
                </div>
            </div>
            <div class="half">
                <div style="flex: 1">
                    <div class="heading">رحلة العميل</div>
                    <div class="metric-number" style="font-size: 32px; margin-top: 10px" data-card="order_rate">{!! $textShimmer !!}</div>
                    <div class="description">من كل العملاء المسجلين طلبوا مرة على الأقل.</div>
                </div>
                <div style="flex: 1.3; height: 150px; position: relative"><canvas id="journey"></canvas><span class="shimmer shimmer-bars"></span></div>
            </div>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="panel">
            <div class="heading">أنواع العملاء</div>
            <div class="description">الوضع الحالي لكل العملاء، والخامل لم يطلب منذ 60 يوماً</div>
            <div class="channel-grid">
                <div data-rows="types">{!! $rowsShimmer !!}</div>
                <div class="donut-wrap"><canvas id="types"></canvas><span class="shimmer shimmer-donut"></span></div>
            </div>
        </div>
        <div class="panel">
            <div class="heading">آراء العملاء</div>
            <div class="description">تعليقات المنتجات في هذه الفترة.</div>
            <div style="display: flex; justify-content: space-around; gap: 20px">
                @foreach ([['stars', 'متوسط النجوم', 'star', '#149981'], ['comments', 'التعليقات', 'chat-dots', '#7954c5']] as [$key, $label, $icon, $color])
                    <div class="acq-row" style="gap: 15px">
                        <div class="acq-box" style="background: {{ $color }}"><i class="bi bi-{{ $icon }}"></i></div>
                        <div>
                            <div class="meta-title">{{ $label }}</div>
                            <div class="meta-value" data-card="{{ $key }}">{!! $textShimmer !!}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <hr style="margin: 25px 0; border: none; border-top: 1px solid #eee">
            <div class="heading">الرضا</div>
            <div class="description">النسبة من التعليقات</div>
            <div class="session-circles">
                @foreach (['positive_rate' => 'إيجابية', 'negative_rate' => 'سلبية'] as $key => $label)
                    <div class="circle-box">
                        <div class="circle"><canvas id="{{ $key }}"></canvas><span class="shimmer shimmer-donut"></span></div>
                        <div>
                            <div class="meta-title">{{ $label }}</div>
                            <div class="meta-value" data-card="{{ $key }}">{!! $textShimmer !!}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="panel">
            <div class="heading">التفاعلات مع الوقت</div>
            <div class="chart-lg"><canvas id="interactions"></canvas><span class="shimmer shimmer-bars"></span></div>
        </div>
        <div class="panel">
            <div class="heading">أنواع التفاعل</div>
            <div class="description">المفضلة والسلة تشمل الموجود فيها الآن فقط</div>
            <div data-rows="kinds">{!! $rowsShimmer !!}</div>
        </div>
    </div>

    <div class="bottom-grid even">
        <div class="panel">
            <div class="heading">أفضل 5 عملاء إنفاقاً</div>
            <div class="description">الطلبات المدفوعة في هذه الفترة</div>
            <div data-rows="top">{!! $rowsShimmer !!}</div>
        </div>
        <div class="panel">
            <div class="heading">السلات المتروكة</div>
            <div class="description">عددها <b data-card="carts">...</b> وقيمتها <b data-card="carts_value">...</b>، والأعلى قيمة أولاً</div>
            <div data-rows="carts">{!! $rowsShimmer !!}</div>
        </div>
    </div>
</div>
@endsection

@section('jsfile')
<script>
    (() => {
        const TYPES = { repeat: ['متكرر', '#149981'], new: ['جديد بطلب واحد', '#7954c5'], inactive: ['خامل', '#e57991'], none: ['لم يطلب بعد', '#94a3b8'] };
        const KINDS = { favorites: ['المفضلة', '#7954c5'], cart: ['السلة', '#149981'], product_comments: ['تعليقات المنتجات', '#367bd5'], video_comments: ['تعليقات الفيديو', '#e57991'] };
        // تدرج من الغامق للأعلى إلى الفاتح للأقل
        const GREENS = ['#149981', '#3dae99', '#70c5b4', '#a4dcd1'];
        const PURPLES = ['#7954c5', '#8463ca', '#8e70cf', '#977dd4', '#a08ad8'];
        const NO_ADDRESS = @json(App\Http\Controllers\CustomerDashboardController::NO_ADDRESS);
        const UNITS = { hour: 'الساعات', day: 'الأيام', month: 'الأشهر' };
        const $ = (selector) => document.querySelector(selector);
        const form = $('#filters');
        const format = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
        const sum = (values) => values.reduce((total, value) => total + value, 0);
        const cache = {};
        let period = 'year';
        let current;
        let places = [];

        const chart = (id, type, datasets, options = {}, plugins = []) => new Chart($('#' + id), {
            type,
            plugins,
            data: { labels: [], datasets },
            // الحركة في الارتفاع فقط حتى لا تنزلق الرسوم من الجانب
            options: { responsive: true, maintainAspectRatio: false, animations: { x: { duration: 0 }, width: { duration: 0 }, ...(type === 'doughnut' && { y: { duration: 0 } }) }, plugins: { legend: { display: false }, tooltip: { rtl: true } }, ...options },
        });
        // خط بنقاط بيضاء وتحته تدرج يختفي للأسفل
        const line = (color, label) => ({
            label, data: [], borderColor: color, fill: true, cubicInterpolationMode: 'monotone',
            pointRadius: ({ chart: { data } }) => data.labels.length > 12 ? 0 : 3, pointHoverRadius: 5, pointBackgroundColor: '#fff',
            backgroundColor({ chart: { ctx, chartArea } }) {
                if (!chartArea) return color + '33';
                const fade = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                fade.addColorStop(0, color + '59');
                fade.addColorStop(1, color + '00');
                return fade;
            },
        });
        const bars = (color, hover, label) => ({ label, data: [], backgroundColor: color, hoverBackgroundColor: hover, borderRadius: 4, maxBarThickness: 30 });
        const donut = (options) => [{ data: [], borderWidth: 0, ...options }];
        const hover = { mode: 'index', intersect: false };
        const dashed = { border: { display: false, dash: [4, 4] }, beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 6 } };
        const hidden = { display: false, beginAtZero: true };
        // أسماء الأعمدة تحتها، كل كلمة في سطر
        const names = { grid: { display: false }, border: { display: false }, ticks: { autoSkip: false, maxRotation: 0, font: { size: 10 }, callback(value) { return this.getLabelForValue(value).split(' '); } } };

        const write = (ctx, text, x, y, size, color = '#1f2937') => {
            ctx.font = `700 ${size}px ${Chart.defaults.font.family}`;
            ctx.fillStyle = color;
            ctx.textAlign = 'center';
            ctx.fillText(text, x, y);
        };
        // العدد فوق كل عمود، والمجموع في وسط الدائرة
        const onTop = [{
            afterDatasetsDraw: (chart) => chart.getDatasetMeta(0).data.forEach((bar, i) => write(chart.ctx, format(chart.data.datasets[0].data[i]), bar.x, bar.y - 6, 12)),
        }];
        const inCenter = [{
            afterDatasetsDraw({ ctx, data, chartArea: { left, right, top, bottom } }) {
                write(ctx, format(sum(data.datasets[0].data)), (left + right) / 2, (top + bottom) / 2 + 4, 26);
                write(ctx, 'عميل', (left + right) / 2, (top + bottom) / 2 + 24, 12, '#94a3b8');
            },
        }];
        const charts = {
            places: chart('places', 'bar', [{ ...bars(GREENS, '#0f7a67', 'العملاء'), maxBarThickness: 56 }], {
                interaction: hover,
                layout: { padding: { top: 20 } },
                scales: { x: names, y: dashed },
                plugins: { legend: { display: false }, tooltip: { rtl: true, callbacks: { afterBody: ([item]) => details(places[item.dataIndex]) } } },
                onHover: (event, [item]) => event.native.target.style.cursor = item && places[item.index].customers ? 'pointer' : '',
                onClick: (event, [item]) => item && choose(places[item.index].name),
            }, onTop),
            new: chart('new', 'line', [line('#7954c5', 'عملاء جدد')], { interaction: hover, layout: { padding: 5 }, scales: { x: hidden, y: hidden } }),
            buyers: chart('buyers', 'line', [line('#149981', 'عملاء طلبوا')], { interaction: hover, layout: { padding: 5 }, scales: { x: hidden, y: hidden } }),
            journey: chart('journey', 'bar', [bars(PURPLES, '#5f3cab', 'العملاء')], { interaction: hover, layout: { padding: { top: 20 } }, scales: { x: names, y: hidden } }, onTop),
            types: chart('types', 'doughnut', donut({ spacing: 5, borderRadius: 4 }), { cutout: '68%' }, inCenter),
            interactions: chart('interactions', 'bar', Object.values(KINDS).map(([label, color]) => bars(color, color, label)), {
                interaction: hover,
                scales: {
                    x: { stacked: true, grid: { display: false }, title: { display: true, font: { size: 14, weight: 'bold' } }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                    y: { ...dashed, stacked: true },
                },
            }),
            positive_rate: chart('positive_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
            negative_rate: chart('negative_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
        };

        function draw(id, { labels, values }, colors) {
            const { data } = charts[id];
            data.labels = labels;
            data.datasets[0].data = values;
            if (colors) data.datasets[0].backgroundColor = colors;
            charts[id].update();
        }

        // صفوف الاسم والعدد مع الشريط، نفس تصميم حالة الطلبات في الرئيسية
        function rows(id, items) {
            const box = $(`[data-rows="${id}"]`);

            if (box.children.length !== items.length * 2 || box.querySelector('.shimmer')) {
                box.innerHTML = items.length
                    ? '<div class="channel-item"><div></div><div></div></div><div class="bar"><span style="width: 0"></span></div>'.repeat(items.length)
                    : '<div class="description">لا توجد بيانات</div>';
                box.offsetWidth; // حتى يتحرك الشريط من الصفر
            }
            items.forEach(({ name, text, share, color }, i) => {
                const [title, count] = box.children[i * 2].children;
                title.textContent = name;
                count.textContent = text;
                Object.assign(box.children[i * 2 + 1].firstChild.style, { width: share + '%', background: color });
            });
        }

        // نسبة كل نوع من المجموع
        function shares(id, names, counts) {
            const total = sum(Object.values(counts));
            rows(id, Object.keys(names).filter((key) => counts[key]).map((key) => {
                const share = counts[key] / total * 100;
                return { name: names[key][0], text: `${format(counts[key])} (${Math.round(share)}%)`, share, color: names[key][1] };
            }));
        }

        // أشرطة العملاء، الطول مقارنة بالأعلى
        function people(id, list, note) {
            const box = $(`[data-rows="${id}"]`);
            box.innerHTML = list.length
                ? '<div class="pill"><div></div><div class="bar"><span></span></div></div>'.repeat(list.length)
                : '<div class="description">لا توجد بيانات</div>';
            list.forEach(({ name, value, count }, i) => {
                const [title, bar] = box.children[i].children;
                title.textContent = title.title = name;
                bar.firstChild.textContent = `${format(value)} (${note(count)})`;
                Object.assign(bar.firstChild.style, { width: value / list[0].value * 100 + '%', background: PURPLES[i] });
            });
        }

        // ما يظهر عند التأشير على دولة أو مدينة
        const details = ({ orders, revenue, cities }) => [
            `الطلبات: ${format(orders)}`, `الإيرادات: ${format(revenue)}`,
            ...Object.entries(cities).map(([city, count]) => `عملاء ${city}: ${format(count)}`),
        ];

        // الضغط على دولة يعرض مدنها، والضغط على مدينة يعرض بياناتها، ومرة ثانية يلغيها
        function choose(name) {
            const select = form.country.value ? form.city : form.country;
            if (![...select.options].some((option) => option.value === name)) return;
            select.value = select.value === name ? '' : name;
            load();
        }

        function fill(select, list) {
            const value = select.value;
            select.replaceChildren(select.options[0], ...list.map(({ name }) => new Option(name, name)));
            select.value = value;
        }

        function renderPlaces({ countries, cities }) {
            const { country, city } = form;
            fill(country, countries);
            fill(city, cities);
            city.disabled = !country.value;
            $('#back').hidden = !country.value;
            $('#placesTitle').textContent = !country.value ? 'العملاء حسب الدولة' : country.value !== NO_ADDRESS ? `العملاء في ${country.value} حسب المدينة` : `عملاء ${country.value}`;

            // أكبر 8 أماكن والباقي في عمود واحد
            const list = country.value ? cities : countries;
            const rest = list.slice(7);
            const add = (key) => sum(rest.map((place) => place[key]));
            places = list.length > 8 ? [...list.slice(0, 7), { name: 'أخرى', customers: add('customers'), orders: add('orders'), revenue: add('revenue'), cities: {} }] : list;
            draw('places', { labels: places.map(({ name }) => name), values: places.map(({ customers }) => customers) },
                places.map(({ name }, i) => city.value ? (city.value === name ? GREENS[0] : '#d9efea') : GREENS[Math.min(i, 3)]));
        }

        function render(data) {
            document.querySelectorAll('[data-card]').forEach((card) => {
                card.textContent = format(data.cards[card.dataset.card]) + (card.dataset.card.endsWith('_rate') ? '%' : '');
            });
            form.from.value = data.from;
            form.to.value = data.to;

            const change = $('#change');
            change.textContent = data.change === null ? '' : `${data.change < 0 ? '▼' : '▲'} ${format(Math.abs(data.change))}%`;
            change.style.color = data.change < 0 ? '#ef4444' : '#22c55e';

            renderPlaces(data);
            draw('new', data.new);
            draw('buyers', data.buyers);
            draw('journey', data.journey);
            for (const [id, color] of [['positive_rate', '#149981'], ['negative_rate', '#e57991']]) {
                draw(id, { labels: [], values: [data.cards[id], 100 - data.cards[id]] }, [color, '#e5e7eb']);
            }

            const types = Object.keys(TYPES).filter((key) => data.types[key]);
            draw('types', { labels: types.map((key) => TYPES[key][0]), values: types.map((key) => data.types[key]) }, types.map((key) => TYPES[key][1]));
            shares('types', TYPES, data.types);

            const kinds = Object.keys(KINDS);
            const { data: chartData, options } = charts.interactions;
            options.scales.x.title.text = UNITS[data.new.unit];
            chartData.labels = data.new.labels;
            kinds.forEach((key, i) => chartData.datasets[i].data = data.interactions[key].values);
            charts.interactions.update();
            shares('kinds', KINDS, Object.fromEntries(kinds.map((key) => [key, sum(data.interactions[key].values)])));

            people('top', data.top, (count) => `الطلبات: ${count}`);
            people('carts', data.carts, (count) => 'منذ ' + count.toLocaleString('ar-u-nu-latn', { style: 'unit', unit: 'day', unitDisplay: 'long' }));
            document.querySelectorAll('.dash .shimmer').forEach((element) => element.remove());
        }

        async function load() {
            const params = new URLSearchParams(new FormData(form));
            if (period) {
                params.set('period', period);
                params.delete('from');
                params.delete('to');
            }
            const key = current = params.toString();
            if (cache[key]) render(cache[key]); // عرض فوري لفترة فُتحت من قبل ثم تحديثها

            try {
                const response = await fetch('/reports/customers?' + key, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (response.status === 422) throw new Error('تأكد أن تاريخ البدء قبل تاريخ الانتهاء');
                if (!response.ok) throw new Error('تعذر تحديث البيانات، ستتم المحاولة بعد دقيقة');
                cache[key] = await response.json();
                if (key !== current) return; // تغيّر الفلتر أثناء الانتظار
                render(cache[key]);
                $('#updated').textContent = 'آخر تحديث ' + new Date().toLocaleTimeString('ar', { hour: '2-digit', minute: '2-digit', numberingSystem: 'latn' });
            } catch (error) {
                if (key === current) $('#updated').textContent = error instanceof TypeError ? 'تعذر الاتصال بالخادم' : error.message;
            }
        }

        function setPeriod(value) {
            period = value;
            document.querySelectorAll('[data-period]').forEach((tab) => tab.classList.toggle('active', tab.dataset.period === value));
            load();
        }

        document.querySelectorAll('[data-period]').forEach((tab) => tab.onclick = () => setPeriod(tab.dataset.period));
        form.country.addEventListener('change', () => form.city.value = '');
        $('#back').onclick = () => {
            form.country.value = form.city.value = '';
            load();
        };
        form.onchange = ({ target }) => target.type === 'date' ? form.from.value && form.to.value && setPeriod(null) : load();
        form.onsubmit = (event) => event.preventDefault();
        $('#refresh').onclick = load;
        setInterval(() => document.hidden || load(), 60000);
        load();
    })();
</script>
@endsection
