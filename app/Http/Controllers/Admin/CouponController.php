<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->latest('id')->get(),
        ]);
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Coupon::create([
            'code' => strtoupper(trim((string) $validated['code'])),
            'type' => (string) $validated['type'],
            'value' => round((float) $validated['value'], 2),
            'min_total' => round((float) ($validated['min_total'] ?? 0), 2),
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'usage_limit' => $validated['usage_limit'] ?? null,
            'used_count' => 0,
        ]);

        return back()->with('status', 'Kupon başarıyla oluşturuldu.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('status', 'Kupon silindi.');
    }
}
