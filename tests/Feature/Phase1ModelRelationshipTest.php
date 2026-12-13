<?php

use App\Models\Address;
use App\Models\Allergen;
use App\Models\AppliedDiscount;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\City;
use App\Models\DeliveryMan;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('eloquent relationships resolve across user, address, cart, product, category, allergen, and purchase', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $product = Product::where('ProductName', 'Margherita')->firstOrFail();
    $courier = DeliveryMan::firstOrFail();
    $promo = PromoCode::where('PromoCodeName', 'WELCOME10')->firstOrFail();

    expect($customer->address)->toBeInstanceOf(Address::class)
        ->and($customer->address->city)->toBeInstanceOf(City::class)
        ->and($product->categories)->toHaveCount(1)
        ->and($product->categories->first())->toBeInstanceOf(Category::class)
        ->and($product->allergens)->toHaveCount(2)
        ->and($product->allergens->first())->toBeInstanceOf(Allergen::class);

    $cart = Cart::create([
        'user_id' => $customer->UserID,
        'currency' => 'BGN',
        'status' => Cart::STATUS_ACTIVE,
    ]);

    $cartItem = CartItem::create([
        'cart_id' => $cart->id,
        'product_id' => $product->ProductID,
        'quantity' => 2,
    ]);

    expect($cart->items)->toHaveCount(1)
        ->and($cartItem->product->ProductID)->toBe($product->ProductID)
        ->and($customer->carts)->toHaveCount(1);

    $purchase = Purchase::create([
        'User_UserID' => $customer->UserID,
        'PurchaseDate' => now()->toDateString(),
        'PurchaseTotalPrice' => 18.90,
        'PurchaseIsDelivery' => true,
        'DeliveryMen_DeliveryMenID' => $courier->DeliveryMenID,
        'DeliveryAddressID' => $customer->Adress_AddressID,
        'PromoCode_PromoCodeID' => $promo->PromoCodeID,
        'status' => Purchase::STATUS_NEW,
        'currency' => 'BGN',
        'subtotal' => 21.00,
        'discount_total' => 2.10,
        'stock_deducted' => true,
        'stock_restored' => false,
    ]);

    $purchase->products()->attach($product->ProductID, [
        'quantity' => 2,
        'unit_price' => 10.50,
        'line_total' => 21.00,
    ]);

    AppliedDiscount::create([
        'purchase_id' => $purchase->PurchaseID,
        'promocode_id' => $promo->PromoCodeID,
        'code_snapshot' => $promo->PromoCodeName,
        'discount_type_snapshot' => $promo->discount_type,
        'discount_value_snapshot' => $promo->discount_value,
        'discount_amount' => 2.10,
    ]);

    OrderStatusHistory::create([
        'purchase_id' => $purchase->PurchaseID,
        'from_status' => null,
        'to_status' => Purchase::STATUS_NEW,
        'changed_by' => $customer->UserID,
        'stock_effect' => OrderStatusHistory::STOCK_DEDUCTED,
        'note' => 'Order created',
    ]);

    expect($purchase->user->UserID)->toBe($customer->UserID)
        ->and($purchase->deliveryMan->DeliveryMenID)->toBe($courier->DeliveryMenID)
        ->and($purchase->products)->toHaveCount(1)
        ->and((int) $purchase->products->first()->pivot->quantity)->toBe(2)
        ->and($purchase->appliedDiscounts)->toHaveCount(1)
        ->and($purchase->statusHistories)->toHaveCount(1);
});

test('database enforces single line item per product in a cart', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $product = Product::where('ProductName', 'Margherita')->firstOrFail();

    $cart = Cart::create([
        'user_id' => $customer->UserID,
        'currency' => 'BGN',
        'status' => Cart::STATUS_ACTIVE,
    ]);

    CartItem::create([
        'cart_id' => $cart->id,
        'product_id' => $product->ProductID,
        'quantity' => 1,
    ]);

    expect(fn () => CartItem::create([
        'cart_id' => $cart->id,
        'product_id' => $product->ProductID,
        'quantity' => 3,
    ]))->toThrow(QueryException::class);
});

test('database prevents negative product stock and negative price', function (): void {
    $this->seed(DatabaseSeeder::class);

    $product = Product::where('ProductName', 'Margherita')->firstOrFail();

    expect(fn () => DB::statement('UPDATE product SET stock_qty = -5 WHERE ProductID = ?', [$product->ProductID]))
        ->toThrow(QueryException::class);

    expect(fn () => DB::statement('UPDATE product SET ProductPrice = -1.00 WHERE ProductID = ?', [$product->ProductID]))
        ->toThrow(QueryException::class);
});
