<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create junction tables to scope promo codes to specific products or categories.
     */
    public function up(): void
    {
        if (! Schema::hasTable('promocode_products')) {
            Schema::create('promocode_products', function (Blueprint $table): void {
                $table->integer('promocode_id');
                $table->integer('product_id');

                $table->primary(['promocode_id', 'product_id'], 'promocode_products_pk');
                $table->foreign('promocode_id', 'promocode_products_promo_fk')
                    ->references('PromoCodeID')
                    ->on('promocodes')
                    ->cascadeOnDelete();
                $table->foreign('product_id', 'promocode_products_product_fk')
                    ->references('ProductID')
                    ->on('product')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('promocode_categories')) {
            Schema::create('promocode_categories', function (Blueprint $table): void {
                $table->integer('promocode_id');
                $table->integer('category_id');

                $table->primary(['promocode_id', 'category_id'], 'promocode_categories_pk');
                $table->foreign('promocode_id', 'promocode_categories_promo_fk')
                    ->references('PromoCodeID')
                    ->on('promocodes')
                    ->cascadeOnDelete();
                $table->foreign('category_id', 'promocode_categories_category_fk')
                    ->references('CategoryID')
                    ->on('category')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promocode_categories');
        Schema::dropIfExists('promocode_products');
    }
};
