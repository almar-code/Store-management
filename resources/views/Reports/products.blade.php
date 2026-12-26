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
    .dash .pill > :first-child { flex: none; width: 135px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dash .pill .bar { flex: 1; min-width: 0; height: 26px; margin: 0; background: none; }
    .dash .pill span { min-width: max-content; padding: 0 12px; border-radius: 13px; color: #fff; font-size: 12px; line-height: 26px; text-align: left; white-space: nowrap; }
    .dash .pill:hover span { filter: brightness(.92); }
    .dash [data-rows="colors"] .bar span { box-shadow: 0 0 0 1px #cbd5e1; }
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
                    <h3 style="font-size: 20px">أداء <span class="orange-text">المنتجات</span></h3>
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
                <select name="category" aria-label="الفئة">
                    <option value="">كل الفئات</option>
                    @foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
                <select name="product" aria-label="المنتج">
                    <option value="">كل المنتجات</option>
                    @foreach ($products as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            </div>
        </div>
    </form>

    <div class="grid-layout">
        <div class="panel">
            <div style="display: flex; justify-content: space-between">
                <div class="heading">المنتجات الأكثر مبيعاً</div>
                <button type="button" class="back" id="back" hidden>كل المنتجات</button>
            </div>
            <div class="meta-row">
                @foreach ([['products', 'المنتجات', '#149981'], ['unsold', 'لم تُبع', '#367bd5'], ['price', 'متوسط سعر البيع', '#94a3b8'], ['revenue', 'الإيرادات', '#7954c5']] as [$key, $label, $color])
                    <div>
                        <div class="meta-title">{{ $label }}</div>
                        <div class="meta-value" style="color: {{ $color }}" data-card="{{ $key }}">{!! $textShimmer !!}</div>
                    </div>
                @endforeach
            </div>
            <div class="chart-lg"><canvas id="top"></canvas><span class="shimmer shimmer-bars"></span></div>
            <div class="description">عدد القطع المباعة. اضغط على منتج لعرض ألوانه ومقاساته وأرقامه.</div>
        </div>

        <div class="panel panel-split">
            <div class="half">
                <div style="flex: 1; min-width: 0">
                    <div class="metric-top">
                        <div class="metric-number" data-card="pieces">{!! $textShimmer !!}</div>
                        <div class="metric-change" id="change" dir="ltr"></div>
                    </div>
                    <div class="description">القطع المباعة</div>
                    <div class="chart-sm named"><canvas id="sales"></canvas><span class="shimmer shimmer-line"></span></div>
                </div>
                <div style="flex: 1; min-width: 0">
                    <div class="metric-number" id="topSize" dir="ltr" style="text-align: right">{!! $textShimmer !!}</div>
                    <div class="description">المقاسات الأكثر مبيعاً</div>
                    <div class="chart-sm named"><canvas id="sizes"></canvas><span class="shimmer shimmer-bars"></span></div>
                </div>
            </div>
            <div class="half">
                <div style="flex: 1">
                    <div class="heading">من المشاهدة إلى الشراء</div>
                    <div class="metric-number" style="font-size: 32px; margin-top: 10px" data-card="buy_rate">{!! $textShimmer !!}</div>
                    <div class="description">نسبة المبيعات من المشاهدات منذ البداية.</div>
                </div>
                <div style="flex: 1.3; height: 150px; position: relative"><canvas id="journey"></canvas><span class="shimmer shimmer-bars"></span></div>
            </div>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="panel">
            <div class="heading">الألوان الأكثر مبيعاً</div>
            <div class="description">القطع المباعة من كل لون في هذه الفترة</div>
            <div class="channel-grid">
                <div data-rows="colors">{!! $rowsShimmer !!}</div>
                <div class="donut-wrap"><canvas id="colors"></canvas><span class="shimmer shimmer-donut"></span></div>
            </div>
        </div>
        <div class="panel">
            <div class="heading">إحصائيات</div>
            <div class="description">التقييمات والمقاسات المباعة في هذه الفترة.</div>
            <div style="display: flex; justify-content: space-around; gap: 20px">
                @foreach ([['stars', 'متوسط النجوم', 'star', '#149981'], ['sizes', 'مقاسات بيعت', 'rulers', '#7954c5']] as [$key, $label, $icon, $color])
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
            <div class="description">المنتجات التي بيعت، وحصة أفضل 3 منتجات من القطع</div>
            <div class="session-circles">
                @foreach (['sold_rate' => 'منتجات بيعت', 'top_rate' => 'أفضل 3'] as $key => $label)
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
            <div class="heading">أداء الأقسام</div>
            <div class="description">القطع المباعة من كل قسم في هذه الفترة</div>
            <div class="chart-lg"><canvas id="sections"></canvas><span class="shimmer shimmer-bars"></span></div>
        </div>
        <div class="panel">
            <div class="heading">تصنيف أداء المنتجات</div>
            <div class="description">آخر تحليل من صفحة أداء المنتجات</div>
            <div data-rows="statuses">{!! $rowsShimmer !!}</div>
        </div>
    </div>

    <div class="bottom-grid even">
        <div class="panel">
            <div class="heading">أعلى 5 منتجات إيراداً</div>
            <div class="description">الإيرادات وعدد القطع في هذه الفترة</div>
            <div data-rows="earners">{!! $rowsShimmer !!}</div>
        </div>
        <div class="panel">
            <div class="heading">منتجات لم تُبع</div>
            <div class="description">بدون مبيعات في هذه الفترة، والأكثر مشاهدة أولاً</div>
            <div data-rows="unsold">{!! $rowsShimmer !!}</div>
        </div>
    </div>
</div>
@endsection

@section('jsfile')
<script>
    (() => {
        const STATUSES = @json(array_map(fn ($status) => [$status['label'], $status['color']], config('product_performance.statuses')));
        // تدرج من الغامق للأعلى إلى الفاتح للأقل
        const PURPLES = ['#7954c5', '#8463ca', '#8e70cf', '#977dd4', '#a08ad8'];
        const $ = (selector) => document.querySelector(selector);
        const form = $('#filters');
        const format = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
        const sum = (values) => values.reduce((total, value) => total + value, 0);
        const cache = {};
        let period = 'year';
        let current;
        let top = [];

        const chart = (id, type, datasets, options = {}, plugins = []) => new Chart($('#' + id), {
            type,
            plugins,
            data: { labels: [], datasets },
            // الحركة في الارتفاع فقط حتى لا تنزلق الرسوم من الجانب
            options: { responsive: true, maintainAspectRatio: false, animations: { x: { duration: 0 }, width: { duration: 0 }, ...(type === 'doughnut' && { y: { duration: 0 } }) }, plugins: { legend: { display: false }, tooltip: { rtl: true } }, ...options },
        });
        // خط أخضر ناعم وأعمدة زرقاء رفيعة، نفس مخططات الرئيسية
        const line = (label) => ({ label, data: [], borderColor: '#14b8a6', backgroundColor: 'rgba(20,184,166,0.15)', fill: true, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 5 });
        const bars = (label, color = '#2f80ed', hover = '#1b66cc') => ({ label, data: [], backgroundColor: color, hoverBackgroundColor: hover, borderRadius: 6, maxBarThickness: 16 });
        const donut = (options) => [{ data: [], borderWidth: 0, ...options }];
        const hover = { mode: 'index', intersect: false };
        const dashed = { border: { display: false, dash: [4, 4] }, beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 6 } };
        const hidden = { display: false, beginAtZero: true };
        // أسماء الأعمدة تحتها، كل كلمة في سطر
        const names = { grid: { display: false }, border: { display: false }, ticks: { autoSkip: false, maxRotation: 0, font: { size: 10 }, callback(value) { return this.getLabelForValue(value).split(' ').slice(0, 4); } } };

        const write = (ctx, text, x, y, size, color = '#1f2937') => {
            ctx.font = `700 ${size}px ${Chart.defaults.font.family}`;
            ctx.fillStyle = color;
            ctx.textAlign = 'center';
            ctx.fillText(text, x, y);
        };
        // العدد فوق كل عمود، والمجموع في وسط الدائرة
        const onTop = [{
            afterDatasetsDraw: (chart) => chart.data.datasets.forEach((set, n) => chart.getDatasetMeta(n).data.forEach((bar, i) => write(chart.ctx, format(set.data[i]), bar.x, bar.y - 6, 11))),
        }];
        const inCenter = [{
            afterDatasetsDraw({ ctx, data, chartArea: { left, right, top, bottom } }) {
                write(ctx, format(sum(data.datasets[0].data)), (left + right) / 2, (top + bottom) / 2 + 4, 26);
                write(ctx, 'قطعة', (left + right) / 2, (top + bottom) / 2 + 24, 12, '#94a3b8');
            },
        }];
        const charts = {
            top: chart('top', 'bar', [bars('القطع')], {
                interaction: hover,
                layout: { padding: { top: 20 } },
                scales: { x: names, y: dashed },
                plugins: { legend: { display: false }, tooltip: { rtl: true, callbacks: { afterBody: ([{ dataIndex }]) => `الإيرادات: ${format(top[dataIndex].revenue)}` } } },
                onHover: (event, [item]) => event.native.target.style.cursor = item ? 'pointer' : '',
                onClick: (event, [item]) => item && choose(top[item.index].id),
            }, onTop),
            sales: chart('sales', 'line', [line('القطع')], { interaction: hover, layout: { padding: 5 }, scales: { x: hidden, y: hidden } }),
            sizes: chart('sizes', 'bar', [bars('القطع')], { interaction: hover, layout: { padding: { top: 20 } }, scales: { x: names, y: hidden } }, onTop),
            journey: chart('journey', 'bar', [bars('العدد')], { interaction: hover, layout: { padding: { top: 20 } }, scales: { x: names, y: hidden } }, onTop),
            // إطار رمادي حتى يظهر اللون الأبيض
            colors: chart('colors', 'doughnut', donut({ spacing: 5, borderRadius: 4, borderWidth: 1, borderColor: '#cbd5e1' }), { cutout: '68%' }, inCenter),
            sections: chart('sections', 'bar', [bars('القطع')], { interaction: hover, layout: { padding: { top: 20 } }, scales: { x: names, y: dashed } }, onTop),
            sold_rate: chart('sold_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
            top_rate: chart('top_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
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

        // أشرطة بنفسجية، الطول مقارنة بالأعلى
        function pills(id, list, text) {
            const max = Math.max(...list.map(({ value }) => value));
            const box = $(`[data-rows="${id}"]`);
            box.innerHTML = list.length
                ? '<div class="pill"><div></div><div class="bar"><span></span></div></div>'.repeat(list.length)
                : '<div class="description">لا توجد بيانات</div>';
            list.forEach((item, i) => {
                const [title, bar] = box.children[i].children;
                title.textContent = title.title = item.name;
                bar.firstChild.textContent = text(item);
                Object.assign(bar.firstChild.style, { width: (max ? item.value / max * 100 : 0) + '%', background: PURPLES[i] });
            });
        }

        // الأسماء والقطع بالشكل الذي تحتاجه المخططات
        const pieces = (list) => ({ labels: list.map(({ name }) => name), values: list.map(({ value }) => Number(value)) });

        // الضغط على منتج يعرض أرقامه، ومرة ثانية يلغيه
        function choose(id) {
            form.product.value = form.product.value === String(id) ? '' : id;
            load();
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

            top = data.top;
            $('#back').hidden = !form.product.value;
            $('#topSize').textContent = data.sizes[0]?.name ?? '-';
            draw('top', pieces(top), top.map(({ id }) => !form.product.value || form.product.value === String(id) ? '#2f80ed' : '#c7dcf9'));
            draw('sales', data.sales);
            draw('sizes', pieces(data.sizes));
            draw('sections', pieces(data.sections));
            draw('journey', { labels: ['مشاهدة', 'سلة', 'شراء'], values: data.journey });
            for (const [id, color] of [['sold_rate', '#149981'], ['top_rate', '#7954c5']]) {
                draw(id, { labels: [], values: [data.cards[id], 100 - data.cards[id]] }, [color, '#e5e7eb']);
            }

            const colors = pieces(data.colors);
            const codes = data.colors.map(({ code }) => /^#?[0-9a-f]{6}$/i.test(code) ? '#' + code.replace('#', '') : '#94a3b8');
            draw('colors', colors, codes);
            shares('colors', Object.fromEntries(colors.labels.map((name, i) => ['c' + i, [name, codes[i]]])), Object.fromEntries(colors.values.map((value, i) => ['c' + i, value])));
            shares('statuses', STATUSES, data.statuses);

            pills('earners', data.earners, ({ value, count }) => `${format(value)} (${format(count)} قطعة)`);
            pills('unsold', data.unsold, ({ value, count }) => `مشاهدات ${format(value)} (سلة ${format(count)})`);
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
                const response = await fetch('/reports/products?' + key, { headers: { Accept: 'application/json' }, cache: 'no-store' });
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
        form.category.addEventListener('change', () => form.product.value = '');
        $('#back').onclick = () => choose(form.product.value);
        form.onchange = ({ target }) => target.type === 'date' ? form.from.value && form.to.value && setPeriod(null) : load();
        form.onsubmit = (event) => event.preventDefault();
        $('#refresh').onclick = load;
        setInterval(() => document.hidden || load(), 60000);
        load();
    })();
</script>
@endsection
