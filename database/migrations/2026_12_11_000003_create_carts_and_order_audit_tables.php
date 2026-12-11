<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create cart, applied discount, and order status history tables.
     */
    public function up(): void
    {
        if (! Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table): void {
                $table->id();
                $table->integer('user_id');
                $table->char('currency', 3)->default('BGN');
                $table->enum('status', ['active', 'converted'])->default('active');
                $table->timestamps();

                $table->foreign('user_id', 'carts_user_fk')
                    ->references('UserID')
                    ->on('user')
                    ->cascadeOnDelete();
                $table->index(['user_id', 'status'], 'carts_user_status_idx');
            });
        }

        if (! Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('cart_id');
                $table->integer('product_id');
                $table->unsignedInteger('quantity');
                $table->timestamps();

                $table->unique(['cart_id', 'product_id'], 'cart_items_cart_product_unique');
                $table->foreign('cart_id', 'cart_items_cart_fk')
                    ->references('id')
                    ->on('carts')
                    ->cascadeOnDelete();
                $table->foreign('product_id', 'cart_items_product_fk')
                    ->references('ProductID')
                    ->on('product')
                    ->cascadeOnDelete();
            });

            DB::statement('ALTER TABLE `cart_items` ADD CONSTRAINT `chk_cart_items_qty_positive` CHECK (`quantity` > 0)');
        }

        if (! Schema::hasTable('applied_discounts')) {
            Schema::create('applied_discounts', function (Blueprint $table): void {
                $table->id();
                $table->integer('purchase_id');
                $table->integer('promocode_id');
                $table->string('code_snapshot', 28);
                $table->enum('discount_type_snapshot', ['percent', 'fixed']);
                $table->decimal('discount_value_snapshot', 10, 2);
                $table->decimal('discount_amount', 10, 2);
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['purchase_id', 'promocode_id'], 'applied_discounts_purchase_promo_unique');
                $table->foreign('purchase_id', 'applied_discounts_purchase_fk')
                    ->references('PurchaseID')
                    ->on('purchase')
                    ->cascadeOnDelete();
                $table->foreign('promocode_id', 'applied_discounts_promo_fk')
                    ->references('PromoCodeID')
                    ->on('promocodes');
            });
        }

        if (! Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->integer('purchase_id');
                $table->string('from_status', 20)->nullable();
                $table->string('to_status', 20);
                $table->integer('changed_by')->nullable();
                $table->enum('stock_effect', ['none', 'deducted', 'restored'])->default('none');
                $table->string('note', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('purchase_id', 'order_histories_purchase_fk')
                    ->references('PurchaseID')
                    ->on('purchase')
                    ->cascadeOnDelete();
                $table->foreign('changed_by', 'order_histories_user_fk')
                    ->references('UserID')
                    ->on('user')
                    ->nullOnDelete();
                $table->index(['purchase_id', 'created_at'], 'order_histories_purchase_created_idx');
            });
        }
    }

    /**
     * Reverse only the newly added tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('applied_discounts');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
