<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\PromoCode;

class DiscountService
{
    /**
     * Validate a promo code against the current order subtotal and optional cart items, then calculate the discount.
     *
     * @return array{promo_code: PromoCode, discount_amount: float, eligible_subtotal: float, final_total: float}
     */
    public function validateAndCalculate(string $code, float $subtotal, ?Cart $cart = null): array
    {
        $promo = PromoCode::with(['scopedProducts:ProductID', 'scopedCategories:CategoryID'])
            ->where('PromoCodeName', trim($code))
            ->first();

        if ($promo === null || ! (bool) $promo->is_active) {
            throw new BusinessRuleException('Discount code is invalid or inactive.', 422);
        }

        $now = now();

        if ($promo->valid_from !== null && $now->lt($promo->valid_from)) {
            throw new BusinessRuleException('Discount code is not yet active.', 422);
        }

        if ($promo->valid_to !== null && $now->gt($promo->valid_to)) {
            throw new BusinessRuleException('Discount code has expired.', 422);
        }

        if ($promo->usage_limit !== null && (int) $promo->used_count >= (int) $promo->usage_limit) {
            throw new BusinessRuleException('Discount code usage limit has been reached.', 422);
        }

        $eligibleSubtotal = $this->calculateEligibleSubtotal($promo, $subtotal, $cart);

        if ($eligibleSubtotal < (float) $promo->min_order_amount) {
            throw new BusinessRuleException(
                sprintf('Order subtotal must be at least %.2f to use this discount code.', (float) $promo->min_order_amount),
                422
            );
        }

        if ($promo->discount_type === PromoCode::TYPE_PERCENT) {
            $discountAmount = round($eligibleSubtotal * ((float) $promo->discount_value / 100), 2);
        } else {
            $discountAmount = round(min((float) $promo->discount_value, $eligibleSubtotal), 2);
        }

        $finalTotal = round(max(0.00, $subtotal - $discountAmount), 2);

        return [
            'promo_code' => $promo,
            'discount_amount' => $discountAmount,
            'eligible_subtotal' => $eligibleSubtotal,
            'final_total' => $finalTotal,
        ];
    }

    /**
     * Compute the subtotal of cart items eligible for the given promo code.
     */
    private function calculateEligibleSubtotal(PromoCode $promo, float $subtotal, ?Cart $cart): float
    {
        if (! $promo->isScoped()) {
            return round($subtotal, 2);
        }

        if ($cart === null) {
            throw new BusinessRuleException('Discount code is restricted to specific products or categories and requires an active cart.', 422);
        }

        $cart->loadMissing('items.product.categories');

        $allowedProductIds = $promo->scopedProducts
            ->pluck('ProductID')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $allowedCategoryIds = $promo->scopedCategories
            ->pluck('CategoryID')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $eligibleSubtotal = 0.0;

        /** @var CartItem $item */
        foreach ($cart->items as $item) {
            if ($item->product === null) {
                continue;
            }

            $matchesProduct = in_array((int) $item->product_id, $allowedProductIds, true);
            $productCategoryIds = $item->product->categories
                ->pluck('CategoryID')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $matchesCategory = array_intersect($productCategoryIds, $allowedCategoryIds) !== [];

            if ($matchesProduct || $matchesCategory) {
                $eligibleSubtotal += (float) $item->product->ProductPrice * (int) $item->quantity;
            }
        }

        $eligibleSubtotal = round($eligibleSubtotal, 2);

        if ($eligibleSubtotal <= 0.0) {
            throw new BusinessRuleException('Discount code does not apply to any items in your cart.', 422);
        }

        return $eligibleSubtotal;
    }
}
