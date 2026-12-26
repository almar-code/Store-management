<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// داشبورد العملاء وتفاعلاتهم
class CustomerDashboardController extends Controller
{
    // العميل خامل إذا لم يطلب خلال هذه المدة، والسلة متروكة بعد يومين مثل أمر التذكير
    private const INACTIVE_DAYS = 60;
    private const ABANDONED_DAYS = 2;

    public const NO_ADDRESS = 'بدون عنوان';

    // العنوان يُحفظ بلغة التطبيق، فنجمع الاسم العربي والإنجليزي في اسم واحد. أضف هنا أي اسم جديد
    private const PLACES = [
        'saudi arabia' => 'السعودية', 'المملكة العربية السعودية' => 'السعودية', 'yemen' => 'اليمن',
        'united arab emirates' => 'الإمارات', 'الإمارات العربية المتحدة' => 'الإمارات', 'kuwait' => 'الكويت',
        'qatar' => 'قطر', 'bahrain' => 'البحرين', 'oman' => 'عُمان', 'عمان' => 'عُمان', 'سلطنة عمان' => 'عُمان',
        'egypt' => 'مصر', 'jordan' => 'الأردن', 'iraq' => 'العراق', 'turkey' => 'تركيا', 'türkiye' => 'تركيا', 'germany' => 'ألمانيا',
        'riyadh' => 'الرياض', 'jeddah' => 'جدة', 'mecca' => 'مكة', 'makkah' => 'مكة', 'مكة المكرمة' => 'مكة',
        'medina' => 'المدينة المنورة', 'dammam' => 'الدمام', 'khobar' => 'الخبر', 'al khobar' => 'الخبر',
        "sana'a" => 'صنعاء', 'sanaa' => 'صنعاء', 'aden' => 'عدن', 'taiz' => 'تعز', "ta'izz" => 'تعز', 'ibb' => 'إب',
        'al hudaydah' => 'الحديدة', 'hodeidah' => 'الحديدة', 'mukalla' => 'المكلا', 'al mukalla' => 'المكلا',
        'dubai' => 'دبي', 'abu dhabi' => 'أبو ظبي', 'أبوظبي' => 'أبو ظبي', 'sharjah' => 'الشارقة',
        'doha' => 'الدوحة', 'manama' => 'المنامة', 'muscat' => 'مسقط', 'cairo' => 'القاهرة', 'amman' => 'عمّان',
    ];

    // الصفحة تفتح مباشرة بدون استعلامات الأرقام، ثم تطلب بياناتها JSON من نفس الرابط
    public function index(Request $request)
    {
        if (!$request->expectsJson()) {
            return view('Reports.customers');
        }

        $filters = $request->validate([
            'period'  => ['nullable', Rule::in(['day', 'week', 'month', 'year'])],
            'from'    => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after:2020-01-01'],
            'to'      => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after_or_equal:from'],
            'country' => ['nullable', 'string', 'max:255'],
            'city'    => ['nullable', 'string', 'max:255'],
        ]);

        // اليوم، آخر 7 أيام، آخر 30 يوماً، آخر 12 شهراً، أو تاريخ مخصص
        [$from, $to] = match ($filters['period'] ?? null) {
            'day'   => [today(), today()],
            'week'  => [today()->subDays(6), today()],
            'month' => [today()->subDays(29), today()],
            'year'  => [today()->startOfMonth()->subMonths(11), today()],
            default => [Carbon::parse($filters['from']), Carbon::parse($filters['to'])],
        };

        return response()->json($this->data($from, $to->endOfDay(), $filters['country'] ?? null, $filters['city'] ?? null));
    }

