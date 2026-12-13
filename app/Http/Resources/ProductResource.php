<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * Transform the product model into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ProductID,
            'name' => $this->ProductName,
            'description' => $this->ProductDescription,
            'price' => (float) $this->ProductPrice,
            'weight' => (int) $this->ProductWeight,
            'rating' => (int) $this->ProductRating,
            'stock_qty' => (int) $this->stock_qty,
            'currency' => $this->currency,
            'is_active' => (bool) $this->is_active,
            'is_archived' => (bool) $this->is_archived,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'allergens' => $this->whenLoaded('allergens', function (): array {
                return $this->allergens->map(static fn ($allergen): array => [
                    'id' => $allergen->AllergenID,
                    'name' => $allergen->AllergenName,
                ])->values()->all();
            }),
            'promo_code' => new PromoCodeResource($this->whenLoaded('promoCode')),
        ];
    }
}
