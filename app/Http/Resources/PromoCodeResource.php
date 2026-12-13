<?php

namespace App\Http\Resources;

use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PromoCode
 */
class PromoCodeResource extends JsonResource
{
    /**
     * Transform the promo code model into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->PromoCodeID,
            'code' => $this->PromoCodeName,
            'discount_type' => $this->discount_type,
            'discount_value' => (float) $this->discount_value,
            'min_order_amount' => (float) $this->min_order_amount,
            'usage_limit' => $this->usage_limit,
            'used_count' => (int) $this->used_count,
            'valid_from' => $this->valid_from?->toIso8601String(),
            'valid_to' => $this->valid_to?->toIso8601String(),
            'is_active' => (bool) $this->is_active,
        ];
    }
}
