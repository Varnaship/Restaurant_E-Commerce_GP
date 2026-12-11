<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Incrementally harden and extend the pre-existing RestaurantDB schema
     * without dropping or overwriting existing records.
     */
    public function up(): void
    {
        $this->ensureAutoIncrement('city', 'CityID');
        $this->ensureAutoIncrement('adress', 'AddressID');
        $this->ensureAutoIncrement('allergens', 'AllergenID');
        $this->ensureAutoIncrement('category', 'CategoryID');
        $this->ensureAutoIncrement('deliverymen', 'DeliveryMenID');
        $this->ensureAutoIncrement('promocodes', 'PromoCodeID');
        $this->ensureAutoIncrement('product', 'ProductID');
        $this->ensureAutoIncrement('purchase', 'PurchaseID');
        $this->ensureAutoIncrement('user', 'UserID');

        $this->hardenUserTable();
        $this->hardenCategoryAndDeliveryTables();
        $this->hardenPromoCodesTable();
        $this->hardenProductTable();
        $this->hardenPurchaseAndItemsTables();
    }

    /**
     * Reverse is intentionally non-destructive.
     */
    public function down(): void
    {
        //
    }

    private function ensureAutoIncrement(string $table, string $column): void
    {
        $colInfo = DB::selectOne(
            'SELECT EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        if ($colInfo === null || str_contains(strtolower((string) $colInfo->EXTRA), 'auto_increment')) {
            return;
        }

        $referencingFks = DB::select(
            'SELECT kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
                    rc.DELETE_RULE, rc.UPDATE_RULE
             FROM information_schema.KEY_COLUMN_USAGE kcu
             INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
                ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
               AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
               AND rc.TABLE_NAME = kcu.TABLE_NAME
             WHERE kcu.TABLE_SCHEMA = DATABASE()
               AND kcu.REFERENCED_TABLE_NAME = ?
               AND kcu.REFERENCED_COLUMN_NAME = ?',
            [$table, $column]
        );

        foreach ($referencingFks as $fk) {
            DB::statement("ALTER TABLE `{$fk->TABLE_NAME}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` INT NOT NULL AUTO_INCREMENT");

        foreach ($referencingFks as $fk) {
            $onDelete = $fk->DELETE_RULE ? " ON DELETE {$fk->DELETE_RULE}" : '';
            $onUpdate = $fk->UPDATE_RULE ? " ON UPDATE {$fk->UPDATE_RULE}" : '';
            DB::statement(
                "ALTER TABLE `{$fk->TABLE_NAME}` ADD CONSTRAINT `{$fk->CONSTRAINT_NAME}` FOREIGN KEY (`{$fk->COLUMN_NAME}`) REFERENCES `{$fk->REFERENCED_TABLE_NAME}` (`{$fk->REFERENCED_COLUMN_NAME}`){$onDelete}{$onUpdate}"
            );
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $row = DB::selectOne(
            'SELECT 1 AS found FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        );

        return $row !== null;
    }

    private function hasConstraint(string $table, string $constraintName): bool
    {
        $row = DB::selectOne(
            'SELECT 1 AS found FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? LIMIT 1',
            [$table, $constraintName]
        );

        return $row !== null;
    }

    private function hardenUserTable(): void
    {
        DB::statement('ALTER TABLE `user` MODIFY COLUMN `UserFirstName` VARCHAR(64) NOT NULL');
        DB::statement('ALTER TABLE `user` MODIFY COLUMN `UserSecondName` VARCHAR(64) NULL');
        DB::statement('ALTER TABLE `user` MODIFY COLUMN `UserLastName` VARCHAR(64) NOT NULL');
        DB::statement('ALTER TABLE `user` MODIFY COLUMN `UserPassword` VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE `user` MODIFY COLUMN `email` VARCHAR(120) NOT NULL');
        DB::statement('ALTER TABLE `user` MODIFY COLUMN `Adress_AddressID` INT NULL');
        DB::statement('ALTER TABLE `user` MODIFY COLUMN `IsAdmin` DECIMAL(1,0) NOT NULL DEFAULT 0');

        $addedRole = false;
        Schema::table('user', function (Blueprint $table) use (&$addedRole): void {
            if (! Schema::hasColumn('user', 'role')) {
                $table->enum('role', ['admin', 'manager', 'customer'])->default('customer')->after('IsAdmin');
                $addedRole = true;
            }
            if (! Schema::hasColumn('user', 'phone')) {
                $table->string('phone', 32)->nullable()->after('email');
            }
            if (! Schema::hasColumn('user', 'remember_token')) {
                $table->rememberToken();
            }
            if (! Schema::hasColumn('user', 'created_at')) {
                $table->timestamps();
            }
        });

        if ($addedRole) {
            DB::statement("UPDATE `user` SET `role` = 'admin' WHERE `IsAdmin` = 1");
        }

        if (! $this->hasIndex('user', 'user_email_unique')) {
            DB::statement('ALTER TABLE `user` ADD CONSTRAINT `user_email_unique` UNIQUE (`email`)');
        }
    }

    private function hardenCategoryAndDeliveryTables(): void
    {
        Schema::table('category', function (Blueprint $table): void {
            if (! Schema::hasColumn('category', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        Schema::table('deliverymen', function (Blueprint $table): void {
            if (! Schema::hasColumn('deliverymen', 'phone')) {
                $table->string('phone', 32)->nullable();
            }
            if (! Schema::hasColumn('deliverymen', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
    }

    private function hardenPromoCodesTable(): void
    {
        $addedDiscountFields = false;
        Schema::table('promocodes', function (Blueprint $table) use (&$addedDiscountFields): void {
            if (! Schema::hasColumn('promocodes', 'discount_type')) {
                $table->enum('discount_type', ['percent', 'fixed'])->default('percent');
                $addedDiscountFields = true;
            }
            if (! Schema::hasColumn('promocodes', 'discount_value')) {
                $table->decimal('discount_value', 10, 2)->default(10.00);
            }
            if (! Schema::hasColumn('promocodes', 'min_order_amount')) {
                $table->decimal('min_order_amount', 10, 2)->default(0.00);
            }
            if (! Schema::hasColumn('promocodes', 'usage_limit')) {
                $table->unsignedInteger('usage_limit')->nullable();
            }
            if (! Schema::hasColumn('promocodes', 'used_count')) {
                $table->unsignedInteger('used_count')->default(0);
            }
            if (! Schema::hasColumn('promocodes', 'valid_from')) {
                $table->dateTime('valid_from')->nullable();
            }
            if (! Schema::hasColumn('promocodes', 'valid_to')) {
                $table->dateTime('valid_to')->nullable();
            }
            if (! Schema::hasColumn('promocodes', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (! Schema::hasColumn('promocodes', 'created_at')) {
                $table->timestamps();
            }
        });

        if ($addedDiscountFields) {
            DB::statement('UPDATE `promocodes` SET `usage_limit` = `PromoCodeUses` WHERE `usage_limit` IS NULL AND `PromoCodeUses` IS NOT NULL');
            DB::statement("UPDATE `promocodes` SET `discount_value` = 10.00 WHERE `PromoCodeName` = 'WELCOME10'");
            DB::statement("UPDATE `promocodes` SET `discount_value` = 15.00 WHERE `PromoCodeName` = 'SUMMER15'");
            DB::statement("UPDATE `promocodes` SET `discount_value` = 20.00 WHERE `PromoCodeName` = 'PIZZA20'");
            DB::statement("UPDATE `promocodes` SET `discount_value` = 5.00 WHERE `PromoCodeName` = 'LUNCH5'");
            DB::statement("UPDATE `promocodes` SET `discount_type` = 'fixed', `discount_value` = 6.00 WHERE `PromoCodeName` = 'FREEDESSERT'");
        }

        if (! $this->hasIndex('promocodes', 'promocodes_name_unique')) {
            DB::statement('ALTER TABLE `promocodes` ADD CONSTRAINT `promocodes_name_unique` UNIQUE (`PromoCodeName`)');
        }
    }

    private function hardenProductTable(): void
    {
        DB::statement('ALTER TABLE `product` MODIFY COLUMN `ProductDescription` VARCHAR(500) NOT NULL');
        DB::statement('ALTER TABLE `product` MODIFY COLUMN `ProductImage` LONGBLOB NULL');
        DB::statement('ALTER TABLE `product` MODIFY COLUMN `ProductPrice` DECIMAL(10,2) NOT NULL');
        DB::statement('ALTER TABLE `product` MODIFY COLUMN `ProductWeight` INT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `product` MODIFY COLUMN `ProductRating` INT NOT NULL DEFAULT 5');

        Schema::table('product', function (Blueprint $table): void {
            if (! Schema::hasColumn('product', 'stock_qty')) {
                $table->unsignedInteger('stock_qty')->default(50);
            }
            if (! Schema::hasColumn('product', 'currency')) {
                $table->char('currency', 3)->default('BGN');
            }
            if (! Schema::hasColumn('product', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (! Schema::hasColumn('product', 'is_archived')) {
                $table->boolean('is_archived')->default(false);
            }
            if (! Schema::hasColumn('product', 'created_at')) {
                $table->timestamps();
            }
        });

        if (! $this->hasConstraint('product', 'chk_product_price_non_negative')) {
            DB::statement('ALTER TABLE `product` ADD CONSTRAINT `chk_product_price_non_negative` CHECK (`ProductPrice` >= 0)');
        }
        if (! $this->hasConstraint('product', 'chk_product_stock_non_negative')) {
            DB::statement('ALTER TABLE `product` ADD CONSTRAINT `chk_product_stock_non_negative` CHECK (`stock_qty` >= 0)');
        }
    }

    private function hardenPurchaseAndItemsTables(): void
    {
        DB::statement('ALTER TABLE `purchase` MODIFY COLUMN `PurchaseTotalPrice` DECIMAL(10,2) NOT NULL');

        $addedOrderColumns = false;
        Schema::table('purchase', function (Blueprint $table) use (&$addedOrderColumns): void {
            if (! Schema::hasColumn('purchase', 'status')) {
                $table->enum('status', ['new', 'paid', 'fulfilled', 'cancelled', 'refunded'])->default('new');
                $addedOrderColumns = true;
            }
            if (! Schema::hasColumn('purchase', 'currency')) {
                $table->char('currency', 3)->default('BGN');
            }
            if (! Schema::hasColumn('purchase', 'subtotal')) {
                $table->decimal('subtotal', 10, 2)->default(0.00);
            }
            if (! Schema::hasColumn('purchase', 'discount_total')) {
                $table->decimal('discount_total', 10, 2)->default(0.00);
            }
            if (! Schema::hasColumn('purchase', 'PromoCode_PromoCodeID')) {
                $table->integer('PromoCode_PromoCodeID')->nullable();
            }
            if (! Schema::hasColumn('purchase', 'DeliveryAddressID')) {
                $table->integer('DeliveryAddressID')->nullable();
            }
            if (! Schema::hasColumn('purchase', 'contact_email')) {
                $table->string('contact_email', 120)->nullable();
            }
            if (! Schema::hasColumn('purchase', 'contact_phone')) {
                $table->string('contact_phone', 32)->nullable();
            }
            if (! Schema::hasColumn('purchase', 'shipping_address')) {
                $table->string('shipping_address', 255)->nullable();
            }
            if (! Schema::hasColumn('purchase', 'stock_deducted')) {
                $table->boolean('stock_deducted')->default(false);
            }
            if (! Schema::hasColumn('purchase', 'stock_restored')) {
                $table->boolean('stock_restored')->default(false);
            }
            if (! Schema::hasColumn('purchase', 'is_archived')) {
                $table->boolean('is_archived')->default(false);
            }
            if (! Schema::hasColumn('purchase', 'cancelled_reason')) {
                $table->string('cancelled_reason', 255)->nullable();
            }
            if (! Schema::hasColumn('purchase', 'notes')) {
                $table->text('notes')->nullable();
            }
            if (! Schema::hasColumn('purchase', 'created_at')) {
                $table->timestamps();
            }
        });

        if (! $this->hasConstraint('purchase', 'Purchase_User_FK')) {
            DB::statement('ALTER TABLE `purchase` ADD CONSTRAINT `Purchase_User_FK` FOREIGN KEY (`User_UserID`) REFERENCES `user` (`UserID`)');
        }
        if (! $this->hasConstraint('purchase', 'Purchase_PromoCode_FK')) {
            DB::statement('ALTER TABLE `purchase` ADD CONSTRAINT `Purchase_PromoCode_FK` FOREIGN KEY (`PromoCode_PromoCodeID`) REFERENCES `promocodes` (`PromoCodeID`)');
        }
        if (! $this->hasConstraint('purchase', 'Purchase_DeliveryAddress_FK')) {
            DB::statement('ALTER TABLE `purchase` ADD CONSTRAINT `Purchase_DeliveryAddress_FK` FOREIGN KEY (`DeliveryAddressID`) REFERENCES `adress` (`AddressID`)');
        }

        if ($addedOrderColumns) {
            DB::statement("UPDATE `purchase` SET `status` = 'fulfilled', `stock_deducted` = 1, `subtotal` = `PurchaseTotalPrice` WHERE `subtotal` = 0 AND `PurchaseTotalPrice` > 0");
        }

        $addedLineItemCols = false;
        Schema::table('product_purchase', function (Blueprint $table) use (&$addedLineItemCols): void {
            if (! Schema::hasColumn('product_purchase', 'quantity')) {
                $table->unsignedInteger('quantity')->default(1);
                $addedLineItemCols = true;
            }
            if (! Schema::hasColumn('product_purchase', 'unit_price')) {
                $table->decimal('unit_price', 10, 2)->default(0.00);
            }
            if (! Schema::hasColumn('product_purchase', 'line_total')) {
                $table->decimal('line_total', 10, 2)->default(0.00);
            }
        });

        if ($addedLineItemCols) {
            DB::statement('UPDATE `product_purchase` pp INNER JOIN `product` p ON p.`ProductID` = pp.`Product_ProductID` SET pp.`unit_price` = p.`ProductPrice`, pp.`line_total` = p.`ProductPrice` * pp.`quantity` WHERE pp.`unit_price` = 0');
        }

        if (! $this->hasConstraint('product_purchase', 'chk_product_purchase_qty_positive')) {
            DB::statement('ALTER TABLE `product_purchase` ADD CONSTRAINT `chk_product_purchase_qty_positive` CHECK (`quantity` > 0)');
        }
    }
};
