<?php

use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use App\Models\User;
use App\Services\StoredProcedureService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;

uses(DatabaseTruncation::class);

test('sp_upsert_product creates and updates products and rejects invalid negative inputs', function (): void {
    $this->seed(DatabaseSeeder::class);

    $service = app(StoredProcedureService::class);
    $category = Category::where('CategoryName', 'Pizza')->firstOrFail();

    $productId = $service->upsertProduct([
        'category_id' => $category->CategoryID,
        'name' => 'Quattro Formaggi',
        'description' => 'Four cheese artisan pizza',
        'price' => 14.50,
        'weight' => 450,
        'rating' => 5,
        'stock_qty' => 25,
        'currency' => 'BGN',
        'is_active' => true,
    ]);

    expect($productId)->toBeGreaterThan(0);

    $created = Product::findOrFail($productId);
    expect($created->ProductName)->toBe('Quattro Formaggi')
        ->and((int) $created->stock_qty)->toBe(25)
        ->and($created->categories->pluck('CategoryID')->all())->toContain($category->CategoryID);

    $service->upsertProduct([
        'product_id' => $productId,
        'category_id' => $category->CategoryID,
        'name' => 'Quattro Formaggi Deluxe',
        'description' => 'Updated four cheese pizza',
        'price' => 16.00,
        'weight' => 470,
        'rating' => 5,
        'stock_qty' => 30,
        'currency' => 'BGN',
        'is_active' => true,
    ]);

    $created->refresh();
    expect($created->ProductName)->toBe('Quattro Formaggi Deluxe')
        ->and((float) $created->ProductPrice)->toBe(16.00)
        ->and((int) $created->stock_qty)->toBe(30);

    expect(fn () => $service->upsertProduct([
        'category_id' => $category->CategoryID,
        'name' => 'Invalid Negative Stock',
        'price' => 10.00,
        'stock_qty' => -3,
    ]))->toThrow(BusinessRuleException::class, 'Product stock must be non-negative.');

    expect(fn () => $service->upsertProduct([
        'category_id' => $category->CategoryID,
        'name' => 'Invalid Negative Price',
        'price' => -5.00,
        'stock_qty' => 10,
    ]))->toThrow(BusinessRuleException::class, 'Product price must be non-negative.');
});

test('sp_checkout_create_order succeeds, applies discount, deducts stock once, and clears cart', function (): void {
    $this->seed(DatabaseSeeder::class);

    $service = app(StoredProcedureService::class);
    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail();
    $promo = PromoCode::where('PromoCodeName', 'WELCOME10')->firstOrFail();

    $initialMargheritaStock = $margherita->stock_qty;
    $initialBurgerStock = $burger->stock_qty;

    $cart = Cart::create([
        'user_id' => $customer->UserID,
        'currency' => 'BGN',
        'status' => Cart::STATUS_ACTIVE,
    ]);

    CartItem::create(['cart_id' => $cart->id, 'product_id' => $margherita->ProductID, 'quantity' => 2]);
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $burger->ProductID, 'quantity' => 1]);

    // Subtotal = (2 * 10.50) + (1 * 13.90) = 34.90; WELCOME10 (10%) = 3.49; Total = 31.41
    $purchaseId = $service->checkoutCreateOrder([
        'user_id' => $customer->UserID,
        'cart_id' => $cart->id,
        'discount_code' => 'WELCOME10',
        'is_delivery' => true,
        'delivery_address_id' => $customer->Adress_AddressID,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'shipping_address' => '10 Vitosha Blvd, Sofia',
        'currency' => 'BGN',
        'notes' => 'Ring doorbell twice',
    ]);

    $purchase = Purchase::with(['products', 'appliedDiscounts', 'statusHistories'])->findOrFail($purchaseId);
    $margherita->refresh();
    $burger->refresh();
    $promo->refresh();
    $cart->refresh();

    expect($purchase->status)->toBe(Purchase::STATUS_NEW)
        ->and((float) $purchase->subtotal)->toBe(34.90)
        ->and((float) $purchase->discount_total)->toBe(3.49)
        ->and((float) $purchase->PurchaseTotalPrice)->toBe(31.41)
        ->and($purchase->stock_deducted)->toBeTrue()
        ->and($purchase->stock_restored)->toBeFalse()
        ->and($purchase->products)->toHaveCount(2)
        ->and($purchase->appliedDiscounts)->toHaveCount(1)
        ->and($purchase->statusHistories)->toHaveCount(1)
        ->and((int) $margherita->stock_qty)->toBe($initialMargheritaStock - 2)
        ->and((int) $burger->stock_qty)->toBe($initialBurgerStock - 1)
        ->and((int) $promo->used_count)->toBe(1)
        ->and($cart->status)->toBe(Cart::STATUS_CONVERTED)
        ->and($cart->items()->count())->toBe(0);
});

