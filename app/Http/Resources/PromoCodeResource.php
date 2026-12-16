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
            'scope' => $this->when(
                $this->relationLoaded('scopedProducts') || $this->relationLoaded('scopedCategories'),
                fn (): string => $this->isScoped() ? 'scoped' : 'order'
            ),
            'products' => $this->whenLoaded('scopedProducts', function (): array {
                return $this->scopedProducts->map(static fn ($product): array => [
                    'id' => $product->ProductID,
                    'name' => $product->ProductName,
                ])->values()->all();
            }),
            'categories' => $this->whenLoaded('scopedCategories', function (): array {
                return $this->scopedCategories->map(static fn ($category): array => [
                    'id' => $category->CategoryID,
                    'name' => $category->CategoryName,
                ])->values()->all();
            }),
        ];
    }
}
