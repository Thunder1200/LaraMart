<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Sellers\DecideSellerApplicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecideSellerRequest;
use App\Http\Requests\Admin\UpdateSellerCommissionRequest;
use App\Models\Seller;
use App\Models\SellerPayout;
use App\Services\SellerEarningsService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SellerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Seller::class);

        $status = (string) $request->query('durum', '');

        $query = Seller::query()
            ->with('user')
            ->withCount(['products', 'subOrders'])
            ->latest('id');

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        return view('admin.sellers.index', [
            'sellers' => $query->paginate(20)->withQueryString(),
            'statusFilter' => $status,
            'pendingCount' => Seller::query()->where('status', 'pending')->count(),
        ]);
    }

    public function decide(
        DecideSellerRequest $request,
        Seller $seller,
        DecideSellerApplicationAction $action
    ): RedirectResponse {
        Gate::authorize('update', $seller);

        $decision = (string) $request->validated()['decision'];

        try {
            $action->execute($seller, $decision);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'status',
            $decision === 'approved'
                ? "\"{$seller->store_name}\" satıcısı onaylandı ve bilgilendirme e-postası gönderildi."
                : "\"{$seller->store_name}\" satıcı başvurusu reddedildi ve bilgilendirme e-postası gönderildi."
        );
    }

    public function updateCommission(
        UpdateSellerCommissionRequest $request,
        Seller $seller
    ): RedirectResponse {
        Gate::authorize('update', $seller);

        $rate = $request->validated()['commission_rate'];
        $seller->update([
            'commission_rate' => $rate !== null && $rate !== '' ? round((float) $rate, 2) : null,
        ]);

        return back()->with('status', "\"{$seller->store_name}\" için komisyon oranı güncellendi.");
    }

    public function recordMonthlyPayout(Seller $seller, SellerEarningsService $earningsService): RedirectResponse
    {
        Gate::authorize('update', $seller);

        $period = now()->format('Y-m');
        $summary = $earningsService->summaryFor($seller);
        $currentPeriod = $summary['monthly_payouts']->firstWhere('period', $period);

        SellerPayout::updateOrCreate(
            [
                'seller_id' => $seller->id,
                'period' => $period,
            ],
            [
                'gross' => $currentPeriod['gross'] ?? 0.00,
                'commission' => $currentPeriod['commission'] ?? 0.00,
                'net' => $currentPeriod['net'] ?? 0.00,
                'paid_at' => now(),
            ]
        );

        return back()->with('status', "\"{$seller->store_name}\" için {$period} dönemi hakediş ödemesi kaydedildi.");
    }
}
