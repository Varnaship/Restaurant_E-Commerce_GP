# Data Dictionary (`restaurantdb`)

## 1. `city`
| Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `CityID` | `INT AUTO_INCREMENT` | NO | PK | Unique city identifier |
| `CityName` | `VARCHAR(32)` | NO | — | City name (e.g., Sofia, Plovdiv) |

## 2. `adress`
| Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `AddressID` | `INT AUTO_INCREMENT` | NO | PK | Unique street address identifier |
| `AddressName` | `VARCHAR(64)` | NO | — | Street address line |
| `City_CityID` | `INT` | NO | FK | References `city(CityID)` |

## 3. `user`
| Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `UserID` | `INT AUTO_INCREMENT` | NO | PK | Unique user/customer identifier |
| `UserFirstName` | `VARCHAR(64)` | NO | — | First name |
| `UserSecondName` | `VARCHAR(64)` | YES | — | Middle name |
| `UserLastName` | `VARCHAR(64)` | NO | — | Last name |
| `UserPassword` | `VARCHAR(255)` | NO | — | Hashed password (`bcrypt`/`argon2`) |
| `email` | `VARCHAR(120)` | NO | UNI | Unique login & contact email |
| `phone` | `VARCHAR(32)` | YES | — | Contact phone number |
| `Adress_AddressID` | `INT` | YES | FK | Primary address (`adress(AddressID)`) |
| `IsAdmin` | `DECIMAL(1,0)` | NO | — | Legacy admin flag (`0`/`1`) |
| `role` | `ENUM('admin','manager','customer')` | NO | — | RBAC role (`default 'customer'`) |
| `remember_token` | `VARCHAR(100)` | YES | — | Session remember token |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | — | Audit timestamps |

## 4. `category` & `product_category`
| Table / Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `category.CategoryID` | `INT AUTO_INCREMENT` | NO | PK | Category identifier |
| `category.CategoryName` | `VARCHAR(32)` | NO | — | Category display name |
| `category.is_active` | `TINYINT(1)` | NO | — | Visibility flag |
| `product_category.Category_CategoryID` | `INT` | NO | PK, FK | References `category(CategoryID)` |
| `product_category.Product_ProductID` | `INT` | NO | PK, FK | References `product(ProductID)` |

## 5. `allergens` & `product_allergens` (Extension #1)
| Table / Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `allergens.AllergenID` | `INT AUTO_INCREMENT` | NO | PK | Allergen identifier |
| `allergens.AllergenName` | `VARCHAR(64)` | NO | — | Allergen name (e.g., Gluten, Milk) |
| `product_allergens.Allergens_AllergenID` | `INT` | NO | PK, FK | References `allergens(AllergenID)` |
| `product_allergens.Product_ProductID` | `INT` | NO | PK, FK | References `product(ProductID)` |

## 6. `deliverymen` (Extension #2)
| Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `DeliveryMenID` | `INT AUTO_INCREMENT` | NO | PK | Courier identifier |
| `DeliveryMenFirstName` | `VARCHAR(32)` | NO | — | Courier first name |
| `DeliveryMenSecondName` | `VARCHAR(32)` | YES | — | Courier middle name |
| `DeliveryMenLastName` | `VARCHAR(32)` | NO | — | Courier last name |
| `phone` | `VARCHAR(32)` | YES | — | Courier phone |
| `is_active` | `TINYINT(1)` | NO | — | Availability flag (`default 1`) |

## 7. `promocodes`
| Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `PromoCodeID` | `INT AUTO_INCREMENT` | NO | PK | Discount code identifier |
| `PromoCodeName` | `VARCHAR(28)` | NO | UNI | Promo code string |
| `PromoCodeUses` | `INT` | YES | — | Legacy usage quota field |
| `discount_type` | `ENUM('percent','fixed')` | NO | — | Percentage or fixed amount |
| `discount_value` | `DECIMAL(10,2)` | NO | — | Discount percentage (`0-100`) or fixed value |
| `min_order_amount` | `DECIMAL(10,2)` | NO | — | Minimum subtotal threshold |
| `usage_limit` | `INT UNSIGNED` | YES | — | Maximum allowed redemptions (`NULL` = unlimited) |
| `used_count` | `INT UNSIGNED` | NO | — | Current redemption count |
| `valid_from` / `valid_to` | `DATETIME` | YES | — | Validity date window |
| `is_active` | `TINYINT(1)` | NO | — | Active toggle |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | — | Audit timestamps |

