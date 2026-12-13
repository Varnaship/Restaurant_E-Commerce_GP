<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\PromoCode;

class DiscountService
{
    /**
     * Validate a promo code against the current order subtotal and calculate the discount.
     *
     * @return array{promo_code: PromoCode, discount_amount: float, final_total: float}
     */
    public function validateAndCalculate(string $code, float $subtotal): array
    {
        $promo = PromoCode::where('PromoCodeName', trim($code))->first();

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

        if ($subtotal < (float) $promo->min_order_amount) {
            throw new BusinessRuleException(
                sprintf('Order subtotal must be at least %.2f to use this discount code.', (float) $promo->min_order_amount),
                422
            );
        }

        if ($promo->discount_type === PromoCode::TYPE_PERCENT) {
            $discountAmount = round($subtotal * ((float) $promo->discount_value / 100), 2);
        } else {
            $discountAmount = round(min((float) $promo->discount_value, $subtotal), 2);
        }

        $finalTotal = round(max(0.00, $subtotal - $discountAmount), 2);

        return [
            'promo_code' => $promo,
            'discount_amount' => $discountAmount,
            'final_total' => $finalTotal,
        ];
    }
}
