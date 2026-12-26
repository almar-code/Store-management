<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// داشبورد الإيرادات والطلبات والدفع
class OrderDashboardController extends Controller
{
    // الصفحة تفتح مباشرة بدون استعلامات الأرقام، ثم تطلب بياناتها JSON من نفس الرابط
    public function index(Request $request)
    {
        if (!$request->expectsJson()) {
            return view('Reports.orders', [
                'statuses'   => array_map(fn ($status) => $status['ar'], Order::STATUSES),
                'categories' => DB::table('categories')->orderBy('cat_name')->pluck('cat_name', 'cat_id'),
            ]);
        }

        $filters = $request->validate([
            'period'   => ['nullable', Rule::in(['day', 'week', 'month', 'year'])],
            'from'     => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after:2020-01-01'],
            'to'       => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status'   => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'category' => ['nullable', 'integer'],
        ]);

        // اليوم، آخر 7 أيام، آخر 30 يوماً، آخر 12 شهراً، أو تاريخ مخصص
        [$from, $to] = match ($filters['period'] ?? null) {
            'day'   => [today(), today()],
            'week'  => [today()->subDays(6), today()],
            'month' => [today()->subDays(29), today()],
            'year'  => [today()->startOfMonth()->subMonths(11), today()],
            default => [Carbon::parse($filters['from']), Carbon::parse($filters['to'])],
        };

        return response()->json($this->data($from, $to->endOfDay(), $filters['status'] ?? null, $filters['category'] ?? null));
    }

    private function data(Carbon $from, Carbon $to, ?string $status, ?int $category): array
    {
        $items = DB::table('order_items')
            ->join('products', 'order_items.p_id', '=', 'products.p_id')
            ->join('subcategories', 'products.subcat_id', '=', 'subcategories.subcat_id')
            ->when($category, fn ($q) => $q->where('subcategories.cat_id', $category));

        // فلتر الفئة: الطلبات التي تحتوي منتجاً من الفئة
        $allOrders = DB::table('orders')
            ->when($status, fn ($q) => $q->where('orders.status', $status))
            ->when($category, fn ($q) => $q->whereIn('orders.order_id', $items->clone()->select('order_items.order_id')));
        $orders = $allOrders->clone()->whereBetween('orders.created_at', [$from, $to]);

        // المبيعات بدون الملغاة والمسترجعة. عند اختيار فئة تُحسب قيمة منتجاتها فقط
        $sales = fn (string $payment) => $allOrders->clone()
            ->where('orders.payment_status', $payment)
            ->whereNotIn('orders.status', ['cancelled', 'refunded'])
            ->when($category, fn ($q) => $q->joinSub($items->clone()
                ->groupBy('order_items.order_id')
                ->selectRaw('order_items.order_id, SUM(order_items.price * order_items.quantity) AS amount'), 'filtered', 'filtered.order_id', '=', 'orders.order_id'));
        $amount = $category ? 'filtered.amount' : 'orders.total_price';

        $revenue = $this->series($sales('paid'), $amount, $from, $to);
        $unpaid = $this->series($sales('pending'), $amount, $from, $to);
        $orderCounts = $this->series($allOrders, '1', $from, $to);

        // نفس الطول قبل هذه الفترة مباشرة للمقارنة
        $size = count($revenue['values']);
        $shift = fn ($date) => $revenue['unit'] === 'month' ? $date->copy()->subMonthsNoOverflow($size) : $date->copy()->subDays((int) $from->diffInDays($to) + 1);
        $previousOrders = array_sum($this->series($allOrders, '1', $shift($from), $shift($to))['values']);

        $statuses = $orders->clone()->groupBy('orders.status')->selectRaw('orders.status, COUNT(*) AS total')->pluck('total', 'status');
        $paid = $sales('paid')->whereBetween('orders.created_at', [$from, $to]);
        $paidCount = $paid->clone()->count();
        $soldByCategory = $items->clone()
            ->join('categories', 'subcategories.cat_id', '=', 'categories.cat_id')
            ->whereIn('order_items.order_id', $paid->clone()->select('orders.order_id'))
            ->groupBy('categories.cat_id', 'categories.cat_name')
            ->selectRaw('categories.cat_name AS label, SUM(order_items.quantity) AS value')
            ->orderByDesc('value')
            ->get();

        $total = $statuses->sum();
        $collected = array_sum($revenue['values']);
        $pending = array_sum($unpaid['values']);
        $percent = fn ($part, $whole) => $whole ? round($part / $whole * 100, 1) : 0;

        return [
            'from'  => $from->toDateString(),
            'to'    => $to->toDateString(),
            'cards' => [
                'revenue'       => round($collected, 2),
                'unpaid'        => round($pending, 2),
                'average'       => $paidCount ? round($collected / $paidCount, 2) : 0,
                'paid_orders'   => $paidCount,
                'orders'        => $total,
                'sold'          => (int) $soldByCategory->sum('value'),
                'completed'     => $statuses['completed'] ?? 0,
                'cancelled'     => $statuses['cancelled'] ?? 0,
                'collect_rate'  => $percent($collected, $collected + $pending),
                'cancel_rate'   => $percent($statuses['cancelled'] ?? 0, $total),
                'complete_rate' => $percent($statuses['completed'] ?? 0, $total),
            ],
            'change'     => $previousOrders ? round(($total - $previousOrders) / $previousOrders * 100, 1) : null,
            'revenue'    => $revenue + ['second' => $this->series($sales('paid'), $amount, $shift($from), $shift($to))['values']],
            'collection' => $revenue + ['second' => $unpaid['values']],
            'orders'     => $orderCounts,
            'categories' => [
                'labels' => $soldByCategory->pluck('label'),
                'values' => $soldByCategory->pluck('value')->map(fn ($value) => (int) $value),
            ],
            'statuses'   => $statuses,
            'payments'   => $orders->clone()->groupBy('orders.payment_status')->selectRaw('orders.payment_status, COUNT(*) AS total')->pluck('total', 'payment_status'),
            'methods'    => $this->paymentMethods($paid),
        ];
    }

