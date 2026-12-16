<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTruncation::class);

test('admin can create and update product-scoped and category-scoped promo codes via api and web', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@restaurant.local')->firstOrFail();
    $pizzaCategory = Category::where('CategoryName', 'Pizza')->firstOrFail();
    $burgersCategory = Category::where('CategoryName', 'Burgers')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail();

    Sanctum::actingAs($admin);

    $createRes = $this->postJson('/api/admin/discount-codes', [
        'code' => 'PIZZA20',
        'discount_type' => PromoCode::TYPE_PERCENT,
        'discount_value' => 20,
        'min_order_amount' => 10,
        'category_ids' => [$pizzaCategory->CategoryID],
        'product_ids' => [$burger->ProductID],
    ])->assertCreated()
        ->assertJsonPath('data.code', 'PIZZA20')
        ->assertJsonPath('data.scope', 'scoped')
        ->assertJsonPath('data.categories.0.id', $pizzaCategory->CategoryID)
        ->assertJsonPath('data.products.0.id', $burger->ProductID);

    $promoId = $createRes->json('data.id');

    $this->putJson("/api/admin/discount-codes/{$promoId}", [
        'code' => 'PIZZA20',
        'discount_type' => PromoCode::TYPE_PERCENT,
        'discount_value' => 25,
        'min_order_amount' => 10,
        'category_ids' => [$burgersCategory->CategoryID],
        'product_ids' => [],
    ])->assertOk()
        ->assertJsonPath('data.discount_value', 25)
        ->assertJsonPath('data.categories.0.id', $burgersCategory->CategoryID)
        ->assertJsonCount(0, 'data.products');

    $this->actingAs($admin)
        ->post('/admin/discount-codes', [
            'code' => 'MARG5',
            'discount_type' => PromoCode::TYPE_FIXED,
            'discount_value' => 5,
            'product_ids' => [$margherita->ProductID],
        ])->assertRedirect();

    $webPromo = PromoCode::with('scopedProducts')
        ->where('PromoCodeName', 'MARG5')
        ->firstOrFail();

    expect($webPromo->scopedProducts->pluck('ProductID')->all())->toBe([$margherita->ProductID]);
});

test('product-scoped promo code rejects ineligible carts and discounts only matching products at validation and checkout', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail(); // 10.50
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail(); // 13.90

    $promo = PromoCode::create([
        'PromoCodeName' => 'MARGONLY20',
        'discount_type' => PromoCode::TYPE_PERCENT,
        'discount_value' => 20,
        'min_order_amount' => 0,
        'is_active' => true,
    ]);
    $promo->syncScopes([$margherita->ProductID], []);

    Sanctum::actingAs($customer);

    // Cart with only Burger -> ineligible
    $this->postJson('/api/cart/items', [
        'product_id' => $burger->ProductID,
        'quantity' => 1,
    ])->assertOk();

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'MARGONLY20'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Discount code does not apply to any items in your cart.');

    $this->postJson('/api/orders', [
        'is_delivery' => false,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
        'discount_code' => 'MARGONLY20',
    ])->assertStatus(422);

    // Add 2x Margherita (21.00 eligible) + 1x Burger (13.90 ineligible) = 34.90 subtotal
    // 20% of 21.00 = 4.20 discount -> 30.70 final total
    $this->postJson('/api/cart/items', [
        'product_id' => $margherita->ProductID,
        'quantity' => 2,
    ])->assertOk();

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'MARGONLY20'])
        ->assertOk()
        ->assertJsonPath('subtotal', 34.9)
        ->assertJsonPath('eligible_subtotal', 21)
        ->assertJsonPath('discount_amount', 4.2)
        ->assertJsonPath('final_total', 30.7);

    $orderRes = $this->postJson('/api/orders', [
        'is_delivery' => false,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
        'discount_code' => 'MARGONLY20',
    ])->assertCreated()
        ->assertJsonPath('data.subtotal', 34.9)
        ->assertJsonPath('data.discount_total', 4.2)
        ->assertJsonPath('data.total', 30.7)
        ->assertJsonPath('data.status', Purchase::STATUS_NEW);

    expect($orderRes->json('data.id'))->toBeGreaterThan(0);
});

