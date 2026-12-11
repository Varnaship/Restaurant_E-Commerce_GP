<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Allergen;
use App\Models\Category;
use App\Models\City;
use App\Models\DeliveryMan;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed reference records, demo roles, and baseline catalog items idempotently.
     */
    public function run(): void
    {
        $sofia = City::firstOrCreate(['CityName' => 'Sofia']);
        City::firstOrCreate(['CityName' => 'Plovdiv']);
        City::firstOrCreate(['CityName' => 'Varna']);

        $defaultAddress = Address::firstOrCreate([
            'AddressName' => '10 Vitosha Blvd',
            'City_CityID' => $sofia->CityID,
        ]);

        $pizzaCategory = Category::firstOrCreate(['CategoryName' => 'Pizza'], ['is_active' => true]);
        $burgersCategory = Category::firstOrCreate(['CategoryName' => 'Burgers'], ['is_active' => true]);
        Category::firstOrCreate(['CategoryName' => 'Salads'], ['is_active' => true]);
        Category::firstOrCreate(['CategoryName' => 'Drinks'], ['is_active' => true]);

        $gluten = Allergen::firstOrCreate(['AllergenName' => 'Gluten']);
        $milk = Allergen::firstOrCreate(['AllergenName' => 'Milk']);

        DeliveryMan::firstOrCreate(
            ['DeliveryMenFirstName' => 'Georgi', 'DeliveryMenLastName' => 'Petrov'],
            ['DeliveryMenSecondName' => 'Ivanov', 'phone' => '+359888000111', 'is_active' => true]
        );

        $welcomePromo = PromoCode::firstOrCreate(
            ['PromoCodeName' => 'WELCOME10'],
            [
                'PromoCodeUses' => 100,
                'discount_type' => PromoCode::TYPE_PERCENT,
                'discount_value' => 10.00,
                'min_order_amount' => 15.00,
                'usage_limit' => 100,
                'used_count' => 0,
                'valid_from' => now()->subDays(30),
                'valid_to' => now()->addDays(180),
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@restaurant.local'],
            [
                'UserFirstName' => 'System',
                'UserSecondName' => null,
                'UserLastName' => 'Admin',
                'UserPassword' => Hash::make('Password123!'),
                'phone' => '+359888100001',
                'Adress_AddressID' => $defaultAddress->AddressID,
                'IsAdmin' => true,
                'role' => User::ROLE_ADMIN,
            ]
        );

        User::firstOrCreate(
            ['email' => 'manager@restaurant.local'],
            [
                'UserFirstName' => 'Store',
                'UserSecondName' => null,
                'UserLastName' => 'Manager',
                'UserPassword' => Hash::make('Password123!'),
                'phone' => '+359888100002',
                'Adress_AddressID' => $defaultAddress->AddressID,
                'IsAdmin' => false,
                'role' => User::ROLE_MANAGER,
            ]
        );

        User::firstOrCreate(
            ['email' => 'customer@restaurant.local'],
            [
                'UserFirstName' => 'Demo',
                'UserSecondName' => null,
                'UserLastName' => 'Customer',
                'UserPassword' => Hash::make('Password123!'),
                'phone' => '+359888100003',
                'Adress_AddressID' => $defaultAddress->AddressID,
                'IsAdmin' => false,
                'role' => User::ROLE_CUSTOMER,
            ]
        );

        $margherita = Product::firstOrCreate(
            ['ProductName' => 'Margherita'],
            [
                'ProductDescription' => 'Classic tomato sauce, mozzarella and fresh basil',
                'ProductPrice' => 10.50,
                'ProductWeight' => 420,
                'ProductRating' => 5,
                'PromoCodes_PromoCodeID' => $welcomePromo->PromoCodeID,
                'stock_qty' => 50,
                'currency' => 'BGN',
                'is_active' => true,
                'is_archived' => false,
            ]
        );
        $margherita->categories()->syncWithoutDetaching([$pizzaCategory->CategoryID]);
        $margherita->allergens()->syncWithoutDetaching([$gluten->AllergenID, $milk->AllergenID]);

        $classicBurger = Product::firstOrCreate(
            ['ProductName' => 'Classic Beef Burger'],
            [
                'ProductDescription' => 'Grilled beef patty, cheddar, lettuce, tomato and house sauce',
                'ProductPrice' => 13.90,
                'ProductWeight' => 350,
                'ProductRating' => 5,
                'stock_qty' => 40,
                'currency' => 'BGN',
                'is_active' => true,
                'is_archived' => false,
            ]
        );
        $classicBurger->categories()->syncWithoutDetaching([$burgersCategory->CategoryID]);
        $classicBurger->allergens()->syncWithoutDetaching([$gluten->AllergenID, $milk->AllergenID]);
    }
}
