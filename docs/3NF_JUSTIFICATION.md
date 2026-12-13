# Third Normal Form (3NF) Justification (`restaurantdb`)

## 1. First Normal Form (1NF)
A relation is in 1NF if every attribute holds atomic (indivisible) values, there are no repeating groups, and each table has an explicit primary key.
- **Atomic columns:** Every column across all 16 domain tables stores a single scalar value. Multi-valued attributes are decomposed into junction tables:
  - A product's categories are stored in `product_category(Category_CategoryID, Product_ProductID)` rather than a comma-separated string on `product`.
  - A product's allergens are stored in `product_allergens(Allergens_AllergenID, Product_ProductID)`.
  - An order's items are stored in `product_purchase(Purchase_PurchaseID, Product_ProductID, quantity, unit_price, line_total)` rather than repeating item columns on `purchase`.
- **Primary keys & uniqueness:** Every entity table has a single-column `AUTO_INCREMENT` surrogate PK (`UserID`, `ProductID`, `PurchaseID`, `CategoryID`, `AllergenID`, `CityID`, `AddressID`, `DeliveryMenID`, `PromoCodeID`, `carts.id`, `cart_items.id`, `applied_discounts.id`, `order_status_histories.id`), while M:N junction tables use composite primary keys. `cart_items` additionally enforces `UNIQUE (cart_id, product_id)`.

## 2. Second Normal Form (2NF)
A relation in 1NF is in 2NF if every non-key attribute is functionally dependent on the **entire** candidate key (no partial dependencies).
- Single-column PK tables (`user`, `product`, `purchase`, `category`, `allergens`, `city`, `adress`, `deliverymen`, `promocodes`, `carts`, `cart_items`, `applied_discounts`, `order_status_histories`) trivially satisfy 2NF because their primary keys cannot be split into proper subsets.
- Composite-key junction tables:
  - `product_category` and `product_allergens` contain only key attributes (`Category_CategoryID, Product_ProductID` and `Allergens_AllergenID, Product_ProductID`) — no non-key attributes exist.
  - `product_purchase` has composite PK `(Purchase_PurchaseID, Product_ProductID)`. Its non-key attributes (`quantity`, `unit_price`, `line_total`) depend on **both** the specific order and the specific product:
    - `quantity` is how many units of that product were bought in that order.
    - `unit_price` is the historical unit price of that product *at the time of that specific order* (not merely the current catalog price, which can change later).

## 3. Third Normal Form (3NF)
A relation in 2NF is in 3NF if no non-key attribute is transitively dependent on the primary key via another non-key attribute.
- **Geographic hierarchy (`user -> adress -> city`):**
  - `CityName` is stored exclusively in `city(CityID, CityName)`. `adress` holds only `City_CityID` as a foreign key, and `user` / `purchase` reference `AddressID` rather than repeating `CityName` or street names transitively.
- **Catalog classification & dietary tags:**
  - `CategoryName` lives solely in `category`; `AllergenName` lives solely in `allergens`. `product` never embeds category or allergen names.
- **Courier details (`deliverymen`):**
  - Courier name and phone live exclusively in `deliverymen`. `purchase` stores only `DeliveryMen_DeliveryMenID`.
- **Historical Transaction Snapshots (Controlled Denormalization for Financial Integrity):**
  - In e-commerce accounting, `product.ProductPrice` and `promocodes.discount_value` are mutable over time.
  - Storing `unit_price` in `product_purchase`, `code_snapshot`/`discount_type_snapshot`/`discount_value_snapshot`/`discount_amount` in `applied_discounts`, and `contact_email`/`contact_phone`/`shipping_address` on `purchase` represents **point-in-time historical facts** about the order (`PurchaseID -> historical_price_at_checkout`), **not** a transitive dependency on `product.ProductPrice` or `user.email`. Even if an admin updates a product price or promo code value tomorrow, past invoices and financial reports remain exact.
- **Order Status Audit Trail (`order_status_histories`):**
  - Status transitions (`from_status`, `to_status`, `changed_by`, `stock_effect`, `note`, `created_at`) are normalized into their own append-only table rather than cluttering `purchase` with repeating `paid_at`/`cancelled_at`/`cancelled_by` columns.