    private function data(Carbon $from, Carbon $to, ?string $country, ?string $city): array
    {
        $everyone = $this->customers($from, $to);
        $inCountry = $country ? $everyone->where('country', $country) : $everyone;
        $customers = $city ? $inCountry->where('city', $city) : $inCountry;

        // جداول التفاعل تتبع الدولة أو المدينة المختارة
        $filter = fn ($query, string $column = 'customer_id') => $query->when($country, fn ($q) => $q->whereIn($column, $customers->pluck('customer_id')));
        $table = fn (string $name) => $filter(DB::table($name));

        // نفس الطول قبل هذه الفترة مباشرة للمقارنة
        $new = $this->series($table('customers'), $from, $to);
        $size = count($new['values']);
        $shift = fn ($date) => $new['unit'] === 'month' ? $date->copy()->subMonthsNoOverflow($size) : $date->copy()->subDays((int) $from->diffInDays($to) + 1);
        $newCount = array_sum($new['values']);
        $previous = array_sum($this->series($table('customers'), $shift($from), $shift($to))['values']);

        $interactions = [
            'favorites'        => $this->series($table('favorites'), $from, $to),
            'cart'             => $this->series($filter(DB::table('cart_items')->join('carts', 'cart_items.cart_id', '=', 'carts.cart_id'), 'carts.customer_id'), $from, $to, 'cart_items.created_at'),
            'product_comments' => $this->series($table('product_comments'), $from, $to),
            'video_comments'   => $this->series($table('video_comments'), $from, $to),
        ];

        $total = $customers->count();
        $buyers = $customers->where('period_orders', '>', 0)->count();
        $payers = $customers->where('period_spent', '>', 0);
        $ordered = $customers->where('orders', '>', 0)->count();
        $reviews = $this->reviews($table('product_comments')->whereBetween('created_at', [$from, $to]));
        $carts = $this->abandonedCarts($filter(DB::table('carts'), 'carts.customer_id'));
        $percent = fn ($part, $whole) => $whole ? round($part / $whole * 100, 1) : 0;

        return [
            'from'  => $from->toDateString(),
            'to'    => $to->toDateString(),
            'cards' => [
                'total'         => $total,
                'new'           => $newCount,
                'buyers'        => $buyers,
                'orders'        => (int) $customers->sum('period_orders'),
                'revenue'       => round($payers->sum('period_spent'), 2),
                'average'       => round($payers->avg('period_spent') ?? 0, 2),
                'order_rate'    => $percent($ordered, $total),
                'stars'         => $reviews['stars'],
                'comments'      => $reviews['total'],
                'positive_rate' => $percent($reviews['positive'], $reviews['total']),
                'negative_rate' => $percent($reviews['negative'], $reviews['total']),
                'carts'         => $carts->count(),
                'carts_value'   => round($carts->sum('value'), 2),
            ],
            'change'    => $previous ? round(($newCount - $previous) / $previous * 100, 1) : null,
            'countries' => $this->places($everyone, 'country'),
            'cities'    => $country ? $this->places($inCountry, 'city') : [],
            'new'       => $new,
            'buyers'    => $this->series($this->validOrders($table('orders')), $from, $to, 'created_at', 'COUNT(DISTINCT customer_id)'),
            'journey'   => [
                'labels' => ['سجّل', 'تفاعل', 'طلب', 'كرر الطلب'],
                'values' => [$total, $customers->where('interacted', 1)->count(), $ordered, $customers->where('orders', '>', 1)->count()],
            ],
            'types'        => $customers->countBy(fn ($customer) => $this->type($customer)),
            'interactions' => $interactions,
            'top'          => $payers->sortByDesc('period_spent')->take(5)->values()
                ->map(fn ($customer) => ['name' => $customer->name, 'value' => (float) $customer->period_spent, 'count' => (int) $customer->period_orders]),
            'carts'        => $carts->take(5)->values(),
        ];
    }

