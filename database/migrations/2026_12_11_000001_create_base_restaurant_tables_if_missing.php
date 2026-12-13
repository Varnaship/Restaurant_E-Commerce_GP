<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the base RestaurantDB tables only when missing (e.g. fresh test DB).
     * Never drops or overwrites existing tables/data in the live database.
     */
    public function up(): void
    {
        if (! Schema::hasTable('city')) {
            Schema::create('city', function (Blueprint $table): void {
                $table->integer('CityID', true);
                $table->string('CityName', 32);
            });
        }

        if (! Schema::hasTable('adress')) {
            Schema::create('adress', function (Blueprint $table): void {
                $table->integer('AddressID', true);
                $table->string('AddressName', 64);
                $table->integer('City_CityID');

                $table->foreign('City_CityID', 'Adress_City_FK')
                    ->references('CityID')
                    ->on('city');
            });
        }

        if (! Schema::hasTable('allergens')) {
            Schema::create('allergens', function (Blueprint $table): void {
                $table->integer('AllergenID', true);
                $table->string('AllergenName', 64);
            });
        }

        if (! Schema::hasTable('category')) {
            Schema::create('category', function (Blueprint $table): void {
                $table->integer('CategoryID', true);
                $table->string('CategoryName', 32);
            });
        }

        if (! Schema::hasTable('deliverymen')) {
            Schema::create('deliverymen', function (Blueprint $table): void {
                $table->integer('DeliveryMenID', true);
                $table->string('DeliveryMenFirstName', 32);
                $table->string('DeliveryMenSecondName', 32)->nullable();
                $table->string('DeliveryMenLastName', 32);
            });
        }

        if (! Schema::hasTable('promocodes')) {
            Schema::create('promocodes', function (Blueprint $table): void {
                $table->integer('PromoCodeID', true);
                $table->string('PromoCodeName', 28);
                $table->integer('PromoCodeUses')->nullable();
            });
        }

        if (! Schema::hasTable('product')) {
            Schema::create('product', function (Blueprint $table): void {
                $table->integer('ProductID', true);
                $table->string('ProductName', 128);
                $table->string('ProductDescription', 128);
                $table->binary('ProductImage')->nullable();
                $table->decimal('ProductPrice', 5, 2);
                $table->integer('ProductWeight');
                $table->integer('ProductRating');
                $table->integer('PromoCodes_PromoCodeID')->nullable();

                $table->foreign('PromoCodes_PromoCodeID', 'Product_PromoCodes_FK')
                    ->references('PromoCodeID')
                    ->on('promocodes');
            });
        }

        if (! Schema::hasTable('user')) {
            Schema::create('user', function (Blueprint $table): void {
                $table->integer('UserID', true);
                $table->string('UserFirstName', 16);
                $table->string('UserSecondName', 16)->nullable();
                $table->string('UserLastName', 16);
                $table->string('UserPassword', 32);
                $table->string('email', 40);
                $table->integer('Adress_AddressID');
                $table->decimal('IsAdmin', 1, 0);

                $table->foreign('Adress_AddressID', 'User_Adress_FK')
                    ->references('AddressID')
                    ->on('adress');
            });
        }

        if (! Schema::hasTable('purchase')) {
            Schema::create('purchase', function (Blueprint $table): void {
                $table->integer('PurchaseID', true);
                $table->integer('User_UserID');
                $table->date('PurchaseDate');
                $table->decimal('PurchaseTotalPrice', 6, 2);
                $table->decimal('PurchaseIsDelivery', 1, 0);
                $table->integer('DeliveryMen_DeliveryMenID')->nullable();

                $table->foreign('DeliveryMen_DeliveryMenID', 'Purchase_DeliveryMen_FK')
                    ->references('DeliveryMenID')
                    ->on('deliverymen');
            });
        }

        if (! Schema::hasTable('product_allergens')) {
            Schema::create('product_allergens', function (Blueprint $table): void {
                $table->integer('Allergens_AllergenID');
                $table->integer('Product_ProductID');

                $table->primary(['Allergens_AllergenID', 'Product_ProductID'], 'Product_Allergens_PK');
                $table->foreign('Allergens_AllergenID', 'Product_Allergens_Allergens_FK')
                    ->references('AllergenID')
                    ->on('allergens');
                $table->foreign('Product_ProductID', 'Product_Allergens_Product_FK')
                    ->references('ProductID')
                    ->on('product');
            });
        }

        if (! Schema::hasTable('product_category')) {
            Schema::create('product_category', function (Blueprint $table): void {
                $table->integer('Category_CategoryID');
                $table->integer('Product_ProductID');

                $table->primary(['Category_CategoryID', 'Product_ProductID'], 'Product_Category_PK');
                $table->foreign('Category_CategoryID', 'Product_Category_Category_FK')
                    ->references('CategoryID')
                    ->on('category');
                $table->foreign('Product_ProductID', 'Product_Category_Product_FK')
                    ->references('ProductID')
                    ->on('product');
            });
        }

        if (! Schema::hasTable('product_purchase')) {
            Schema::create('product_purchase', function (Blueprint $table): void {
                $table->integer('Purchase_PurchaseID');
                $table->integer('Product_ProductID');

                $table->primary(['Purchase_PurchaseID', 'Product_ProductID'], 'Product_Purchase_PK');
                $table->foreign('Product_ProductID', 'Product_Purchase_Product_FK')
                    ->references('ProductID')
                    ->on('product');
                $table->foreign('Purchase_PurchaseID', 'Product_Purchase_Purchase_FK')
                    ->references('PurchaseID')
                    ->on('purchase');
            });
        }
    }

    /**
     * Reverse is intentionally a no-op to protect pre-existing RestaurantDB tables.
     */
    public function down(): void
    {
        //
    }
};
