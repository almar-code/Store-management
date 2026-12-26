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
                    <h3 style="font-size: 20px">التسويق <span class="orange-text">والعروض</span></h3>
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
                <select name="ad" aria-label="الإعلان">
                    <option value="">كل العروض</option>
                    @foreach ($ads as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            </div>
        </div>
    </form>

    <div class="grid-layout">
        <div class="panel">
            <div style="display: flex; justify-content: space-between">
                <div class="heading">القطع المباعة قبل الإعلان وأثناءه</div>
                <button type="button" class="back" id="back" hidden>كل العروض</button>
            </div>
            <div class="meta-row">
                @foreach ([['active_ads', 'إعلانات نشطة', '#149981'], ['discounts', 'خصومات سارية', '#367bd5'], ['views', 'مشاهدات الريلز', '#94a3b8'], ['revenue', 'مبيعات العروض', '#7954c5']] as [$key, $label, $color])
                    <div>
                        <div class="meta-title">{{ $label }}</div>
                        <div class="meta-value" style="color: {{ $color }}" data-card="{{ $key }}">{!! $textShimmer !!}</div>
                    </div>
                @endforeach
            </div>
            <div class="chart-lg"><canvas id="ads"></canvas><span class="shimmer shimmer-bars"></span></div>
            <div class="description">الأزرق أثناء الإعلان، والرمادي نفس عدد الأيام قبله. اضغط على إعلان لعرض أرقامه.</div>
        </div>

        <div class="panel panel-split">
            <div class="half">
                <div style="flex: 1; min-width: 0">
                    <div class="metric-top">
                        <div class="metric-number" data-card="pieces">{!! $textShimmer !!}</div>
                        <div class="metric-change" data-change="offers" dir="ltr"></div>
                    </div>
                    <div class="description">قطع بيعت ضمن العروض</div>
                    <div class="chart-sm named"><canvas id="offers"></canvas><span class="shimmer shimmer-line"></span></div>
                </div>
                <div style="flex: 1; min-width: 0">
                    <div class="metric-top">
                        <div class="metric-number" data-card="comments">{!! $textShimmer !!}</div>
                        <div class="metric-change" data-change="comments" dir="ltr"></div>
                    </div>
                    <div class="description">تعليقات الريلز</div>
                    <div class="chart-sm named"><canvas id="comments"></canvas><span class="shimmer shimmer-bars"></span></div>
                </div>
            </div>
            <div class="half">
                <div style="flex: 1">
                    <div class="heading">إشعارات الإعلانات</div>
                    <div class="metric-number" style="font-size: 32px; margin-top: 10px" data-card="read_rate">{!! $textShimmer !!}</div>
                    <div class="description">نسبة قراءة الإشعارات، وكم إشعاراً تبعه شراء من منتجات الإعلان.</div>
                </div>
                <div style="flex: 1.3; height: 150px; position: relative"><canvas id="notices"></canvas><span class="shimmer shimmer-bars"></span></div>
            </div>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="panel">
            <div class="heading">تفاعل الريلز</div>
            <div class="description">مجموع كل الريلز منذ نشرها</div>
            <div class="channel-grid">
                <div data-rows="actions">{!! $rowsShimmer !!}</div>
                <div class="donut-wrap"><canvas id="actions"></canvas><span class="shimmer shimmer-donut"></span></div>
            </div>
        </div>
        <div class="panel">
            <div class="heading">إحصائيات</div>
            <div class="description">الوضع الحالي، والإعلان ينتهي قريباً إذا بقي له 3 أيام أو أقل.</div>
            <div style="display: flex; justify-content: space-around; gap: 20px">
                @foreach ([['reels', 'عدد الريلز', 'camera-reels', '#149981'], ['ending_ads', 'تنتهي قريباً', 'hourglass-split', '#7954c5']] as [$key, $label, $icon, $color])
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
            <div class="description">حصة العروض من الإيرادات، والريلز المربوطة بمنتج</div>
            <div class="session-circles">
                @foreach (['offer_rate' => 'من الإيرادات', 'linked_rate' => 'ريلز بمنتج'] as $key => $label)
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
            <div class="heading">أكثر الريلز مشاهدة</div>
            <div class="description">الأزرق مشاهدات، والأخضر تفاعل. نسبة التفاعل من المشاهدات <b data-card="engage_rate">...</b></div>
            <div class="chart-lg"><canvas id="reels"></canvas><span class="shimmer shimmer-bars"></span></div>
        </div>
        <div class="panel">
            <div class="heading">أنواع الإعلانات</div>
            <div class="description">الإعلانات التي عُرضت في هذه الفترة</div>
            <div data-rows="types">{!! $rowsShimmer !!}</div>
        </div>
    </div>

    <div class="bottom-grid even">
        <div class="panel">
            <div class="heading">الخصومات السارية</div>
            <div class="description">نسبة الخصم والقطع المباعة منذ بدايته، والأقرب انتهاءً أولاً</div>
            <div data-rows="discounts">{!! $rowsShimmer !!}</div>
        </div>
        <div class="panel">
            <div class="heading">منتجات تستحق عرضاً</div>
            <div class="description">عليها مشاهدات وتفاعل كثير ومبيعاتها قليلة، وليست في عرض الآن</div>
            <div data-rows="suggestions">{!! $rowsShimmer !!}</div>
        </div>
    </div>
</div>
@endsection

@section('jsfile')
<script>
    (() => {
        const TYPES = { general: ['إعلان عام', '#149981'], product: ['إعلان منتج', '#7954c5'], image: ['إعلان خاص', '#94a3b8'], link: ['إعلان برابط', '#367bd5'] };
        const ACTIONS = { likes: ['الإعجابات', '#7954c5'], saves: ['الحفظ', '#149981'], shares: ['المشاركات', '#367bd5'], comments: ['التعليقات', '#e57991'] };
        // تدرج من الغامق للأعلى إلى الفاتح للأقل
        const PURPLES = ['#7954c5', '#8463ca', '#8e70cf', '#977dd4', '#a08ad8'];
        const $ = (selector) => document.querySelector(selector);
        const form = $('#filters');
        const format = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
        const sum = (values) => values.reduce((total, value) => total + value, 0);
        const cache = {};
        let period = 'year';
        let current;
        let ads = [];
        let reels = [];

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
        const names = { grid: { display: false }, border: { display: false }, ticks: { autoSkip: false, maxRotation: 0, font: { size: 10 }, callback(value) { return this.getLabelForValue(value).split(' '); } } };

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
                write(ctx, 'تفاعل', (left + right) / 2, (top + bottom) / 2 + 24, 12, '#94a3b8');
            },
        }];
        const charts = {
            ads: chart('ads', 'bar', [bars('قبل الإعلان', '#cbd5e1', '#94a3b8'), bars('أثناء الإعلان')], {
                interaction: hover,
                layout: { padding: { top: 20 } },
                datasets: { bar: { categoryPercentage: 0.55 } },
                scales: { x: names, y: dashed },
                plugins: { legend: { display: false }, tooltip: { rtl: true, callbacks: { afterBody: ([{ dataIndex }]) => [`المبيعات: ${format(ads[dataIndex].revenue)}`, `المدة: ${ads[dataIndex].dates}`] } } },
                onHover: (event, [item]) => event.native.target.style.cursor = item ? 'pointer' : '',
                onClick: (event, [item]) => item && choose(ads[item.index].id),
            }, onTop),
            offers: chart('offers', 'line', [line('قطع مباعة')], { interaction: hover, layout: { padding: 5 }, scales: { x: hidden, y: hidden } }),
            comments: chart('comments', 'bar', [bars('تعليقات')], { interaction: hover, layout: { padding: 5 }, scales: { x: hidden, y: hidden } }),
            notices: chart('notices', 'bar', [bars('الإشعارات')], { interaction: hover, layout: { padding: { top: 20 } }, scales: { x: names, y: hidden } }, onTop),
            actions: chart('actions', 'doughnut', donut({ spacing: 5, borderRadius: 4 }), { cutout: '68%' }, inCenter),
            reels: chart('reels', 'bar', [bars('المشاهدات'), bars('التفاعل', '#14b8a6', '#0d9488')], {
                interaction: hover,
                layout: { padding: { top: 20 } },
                datasets: { bar: { categoryPercentage: 0.55 } },
                scales: { x: names, y: dashed },
                plugins: { legend: { display: false }, tooltip: { rtl: true, callbacks: { afterBody: ([{ dataIndex }]) => `المنتج: ${reels[dataIndex].product ?? 'غير مربوط'}` } } },
            }, onTop),
            offer_rate: chart('offer_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
            linked_rate: chart('linked_rate', 'doughnut', donut(), { cutout: '70%', events: [] }),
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
                Object.assign(bar.firstChild.style, { width: item.value / max * 100 + '%', background: PURPLES[i] });
            });
        }

        const days = (count) => count.toLocaleString('ar-u-nu-latn', { style: 'unit', unit: 'day', unitDisplay: 'long' });

        // الضغط على إعلان يعرض أرقامه، ومرة ثانية يلغيه
        function choose(id) {
            form.ad.value = form.ad.value === String(id) ? '' : id;
            load();
        }

        function render(data) {
            document.querySelectorAll('[data-card]').forEach((card) => {
                card.textContent = format(data.cards[card.dataset.card]) + (card.dataset.card.endsWith('_rate') ? '%' : '');
            });
            form.from.value = data.from;
            form.to.value = data.to;

            document.querySelectorAll('[data-change]').forEach((element) => {
                const change = data.change[element.dataset.change];
                element.textContent = change === null ? '' : `${change < 0 ? '▼' : '▲'} ${format(Math.abs(change))}%`;
                element.style.color = change < 0 ? '#ef4444' : '#22c55e';
            });

            ads = data.ads;
            reels = data.reels;
            $('#back').hidden = !form.ad.value;
            const selected = (color, faded) => ads.map(({ id }) => !form.ad.value || form.ad.value === String(id) ? color : faded);
            charts.ads.data.datasets[1].backgroundColor = selected('#2f80ed', '#c7dcf9');
            draw('ads', { labels: ads.map(({ name }) => name), values: ads.map(({ earlier }) => earlier), second: ads.map(({ during }) => during) }, selected('#cbd5e1', '#eef2f6'));
            draw('offers', data.offers);
            draw('comments', data.comments);
            draw('notices', { labels: ['أُرسل', 'قُرئ', 'اشترى'], values: data.notices });
            draw('reels', { labels: reels.map(({ name }) => name), values: reels.map(({ views }) => views), second: reels.map(({ engagement }) => engagement) });
            for (const [id, color] of [['offer_rate', '#149981'], ['linked_rate', '#7954c5']]) {
                draw(id, { labels: [], values: [data.cards[id], 100 - data.cards[id]] }, [color, '#e5e7eb']);
            }

            const actions = Object.keys(ACTIONS);
            draw('actions', { labels: actions.map((key) => ACTIONS[key][0]), values: actions.map((key) => data.actions[key]) }, actions.map((key) => ACTIONS[key][1]));
            shares('actions', ACTIONS, data.actions);
            shares('types', TYPES, data.types);

            pills('discounts', data.discounts, ({ value, days: left, sold }) => `خصم ${value}% (بيع ${format(sold)}، ${left ? 'باقي ' + days(left) : 'ينتهي اليوم'})`);
            pills('suggestions', data.suggestions, ({ value, sold }) => `اهتمام ${format(value)} (مبيعات ${format(sold)})`);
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
                const response = await fetch('/reports/marketing?' + key, { headers: { Accept: 'application/json' }, cache: 'no-store' });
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
        $('#back').onclick = () => choose(form.ad.value);
        form.onchange = ({ target }) => target.type === 'date' ? form.from.value && form.to.value && setPeriod(null) : load();
        form.onsubmit = (event) => event.preventDefault();
        $('#refresh').onclick = load;
        setInterval(() => document.hidden || load(), 60000);
        load();
    })();
</script>
@endsection
