CREATE DATABASE IF NOT EXISTS `restaurantdb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `restaurantdb`;

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `city` (
  `CityID` int NOT NULL AUTO_INCREMENT,
  `CityName` varchar(32) NOT NULL,
  PRIMARY KEY (`CityID`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `adress` (
  `AddressID` int NOT NULL AUTO_INCREMENT,
  `AddressName` varchar(64) NOT NULL,
  `City_CityID` int NOT NULL,
  PRIMARY KEY (`AddressID`),
  KEY `Adress_City_FK` (`City_CityID`),
  CONSTRAINT `Adress_City_FK` FOREIGN KEY (`City_CityID`) REFERENCES `city` (`CityID`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `allergens` (
  `AllergenID` int NOT NULL AUTO_INCREMENT,
  `AllergenName` varchar(64) NOT NULL,
  PRIMARY KEY (`AllergenID`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `category` (
  `CategoryID` int NOT NULL AUTO_INCREMENT,
  `CategoryName` varchar(32) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`CategoryID`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `deliverymen` (
  `DeliveryMenID` int NOT NULL AUTO_INCREMENT,
  `DeliveryMenFirstName` varchar(32) NOT NULL,
  `DeliveryMenSecondName` varchar(32) DEFAULT NULL,
  `DeliveryMenLastName` varchar(32) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`DeliveryMenID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promocodes` (
  `PromoCodeID` int NOT NULL AUTO_INCREMENT,
  `PromoCodeName` varchar(28) NOT NULL,
  `PromoCodeUses` int DEFAULT NULL,
  `discount_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` decimal(10,2) NOT NULL DEFAULT '10.00',
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `usage_limit` int unsigned DEFAULT NULL,
  `used_count` int unsigned NOT NULL DEFAULT '0',
  `valid_from` datetime DEFAULT NULL,
  `valid_to` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`PromoCodeID`),
  UNIQUE KEY `promocodes_name_unique` (`PromoCodeName`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product` (
  `ProductID` int NOT NULL AUTO_INCREMENT,
  `ProductName` varchar(128) NOT NULL,
  `ProductDescription` varchar(500) NOT NULL,
  `ProductImage` longblob,
  `ProductPrice` decimal(10,2) NOT NULL,
  `ProductWeight` int NOT NULL DEFAULT '0',
  `ProductRating` int NOT NULL DEFAULT '5',
  `PromoCodes_PromoCodeID` int DEFAULT NULL,
  `stock_qty` int unsigned NOT NULL DEFAULT '50',
  `currency` char(3) NOT NULL DEFAULT 'BGN',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_archived` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ProductID`),
  KEY `Product_PromoCodes_FK` (`PromoCodes_PromoCodeID`),
  CONSTRAINT `Product_PromoCodes_FK` FOREIGN KEY (`PromoCodes_PromoCodeID`) REFERENCES `promocodes` (`PromoCodeID`),
  CONSTRAINT `chk_product_price_non_negative` CHECK ((`ProductPrice` >= 0)),
  CONSTRAINT `chk_product_stock_non_negative` CHECK ((`stock_qty` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_allergens` (
  `Allergens_AllergenID` int NOT NULL,
  `Product_ProductID` int NOT NULL,
  PRIMARY KEY (`Allergens_AllergenID`,`Product_ProductID`),
  KEY `Product_Allergens_Product_FK` (`Product_ProductID`),
  CONSTRAINT `Product_Allergens_Allergens_FK` FOREIGN KEY (`Allergens_AllergenID`) REFERENCES `allergens` (`AllergenID`),
  CONSTRAINT `Product_Allergens_Product_FK` FOREIGN KEY (`Product_ProductID`) REFERENCES `product` (`ProductID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_category` (
  `Category_CategoryID` int NOT NULL,
  `Product_ProductID` int NOT NULL,
  PRIMARY KEY (`Category_CategoryID`,`Product_ProductID`),
  KEY `Product_Category_Product_FK` (`Product_ProductID`),
  CONSTRAINT `Product_Category_Category_FK` FOREIGN KEY (`Category_CategoryID`) REFERENCES `category` (`CategoryID`),
  CONSTRAINT `Product_Category_Product_FK` FOREIGN KEY (`Product_ProductID`) REFERENCES `product` (`ProductID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promocode_categories` (
  `promocode_id` int NOT NULL,
  `category_id` int NOT NULL,
  PRIMARY KEY (`promocode_id`,`category_id`),
  KEY `promocode_categories_category_fk` (`category_id`),
  CONSTRAINT `promocode_categories_category_fk` FOREIGN KEY (`category_id`) REFERENCES `category` (`CategoryID`) ON DELETE CASCADE,
  CONSTRAINT `promocode_categories_promo_fk` FOREIGN KEY (`promocode_id`) REFERENCES `promocodes` (`PromoCodeID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promocode_products` (
  `promocode_id` int NOT NULL,
  `product_id` int NOT NULL,
  PRIMARY KEY (`promocode_id`,`product_id`),
  KEY `promocode_products_product_fk` (`product_id`),
  CONSTRAINT `promocode_products_product_fk` FOREIGN KEY (`product_id`) REFERENCES `product` (`ProductID`) ON DELETE CASCADE,
  CONSTRAINT `promocode_products_promo_fk` FOREIGN KEY (`promocode_id`) REFERENCES `promocodes` (`PromoCodeID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user` (
  `UserID` int NOT NULL AUTO_INCREMENT,
  `UserFirstName` varchar(64) NOT NULL,
  `UserSecondName` varchar(64) DEFAULT NULL,
  `UserLastName` varchar(64) NOT NULL,
  `UserPassword` varchar(255) NOT NULL,
  `email` varchar(120) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `Adress_AddressID` int DEFAULT NULL,
  `IsAdmin` decimal(1,0) NOT NULL DEFAULT '0',
  `role` enum('admin','manager','customer') NOT NULL DEFAULT 'customer',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`UserID`),
  UNIQUE KEY `user_email_unique` (`email`),
  KEY `User_Adress_FK` (`Adress_AddressID`),
  CONSTRAINT `User_Adress_FK` FOREIGN KEY (`Adress_AddressID`) REFERENCES `adress` (`AddressID`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `carts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BGN',
  `status` enum('active','converted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `carts_user_status_idx` (`user_id`,`status`),
  CONSTRAINT `carts_user_fk` FOREIGN KEY (`user_id`) REFERENCES `user` (`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cart_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint unsigned NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_items_cart_product_unique` (`cart_id`,`product_id`),
  KEY `cart_items_product_fk` (`product_id`),
  CONSTRAINT `cart_items_cart_fk` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `product` (`ProductID`) ON DELETE CASCADE,
  CONSTRAINT `chk_cart_items_qty_positive` CHECK ((`quantity` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase` (
  `PurchaseID` int NOT NULL AUTO_INCREMENT,
  `User_UserID` int NOT NULL,
  `PurchaseDate` date NOT NULL,
  `PurchaseTotalPrice` decimal(10,2) NOT NULL,
  `PurchaseIsDelivery` decimal(1,0) NOT NULL,
  `DeliveryMen_DeliveryMenID` int DEFAULT NULL,
  `status` enum('new','paid','fulfilled','cancelled','refunded') NOT NULL DEFAULT 'new',
  `currency` char(3) NOT NULL DEFAULT 'BGN',
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `PromoCode_PromoCodeID` int DEFAULT NULL,
  `DeliveryAddressID` int DEFAULT NULL,
  `contact_email` varchar(120) DEFAULT NULL,
  `contact_phone` varchar(32) DEFAULT NULL,
  `shipping_address` varchar(255) DEFAULT NULL,
  `stock_deducted` tinyint(1) NOT NULL DEFAULT '0',
  `stock_restored` tinyint(1) NOT NULL DEFAULT '0',
  `is_archived` tinyint(1) NOT NULL DEFAULT '0',
  `cancelled_reason` varchar(255) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`PurchaseID`),
  KEY `Purchase_DeliveryMen_FK` (`DeliveryMen_DeliveryMenID`),
  KEY `Purchase_User_FK` (`User_UserID`),
  KEY `Purchase_PromoCode_FK` (`PromoCode_PromoCodeID`),
  KEY `Purchase_DeliveryAddress_FK` (`DeliveryAddressID`),
  CONSTRAINT `Purchase_DeliveryAddress_FK` FOREIGN KEY (`DeliveryAddressID`) REFERENCES `adress` (`AddressID`),
  CONSTRAINT `Purchase_DeliveryMen_FK` FOREIGN KEY (`DeliveryMen_DeliveryMenID`) REFERENCES `deliverymen` (`DeliveryMenID`),
  CONSTRAINT `Purchase_PromoCode_FK` FOREIGN KEY (`PromoCode_PromoCodeID`) REFERENCES `promocodes` (`PromoCodeID`),
  CONSTRAINT `Purchase_User_FK` FOREIGN KEY (`User_UserID`) REFERENCES `user` (`UserID`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `applied_discounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `purchase_id` int NOT NULL,
  `promocode_id` int NOT NULL,
  `code_snapshot` varchar(28) COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_type_snapshot` enum('percent','fixed') COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_value_snapshot` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `applied_discounts_purchase_promo_unique` (`purchase_id`,`promocode_id`),
  KEY `applied_discounts_promo_fk` (`promocode_id`),
  CONSTRAINT `applied_discounts_promo_fk` FOREIGN KEY (`promocode_id`) REFERENCES `promocodes` (`PromoCodeID`),
  CONSTRAINT `applied_discounts_purchase_fk` FOREIGN KEY (`purchase_id`) REFERENCES `purchase` (`PurchaseID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `purchase_id` int NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` int DEFAULT NULL,
  `stock_effect` enum('none','deducted','restored') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `order_histories_user_fk` (`changed_by`),
  KEY `order_histories_purchase_created_idx` (`purchase_id`,`created_at`),
  CONSTRAINT `order_histories_purchase_fk` FOREIGN KEY (`purchase_id`) REFERENCES `purchase` (`PurchaseID`) ON DELETE CASCADE,
  CONSTRAINT `order_histories_user_fk` FOREIGN KEY (`changed_by`) REFERENCES `user` (`UserID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_purchase` (
  `Purchase_PurchaseID` int NOT NULL,
  `Product_ProductID` int NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `unit_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`Purchase_PurchaseID`,`Product_ProductID`),
  KEY `Product_Purchase_Product_FK` (`Product_ProductID`),
  CONSTRAINT `Product_Purchase_Product_FK` FOREIGN KEY (`Product_ProductID`) REFERENCES `product` (`ProductID`),
  CONSTRAINT `Product_Purchase_Purchase_FK` FOREIGN KEY (`Purchase_PurchaseID`) REFERENCES `purchase` (`PurchaseID`),
  CONSTRAINT `chk_product_purchase_qty_positive` CHECK ((`quantity` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
