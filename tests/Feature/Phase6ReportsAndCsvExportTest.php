<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTruncation::class);

test('all 10 analytical and detailed reports return accurate aggregated data for admin and manager', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $secondCustomer = User::factory()->customer()->create(['email' => 'second@example.com']);
    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail();

    $margherita->update(['stock_qty' => 10]);

    $orderService = app(OrderService::class);

    // Order 1 (Margherita x2 = 21.00, WELCOME10 10% = 2.10 -> 18.90), paid
    $cart1 = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart1->id, 'product_id' => $margherita->ProductID, 'quantity' => 2]);
    $order1 = $orderService->placeOrderFromCart($customer, [
        'discount_code' => 'WELCOME10',
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);
    $orderService->transitionStatus($order1, Purchase::STATUS_PAID, $manager, 'Paid');

    // Order 2 (Burger x1 = 13.90), stays new
    $cart2 = Cart::create(['user_id' => $secondCustomer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart2->id, 'product_id' => $burger->ProductID, 'quantity' => 1]);
    $orderService->placeOrderFromCart($secondCustomer, [
        'contact_email' => $secondCustomer->email,
        'contact_phone' => '+359888200002',
        'currency' => 'BGN',
    ]);

    // Order 3 (Margherita x1 = 10.50), cancelled
    $cart3 = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart3->id, 'product_id' => $margherita->ProductID, 'quantity' => 1]);
    $order3 = $orderService->placeOrderFromCart($customer, [
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);
    $orderService->cancelAndArchive($order3, $manager, 'Customer cancelled');

    // Active unconverted cart for Report 10
    $activeCart = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $activeCart->id, 'product_id' => $burger->ProductID, 'quantity' => 2]);

    Sanctum::actingAs($manager);

    $this->getJson('/api/reports/revenue-by-category')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/reports/top-products')
        ->assertOk()
        ->assertJsonPath('data.0.product_name', 'Margherita')
        ->assertJsonPath('data.0.total_units_sold', 2);

    $this->getJson('/api/reports/top-customers')
        ->assertOk()
        ->assertJsonPath('data.0.email', $customer->email)
        ->assertJsonPath('data.0.total_spent', 18.9);

    $this->getJson('/api/reports/discount-usage')
        ->assertOk()
        ->assertJsonPath('data.0.code', 'WELCOME10')
        ->assertJsonPath('data.0.total_discount_given', 2.1);

    $this->getJson('/api/reports/cancelled-refunded')
        ->assertOk()
        ->assertJsonPath('data.0.status', Purchase::STATUS_CANCELLED)
        ->assertJsonPath('data.0.order_count', 1);

    // Order 1 (18.90) + Order 2 (13.90) => count 2, sum 32.80, avg 16.40, min 13.90, max 18.90
    $this->getJson('/api/reports/order-value-stats')
        ->assertOk()
        ->assertJsonPath('data.order_count', 2)
        ->assertJsonPath('data.total_revenue', 32.8)
        ->assertJsonPath('data.average_order_value', 16.4)
        ->assertJsonPath('data.min_order_value', 13.9)
        ->assertJsonPath('data.max_order_value', 18.9);

    $this->getJson('/api/reports/low-stock?threshold=10')
        ->assertOk()
        ->assertJsonPath('data.0.product_name', 'Margherita');

    $this->getJson('/api/reports/status-audit')
        ->assertOk()
        ->assertJsonStructure(['data' => [['history_id', 'order_id', 'to_status', 'stock_effect']]]);

    $this->getJson('/api/reports/order-details')
        ->assertOk()
        ->assertJsonStructure(['data' => [['order_id', 'product_name', 'quantity', 'order_total']]]);

    $this->getJson('/api/reports/active-carts')
        ->assertOk()
        ->assertJsonPath('data.0.potential_revenue', 27.8);
});

test('orders csv export filters by period, customer, and category and blocks customers', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer1 = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $customer2 = User::factory()->customer()->create(['email' => 'csv.buyer@example.com']);
    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();

    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $burger = Product::where('ProductName', 'Classic Beef Burger')->firstOrFail();
    $pizzaCategory = Category::where('CategoryName', 'Pizza')->firstOrFail();

    $orderService = app(OrderService::class);

    $cart1 = Cart::create(['user_id' => $customer1->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart1->id, 'product_id' => $margherita->ProductID, 'quantity' => 1]);
    $order1 = $orderService->placeOrderFromCart($customer1, [
        'contact_email' => $customer1->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);

    $cart2 = Cart::create(['user_id' => $customer2->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart2->id, 'product_id' => $burger->ProductID, 'quantity' => 1]);
    $order2 = $orderService->placeOrderFromCart($customer2, [
        'contact_email' => $customer2->email,
        'contact_phone' => '+359888200002',
        'currency' => 'BGN',
    ]);

    Sanctum::actingAs($customer1);
    $this->getJson('/api/reports/revenue-by-category')->assertForbidden();
    $this->getJson('/api/reports/orders/export')->assertForbidden();

    Sanctum::actingAs($manager);

    $today = now()->toDateString();
    $response = $this->get("/api/reports/orders/export?from={$today}&to={$today}&customer_id={$customer1->UserID}&category_id={$pizzaCategory->CategoryID}");

    $response->assertOk();
    expect((string) $response->headers->get('Content-Type'))->toContain('text/csv');

    $csv = trim($response->streamedContent());
    $lines = preg_split('/\r\n|\r|\n/', $csv);

    expect($lines)->toHaveCount(2)
        ->and($lines[0])->toContain('order_id,order_date,customer_name,customer_email,status')
        ->and($lines[1])->toStartWith("{$order1->PurchaseID},")
        ->and($lines[1])->toContain((string) $customer1->email)
        ->and($csv)->not->toContain((string) $customer2->email);
});
