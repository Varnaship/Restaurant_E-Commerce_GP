# Phase 0 — Live Database Schema Audit (`restaurantdb`)

## 1. Environment & Connection Verification
- **Server:** MySQL `8.0.43` at `127.0.0.1:3306`
- **Database:** `restaurantdb`
- **PHP / Laravel:** PHP `8.4.13`, Laravel Framework `13.45.0`
- **Existing Stored Procedures:** `0`
- **Existing Triggers:** `0`
- **Existing Tables:** `12` InnoDB tables (`utf8mb4` / `utf8mb4_0900_ai_ci`)

> **Pending `.env` / Test Config Action:**
> Line 23 of `.env` currently has `DB_CONNECTION=sqlite` while `DB_HOST`, `DB_PORT`, `DB_DATABASE=restaurantdb`, `DB_USERNAME=root`, and `DB_PASSWORD` are set. Line 23 must be switched to `DB_CONNECTION=mysql` so `php artisan migrate:status` targets `restaurantdb`. `phpunit.xml` also still targets `sqlite :memory:` and must be switched to a MySQL test database (e.g., `restaurantdb_test`) to test MySQL stored procedures.

---

## 2. Existing Tables, Row Counts & Structure

| # | Table | Rows | Primary Key (`AUTO_INCREMENT`?) | Columns | Foreign Keys |
|---:|---|---:|---|---|---|
| 1 | `city` | 6 | `CityID` (`int`, No) | `CityID`, `CityName (varchar(32))` | — |
| 2 | `adress` | 18 | `AddressID` (`int`, No) | `AddressID`, `AddressName (varchar(64))`, `City_CityID (int)` | `City_CityID -> city(CityID)` |
| 3 | `user` | 18 | `UserID` (`int`, No) | `UserID`, `UserFirstName (varchar(16))`, `UserSecondName (varchar(16) NULL)`, `UserLastName (varchar(16))`, `UserPassword (varchar(32))`, `email (varchar(40))`, `Adress_AddressID (int)`, `IsAdmin (decimal(1,0))` | `Adress_AddressID -> adress(AddressID)` |
| 4 | `category` | 8 | `CategoryID` (`int`, No) | `CategoryID`, `CategoryName (varchar(32))` | — |
| 5 | `allergens` | 8 | `AllergenID` (`int`, No) | `AllergenID`, `AllergenName (varchar(64))` | — |
| 6 | `promocodes` | 5 | `PromoCodeID` (`int`, No) | `PromoCodeID`, `PromoCodeName (varchar(28))`, `PromoCodeUses (int NULL)` | — |
| 7 | `product` | 36 | `ProductID` (`int`, No) | `ProductID`, `ProductName (varchar(128))`, `ProductDescription (varchar(128))`, `ProductImage (longblob)`, `ProductPrice (decimal(5,2))`, `ProductWeight (int)`, `ProductRating (int)`, `PromoCodes_PromoCodeID (int NULL)` | `PromoCodes_PromoCodeID -> promocodes(PromoCodeID)` |
| 8 | `product_category` | 42 | `(Category_CategoryID, Product_ProductID)` | `Category_CategoryID`, `Product_ProductID` | `Category_CategoryID -> category(CategoryID)`, `Product_ProductID -> product(ProductID)` |
| 9 | `product_allergens` | 71 | `(Allergens_AllergenID, Product_ProductID)` | `Allergens_AllergenID`, `Product_ProductID` | `Allergens_AllergenID -> allergens(AllergenID)`, `Product_ProductID -> product(ProductID)` |
| 10 | `deliverymen` | 4 | `DeliveryMenID` (`int`, No) | `DeliveryMenID`, `DeliveryMenFirstName (varchar(32))`, `DeliveryMenSecondName (varchar(32) NULL)`, `DeliveryMenLastName (varchar(32))` | — |
| 11 | `purchase` | 22 | `PurchaseID` (`int`, No) | `PurchaseID`, `User_UserID (int)`, `PurchaseDate (date)`, `PurchaseTotalPrice (decimal(6,2))`, `PurchaseIsDelivery (decimal(1,0))`, `DeliveryMen_DeliveryMenID (int NULL)` | `DeliveryMen_DeliveryMenID -> deliverymen(DeliveryMenID)` *(note: `User_UserID` currently has no FK constraint)* |
| 12 | `product_purchase` | 75 | `(Purchase_PurchaseID, Product_ProductID)` | `Purchase_PurchaseID`, `Product_ProductID` | `Purchase_PurchaseID -> purchase(PurchaseID)`, `Product_ProductID -> product(ProductID)` |

---