test('category-scoped promo code enforces min eligible spend, avoids double-counting multi-category items, and caps fixed discount', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $pizzaCategory = Category::where('CategoryName', 'Pizza')->firstOrFail();
    $saladsCategory = Category::where('CategoryName', 'Salads')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail(); // 10.50 (Pizza)
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail(); // 13.90 (Burgers)

    // Attach Margherita to Salads as well to confirm it is never double-counted
    $margherita->categories()->syncWithoutDetaching([$saladsCategory->CategoryID]);

    // Fixed 15.00 discount on Pizza & Salads, requiring min 15.00 of eligible items
    $promo = PromoCode::create([
        'PromoCodeName' => 'PIZZASALAD15',
        'discount_type' => PromoCode::TYPE_FIXED,
        'discount_value' => 15,
        'min_order_amount' => 15,
        'is_active' => true,
    ]);
    $promo->syncScopes([], [$pizzaCategory->CategoryID, $saladsCategory->CategoryID]);

    Sanctum::actingAs($customer);

    // 1x Margherita (10.50 eligible) + 1x Burger (13.90 ineligible) = 24.40 total, but eligible is 10.50 < 15.00
    $this->postJson('/api/cart/items', ['product_id' => $margherita->ProductID, 'quantity' => 1])->assertOk();
    $this->postJson('/api/cart/items', ['product_id' => $burger->ProductID, 'quantity' => 1])->assertOk();

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'PIZZASALAD15'])
        ->assertStatus(422);

    // Increase Margherita to 2x (21.00 eligible, not 42.00) + 1x Burger (13.90) = 34.90 subtotal
    $this->patchJson("/api/cart/items/{$margherita->ProductID}", ['quantity' => 2])->assertOk();

    $this->postJson('/api/cart/validate-discount', ['discount_code' => 'PIZZASALAD15'])
        ->assertOk()
        ->assertJsonPath('subtotal', 34.9)
        ->assertJsonPath('eligible_subtotal', 21)
        ->assertJsonPath('discount_amount', 15)
        ->assertJsonPath('final_total', 19.9);

    $this->postJson('/api/orders', [
        'is_delivery' => false,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
        'discount_code' => 'PIZZASALAD15',
    ])->assertCreated()
        ->assertJsonPath('data.subtotal', 34.9)
        ->assertJsonPath('data.discount_total', 15)
        ->assertJsonPath('data.total', 19.9);
});

test('web menu, deal page, and cart preview display scoped promo restrictions', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $pizzaCategory = Category::where('CategoryName', 'Pizza')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail();

    $promo = PromoCode::create([
        'PromoCodeName' => 'PIZZADEAL10',
        'discount_type' => PromoCode::TYPE_PERCENT,
        'discount_value' => 10,
        'min_order_amount' => 0,
        'is_active' => true,
    ]);
    $promo->syncScopes([], [$pizzaCategory->CategoryID]);

    $this->get('/menu')
        ->assertOk()
        ->assertSee('PIZZADEAL10')
        ->assertSee('Valid on');

    $this->get("/menu/deals/{$promo->PromoCodeID}")
        ->assertOk()
        ->assertSee('Applies to categories:')
        ->assertSee('Pizza');

    $this->actingAs($customer);
    $this->post('/cart/items', ['product_id' => $margherita->ProductID, 'quantity' => 1])->assertRedirect();
    $this->post('/cart/items', ['product_id' => $burger->ProductID, 'quantity' => 1])->assertRedirect();

    $this->get('/cart?promo_code=PIZZADEAL10')
        ->assertOk()
        ->assertSee('-1.05 BGN')
        ->assertSee('applied to 10.50 BGN eligible items');
});