    /**
     * صف لكل عميل: عنوانه الافتراضي وطلباته وهل تفاعل مع المتجر
     */
    private function customers(Carbon $from, Carbon $to): Collection
    {
        $period = 'created_at BETWEEN ? AND ?';
        $orders = $this->validOrders(DB::table('orders'))
            ->groupBy('customer_id')
            ->selectRaw("customer_id, COUNT(*) AS orders, MAX(created_at) AS last_order, SUM($period) AS period_orders,
                SUM(CASE WHEN payment_status = 'paid' AND $period THEN total_price ELSE 0 END) AS period_spent", [$from, $to, $from, $to]);

        return DB::table('customers AS c')
            ->leftJoin('customer_addresses AS a', 'a.address_id', '=', DB::raw('(SELECT address_id FROM customer_addresses
                WHERE customer_id = c.customer_id ORDER BY is_default DESC, address_id LIMIT 1)'))
            ->leftJoinSub($orders, 'o', 'o.customer_id', '=', 'c.customer_id')
            ->selectRaw('c.customer_id, c.name, a.country, a.city, o.orders, o.last_order, o.period_orders, o.period_spent,
                (o.orders IS NOT NULL
                    OR EXISTS (SELECT 1 FROM favorites WHERE customer_id = c.customer_id)
                    OR EXISTS (SELECT 1 FROM carts JOIN cart_items USING (cart_id) WHERE carts.customer_id = c.customer_id)
                    OR EXISTS (SELECT 1 FROM product_comments WHERE customer_id = c.customer_id)
                    OR EXISTS (SELECT 1 FROM video_comments WHERE customer_id = c.customer_id)) AS interacted')
            ->get()
            ->each(function ($customer) {
                $customer->country = $this->place($customer->country);
                $customer->city = $this->place($customer->city);
            });
    }

    // الطلبات بدون الملغاة والمسترجعة
    private function validOrders($query)
    {
        return $query->whereNotIn('status', ['cancelled', 'refunded']);
    }

    // يحذف التشكيل والمسافات ثم يوحّد الاسم
    private function place(?string $name): string
    {
        $name = trim(preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $name ?? ''));

        return self::PLACES[mb_strtolower($name)] ?? ($name ?: self::NO_ADDRESS);
    }

    /**
     * عدد العملاء والطلبات والإيرادات لكل دولة أو مدينة، ومع الدولة أكبر مدنها
     */
    private function places(Collection $customers, string $key): Collection
    {
        return $customers->groupBy($key)
            ->map(fn ($group, $name) => [
                'name'      => $name,
                'customers' => $group->count(),
                'orders'    => (int) $group->sum('period_orders'),
                'revenue'   => round($group->sum('period_spent'), 2),
                'cities'    => $key === 'country' && $name !== self::NO_ADDRESS ? $group->countBy('city')->sortDesc()->take(5) : [],
            ])
            ->sortByDesc('customers')
            ->values();
    }

    private function type(object $customer): string
    {
        return match (true) {
            !$customer->orders => 'none',
            Carbon::parse($customer->last_order)->lt(now()->subDays(self::INACTIVE_DAYS)) => 'inactive',
            $customer->orders > 1 => 'repeat',
            default => 'new',
        };
    }

    /**
     * متوسط النجوم وعدد التعليقات الإيجابية والسلبية، بنفس قاعدة ProductStatService
     */
    private function reviews($query): array
    {
        $groups = $query->groupBy('stars', 'mood')->selectRaw('stars, LOWER(TRIM(sentiment)) AS mood, COUNT(*) AS total')->get();
        $total = $groups->sum('total');
        $mood = fn ($group) => match (true) {
            in_array($group->mood, ['positive', 'إيجابي', 'ايجابي'], true) => 'positive',
            in_array($group->mood, ['negative', 'سلبي'], true) => 'negative',
            $group->stars >= 4 => 'positive',
            $group->stars <= 2 => 'negative',
            default => 'neutral',
        };

        return [
            'total'    => $total,
            'stars'    => $total ? round($groups->sum(fn ($group) => $group->stars * $group->total) / $total, 1) : 0,
            'positive' => $groups->filter(fn ($group) => $mood($group) === 'positive')->sum('total'),
            'negative' => $groups->filter(fn ($group) => $mood($group) === 'negative')->sum('total'),
        ];
    }

    /**
     * السلات التي لم يُكمل أصحابها الطلب، الأعلى قيمة أولاً
     */
    private function abandonedCarts($query): Collection
    {
        return $query
            ->join('customers', 'carts.customer_id', '=', 'customers.customer_id')
            ->join('cart_items', 'carts.cart_id', '=', 'cart_items.cart_id')
            ->join('products', 'cart_items.product_id', '=', 'products.p_id')
            ->where('carts.updated_at', '<=', now()->subDays(self::ABANDONED_DAYS))
            ->whereNotExists(fn ($q) => $q->from('orders')
                ->whereColumn('orders.customer_id', 'carts.customer_id')
                ->whereColumn('orders.created_at', '>=', 'carts.updated_at'))
            ->groupBy('carts.cart_id', 'customers.name', 'carts.updated_at')
            ->selectRaw('customers.name, carts.updated_at, SUM(cart_items.quantity * products.p_price) AS value')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($cart) => ['name' => $cart->name, 'value' => (float) $cart->value, 'count' => (int) Carbon::parse($cart->updated_at)->diffInDays(now())]);
    }

    /**
     * العدد حسب الساعة أو اليوم أو الشهر بحسب طول الفترة، والفترات بدون بيانات تظهر صفراً
     */
    private function series($query, Carbon $from, Carbon $to, string $column = 'created_at', string $count = 'COUNT(*)'): array
    {
        $days = $from->diffInDays($to);
        [$unit, $length, $format, $label] = match (true) {
            $days <= 1  => ['hour', 13, 'Y-m-d H', 'H:00'],
            $days <= 62 => ['day', 10, 'Y-m-d', 'm/d'],
            default     => ['month', 7, 'Y-m', 'Y/m'],
        };

        $counts = $query->whereBetween($column, [$from, $to])
            ->selectRaw("LEFT($column, $length) AS slot, $count AS total")
            ->groupBy('slot')
            ->pluck('total', 'slot');

        $result = ['unit' => $unit, 'labels' => [], 'values' => []];
        for ($time = $from->copy()->startOf($unit); $time <= $to; $time->add(1, $unit)) {
            $result['labels'][] = $time->format($label);
            $result['values'][] = (int) ($counts[$time->format($format)] ?? 0);
        }

        return $result;
    }
}
