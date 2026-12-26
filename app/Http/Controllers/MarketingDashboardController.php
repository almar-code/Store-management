<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// داشبورد التسويق: الإعلانات والخصومات والريلز
class MarketingDashboardController extends Controller
{
    // الإعلان الذي ينتهي خلال هذه الأيام يظهر في "تنتهي قريباً"
    private const ENDING_DAYS = 3;

    // منتجات كل إعلان: العام من الجدول الوسيط، وإعلان المنتج من عموده
    private const AD_PRODUCTS = '(SELECT ads_id, p_id FROM advertisement_product
        UNION SELECT ads_id, product_id FROM advertisement WHERE product_id IS NOT NULL) AS ap';

    // الصفحة تفتح مباشرة بدون استعلامات الأرقام، ثم تطلب بياناتها JSON من نفس الرابط
    public function index(Request $request)
    {
        if (!$request->expectsJson()) {
            return view('Reports.marketing', [
                'ads' => Advertisement::whereIn('type', ['general', 'product'])->latest()->pluck('AdsName', 'ads_id'),
            ]);
        }

        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['day', 'week', 'month', 'year'])],
            'from'   => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after:2020-01-01'],
            'to'     => ['nullable', 'required_without:period', 'date_format:Y-m-d', 'after_or_equal:from'],
            'ad'     => ['nullable', 'integer'],
        ]);

        // اليوم، آخر 7 أيام، آخر 30 يوماً، آخر 12 شهراً، أو تاريخ مخصص
        [$from, $to] = match ($filters['period'] ?? null) {
            'day'   => [today(), today()],
            'week'  => [today()->subDays(6), today()],
            'month' => [today()->subDays(29), today()],
            'year'  => [today()->startOfMonth()->subMonths(11), today()],
            default => [Carbon::parse($filters['from']), Carbon::parse($filters['to'])],
        };

        return response()->json($this->data($from, $to->endOfDay(), $filters['ad'] ?? null));
    }

    private function data(Carbon $from, Carbon $to, ?int $ad): array
    {
        // [الفترة الحالية، ومجموع نفس الطول قبلها مباشرة للمقارنة]
        $compare = function (callable $query, string $column, string $sum = 'COUNT(*)') use ($from, $to) {
            $now = $this->series($query(), $from, $to, $column, $sum);
            $size = count($now['values']);
            $shift = fn ($date) => $now['unit'] === 'month' ? $date->copy()->subMonthsNoOverflow($size) : $date->copy()->subDays((int) $from->diffInDays($to) + 1);

            return [$now, array_sum($this->series($query(), $shift($from), $shift($to), $column, $sum)['values'])];
        };
        [$offers, $previousOffers] = $compare(fn () => $this->offerSales($ad), 'orders.created_at', 'SUM(order_items.quantity)');
        [$comments, $previousComments] = $compare(fn () => DB::table('video_comments'), 'created_at');
        $change = fn ($now, $previous) => $previous ? round((array_sum($now['values']) - $previous) / $previous * 100, 1) : null;

        $amount = fn ($query) => (float) $query->whereBetween('orders.created_at', [$from, $to])->sum(DB::raw('order_items.quantity * order_items.price'));
        $revenue = $amount($this->offerSales($ad));
        $allRevenue = $amount($this->paidItems());

        $running = Advertisement::available()->get(['ads_id', 'expires_at']);
        $discounts = $this->discounts();
        $reels = $this->reels();
        $views = $reels->sum('views');
        $notices = $this->notices($from, $to, $ad);
        $percent = fn ($part, $whole) => $whole ? round($part / $whole * 100, 1) : 0;

        return [
            'from'  => $from->toDateString(),
            'to'    => $to->toDateString(),
            'cards' => [
                'active_ads'  => $running->count(),
                'ending_ads'  => $running->where('expires_at', '<=', today()->addDays(self::ENDING_DAYS))->count(),
                'discounts'   => $discounts->count(),
                'revenue'     => round($revenue, 2),
                'pieces'      => array_sum($offers['values']),
                'comments'    => array_sum($comments['values']),
                'reels'       => $reels->count(),
                'views'       => $views,
                'offer_rate'  => $percent($revenue, $allRevenue),
                'read_rate'   => $percent($notices['read'], $notices['sent']),
                'engage_rate' => $percent($reels->sum('engagement'), $views),
                'linked_rate' => $percent($reels->whereNotNull('product')->count(), $reels->count()),
            ],
            'change'   => ['offers' => $change($offers, $previousOffers), 'comments' => $change($comments, $previousComments)],
            'offers'   => $offers,
            'comments' => $comments,
            'notices'  => array_values($notices),
            'ads'      => $this->ads($from, $to),
            'types'    => DB::table('advertisement')
                ->where('created_at', '<=', $to)->whereDate('expires_at', '>=', $from)
                ->groupBy('type')->selectRaw('type, COUNT(*) AS total')->pluck('total', 'type'),
            'actions'  => ['likes' => $reels->sum('likes'), 'saves' => $reels->sum('saves'), 'shares' => $reels->sum('shares'), 'comments' => $reels->sum('comments')],
            'reels'    => $reels->take(8)->values(),
            'discounts'   => $discounts->take(5)->values(),
            'suggestions' => $this->suggestions(),
        ];
    }

    // القطع المدفوعة بدون الطلبات الملغاة والمسترجعة
    private function paidItems($query = null)
    {
        return ($query ?? DB::query())->from('orders')
            ->join('order_items', 'orders.order_id', '=', 'order_items.order_id')
            ->where('orders.payment_status', 'paid')
            ->whereNotIn('orders.status', ['cancelled', 'refunded']);
    }

    /**
     * ما بيع من المنتج وهو ضمن إعلان أو خصم. عند اختيار إعلان يُحسب هو فقط
     */
    private function offerSales(?int $ad)
    {
        return $this->paidItems()->where(fn ($query) => $query
            ->whereExists(fn ($q) => $q->from('advertisement AS a')
                ->join(DB::raw(self::AD_PRODUCTS), 'ap.ads_id', '=', 'a.ads_id')
                ->whereColumn('ap.p_id', 'order_items.p_id')
                ->whereColumn('orders.created_at', '>=', 'a.created_at')
                ->whereRaw('orders.created_at < a.expires_at + INTERVAL 1 DAY')
                ->when($ad, fn ($q) => $q->where('a.ads_id', $ad)))
            ->when(!$ad, fn ($q) => $q->orWhereExists(fn ($q) => $q->from('discounts AS d')
                ->whereColumn('d.p_id', 'order_items.p_id')
                ->whereColumn('orders.created_at', '>=', 'd.created_at')
                ->whereRaw('orders.created_at < d.end_date + INTERVAL 1 DAY'))));
    }

    /**
     * القطع المباعة من منتجات كل إعلان أثناءه، وقبله بنفس عدد الأيام
     */
    private function ads(Carbon $from, Carbon $to): Collection
    {
        $length = 'INTERVAL TIMESTAMPDIFF(SECOND, a.created_at, LEAST(?, a.expires_at + INTERVAL 1 DAY)) SECOND';
        $sales = $this->paidItems()
            ->join(DB::raw(self::AD_PRODUCTS), 'ap.p_id', '=', 'order_items.p_id')
            ->join('advertisement AS a', 'a.ads_id', '=', 'ap.ads_id')
            ->whereRaw("orders.created_at >= a.created_at - $length", [now()])
            ->whereRaw('orders.created_at < a.expires_at + INTERVAL 1 DAY')
            ->groupBy('a.ads_id')
            ->selectRaw('a.ads_id, SUM(IF(orders.created_at >= a.created_at, order_items.quantity, 0)) AS during,
                SUM(IF(orders.created_at < a.created_at, order_items.quantity, 0)) AS earlier,
                SUM(IF(orders.created_at >= a.created_at, order_items.quantity * order_items.price, 0)) AS revenue');

        return DB::table('advertisement AS ad')
            ->leftJoinSub($sales, 's', 's.ads_id', '=', 'ad.ads_id')
            ->whereIn('ad.type', ['general', 'product'])
            ->where('ad.created_at', '<=', $to)
            ->whereDate('ad.expires_at', '>=', $from)
            ->orderByDesc('ad.created_at')
            ->limit(6)
            ->get(['ad.ads_id', 'ad.AdsName', 'ad.created_at', 'ad.expires_at', 's.during', 's.earlier', 's.revenue'])
            ->map(fn ($ad) => [
                'id'      => $ad->ads_id,
                'name'    => $ad->AdsName,
                'dates'   => Carbon::parse($ad->created_at)->format('m/d') . ' - ' . Carbon::parse($ad->expires_at)->format('m/d'),
                'during'  => (int) $ad->during,
                'earlier' => (int) $ad->earlier,
                'revenue' => (float) $ad->revenue,
            ]);
    }

    /**
     * إشعارات الإعلانات العامة: كم أُرسل، وكم قُرئ، وكم عميلاً اشترى من منتجات الإعلان بعد الإشعار
     */
    private function notices(Carbon $from, Carbon $to, ?int $ad): array
    {
        $notices = DB::table('customer_notifications AS n')
            ->where('n.type', 'general_ad')
            ->whereBetween('n.created_at', [$from, $to])
            ->when($ad, fn ($q) => $q->whereRaw("JSON_EXTRACT(n.data, '$.ads_id') = ?", [$ad]));

        return [
            'sent'   => $notices->clone()->count(),
            'read'   => $notices->clone()->whereNotNull('n.read_at')->count(),
            'bought' => $notices->clone()->whereExists(fn ($query) => $this->paidItems($query)
                ->join(DB::raw(self::AD_PRODUCTS), 'ap.p_id', '=', 'order_items.p_id')
                ->join('advertisement AS a', 'a.ads_id', '=', 'ap.ads_id')
                ->whereRaw("a.ads_id = JSON_EXTRACT(n.data, '$.ads_id')")
                ->whereColumn('orders.customer_id', 'n.customer_id')
                ->whereColumn('orders.created_at', '>=', 'n.created_at')
                ->whereRaw('orders.created_at < a.expires_at + INTERVAL 1 DAY'))->count(),
        ];
    }

    /**
     * كل الريلز الأعلى مشاهدة أولاً. العدادات محفوظة كمجموع منذ النشر بدون تواريخ
     */
    private function reels(): Collection
    {
        return DB::table('videos AS v')
            ->leftJoin('video_stats AS s', 's.video_id', '=', 'v.video_id')
            ->leftJoin('products AS p', 'p.p_id', '=', 'v.product_id')
            ->selectRaw('v.video_id, p.p_name, s.views_count, s.likes_count, s.saves_count, s.shares_count,
                (SELECT COUNT(*) FROM video_comments WHERE video_id = v.video_id) AS comments')
            ->orderByDesc('s.views_count')
            ->get()
            ->map(fn ($reel) => [
                'name'       => 'ريل ' . $reel->video_id,
                'product'    => $reel->p_name,
                'views'      => (int) $reel->views_count,
                'likes'      => (int) $reel->likes_count,
                'saves'      => (int) $reel->saves_count,
                'shares'     => (int) $reel->shares_count,
                'comments'   => (int) $reel->comments,
                'engagement' => $reel->likes_count + $reel->saves_count + $reel->shares_count + $reel->comments,
            ]);
    }

    /**
     * الخصومات السارية وما بيع من منتجاتها منذ بدايتها، الأقرب انتهاءً أولاً
     */
    private function discounts(): Collection
    {
        return DB::table('discounts AS d')
            ->join('products AS p', 'p.p_id', '=', 'd.p_id')
            ->whereDate('d.end_date', '>=', today())
            ->orderBy('d.end_date')
            ->select('p.p_name', 'p.p_price', 'd.discount_perce', 'd.end_date')
            ->selectSub($this->paidItems()->whereColumn('order_items.p_id', 'd.p_id')->whereColumn('orders.created_at', '>=', 'd.created_at')->selectRaw('COALESCE(SUM(order_items.quantity), 0)'), 'sold')
            ->get()
            ->map(fn ($discount) => [
                'name'  => $discount->p_name,
                // عمود discount_perce يحفظ مبلغ الخصم وليس النسبة
                'value' => $discount->p_price > 0 ? (int) round($discount->discount_perce / $discount->p_price * 100) : 0,
                'days'  => (int) today()->diffInDays(Carbon::parse($discount->end_date)),
                'sold'  => (int) $discount->sold,
            ]);
    }

    /**
     * منتجات عليها اهتمام كبير ومبيعاتها قليلة، وليست في إعلان أو خصم الآن
     */
    private function suggestions(): Collection
    {
        return DB::table('product_stats AS s')
            ->join('products AS p', 'p.p_id', '=', 's.p_id')
            ->whereNotExists(fn ($q) => $q->from('discounts')->whereColumn('p_id', 's.p_id')->whereDate('end_date', '>=', today()))
            ->whereNotExists(fn ($q) => $q->from('advertisement AS a')
                ->join(DB::raw(self::AD_PRODUCTS), 'ap.ads_id', '=', 'a.ads_id')
                ->whereColumn('ap.p_id', 's.p_id')
                ->where('a.is_active', true)
                ->whereDate('a.expires_at', '>=', today()))
            ->selectRaw('p.p_name AS name, s.views_count + s.cart_adds_count + s.favorites_count + s.shares_count AS value, s.sales_count AS sold')
            ->having('value', '>', 0)
            ->orderByRaw('value / (sold + 1) DESC')
            ->limit(5)
            ->get();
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
