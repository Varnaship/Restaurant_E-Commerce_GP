# Backend Runbook, State Transitions & Extensions Guide

## 1. Setup & Run Instructions

### Prerequisites
- PHP 8.3+ (`8.4.13` verified) with `pdo_mysql`
- Composer
- MySQL 8.0+ (`8.0.43` verified)

### Steps
1. Install dependencies:
   ```bash
   composer install
   ```
2. Configure `.env` for MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=restaurantdb
   DB_USERNAME=root
   DB_PASSWORD=your_password
   QUEUE_CONNECTION=database
   ```
3. Run incremental migrations (non-destructive on existing `restaurantdb` tables; creates missing core tables, constraints, and all 5 stored procedures):
   ```bash
   php artisan migrate
   ```
   *(Standalone SQL copy of the stored procedures is also available at `database/sql/stored_procedures.sql`.)*
4. Seed demo role accounts and baseline catalog items (idempotent via `firstOrCreate`):
   ```bash
   php artisan db:seed
   ```
5. Start the queue worker (for simulated order confirmation & invoice jobs):
   ```bash
   php artisan queue:work
   ```
6. Run the automated test suite (uses `restaurantdb_test` configured in `phpunit.xml`):
   ```bash
   php artisan test
   ```

---

## 2. Demo Accounts (`DatabaseSeeder`)

| Role | Email | Password | Capabilities |
|---|---|---|---|
| `admin` | `admin@restaurant.local` | `Password123!` | Full product/category/discount CRUD & deletion/archiving, all orders, status transitions, courier assignment, all 10 reports & CSV export |
| `manager` | `manager@restaurant.local` | `Password123!` | Create/update products, categories, discount codes, allergens, couriers; view all orders; transition order statuses; assign couriers; all 10 reports & CSV export |
| `customer` | `customer@restaurant.local` | `Password123!` | Browse public catalog & allergens, manage own cart, validate discounts, place orders, view & cancel own `new` orders, manage own delivery address |

---

## 3. Order Lifecycle & Single-Accounting Stock Transitions

```mermaid
stateDiagram-v2
    [*] --> new : sp_checkout_create_order (stock_deducted = 1)
    new --> paid : sp_transition_order_status (no stock change)
    new --> cancelled : sp_transition_order_status / sp_cancel_and_archive_order (stock_restored = 1)
    paid --> fulfilled : sp_transition_order_status (no stock change)
    paid --> cancelled : sp_transition_order_status / sp_cancel_and_archive_order (stock_restored = 1)
    paid --> refunded : sp_transition_order_status (stock_restored = 1)
    fulfilled --> refunded : sp_transition_order_status (stock_restored = 1)
    cancelled --> [*]
    refunded --> [*]
```

### Single-Accounting Inventory Guarantees
1. `purchase.stock_deducted` is set to `1` once inside `sp_checkout_create_order` after locking `product` rows (`SELECT ... FOR UPDATE`) and checking `stock_qty >= quantity`. If any item fails, `ROLLBACK` reverts all stock decrements.
2. `purchase.stock_restored` starts at `0`. Only transitions into `cancelled` or `refunded` when `stock_deducted = 1 AND stock_restored = 0` restore `product.stock_qty` and set `stock_restored = 1`.
3. Terminal states (`cancelled`, `refunded`) reject all further transitions and archival calls (`SIGNAL SQLSTATE '45000'`), preventing double-counting.
4. Every transition logs an immutable row in `order_status_histories` (`from_status`, `to_status`, `changed_by`, `stock_effect`, `note`, `created_at`).

---

## 4. Stored Procedures (`database/sql/stored_procedures.sql`)
1. `sp_upsert_product` — Validated `INSERT`/`UPDATE` for products and category mapping.
2. `sp_checkout_create_order` — Transactional cart-to-order creation with row locking, server-side pricing, promo validation, stock decrement, audit log, and full `ROLLBACK` on failure.
3. `sp_transition_order_status` — Enforces state machine rules and single-accounting stock restoration.
4. `sp_cancel_and_archive_order` — Cancels and archives an order while preserving line items, discounts, and status history.
5. `sp_report_sales_by_category_period` — Parameterized `JOIN` + `GROUP BY` revenue and unit-sales report.

---

## 5. DB-Discovered Creative Extensions
1. **Allergens Filtering & Management (`allergens`, `product_allergens`):**
   - `GET /api/allergens` lists available allergens.
   - `GET /api/products?exclude_allergens=1,2` (and `?allergen_id=`) filters dishes by allergen profile.
   - `POST /api/admin/allergens` & `PUT /api/admin/products/{product}/allergens` let `admin`/`manager` attach allergens to dishes.
2. **Delivery Logistics & Courier Dispatch Workflow (`city`, `adress`, `deliverymen`, `purchase`):**
   - `GET /api/cities` & `POST /api/addresses` allow customers to register structured delivery addresses.
   - `GET/POST /api/admin/couriers` manages couriers.
   - `PATCH /api/orders/{purchase}/assign-courier` validates that the order is a delivery order (`PurchaseIsDelivery = 1`), is not cancelled/refunded, and the courier is active (`is_active = 1`), updating `DeliveryMen_DeliveryMenID` and appending an audit entry to `order_status_histories`.

---

## 6. Analytical & Detailed Reports + CSV Export (`admin`/`manager`)
1. `GET /api/reports/revenue-by-category` (`sp_report_sales_by_category_period`, `JOIN` + `GROUP BY`)
2. `GET /api/reports/top-products` (`JOIN` + `SUM`/`COUNT` + `GROUP BY`)
3. `GET /api/reports/top-customers` (`JOIN` + `COUNT`/`SUM`/`AVG`/`MAX` + `GROUP BY`)
4. `GET /api/reports/discount-usage` (`JOIN` + `COUNT`/`SUM`/`MIN`/`MAX` + `GROUP BY`)
5. `GET /api/reports/cancelled-refunded` (`JOIN` + `COUNT`/`SUM` + `GROUP BY`)
6. `GET /api/reports/order-value-stats` (`COUNT`/`SUM`/`AVG`/`MIN`/`MAX` AOV summary)
7. `GET /api/reports/low-stock` (detailed low-stock inventory report)
8. `GET /api/reports/status-audit` (detailed status transition audit log)
9. `GET /api/reports/order-details` (detailed orders, items & discounts)
10. `GET /api/reports/active-carts` (detailed unconverted active carts & potential revenue)
11. `GET /api/reports/orders/export` — Streams filtered CSV (`?from=&to=&customer_id=&category_id=`).

---

## 7. Queued Jobs & Rate Limiters
- **Queues:** `SendOrderConfirmationJob` writes `confirmations/confirmation_{id}.json` and logs delivery; `GenerateAndSendInvoiceJob` writes `invoices/invoice_{id}.txt` and logs delivery (`afterCommit()`).
- **Rate Limiters:** `public-catalog` (`60/min` per IP on public catalog/reference endpoints) and `order-checkout` (`10/min` per user/IP on `POST /api/orders`).
