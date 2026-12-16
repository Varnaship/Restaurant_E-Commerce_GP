<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Requests\Cart\ValidateDiscountRequest;
use App\Http\Resources\CartResource;
use App\Models\Product;
use App\Models\PromoCode;
use App\Services\CartService;
use App\Services\DiscountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CartController extends Controller
{
    public function __construct(
        public CartService $cartService,
        public DiscountService $discountService,
    ) {}

    /**
     * Return the authenticated user's active cart with server-calculated totals.
     */
    public function show(Request $request): CartResource
    {
        $cart = $this->cartService->getOrCreateActiveCart($request->user());

        return new CartResource($cart);
    }

    /**
     * Add a product or increment quantity on its existing cart line item.
     */
    public function addItem(AddCartItemRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $cart = $this->cartService->addItem(
            $request->user(),
            (int) $validated['product_id'],
            (int) $validated['quantity']
        );

        return (new CartResource($cart))->response()->setStatusCode(200);
    }

    /**
     * Update the exact quantity of a product in the active cart.
     */
    public function updateItem(UpdateCartItemRequest $request, Product $product): CartResource
    {
        $cart = $this->cartService->updateItemQuantity(
            $request->user(),
            $product,
            (int) $request->validated('quantity')
        );

        return new CartResource($cart);
    }

    /**
     * Remove a product line item from the active cart.
     */
    public function removeItem(Request $request, Product $product): CartResource
    {
        $cart = $this->cartService->removeItem($request->user(), $product);

        return new CartResource($cart);
    }

    /**
     * Validate a discount code server-side against the active cart subtotal.
     */
    public function validateDiscount(ValidateDiscountRequest $request): JsonResponse
    {
        Gate::authorize('apply', PromoCode::class);

        $cart = $this->cartService->getOrCreateActiveCart($request->user());
        $subtotal = $this->cartService->calculateSubtotal($cart);

        $result = $this->discountService->validateAndCalculate(
            (string) $request->validated('discount_code'),
            $subtotal,
            $cart
        );

        return response()->json([
            'code' => $result['promo_code']->PromoCodeName,
            'discount_type' => $result['promo_code']->discount_type,
            'discount_value' => (float) $result['promo_code']->discount_value,
            'subtotal' => $subtotal,
            'eligible_subtotal' => $result['eligible_subtotal'],
            'discount_amount' => $result['discount_amount'],
            'final_total' => $result['final_total'],
        ]);
    }
}
