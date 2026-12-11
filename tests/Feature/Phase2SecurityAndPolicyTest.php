<?php

use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('user can register with sanitized inputs, fetch profile, login, and logout', function (): void {
    $registerResponse = $this->postJson('/api/auth/register', [
        'first_name' => '<script>alert(1)</script>Elena',
        'last_name' => 'Petrova<b>!</b>',
        'email' => 'elena.new@example.com',
        'phone' => '+359888123456',
        'password' => 'SecretPass123!',
        'password_confirmation' => 'SecretPass123!',
        'address_name' => '22 Graf Ignatiev St',
        'city_name' => 'Sofia',
    ]);

    $registerResponse->assertCreated()
        ->assertJsonPath('user.first_name', 'alert(1)Elena')
        ->assertJsonPath('user.last_name', 'Petrova!')
        ->assertJsonPath('user.role', User::ROLE_CUSTOMER)
        ->assertJsonStructure(['user', 'token']);

    $token = $registerResponse->json('token');

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', 'elena.new@example.com');

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk();

    // Clear Sanctum's in-memory guard cache before reusing the revoked token
    app('auth')->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertUnauthorized();

    $this->postJson('/api/auth/login', [
        'email' => 'elena.new@example.com',
        'password' => 'SecretPass123!',
    ])->assertOk()
        ->assertJsonStructure(['user', 'token']);

    $this->postJson('/api/auth/login', [
        'email' => 'elena.new@example.com',
        'password' => 'wrong-password',
    ])->assertUnauthorized();
});

test('policies enforce role permissions for products, orders, and discount codes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@restaurant.local')->firstOrFail();
    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();
    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $otherCustomer = User::factory()->customer()->create();

    $product = Product::firstOrFail();
    $promo = PromoCode::firstOrFail();

    $purchase = Purchase::create([
        'User_UserID' => $customer->UserID,
        'PurchaseDate' => now()->toDateString(),
        'PurchaseTotalPrice' => 10.50,
        'PurchaseIsDelivery' => false,
        'status' => Purchase::STATUS_NEW,
    ]);

    // ProductPolicy
    expect(Gate::forUser($customer)->allows('create', Product::class))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('create', Product::class))->toBeTrue()
        ->and(Gate::forUser($manager)->allows('delete', $product))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $product))->toBeTrue();

    // OrderPolicy
    expect(Gate::forUser($customer)->allows('view', $purchase))->toBeTrue()
        ->and(Gate::forUser($otherCustomer)->allows('view', $purchase))->toBeFalse()
        ->and(Gate::forUser($customer)->allows('cancel', $purchase))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('updateStatus', $purchase))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('updateStatus', $purchase))->toBeTrue();

    // DiscountCodePolicy
    expect(Gate::forUser($customer)->allows('create', PromoCode::class))->toBeFalse()
        ->and(Gate::forUser($customer)->allows('apply', PromoCode::class))->toBeTrue()
        ->and(Gate::forUser($manager)->allows('create', PromoCode::class))->toBeTrue()
        ->and(Gate::forUser($manager)->allows('delete', $promo))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $promo))->toBeTrue();

    // HTTP verification
    Sanctum::actingAs($customer);
    $this->postJson('/api/admin/products')->assertForbidden();
    $this->postJson('/api/admin/discount-codes')->assertForbidden();
    $this->patchJson("/api/orders/{$purchase->PurchaseID}/status")->assertForbidden();

    Sanctum::actingAs($manager);
    $this->postJson('/api/admin/products')->assertCreated();
    $this->postJson('/api/admin/discount-codes')->assertCreated();
    $this->patchJson("/api/orders/{$purchase->PurchaseID}/status")->assertOk();
    $this->deleteJson("/api/admin/products/{$product->ProductID}")->assertForbidden();

    Sanctum::actingAs($admin);
    $this->deleteJson("/api/admin/products/{$product->ProductID}")->assertOk();
});

test('public catalog and order checkout enforce rate limiters and return 429 when exceeded', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();

    RateLimiter::clear('127.0.0.1');

    for ($i = 0; $i < 60; $i++) {
        $response = $this->getJson('/api/products');
        $response->assertOk();
    }

    $throttledCatalog = $this->getJson('/api/products');
    $throttledCatalog->assertStatus(429)
        ->assertJsonPath('message', 'Too many requests. Please slow down.');

    Sanctum::actingAs($customer);

    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/orders')
            ->assertCreated()
            ->assertHeader('X-RateLimit-Limit', '10');
    }

    $this->postJson('/api/orders')
        ->assertStatus(429)
        ->assertJsonPath('message', 'Too many requests. Please slow down.');
});