test('sp_checkout_create_order rolls back all changes when second cart item exceeds stock', function (): void {
    $this->seed(DatabaseSeeder::class);

    $service = app(StoredProcedureService::class);
    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail();

    $burger->update(['stock_qty' => 2]);

    $initialMargheritaStock = $margherita->stock_qty;
    $initialOrderCount = Purchase::count();

    $cart = Cart::create([
        'user_id' => $customer->UserID,
        'currency' => 'BGN',
        'status' => Cart::STATUS_ACTIVE,
    ]);

    // Item 1 succeeds, Item 2 exceeds stock (5 > 2) -> must roll back Item 1's decrement too
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $margherita->ProductID, 'quantity' => 3]);
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $burger->ProductID, 'quantity' => 5]);

    expect(fn () => $service->checkoutCreateOrder([
        'user_id' => $customer->UserID,
        'cart_id' => $cart->id,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]))->toThrow(BusinessRuleException::class, 'Insufficient product stock');

    $margherita->refresh();
    $burger->refresh();
    $cart->refresh();

    expect((int) $margherita->stock_qty)->toBe($initialMargheritaStock)
        ->and((int) $burger->stock_qty)->toBe(2)
        ->and(Purchase::count())->toBe($initialOrderCount)
        ->and($cart->status)->toBe(Cart::STATUS_ACTIVE)
        ->and($cart->items()->count())->toBe(2);
});

test('sp_transition_order_status and sp_cancel_and_archive_order preserve history and prevent double stock restoration', function (): void {
    $this->seed(DatabaseSeeder::class);

    $service = app(StoredProcedureService::class);
    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();

    $initialStock = $margherita->stock_qty;

    $cart = Cart::create([
        'user_id' => $customer->UserID,
        'currency' => 'BGN',
        'status' => Cart::STATUS_ACTIVE,
    ]);
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $margherita->ProductID, 'quantity' => 4]);

    $purchaseId = $service->checkoutCreateOrder([
        'user_id' => $customer->UserID,
        'cart_id' => $cart->id,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);

    $service->transitionOrderStatus($purchaseId, Purchase::STATUS_PAID, $manager->UserID, 'Payment confirmed');
    $service->transitionOrderStatus($purchaseId, Purchase::STATUS_FULFILLED, $manager->UserID, 'Delivered');
    $service->transitionOrderStatus($purchaseId, Purchase::STATUS_REFUNDED, $manager->UserID, 'Customer refund');

    $margherita->refresh();
    $purchase = Purchase::with('statusHistories')->findOrFail($purchaseId);

    expect($purchase->status)->toBe(Purchase::STATUS_REFUNDED)
        ->and($purchase->stock_restored)->toBeTrue()
        ->and((int) $margherita->stock_qty)->toBe($initialStock)
        ->and($purchase->statusHistories)->toHaveCount(4);

    // Illegal transition after refunded must fail and leave stock untouched
    expect(fn () => $service->transitionOrderStatus($purchaseId, Purchase::STATUS_PAID, $manager->UserID, 'Illegal'))
        ->toThrow(BusinessRuleException::class, 'Invalid order status transition.');

    // Cancel & archive a fresh new order
    $cart2 = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart2->id, 'product_id' => $margherita->ProductID, 'quantity' => 2]);

    $purchaseId2 = $service->checkoutCreateOrder([
        'user_id' => $customer->UserID,
        'cart_id' => $cart2->id,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);

    $service->cancelAndArchiveOrder($purchaseId2, $manager->UserID, 'Customer changed mind');

    $margherita->refresh();
    $purchase2 = Purchase::with('statusHistories')->findOrFail($purchaseId2);

    expect($purchase2->status)->toBe(Purchase::STATUS_CANCELLED)
        ->and($purchase2->is_archived)->toBeTrue()
        ->and($purchase2->cancelled_reason)->toBe('Customer changed mind')
        ->and((int) $margherita->stock_qty)->toBe($initialStock)
        ->and($purchase2->statusHistories)->toHaveCount(2);

    // Re-archiving must be rejected
    expect(fn () => $service->cancelAndArchiveOrder($purchaseId2, $manager->UserID, 'Duplicate'))
        ->toThrow(BusinessRuleException::class, 'already cancelled and archived');
});

test('sp_report_sales_by_category_period returns parameterized JOIN and GROUP BY aggregates', function (): void {
    $this->seed(DatabaseSeeder::class);

    $service = app(StoredProcedureService::class);
    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail();
    $pizzaCategory = Category::where('CategoryName', 'Pizza')->firstOrFail();

    $cart = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $margherita->ProductID, 'quantity' => 2]);
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $burger->ProductID, 'quantity' => 1]);

    $service->checkoutCreateOrder([
        'user_id' => $customer->UserID,
        'cart_id' => $cart->id,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);

    $allRows = $service->reportSalesByCategoryPeriod(
        now()->subDay()->toDateString(),
        now()->addDay()->toDateString(),
        null,
        Purchase::STATUS_NEW
    );

    expect($allRows)->toHaveCount(2);

    $pizzaRows = $service->reportSalesByCategoryPeriod(
        now()->subDay()->toDateString(),
        now()->addDay()->toDateString(),
        $pizzaCategory->CategoryID,
        Purchase::STATUS_NEW
    );

    expect($pizzaRows)->toHaveCount(1)
        ->and($pizzaRows[0]['category_name'])->toBe('Pizza')
        ->and((int) $pizzaRows[0]['order_count'])->toBe(1)
        ->and((int) $pizzaRows[0]['units_sold'])->toBe(2)
        ->and((float) $pizzaRows[0]['gross_revenue'])->toBe(21.00);
});
