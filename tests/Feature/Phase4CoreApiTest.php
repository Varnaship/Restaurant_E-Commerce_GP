<?php

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTruncation::class);

test('public catalog supports pagination, search, category filter, and price range filter', function (): void {
    $this->seed(DatabaseSeeder::class);

    $pizzaCategory = Category::where('CategoryName', 'Pizza')->firstOrFail();

    $this->getJson('/api/products?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data', 'links', 'meta']);

    $this->getJson('/api/products?search=Margherita')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Margherita');

    $this->getJson("/api/products?category_id={$pizzaCategory->CategoryID}&min_price=10&max_price=11")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Margherita');

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'name', 'is_active']]]);
});

test('cart enforces single line item per product and caps quantity at available stock', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $margherita->update(['stock_qty' => 5]);

    Sanctum::actingAs($customer);

    $this->postJson('/api/cart/items', [
        'product_id' => $margherita->ProductID,
        'quantity' => 2,
    ])->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.quantity', 2)
        ->assertJsonPath('data.subtotal', 21);

    // Adding the same product increments the existing row instead of duplicating
    $this->postJson('/api/cart/items', [
        'product_id' => $margherita->ProductID,
        'quantity' => 2,
    ])->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.quantity', 4)
        ->assertJsonPath('data.subtotal', 42);

    // Exceeding available stock (4 + 2 = 6 > 5) must fail
    $this->postJson('/api/cart/items', [
        'product_id' => $margherita->ProductID,
        'quantity' => 2,
    ])->assertStatus(422);

    // Updating quantity directly works within stock and rejects 0 or negative
    $this->patchJson("/api/cart/items/{$margherita->ProductID}", ['quantity' => 3])
        ->assertOk()
        ->assertJsonPath('data.items.0.quantity', 3);

    $this->patchJson("/api/cart/items/{$margherita->ProductID}", ['quantity' => 0])
        ->assertStatus(422);

    $this->deleteJson("/api/cart/items/{$margherita->ProductID}")
        ->assertOk()
        ->assertJsonCount(0, 'data.items');
});

test('server validates discount code rules and ignores client-supplied price or total overrides', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();

    PromoCode::create([
        'PromoCodeName' => 'EXPIRED10',
        'discount_type' => PromoCode::TYPE_PERCENT,
        'discount_value' => 10,
        'min_order_amount' => 0,
        'usage_limit' => 10,
        'used_count' => 0,
        'valid_from' => now()->subDays(10),
        'valid_to' => now()->subDay(),
        'is_active' => true,
    ]);

    PromoCode::create([
        'PromoCodeName' => 'MAXEDOUT',
        'discount_type' => PromoCode::TYPE_FIXED,
        'discount_value' => 5,
        'min_order_amount' => 0,
        'usage_limit' => 1,
        'used_count' => 1,
        'is_active' => true,
    ]);

    Sanctum::actingAs($customer);

    // 1x Margherita = 10.50 (below WELCOME10 min_order_amount of 15.00)
    $this->postJson('/api/cart/items', [
        'product_id' => $margherita->ProductID,
        'quantity' => 1,
    ])->assertOk();

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'WELCOME10'])
        ->assertStatus(422);

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'EXPIRED10'])
        ->assertStatus(422);

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'MAXEDOUT'])
        ->assertStatus(422);

    // Increase to 2x Margherita = 21.00 -> WELCOME10 (10%) = 2.10 discount, 18.90 final
    $this->patchJson("/api/cart/items/{$margherita->ProductID}", ['quantity' => 2])->assertOk();

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'WELCOME10'])
        ->assertOk()
        ->assertJsonPath('discount_amount', 2.1)
        ->assertJsonPath('final_total', 18.9);

    // Attempt to spoof subtotal/total/discount_total in checkout payload -> server ignores spoofed values
    $orderResponse = $this->postJson('/api/orders', [
        'is_delivery' => true,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'shipping_address' => '10 Vitosha Blvd, Sofia',
        'currency' => 'BGN',
        'discount_code' => 'WELCOME10',
        'subtotal' => 1.00,
        'discount_total' => 99.00,
        'total' => 0.01,
    ]);

    $orderResponse->assertCreated()
        ->assertJsonPath('data.subtotal', 21)
        ->assertJsonPath('data.discount_total', 2.1)
        ->assertJsonPath('data.total', 18.9)
        ->assertJsonPath('data.status', Purchase::STATUS_NEW);

    expect(Cart::where('user_id', $customer->UserID)->where('status', Cart::STATUS_ACTIVE)->count())->toBe(0);
});

