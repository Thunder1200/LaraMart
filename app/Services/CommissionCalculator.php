<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Seller;

class CommissionCalculator
{
    public const DEFAULT_RATE = 10.00;

    /**
     * Satıcıya özel oran tanımlıysa onu, yoksa kategori (veya üst kategori) komisyon oranını döndürür.
     */
    public function resolveRate(?Category $category, ?Seller $seller = null): float
    {
        if ($seller !== null && $seller->getAttribute('commission_rate') !== null) {
            return $this->clampRate((float) $seller->getAttribute('commission_rate'));
        }

        if ($category !== null) {
            $categoryRate = $category->getAttribute('commission_rate');
            if ($categoryRate !== null) {
                return $this->clampRate((float) $categoryRate);
            }

            if (! $category->relationLoaded('parent') && $category->exists) {
                $category->load('parent');
            }

            $parent = $category->relationLoaded('parent') ? $category->parent : null;
            if ($parent !== null && $parent->getAttribute('commission_rate') !== null) {
                return $this->clampRate((float) $parent->getAttribute('commission_rate'));
            }
        }

        return self::DEFAULT_RATE;
    }

    public function calculateLineCommission(float $unitPrice, int $quantity, float $ratePercent): float
    {
        $lineTotal = max(0.0, $unitPrice) * max(0, $quantity);
        $rate = $this->clampRate($ratePercent);

        return round($lineTotal * ($rate / 100), 2);
    }

    public function calculateNet(float $gross, float $commission): float
    {
        return max(0.00, round($gross - $commission, 2));
    }

    /**
     * Bir satıcı alt siparişindeki kalemler için brüt, komisyon ve net tutarları hesaplar.
     *
     * @param  iterable<int, CartItem>  $items
     * @return array{gross: float, commission: float, net: float}
     */
    public function calculateForCartItems(iterable $items, ?Seller $seller = null): array
    {
        $gross = 0.00;
        $commission = 0.00;

        foreach ($items as $item) {
            $variant = $item->variant;
            $product = $variant->product;
            $unitPrice = $variant->effectivePrice();
            $quantity = (int) $item->quantity;

            $lineGross = round($unitPrice * $quantity, 2);
            $rate = $this->resolveRate($product->category, $seller ?? $product->seller);
            $lineCommission = $this->calculateLineCommission($unitPrice, $quantity, $rate);

            $gross += $lineGross;
            $commission += $lineCommission;
        }

        $gross = round($gross, 2);
        $commission = round($commission, 2);

        return [
            'gross' => $gross,
            'commission' => $commission,
            'net' => $this->calculateNet($gross, $commission),
        ];
    }

    private function clampRate(float $rate): float
    {
        return round(min(100.00, max(0.00, $rate)), 2);
    }
}
