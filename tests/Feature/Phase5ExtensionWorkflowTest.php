<?php

use App\Models\Allergen;
use App\Models\Category;
use App\Models\City;
use App\Models\DeliveryMan;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTruncation::class);

test('allergen extension manages product allergens and filters catalog by excluded allergens', function (): void {
    $this->seed(DatabaseSeeder::class);

    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();
    $saladCategory = Category::where('CategoryName', 'Salads')->firstOrFail();
    $gluten = Allergen::where('AllergenName', 'Gluten')->firstOrFail();

    $salad = Product::create([
        'ProductName' => 'Garden Salad',
        'ProductDescription' => 'Fresh crisp lettuce, cucumber and tomatoes',
        'ProductPrice' => 8.50,
        'ProductWeight' => 300,
        'ProductRating' => 5,
        'stock_qty' => 25,
        'currency' => 'BGN',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $salad->categories()->attach($saladCategory->CategoryID);

    Sanctum::actingAs($manager);
    $newAllergenRes = $this->postJson('/api/admin/allergens', ['name' => 'Sesame'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Sesame');

    $sesameId = $newAllergenRes->json('data.id');

    $this->putJson("/api/admin/products/{$salad->ProductID}/allergens", [
        'allergen_ids' => [$sesameId],
    ])->assertOk()
        ->assertJsonPath('data.allergens.0.name', 'Sesame');

    // Excluding Gluten must return Garden Salad and exclude Margherita / Classic Beef Burger
    $this->getJson("/api/products?exclude_allergens={$gluten->AllergenID}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Garden Salad');

    $this->getJson('/api/allergens')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'name']]]);
});

test('delivery and courier workflow creates address, assigns courier to delivery orders, and rejects pickup or cancelled orders', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $manager = User::where('email', 'manager@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();
    $sofia = City::where('CityName', 'Sofia')->firstOrFail();

    Sanctum::actingAs($customer);

    $addressRes = $this->postJson('/api/addresses', [
        'city_id' => $sofia->CityID,
        'address_name' => '55 Patriarh Evtimiy Blvd',
    ])->assertCreated()
        ->assertJsonPath('data.city.name', 'Sofia');

    $addressId = $addressRes->json('data.id');

    // Place a delivery order
    $this->postJson('/api/cart/items', ['product_id' => $margherita->ProductID, 'quantity' => 1])->assertOk();
    $deliveryOrderRes = $this->postJson('/api/orders', [
        'is_delivery' => true,
        'delivery_address_id' => $addressId,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'shipping_address' => '55 Patriarh Evtimiy Blvd, Sofia',
        'currency' => 'BGN',
    ])->assertCreated();
    $deliveryOrderId = $deliveryOrderRes->json('data.id');

    // Place a pickup order
    $this->postJson('/api/cart/items', ['product_id' => $margherita->ProductID, 'quantity' => 1])->assertOk();
    $pickupOrderRes = $this->postJson('/api/orders', [
        'is_delivery' => false,
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ])->assertCreated();
    $pickupOrderId = $pickupOrderRes->json('data.id');

    Sanctum::actingAs($manager);

    $courierRes = $this->postJson('/api/admin/couriers', [
        'first_name' => 'Petar',
        'last_name' => 'Nikolov',
        'phone' => '+359888999000',
        'is_active' => true,
    ])->assertCreated();
    $courierId = $courierRes->json('data.id');

    $inactiveCourier = DeliveryMan::create([
        'DeliveryMenFirstName' => 'Inactive',
        'DeliveryMenLastName' => 'Driver',
        'is_active' => false,
    ]);

    // Assigning active courier to delivery order succeeds and records history
    $this->patchJson("/api/orders/{$deliveryOrderId}/assign-courier", [
        'courier_id' => $courierId,
        'note' => 'Dispatched for Sofia center',
    ])->assertOk()
        ->assertJsonPath('data.courier.id', $courierId)
        ->assertJsonCount(2, 'data.status_histories');

    // Assigning courier to pickup order fails with 422
    $this->patchJson("/api/orders/{$pickupOrderId}/assign-courier", [
        'courier_id' => $courierId,
    ])->assertStatus(422);

    // Assigning inactive courier fails with 422
    $this->patchJson("/api/orders/{$deliveryOrderId}/assign-courier", [
        'courier_id' => $inactiveCourier->DeliveryMenID,
    ])->assertStatus(422);

    // Customer cannot assign couriers (403 Forbidden)
    Sanctum::actingAs($customer);
    $this->patchJson("/api/orders/{$deliveryOrderId}/assign-courier", [
        'courier_id' => $courierId,
    ])->assertForbidden();

    // Cancelled delivery order cannot be assigned a courier
    Sanctum::actingAs($manager);
    $this->patchJson("/api/orders/{$deliveryOrderId}/status", ['status' => Purchase::STATUS_CANCELLED])->assertOk();
    $this->patchJson("/api/orders/{$deliveryOrderId}/assign-courier", [
        'courier_id' => $courierId,
    ])->assertStatus(422);
});
