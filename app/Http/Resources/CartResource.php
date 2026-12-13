<?php

namespace App\Http\Resources;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cart
 */
class CartResource extends JsonResource
{
    /**
     * Transform the cart model into an array with server-calculated totals.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $items = $this->items->map(static function ($item): array {
            $unitPrice = (float) ($item->product?->ProductPrice ?? 0);
            $lineTotal = round($unitPrice * $item->quantity, 2);

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->ProductName,
                'unit_price' => $unitPrice,
                'quantity' => (int) $item->quantity,
                'available_stock' => (int) ($item->product?->stock_qty ?? 0),
                'line_total' => $lineTotal,
            ];
        })->values();

        $subtotal = round((float) $items->sum('line_total'), 2);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'currency' => $this->currency,
            'status' => $this->status,
            'items' => $items,
            'subtotal' => $subtotal,
        ];
    }
}
