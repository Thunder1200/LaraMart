<?php

namespace App\Services;

use App\Enums\SubOrderStatus;
use App\Models\Seller;
use App\Models\SellerPayout;
use App\Models\SubOrder;
use Illuminate\Support\Collection;

class SellerEarningsService
{
    public function __construct(private readonly CommissionCalculator $commissionCalculator) {}

    /**
     * Satıcının brüt cirosu, komisyon kesintisi, net kazancı ve aylık hakediş listesini hesaplar.
     *
     * @return array{
     *     gross_revenue: float,
     *     total_commission: float,
     *     net_earnings: float,
     *     paid_sub_orders_count: int,
     *     monthly_payouts: Collection<int, array{period: string, gross: float, commission: float, net: float, paid_at: string|null, is_paid: bool}>
     * }
     */
    public function summaryFor(Seller $seller): array
    {
        $paidSubOrders = SubOrder::query()
            ->where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid'))
            ->whereNotIn('status', [SubOrderStatus::Cancelled->value, SubOrderStatus::Returned->value])
            ->get(['subtotal', 'commission_amount', 'created_at']);

        $gross = round((float) $paidSubOrders->sum('subtotal'), 2);
        $commission = round((float) $paidSubOrders->sum('commission_amount'), 2);
        $net = $this->commissionCalculator->calculateNet($gross, $commission);

        // Kayıtlı hakediş dönemleri (seller_payouts tablosu)
        $storedPayouts = SellerPayout::query()
            ->where('seller_id', $seller->id)
            ->orderByDesc('period')
            ->get()
            ->keyBy('period');

        // Canlı siparişlerden aylık gruplama
        $liveByPeriod = [];
        foreach ($paidSubOrders as $subOrder) {
            $period = $subOrder->created_at->format('Y-m');
            if (! isset($liveByPeriod[$period])) {
                $liveByPeriod[$period] = ['gross' => 0.0, 'commission' => 0.0];
            }
            $liveByPeriod[$period]['gross'] += (float) $subOrder->subtotal;
            $liveByPeriod[$period]['commission'] += (float) $subOrder->commission_amount;
        }

        /** @var list<string> $periodList */
        $periodList = array_values(array_unique(array_merge(
            array_keys($liveByPeriod),
            $storedPayouts->keys()->map(fn (mixed $k): string => (string) $k)->all(),
        )));
        rsort($periodList);

        $monthlyPayouts = collect($periodList)->map(function (string $period) use ($storedPayouts, $liveByPeriod): array {
            /** @var SellerPayout|null $payout */
            $payout = $storedPayouts->get($period);

            if ($payout !== null) {
                $paidAtFormatted = $payout->paid_at !== null
                    ? $payout->paid_at->format('d.m.Y H:i')
                    : null;

                return [
                    'period' => $period,
                    'gross' => round((float) $payout->gross, 2),
                    'commission' => round((float) $payout->commission, 2),
                    'net' => round((float) $payout->net, 2),
                    'paid_at' => $paidAtFormatted,
                    'is_paid' => $paidAtFormatted !== null,
                ];
            }

            $periodGross = round($liveByPeriod[$period]['gross'] ?? 0.0, 2);
            $periodCommission = round($liveByPeriod[$period]['commission'] ?? 0.0, 2);

            return [
                'period' => $period,
                'gross' => $periodGross,
                'commission' => $periodCommission,
                'net' => $this->commissionCalculator->calculateNet($periodGross, $periodCommission),
                'paid_at' => null,
                'is_paid' => false,
            ];
        });

        return [
            'gross_revenue' => $gross,
            'total_commission' => $commission,
            'net_earnings' => $net,
            'paid_sub_orders_count' => $paidSubOrders->count(),
            'monthly_payouts' => $monthlyPayouts,
        ];
    }
}