## 3. Sample Seed Snapshot Summary
- **`category` (8):** Pizza, Burgers, Salads, Pasta, Desserts, Drinks, Sides, Vegetarian.
- **`allergens` (8):** Gluten, Milk, Eggs, Fish, Nuts, Soy, Celery, Mustard.
- **`city` (6):** Sofia, Plovdiv, Varna, Burgas, Ruse, Stara Zagora.
- **`deliverymen` (4):** Georgi Petrov, Dimitar Kolev, Nikolay Todorov, Stoyan Hristov.
- **`promocodes` (5):** `WELCOME10` (120), `SUMMER15` (45), `PIZZA20` (80), `FREEDESSERT` (30), `LUNCH5` (200).
- **`product` (36):** Prices range `1.50`–`12.50`, ratings `3`–`5`.
- **`user` (18):** `2` rows with `IsAdmin = 1`, `16` rows with `IsAdmin = 0`.
- **`purchase` (22):** Dates `2026-10-01` to `2026-11-08` (`14` delivery, `8` pickup).

---

## 4. Mapping to Assignment 31 & Identified Gaps (For Non-Destructive Phase 1 Migrations)

### Core Entity Mapping
| Assignment 31 Concept | Existing `restaurantdb` Table(s) | Gaps to Address Non-Destructively in Phase 1 |
|---|---|---|
| Users & Roles (`admin`/`manager`/`customer`) | `user` | Add `role` (`admin`/`manager`/`customer`, backfilling `IsAdmin=1 -> admin`, `0 -> customer`), `phone`, `email` unique index, `password_hash` / widen `UserPassword` (`VARCHAR(255)` for bcrypt/argon2), timestamps, and `AUTO_INCREMENT` on `UserID`. |
| Customers & Addresses | `user`, `adress`, `city` | Map `User` + `Adress` + `City` (keep existing `user`/`adress`/`city` structure intact; add `phone` validation and contact fields). |
| Categories | `category`, `product_category` | Add `AUTO_INCREMENT` on `CategoryID`, optional `is_active` flag. |
| Products | `product` | Add `stock_qty` (unsigned int, non-negative check), `currency` (char(3), default `'BGN'`/`'EUR'`), `is_active`, `is_archived`, nullable `ProductImage` (for API creation without binary upload), `AUTO_INCREMENT` on `ProductID`. |
| Carts & Cart Items | *(Missing)* | Create `carts` and `cart_items` tables with `UNIQUE (cart_id, product_id)` constraint so one product = one line item in cart. |
| Orders & Order Items | `purchase`, `product_purchase` | Add FK `purchase.User_UserID -> user(UserID)`, `status` (`new`/`paid`/`fulfilled`/`cancelled`/`refunded`), `currency`, `subtotal`, `discount_total`, `stock_deducted`, `stock_restored`, `is_archived`, `cancelled_reason`, `PromoCode_PromoCodeID` (applied promo), `DeliveryAddressID` / contact snapshot, timestamps, `AUTO_INCREMENT` on `PurchaseID`. On `product_purchase`, add `quantity` (default `1`), `unit_price` (snapshot), `line_total`. |
| Order Status History | *(Missing)* | Create `order_status_histories` (`purchase_id`, `from_status`, `to_status`, `changed_by`, `stock_effect`, `note`, `created_at`). |
| Discount Codes & Applied Discounts | `promocodes` | Add `discount_type` (`percent`/`fixed`), `discount_value`, `min_order_amount`, `max_uses`, `used_count`, `valid_from`, `valid_to`, `is_active`, unique `PromoCodeName`, `AUTO_INCREMENT` on `PromoCodeID`. Create `applied_discounts` (or link on `purchase`) to record order-level applied promo amounts. |
| Auth / Queues / Cache | *(Missing)* | Run Sanctum `personal_access_tokens` migration + existing `jobs` / `cache` migrations (skip creating a duplicate `users` table since `user` already exists). |

---

## 5. DB-Discovered Creativity / Functional Extensions (Phase 5)
No invented extensions are needed because `restaurantdb` already models two domain extensions:
1. **Allergens System (`allergens`, `product_allergens`):**
   - Catalog allergen filtering (include/exclude specific allergens), allergen badges in API responses, and `admin`/`manager` product-allergen assignment endpoints.
2. **Delivery & Courier Dispatch Workflow (`city`, `adress`, `deliverymen`, `purchase.PurchaseIsDelivery`, `purchase.DeliveryMen_DeliveryMenID`):**
   - Delivery vs. pickup order flow tied to `adress`/`city`, and a courier assignment workflow (`DeliveryMen`) updating `purchase` state with validation (only delivery orders can/must be assigned a courier).
