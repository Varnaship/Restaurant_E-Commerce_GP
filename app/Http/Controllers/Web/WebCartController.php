<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\Address;
use App\Models\Product;
use App\Services\CartService;
use App\Services\DiscountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebCartController extends Controller
{
    public function __construct(
        public CartService $cartService,
        public DiscountService $discountService,
    ) {}

    /**
     * Show the active shopping cart, discount preview, and checkout form.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->load('address.city');
        $cart = $this->cartService->getOrCreateActiveCart($user);
        $subtotal = $this->cartService->calculateSubtotal($cart);

        $promoCode = trim((string) $request->string('promo_code'));
        $discountPreview = null;
        $discountError = null;

        if ($promoCode !== '' && $cart->items->isNotEmpty()) {
            try {
                $discountPreview = $this->discountService->validateAndCalculate($promoCode, $subtotal, $cart);
            } catch (BusinessRuleException $e) {
                $discountError = $e->getMessage();
            }
        }

        return view('pages.cart', [
            'user' => $user,
            'cart' => $cart,
            'subtotal' => $subtotal,
            'promoCode' => $promoCode,
            'discountPreview' => $discountPreview,
            'discountError' => $discountError,
            'addresses' => Address::with('city')->orderBy('AddressID')->get(),
        ]);
    }

    /**
     * Add a product to the active cart or increment its quantity.
     */
    public function addItem(AddCartItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->cartService->addItem(
                $request->user(),
                (int) $validated['product_id'],
                (int) $validated['quantity']
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Item added to your cart.');
    }

    /**
     * Update a cart item's quantity.
     */
    public function updateItem(UpdateCartItemRequest $request, Product $product): RedirectResponse
    {
        try {
            $this->cartService->updateItemQuantity(
                $request->user(),
                $product,
                (int) $request->validated('quantity')
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Cart quantity updated.');
    }

    /**
     * Remove a product line item from the active cart.
     */
    public function removeItem(Request $request, Product $product): RedirectResponse
    {
        $this->cartService->removeItem($request->user(), $product);

        return redirect()->route('cart.index')->with('success', 'Item removed from cart.');
    }
}
