<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Cart;

final class CartTotalsCalculator
{
    /**
     * @return array{
     *     subtotal: float,
     *     discount: float,
     *     tax: float,
     *     shipping_estimate: float,
     *     total: float,
     *     currency: string,
     *     item_count: int
     * }
     */
    public function calculate(Cart $cart): array
    {
        $cart->loadMissing('items');

        $subtotal = round((float) $cart->items->sum('line_total'), 2);
        $discount = round((float) $cart->coupon_discount, 2);
        $taxable = max(0, $subtotal - $discount);
        $taxRate = (float) config('cart.tax_rate', 0);
        $tax = round($taxable * $taxRate, 2);
        $shippingEstimate = 0.0;
        $total = round(max(0, $taxable + $tax + $shippingEstimate), 2);
        $itemCount = (int) $cart->items->sum('quantity');

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'shipping_estimate' => $shippingEstimate,
            'total' => $total,
            'currency' => $cart->currency,
            'item_count' => $itemCount,
        ];
    }
}