    /**
     * المبالغ المحصلة بكل طريقة دفع
     */
    private function paymentMethods($paid): array
    {
        return Payment::with('storeAccount')
            ->whereIn('order_id', $paid->clone()->select('orders.order_id'))
            ->whereIn('status', ['succeeded', 'completed'])
            ->selectRaw('provider, store_payment_account_id, SUM(amount) AS total')
            ->groupBy('provider', 'store_payment_account_id')
            ->get()
            ->groupBy(fn ($payment) => $payment->methodKey())
            ->map(fn ($rows) => round($rows->sum('total'), 2))
            ->all();
    }

    /**
     * المجموع حسب الساعة أو اليوم أو الشهر بحسب طول الفترة، والفترات بدون بيانات تظهر صفراً
     */
    private function series($query, string $amount, Carbon $from, Carbon $to): array
    {
        $days = $from->diffInDays($to);
        [$unit, $length, $format, $label] = match (true) {
            $days <= 1  => ['hour', 13, 'Y-m-d H', 'H:00'],
            $days <= 62 => ['day', 10, 'Y-m-d', 'm/d'],
            default     => ['month', 7, 'Y-m', 'Y/m'],
        };

        $sums = $query->clone()
            ->whereBetween('orders.created_at', [$from, $to])
            ->selectRaw("LEFT(orders.created_at, $length) AS slot, SUM($amount) AS total")
            ->groupBy('slot')
            ->pluck('total', 'slot');

        $result = ['unit' => $unit, 'labels' => [], 'values' => []];
        for ($time = $from->copy()->startOf($unit); $time <= $to; $time->add(1, $unit)) {
            $result['labels'][] = $time->format($label);
            $result['values'][] = (float) ($sums[$time->format($format)] ?? 0);
        }

        return $result;
    }
}
