<?php

namespace App\Http\Resources;

use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Purchase
 */
class OrderResource extends JsonResource
{
    /**
     * Transform the purchase/order model into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->PurchaseID,
            'user_id' => $this->User_UserID,
            'order_date' => $this->PurchaseDate?->toDateString(),
            'status' => $this->status,
            'currency' => $this->currency,
            'subtotal' => (float) $this->subtotal,
            'discount_total' => (float) $this->discount_total,
            'total' => (float) $this->PurchaseTotalPrice,
            'is_delivery' => (bool) $this->PurchaseIsDelivery,
            'delivery_address_id' => $this->DeliveryAddressID,
            'shipping_address' => $this->shipping_address,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'stock_deducted' => (bool) $this->stock_deducted,
            'stock_restored' => (bool) $this->stock_restored,
            'is_archived' => (bool) $this->is_archived,
            'cancelled_reason' => $this->cancelled_reason,
            'notes' => $this->notes,
            'courier' => $this->whenLoaded('deliveryMan', function (): ?array {
                if ($this->deliveryMan === null) {
                    return null;
                }

                return [
                    'id' => $this->deliveryMan->DeliveryMenID,
                    'first_name' => $this->deliveryMan->DeliveryMenFirstName,
                    'last_name' => $this->deliveryMan->DeliveryMenLastName,
                    'phone' => $this->deliveryMan->phone,
                ];
            }),
            'items' => $this->whenLoaded('products', function (): array {
                return $this->products->map(static fn ($product): array => [
                    'product_id' => $product->ProductID,
                    'name' => $product->ProductName,
                    'quantity' => (int) $product->pivot->quantity,
                    'unit_price' => (float) $product->pivot->unit_price,
                    'line_total' => (float) $product->pivot->line_total,
                ])->values()->all();
            }),
            'applied_discounts' => $this->whenLoaded('appliedDiscounts', function (): array {
                return $this->appliedDiscounts->map(static fn ($discount): array => [
                    'code' => $discount->code_snapshot,
                    'type' => $discount->discount_type_snapshot,
                    'value' => (float) $discount->discount_value_snapshot,
                    'discount_amount' => (float) $discount->discount_amount,
                ])->values()->all();
            }),
            'status_histories' => $this->whenLoaded('statusHistories', function (): array {
                return $this->statusHistories->map(static fn ($history): array => [
                    'from_status' => $history->from_status,
                    'to_status' => $history->to_status,
                    'changed_by' => $history->changed_by,
                    'stock_effect' => $history->stock_effect,
                    'note' => $history->note,
                    'created_at' => $history->created_at?->toIso8601String(),
                ])->values()->all();
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
