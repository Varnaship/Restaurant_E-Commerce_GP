<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartService
{
    /**
     * Get the user's active cart or create one if none exists.
     */
    public function getOrCreateActiveCart(User $user): Cart
    {
        $cart = Cart::firstOrCreate(
            [
                'user_id' => $user->UserID,
                'status' => Cart::STATUS_ACTIVE,
            ],
            [
                'currency' => 'BGN',
            ]
        );

        return $cart->load('items.product');
    }

    /**
     * Add a product to the cart or increment its quantity on the existing line item.
     */
    public function addItem(User $user, int $productId, int $quantity): Cart
    {
        if ($quantity <= 0) {
            throw new BusinessRuleException('Quantity must be a positive integer.', 422);
        }

        return DB::transaction(function () use ($user, $productId, $quantity): Cart {
            $product = Product::lockForUpdate()->findOrFail($productId);

            if (! (bool) $product->is_active || (bool) $product->is_archived) {
                throw new BusinessRuleException('Product is not available for purchase.', 422);
            }

            $cart = $this->getOrCreateActiveCart($user);
            $existingItem = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $product->ProductID)
                ->lockForUpdate()
                ->first();

            $targetQuantity = $existingItem !== null
                ? $existingItem->quantity + $quantity
                : $quantity;

            if ($targetQuantity > (int) $product->stock_qty) {
                throw new BusinessRuleException(
                    sprintf('Requested quantity (%d) exceeds available stock (%d).', $targetQuantity, (int) $product->stock_qty),
                    422
                );
            }

            if ($existingItem !== null) {
                $existingItem->update(['quantity' => $targetQuantity]);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->ProductID,
                    'quantity' => $targetQuantity,
                ]);
            }

            return $cart->fresh('items.product');
        });
    }

    /**
     * Set an exact quantity for an existing product in the user's active cart.
     */
    public function updateItemQuantity(User $user, Product $product, int $quantity): Cart
    {
        if ($quantity <= 0) {
            throw new BusinessRuleException('Quantity must be a positive integer.', 422);
        }

        $cart = $this->getOrCreateActiveCart($user);
        $item = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $product->ProductID)
            ->first();

        if ($item === null) {
            throw new BusinessRuleException('Product is not in your active cart.', 404);
        }

        if ($quantity > (int) $product->stock_qty) {
            throw new BusinessRuleException(
                sprintf('Requested quantity (%d) exceeds available stock (%d).', $quantity, (int) $product->stock_qty),
                422
            );
        }

        $item->update(['quantity' => $quantity]);

        return $cart->fresh('items.product');
    }

    /**
     * Remove a product line item from the user's active cart.
     */
    public function removeItem(User $user, Product $product): Cart
    {
        $cart = $this->getOrCreateActiveCart($user);

        CartItem::where('cart_id', $cart->id)
            ->where('product_id', $product->ProductID)
            ->delete();

        return $cart->fresh('items.product');
    }

    /**
     * Calculate the cart subtotal strictly from current server-side product prices.
     */
    public function calculateSubtotal(Cart $cart): float
    {
        $cart->loadMissing('items.product');

        $subtotal = $cart->items->sum(static function (CartItem $item): float {
            return (float) ($item->product?->ProductPrice ?? 0) * $item->quantity;
        });

        return round((float) $subtotal, 2);
    }
}
