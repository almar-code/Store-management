<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// داشبورد أداء المنتجات: الأكثر مبيعاً والألوان والمقاسات
class ProductDashboardController extends Controller
{
    // الصفحة تفتح مباشرة بدون استعلامات الأرقام، ثم تطلب بياناتها JSON من نفس الرابط
    public function index(Request $request)
    {
        if (!$request->expectsJson()) {
            return view('Reports.products', [
                'categories' => DB::table('categories')->orderBy('cat_name')->pluck('cat_name', 'cat_id'),
                'products'   => DB::table('products')->orderBy('p_name')->pluck('p_name', 'p_id'),
            ]);
        }

        $filters = $request->validate([
            'period'   => ['nullable', Rule::in(['day', 'week', 'month', 'year'])],
            'from'     => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after:2020-01-01'],
            'to'       => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after_or_equal:from'],
            'category' => ['nullable', 'integer'],
            'product'  => ['nullable', 'integer'],
        ]);

        // اليوم، آخر 7 أيام، آخر 30 يوماً، آخر 12 شهراً، أو تاريخ مخصص
        [$from, $to] = match ($filters['period'] ?? null) {
            'day'   => [today(), today()],
            'week'  => [today()->subDays(6), today()],
            'month' => [today()->subDays(29), today()],
            'year'  => [today()->startOfMonth()->subMonths(11), today()],
            default => [Carbon::parse($filters['from']), Carbon::parse($filters['to'])],
        };

        return response()->json($this->data($from, $to->endOfDay(), $filters['category'] ?? null, $filters['product'] ?? null));
    }

    private function data(Carbon $from, Carbon $to, ?int $category, ?int $product): array
    {
        $inCategory = DB::table('products')
            ->join('subcategories', 'products.subcat_id', '=', 'subcategories.subcat_id')
            ->when($category, fn ($q) => $q->where('subcategories.cat_id', $category));
        $products = $inCategory->clone()->when($product, fn ($q) => $q->where('products.p_id', $product));

        // القطع المدفوعة بدون الطلبات الملغاة والمسترجعة
        $paid = fn ($query) => $query->clone()
            ->join('order_items', 'order_items.p_id', '=', 'products.p_id')
            ->join('orders', 'orders.order_id', '=', 'order_items.order_id')
            ->where('orders.payment_status', 'paid')
            ->whereNotIn('orders.status', ['cancelled', 'refunded']);
        $sold = fn ($query) => $paid($query)->whereBetween('orders.created_at', [$from, $to]);
        $pieces = 'SUM(order_items.quantity) AS value, SUM(order_items.quantity * order_items.price) AS revenue';

        // نفس الطول قبل هذه الفترة مباشرة للمقارنة
        $sales = $this->series($paid($products), $from, $to, 'orders.created_at', 'SUM(order_items.quantity)');
        $size = count($sales['values']);
        $shift = fn ($date) => $sales['unit'] === 'month' ? $date->copy()->subMonthsNoOverflow($size) : $date->copy()->subDays((int) $from->diffInDays($to) + 1);
        $total = array_sum($sales['values']);
        $previous = array_sum($this->series($paid($products), $shift($from), $shift($to), 'orders.created_at', 'SUM(order_items.quantity)')['values']);

        $byProduct = $sold($inCategory)->groupBy('products.p_id', 'products.p_name')
            ->selectRaw("products.p_id AS id, products.p_name AS name, $pieces")->orderByDesc('value')->get();
        $mine = $product ? $byProduct->where('id', $product) : $byProduct;
        $colors = $this->group($sold($products)->join('colors', 'colors.color_id', '=', 'order_items.color_id'), 'TRIM(colors.color_name)', $pieces . ', MAX(colors.color_code) AS code');
        $sizes = $this->group($sold($products)->join('sizes', 'sizes.size_id', '=', 'order_items.size_id'), 'UPPER(TRIM(sizes.size_name))', $pieces);

        $stats = $products->clone()->join('product_stats AS s', 's.p_id', '=', 'products.p_id')
            ->selectRaw('SUM(s.views_count) AS views, SUM(s.cart_adds_count) AS cart, SUM(s.sales_count) AS sales')->first();
        $reviews = DB::table('product_comments')->whereBetween('created_at', [$from, $to])
            ->whereIn('p_id', $products->clone()->select('products.p_id'));
        $count = $products->clone()->count();
        $percent = fn ($part, $whole) => $whole ? min(100, round($part / $whole * 100, 1)) : 0;

        return [
            'from'  => $from->toDateString(),
            'to'    => $to->toDateString(),
            'cards' => [
                'products'  => $count,
                'pieces'    => $total,
                'revenue'   => round($mine->sum('revenue'), 2),
                'price'     => $total ? round($mine->sum('revenue') / $total, 2) : 0,
                'sizes'     => $sizes->count(),
                'unsold'    => $count - $mine->count(),
                'stars'     => round($reviews->avg('stars') ?? 0, 1),
                'buy_rate'  => $percent($stats->sales, $stats->views),
                'sold_rate' => $percent($mine->count(), $count),
                'top_rate'  => $percent($mine->take(3)->sum('value'), $total),
            ],
            'change'   => $previous ? round(($total - $previous) / $previous * 100, 1) : null,
            'sales'    => $sales,
            'top'      => $byProduct->take(6)->values(),
            'colors'   => $colors->take(6)->values(),
            'sizes'    => $sizes->take(6)->values(),
            'journey'  => [(int) $stats->views, (int) $stats->cart, (int) $stats->sales],
            'sections' => $this->group($sold($products), 'subcategories.subcat_name', $pieces)->take(8)->values(),
            // آخر تصنيف لكل منتج من صفحة أداء المنتجات
            'statuses' => DB::table('product_performance')
                ->where('analysis_date', DB::table('product_performance')->max('analysis_date'))
                ->whereIn('p_id', $products->clone()->select('products.p_id'))
                ->groupBy('status')->selectRaw('status, COUNT(*) AS total')->pluck('total', 'status'),
            'earners'  => $mine->sortByDesc('revenue')->take(5)->values()
                ->map(fn ($row) => ['name' => $row->name, 'value' => (float) $row->revenue, 'count' => (int) $row->value]),
            'unsold'   => $products->clone()->leftJoin('product_stats AS s', 's.p_id', '=', 'products.p_id')
                ->whereNotIn('products.p_id', $mine->pluck('id'))
                ->selectRaw('products.p_name AS name, COALESCE(s.views_count, 0) AS value, COALESCE(s.cart_adds_count, 0) AS count')
                ->orderByDesc('value')->limit(5)->get(),
        ];
    }

    // القطع والإيرادات لكل اسم، الأكثر مبيعاً أولاً
    private function group($query, string $name, string $columns): Collection
    {
        return $query->selectRaw("$name AS name, $columns")->groupBy('name')->orderByDesc('value')->get();
    }

    /**
     * المجموع حسب الساعة أو اليوم أو الشهر بحسب طول الفترة، والفترات بدون بيانات تظهر صفراً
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
