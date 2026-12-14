<?php

namespace App\Services;

use App\Enums\SubOrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminAnalyticsService
{
    /**
     * @return array{
     *     total_revenue: float,
     *     today_revenue: float,
     *     total_commission: float,
     *     orders_count: int,
     *     paid_orders_count: int,
     *     today_orders_count: int,
     *     users_count: int,
     *     new_users_today: int,
     *     sellers_count: int,
     *     pending_sellers_count: int,
     *     categories_count: int,
     *     products_count: int,
     *     pending_reviews_count: int
     * }
     */
    public function summary(): array
    {
        $paidOrdersQuery = Order::query()->where('payment_status', 'paid');

        $totalRevenue = round((float) (clone $paidOrdersQuery)->sum('total'), 2);
        $todayRevenue = round((float) (clone $paidOrdersQuery)->whereDate('created_at', today())->sum('total'), 2);

        $totalCommission = round((float) SubOrder::query()
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid'))
            ->whereNotIn('status', [SubOrderStatus::Cancelled->value, SubOrderStatus::Returned->value])
            ->sum('commission_amount'), 2);

        return [
            'total_revenue' => $totalRevenue,
            'today_revenue' => $todayRevenue,
            'total_commission' => $totalCommission,
            'orders_count' => Order::query()->count(),
            'paid_orders_count' => (clone $paidOrdersQuery)->count(),
            'today_orders_count' => Order::query()->whereDate('created_at', today())->count(),
            'users_count' => User::query()->count(),
            'new_users_today' => User::query()->whereDate('created_at', today())->count(),
            'sellers_count' => Seller::query()->count(),
            'pending_sellers_count' => Seller::query()->where('status', 'pending')->count(),
            'categories_count' => Category::query()->count(),
            'products_count' => Product::query()->count(),
            'pending_reviews_count' => Review::query()->where('is_approved', false)->count(),
        ];
    }

    /**
     * Ödenmiş siparişlerde en çok satan ilk N ürün.
     *
     * @return Collection<int, array{product_id: int, product_name: string, slug: string|null, seller_name: string, total_quantity: int, total_revenue: float}>
     */
    public function topSellingProducts(int $limit = 10): Collection
    {
        $rows = DB::table('order_items')
            ->selectRaw('product_variants.product_id as product_id, SUM(order_items.quantity) as total_quantity, SUM(order_items.price * order_items.quantity) as total_revenue')
            ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
            ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->where('orders.payment_status', 'paid')
            ->whereNotIn('sub_orders.status', [SubOrderStatus::Cancelled->value, SubOrderStatus::Returned->value])
            ->groupBy('product_variants.product_id')
            ->orderByDesc('total_quantity')
            ->orderByDesc('total_revenue')
            ->limit($limit)
            ->get();

        $productIds = $rows->pluck('product_id')->map(fn (mixed $id): int => (int) $id)->all();
        $products = Product::query()
            ->with('seller')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        return $rows->map(function (object $row) use ($products): array {
            $productId = (int) $row->product_id;
            /** @var Product|null $product */
            $product = $products->get($productId);

            return [
                'product_id' => $productId,
                'product_name' => $product !== null ? $product->name : 'Ürün #'.$productId,
                'slug' => $product?->slug,
                'seller_name' => $product !== null ? $product->seller->store_name : 'LaraMart',
                'total_quantity' => (int) $row->total_quantity,
                'total_revenue' => round((float) $row->total_revenue, 2),
            ];
        })->values();
    }

    /**
     * Son 30 günün günlük ödenmiş ciro ve sipariş sayısı serisi.
     *
     * @return list<array{date: string, label: string, revenue: float, orders_count: int}>
     */
    public function last30DaysSales(): array
    {
        $start = now()->subDays(29)->startOfDay();

        $orders = Order::query()
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $start)
            ->get(['total', 'created_at']);

        $byDate = [];
        foreach ($orders as $order) {
            $dayKey = $order->created_at->format('Y-m-d');
            if (! isset($byDate[$dayKey])) {
                $byDate[$dayKey] = ['revenue' => 0.0, 'orders_count' => 0];
            }
            $byDate[$dayKey]['revenue'] += (float) $order->total;
            $byDate[$dayKey]['orders_count']++;
        }

        $series = [];
        for ($i = 29; $i >= 0; $i--) {
            /** @var Carbon $day */
            $day = now()->subDays($i);
            $key = $day->format('Y-m-d');
            $series[] = [
                'date' => $key,
                'label' => $day->format('d.m'),
                'revenue' => round($byDate[$key]['revenue'] ?? 0.0, 2),
                'orders_count' => $byDate[$key]['orders_count'] ?? 0,
            ];
        }

        return $series;
    }
}