## 8. `product`
| Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `ProductID` | `INT AUTO_INCREMENT` | NO | PK | Product identifier |
| `ProductName` | `VARCHAR(128)` | NO | — | Product title |
| `ProductDescription` | `VARCHAR(500)` | NO | — | Description |
| `ProductImage` | `LONGBLOB` | YES | — | Binary image blob (hidden in JSON API) |
| `ProductPrice` | `DECIMAL(10,2)` | NO | CHK | Unit price (`>= 0`) |
| `ProductWeight` | `INT` | NO | — | Portion weight in grams |
| `ProductRating` | `INT` | NO | — | Rating (`1–5`) |
| `PromoCodes_PromoCodeID` | `INT` | YES | FK | Optional featured promo code |
| `stock_qty` | `INT UNSIGNED` | NO | CHK | Available inventory (`>= 0`) |
| `currency` | `CHAR(3)` | NO | — | ISO-4217 currency (`BGN`, `EUR`, `USD`) |
| `is_active` | `TINYINT(1)` | NO | — | Catalog active flag |
| `is_archived` | `TINYINT(1)` | NO | — | Soft-archive flag |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | — | Audit timestamps |

## 9. `carts` & `cart_items`
| Table / Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `carts.id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NO | PK | Cart identifier |
| `carts.user_id` | `INT` | NO | FK | Owner (`user(UserID)`) |
| `carts.currency` | `CHAR(3)` | NO | — | Cart currency |
| `carts.status` | `ENUM('active','converted')` | NO | — | Cart lifecycle state |
| `cart_items.id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NO | PK | Line item ID |
| `cart_items.cart_id` | `BIGINT UNSIGNED` | NO | FK, UNI | Composite unique `(cart_id, product_id)` |
| `cart_items.product_id` | `INT` | NO | FK, UNI | References `product(ProductID)` |
| `cart_items.quantity` | `INT UNSIGNED` | NO | CHK | Positive quantity (`> 0`) |

## 10. `purchase`, `product_purchase`, `applied_discounts`, `order_status_histories`
| Table / Column | Type | Null | Key | Description |
|---|---|---|---|---|
| `purchase.PurchaseID` | `INT AUTO_INCREMENT` | NO | PK | Order identifier |
| `purchase.User_UserID` | `INT` | NO | FK | Customer (`user(UserID)`) |
| `purchase.PurchaseDate` | `DATE` | NO | — | Order date |
| `purchase.PurchaseTotalPrice` | `DECIMAL(10,2)` | NO | — | Final server-computed total |
| `purchase.PurchaseIsDelivery` | `DECIMAL(1,0)` | NO | — | Delivery (`1`) or Pickup (`0`) |
| `purchase.DeliveryMen_DeliveryMenID` | `INT` | YES | FK | Assigned courier (`deliverymen(DeliveryMenID)`) |
| `purchase.status` | `ENUM('new','paid','fulfilled','cancelled','refunded')` | NO | — | Current lifecycle state |
| `purchase.currency` | `CHAR(3)` | NO | — | Order currency |
| `purchase.subtotal` | `DECIMAL(10,2)` | NO | — | Pre-discount subtotal |
| `purchase.discount_total` | `DECIMAL(10,2)` | NO | — | Applied discount amount |
| `purchase.PromoCode_PromoCodeID` | `INT` | YES | FK | Applied promo code |
| `purchase.DeliveryAddressID` | `INT` | YES | FK | Delivery address (`adress(AddressID)`) |
| `purchase.contact_email` / `contact_phone` / `shipping_address` | `VARCHAR` | YES | — | Customer contact & address snapshot |
| `purchase.stock_deducted` / `stock_restored` | `TINYINT(1)` | NO | — | Single-accounting stock transition flags |
| `purchase.is_archived` / `cancelled_reason` / `notes` | `TINYINT`/`VARCHAR`/`TEXT` | YES | — | Archival & cancellation metadata |
| `product_purchase.(Purchase_PurchaseID, Product_ProductID)` | `INT, INT` | NO | PK, FK | Order line item key |
| `product_purchase.quantity` / `unit_price` / `line_total` | `INT`/`DECIMAL` | NO | CHK | Quantity (`> 0`) & unit price snapshot |
| `applied_discounts.id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NO | PK | Applied promo snapshot (`UNIQUE (purchase_id, promocode_id)`) |
| `order_status_histories.id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NO | PK | Immutable audit trail (`from_status`, `to_status`, `changed_by`, `stock_effect`, `note`) |