test('order lifecycle API transitions statuses and restores stock exactly once', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $initialStock = $margherita->stock_qty;

    Sanctum::actingAs($customer);
    $this->postJson('/api/cart/items', ['product_id' => $margherita->ProductID, 'quantity' => 3])->assertOk();

    $orderRes = $this->postJson('/api/orders', [
        'is_delivery' => false,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ])->assertCreated();

    $orderId = $orderRes->json('data.id');
    expect((int) $margherita->fresh()->stock_qty)->toBe($initialStock - 3);

    Sanctum::actingAs($manager);
    $this->patchJson("/api/orders/{$orderId}/status", ['status' => Purchase::STATUS_PAID])
        ->assertOk()
        ->assertJsonPath('data.status', Purchase::STATUS_PAID);

    $this->patchJson("/api/orders/{$orderId}/status", ['status' => Purchase::STATUS_FULFILLED])
        ->assertOk()
        ->assertJsonPath('data.status', Purchase::STATUS_FULFILLED);

    $this->patchJson("/api/orders/{$orderId}/status", ['status' => Purchase::STATUS_REFUNDED])
        ->assertOk()
        ->assertJsonPath('data.status', Purchase::STATUS_REFUNDED)
        ->assertJsonPath('data.stock_restored', true);

    expect((int) $margherita->fresh()->stock_qty)->toBe($initialStock);

    // Second cancel/archive attempt after refund must fail and never double-restore stock
    $this->postJson("/api/orders/{$orderId}/archive", ['reason' => 'Duplicate attempt'])
        ->assertStatus(422);

    expect((int) $margherita->fresh()->stock_qty)->toBe($initialStock);
});

test('admin crud endpoints validate inputs and manage categories, products, and discount codes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@restaurant.local')->firstOrFail();
    Sanctum::actingAs($admin);

    $catRes = $this->postJson('/api/admin/categories', ['name' => 'Specials'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Specials');
    $categoryId = $catRes->json('data.id');

    $prodRes = $this->postJson('/api/admin/products', [
        'category_id' => $categoryId,
        'name' => 'Truffle Pasta',
        'description' => 'Fresh tagliatelle with black truffle',
        'price' => 19.50,
        'weight' => 380,
        'rating' => 5,
        'stock_qty' => 15,
        'currency' => 'BGN',
    ])->assertCreated()
        ->assertJsonPath('data.name', 'Truffle Pasta');
    $productId = $prodRes->json('data.id');

    $this->putJson("/api/admin/products/{$productId}", [
        'category_id' => $categoryId,
        'name' => 'Truffle Pasta Reserve',
        'description' => 'Updated description',
        'price' => 21.00,
        'stock_qty' => 12,
        'currency' => 'BGN',
    ])->assertOk()
        ->assertJsonPath('data.price', 21);

    // Negative price or unsupported currency rejected by Form Request
    $this->postJson('/api/admin/products', [
        'category_id' => $categoryId,
        'name' => 'Bad Dish',
        'price' => -2,
        'stock_qty' => 5,
        'currency' => 'XYZ',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['price', 'currency']);

    $promoRes = $this->postJson('/api/admin/discount-codes', [
        'code' => 'VIP25',
        'discount_type' => 'percent',
        'discount_value' => 25,
        'min_order_amount' => 20,
        'usage_limit' => 50,
    ])->assertCreated()
        ->assertJsonPath('data.code', 'VIP25');
    $promoId = $promoRes->json('data.id');

    $this->deleteJson("/api/admin/discount-codes/{$promoId}")->assertOk();
    $this->deleteJson("/api/admin/products/{$productId}")->assertOk();
});
