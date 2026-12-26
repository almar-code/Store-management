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
                    <h3 style="font-size: 20px">الإيرادات <span class="orange-text">والطلبات</span></h3>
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
                <select name="status" aria-label="حالة الطلب">
                    <option value="">كل الحالات</option>
                    @foreach ($statuses as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
                <select name="category" aria-label="الفئة">
                    <option value="">كل الفئات</option>
                    @foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            </div>
        </div>
    </form>

    <div class="grid-layout">
        <div class="panel">
            <div class="heading">الإيرادات مقارنة بالفترة السابقة</div>
            <div class="meta-row">
                @foreach ([['paid_orders', 'الطلبات المدفوعة', '#14b8a6'], ['unpaid', 'غير المحصّل', '#0984e3'], ['average', 'متوسط الطلب', '#9b92aa'], ['revenue', 'الإيرادات', '#6c5ce7']] as [$key, $label, $color])
                    <div>
                        <div class="meta-title">{{ $label }}</div>
                        <div class="meta-value" style="color: {{ $color }}" data-card="{{ $key }}">{!! $textShimmer !!}</div>
                    </div>
                @endforeach
            </div>
            <div class="chart-lg"><canvas id="revenue"></canvas><span class="shimmer shimmer-line"></span></div>
        </div>

        <div class="panel panel-split">
            <div class="half">
                <div style="flex: 1; min-width: 0">
                    <div class="metric-top">
                        <div class="metric-number" data-card="orders">{!! $textShimmer !!}</div>
                        <div class="metric-change" id="change" dir="ltr"></div>
                    </div>
                    <div class="description">إجمالي الطلبات</div>
                    <div class="chart-sm named"><canvas id="orders"></canvas><span class="shimmer shimmer-line"></span></div>
                </div>
                <div style="flex: 1; min-width: 0">
                    <div class="metric-number" data-card="sold">{!! $textShimmer !!}</div>
                    <div class="description">إجمالي المنتجات المباعة حسب الفئة</div>
                    <div class="chart-sm named"><canvas id="categories"></canvas><span class="shimmer shimmer-bars"></span></div>
                </div>
            </div>
            <div class="half">
                <div style="flex: 1">
                    <div class="heading">المحصّل وغير المحصّل</div>
                    <div class="metric-number" style="font-size: 32px; margin-top: 10px" data-card="collect_rate">{!! $textShimmer !!}</div>
                    <div class="description">نسبة التحصيل من قيمة المبيعات. البنفسجي مدفوع، والرمادي بانتظار الدفع.</div>
                </div>
                <div style="flex: 1.3; height: 150px; position: relative"><canvas id="collection"></canvas><span class="shimmer shimmer-bars"></span></div>
            </div>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="panel">
            <div class="heading">حالة الطلبات</div>
            <div class="channel-grid">
                <div data-rows="statuses">{!! $rowsShimmer !!}</div>
                <div class="donut-wrap"><canvas id="statuses"></canvas><span class="shimmer shimmer-donut"></span></div>
            </div>
        </div>
        <div class="panel">
            <div class="heading">إحصائيات</div>
            <div class="description">الطلبات المكتملة والملغاة في هذه الفترة.</div>
            <div style="display: flex; justify-content: space-around; gap: 20px">
                @foreach ([['completed', 'المكتملة', 'bag-check', '#14b8a6'], ['cancelled', 'الملغاة', 'bag-x', '#6c5ce7']] as [$key, $label, $icon, $color])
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
            <div class="heading">الأداء</div>
            <div class="description">النسبة من إجمالي الطلبات</div>
            <div class="session-circles">
                @foreach (['cancel_rate' => 'الإلغاء', 'complete_rate' => 'الاكتمال'] as $key => $label)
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
            <div class="heading">طرق الدفع</div>
            <div class="description">المبالغ المحصّلة بكل طريقة، بقيمة الطلب كاملاً</div>
            <div class="channel-grid">
                <div data-rows="methods">{!! $rowsShimmer !!}</div>
                <div class="donut-wrap"><canvas id="methods"></canvas><span class="shimmer shimmer-donut"></span></div>
            </div>
        </div>
        <div class="panel">
            <div class="heading">حالة الدفع</div>
            <div class="description">عدد الطلبات في كل حالة دفع</div>
            <div data-rows="payments">{!! $rowsShimmer !!}</div>
        </div>
    </div>
</div>
@endsection

@section('jsfile')
<script>
    (() => {
        const STATUSES = @json($statuses);
        const PAYMENTS = @json(App\Models\Order::PAYMENT_STATUSES);
        const METHODS = @json(array_map(fn ($method) => $method['label'], App\Models\Payment::PROVIDERS));
        // نفس ألوان مخططات الرئيسية
        const COLORS = {
            pending: '#9b92aa', processing: '#6c5ce7', ready: '#a29bfe', shipped: '#3b82f6', completed: '#14b8a6',
            cancelled: '#0ea5e9', refunded: '#74b9ff', paid: '#14b8a6', failed: '#0ea5e9',
            cash: '#14b8a6', wallet: '#6c5ce7', bank_account: '#3b82f6', bank_transfer: '#0ea5e9', stripe: '#9b92aa',
        };
        const UNITS = { hour: 'الساعات', day: 'الأيام', month: 'الأشهر' };
        const $ = (selector) => document.querySelector(selector);
        const form = $('#filters');
        const format = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
        const cache = {};
        let period = 'year';
        let current;

        const chart = (id, type, datasets, options = {}) => new Chart($('#' + id), {
            type,
            data: { labels: [], datasets },
            // الحركة في الارتفاع فقط حتى لا تنزلق الرسوم من الجانب
            options: { responsive: true, maintainAspectRatio: false, animations: { x: { duration: 0 }, ...(type === 'doughnut' && { y: { duration: 0 } }) }, plugins: { legend: { display: false }, tooltip: { rtl: true } }, ...options },
        });
        const line = (color, fill, label) => ({ label, data: [], borderColor: color, backgroundColor: fill, fill: true, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 5 });
        const bars = (color, hover, label) => ({ label, data: [], backgroundColor: color, hoverBackgroundColor: hover, borderRadius: 4, maxBarThickness: 30 });
        const donut = () => [{ data: [], borderWidth: 0 }];
        const hover = { mode: 'index', intersect: false };
        const hidden = { display: false, beginAtZero: true };
        // أسماء الأعمدة تحتها، كل كلمة في سطر
        const names = { grid: { display: false }, border: { display: false }, ticks: { autoSkip: false, maxRotation: 0, font: { size: 10 }, callback(value) { return this.getLabelForValue(value).split(' '); } } };

        const charts = {
            revenue: chart('revenue', 'line', [line('#14b8a6', 'rgba(20,184,166,0.15)', 'هذه الفترة'), line('#0984e3', 'rgba(9,132,227,0.15)', 'الفترة السابقة')], {
                interaction: hover,
                scales: {
                    x: { title: { display: true, font: { size: 14, weight: 'bold' } }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                    y: { beginAtZero: true, ticks: { maxTicksLimit: 7 } },
                },
            }),
            orders: chart('orders', 'line', [line('#14b8a6', 'rgba(20,184,166,0.15)')], { interaction: hover, scales: { x: hidden, y: hidden } }),
            categories: chart('categories', 'bar', [bars('#2f80ed', '#1b66cc')], { interaction: hover, scales: { x: names, y: hidden } }),
            collection: chart('collection', 'bar', [bars('#6c5ce7', '#5546d6', 'المحصّل'), bars('#9b92aa', '#857b96', 'غير المحصّل')], { interaction: hover, scales: { x: hidden, y: hidden } }),
            statuses: chart('statuses', 'doughnut', donut(), { cutout: '65%' }),
            methods: chart('methods', 'doughnut', donut(), { cutout: '65%' }),
            cancel_rate: chart('cancel_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
            complete_rate: chart('complete_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
        };

        function draw(id, { labels, values, second }, colors) {
            const { data } = charts[id];
            data.labels = labels;
            data.datasets[0].data = values;
            if (second) data.datasets[1].data = second;
            if (colors) data.datasets[0].backgroundColor = colors;
            charts[id].update();
        }

        // صفوف الاسم والعدد مع الشريط، نفس تصميم حالة الطلبات في الرئيسية
        function rows(id, { labels, values }, colors) {
            const box = $(`[data-rows="${id}"]`);
            const total = values.reduce((sum, value) => sum + value, 0);

            if (box.children.length !== labels.length * 2 || box.querySelector('.shimmer')) {
                box.innerHTML = labels.length
                    ? '<div class="channel-item"><div></div><div></div></div><div class="bar"><span style="width: 0"></span></div>'.repeat(labels.length)
                    : '<div class="description">لا توجد بيانات في هذه الفترة</div>';
                box.offsetWidth; // حتى يتحرك الشريط من الصفر
            }
            labels.forEach((label, i) => {
                const [name, count] = box.children[i * 2].children;
                const share = values[i] / total * 100;
                name.textContent = label;
                count.textContent = `${format(values[i])} (${Math.round(share)}%)`;
                Object.assign(box.children[i * 2 + 1].firstChild.style, { width: share + '%', background: colors[i] });
            });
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

            charts.revenue.options.scales.x.title.text = UNITS[data.revenue.unit];
            draw('revenue', data.revenue);
            draw('orders', data.orders);
            draw('collection', data.collection);
            for (const [id, color] of [['cancel_rate', '#3b82f6'], ['complete_rate', '#14b8a6']]) {
                draw(id, { labels: [], values: [data.cards[id], 100 - data.cards[id]] }, [color, '#e5e7eb']);
            }
            draw('categories', data.categories);

            for (const [id, names] of [['statuses', STATUSES], ['methods', METHODS], ['payments', PAYMENTS]]) {
                const keys = Object.keys(names).filter((key) => data[id][key]);
                const series = { labels: keys.map((key) => names[key]), values: keys.map((key) => data[id][key]) };
                const colors = keys.map((key) => COLORS[key]);
                if (charts[id]) draw(id, series, colors);
                rows(id, series, colors);
            }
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
                const response = await fetch('/reports/dashboard?' + key, { headers: { Accept: 'application/json' }, cache: 'no-store' });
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
        form.onchange = ({ target }) => target.type === 'date' ? form.from.value && form.to.value && setPeriod(null) : load();
        form.onsubmit = (event) => event.preventDefault();
        $('#refresh').onclick = load;
        setInterval(() => document.hidden || load(), 60000);
        load();
    })();
</script>
@endsection
