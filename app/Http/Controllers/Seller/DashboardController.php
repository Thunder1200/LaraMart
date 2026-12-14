<?php

namespace App\Http\Controllers\Seller;

use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Services\SellerEarningsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SellerEarningsService $earningsService): View
    {
        $seller = $request->user()?->seller?->loadCount(['products', 'subOrders']);
        $pendingOrdersCount = $seller !== null
            ? $seller->subOrders()->whereIn('status', [
                SubOrderStatus::PendingApproval->value,
                SubOrderStatus::Preparing->value,
            ])->count()
            : 0;
        $pendingReturnsCount = $seller !== null
            ? ReturnRequest::query()
                ->where('status', 'pending')
                ->whereHas('orderItem.subOrder', fn (Builder $q) => $q->where('seller_id', $seller->id))
                ->count()
            : 0;

        $earnings = $seller !== null
            ? $earningsService->summaryFor($seller)
            : [
                'gross_revenue' => 0.00,
                'total_commission' => 0.00,
                'net_earnings' => 0.00,
                'paid_sub_orders_count' => 0,
                'monthly_payouts' => collect(),
            ];

        return view('seller.dashboard', [
            'seller' => $seller,
            'pendingOrdersCount' => $pendingOrdersCount,
            'pendingReturnsCount' => $pendingReturnsCount,
            'earnings' => $earnings,
        ]);
    }
}
