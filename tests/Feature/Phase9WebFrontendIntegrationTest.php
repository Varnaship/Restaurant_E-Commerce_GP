<?php

use App\Models\Allergen;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;

uses(DatabaseTruncation::class);

test('home, contacts, dynamic menu, search, allergen filter, item, and deal pages render live db records', function (): void {
    $this->seed(DatabaseSeeder::class);

    $pizza = Category::where('CategoryName', 'Pizza')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $gluten = Allergen::where('AllergenName', 'Gluten')->firstOrFail();
    $promo = PromoCode::where('PromoCodeName', 'WELCOME10')->firstOrFail();

    $saladCategory = Category::where('CategoryName', 'Salads')->firstOrFail();
    $gardenSalad = Product::create([
        'ProductName' => 'Fresh Garden Salad',
        'ProductDescription' => 'Crisp cucumber, tomato, and olive oil',
        'ProductPrice' => 7.50,
        'ProductWeight' => 280,
        'ProductRating' => 5,
        'stock_qty' => 20,
        'currency' => 'BGN',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $gardenSalad->categories()->attach($saladCategory->CategoryID);

    $this->get('/')
        ->assertOk()
        ->assertSee('Food Chain Varnaship')
        ->assertSee('Explore our menu');

    $this->get('/contacts')->assertOk()->assertSee('0888888888');

    $this->get('/menu')
        ->assertOk()
        ->assertSee($pizza->CategoryName)
        ->assertSee($margherita->ProductName)
        ->assertSee($promo->PromoCodeName);

    $this->get("/menu?exclude_allergens[]={$gluten->AllergenID}")
        ->assertOk()
        ->assertSee('Fresh Garden Salad')
        ->assertDontSee('Classic tomato sauce, mozzarella and fresh basil');

    $this->get("/menu/items/{$margherita->ProductID}")
        ->assertOk()
        ->assertSee($margherita->ProductName)
        ->assertSee('10.50 BGN')
        ->assertSee('Gluten');

    $this->get("/menu/deals/{$promo->PromoCodeID}")
        ->assertOk()
        ->assertSee($promo->PromoCodeName);

    $this->get("/menu/items/{$margherita->ProductID}/image")
        ->assertOk();
});

test('customer can log in via web form, add to cart, preview promo, checkout, and view order', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $initialStock = $margherita->stock_qty;

    $this->post('/login', [
        'email' => $customer->email,
        'password' => 'Password123!',
    ])->assertRedirect(route('menu'));

    $this->post('/cart/items', [
        'product_id' => $margherita->ProductID,
        'quantity' => 2,
    ])->assertRedirect(route('cart.index'));

    $this->get('/cart?promo_code=WELCOME10')
        ->assertOk()
        ->assertSee('Margherita')
        ->assertSee('18.90');

    $this->post('/orders', [
        'is_delivery' => true,
        'delivery_address_id' => $customer->Adress_AddressID,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'shipping_address' => '10 Vitosha Blvd',
        'currency' => 'BGN',
        'discount_code' => 'WELCOME10',
    ])->assertRedirect(route('orders.index'));

    $this->get('/orders')
        ->assertOk()
        ->assertSee('18.90 BGN')
        ->assertSee('WELCOME10');

    expect((int) $margherita->fresh()->stock_qty)->toBe($initialStock - 2)
        ->and(Purchase::where('User_UserID', $customer->UserID)->count())->toBe(1);
});

test('staff admin dashboard and reports are protected by role and work for manager', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();

    $this->actingAs($customer)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($manager)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Admin &amp; Manager Dashboard', false)
        ->assertSee('Revenue by Category');
});
