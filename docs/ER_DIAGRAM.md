# Entity-Relationship Diagram (`restaurantdb`)

```mermaid
erDiagram
    city ||--o{ adress : "has addresses"
    adress ||--o{ user : "primary address"
    adress ||--o{ purchase : "delivery destination"
    user ||--o{ carts : "owns carts"
    user ||--o{ purchase : "places orders"
    user ||--o{ order_status_histories : "records changes"
    carts ||--o{ cart_items : "contains items"
    product ||--o{ cart_items : "added to carts"
    category ||--o{ product_category : "classifies"
    product ||--o{ product_category : "belongs to"
    allergens ||--o{ product_allergens : "tagged on"
    product ||--o{ product_allergens : "contains"
    promocodes ||--o{ product : "default promo"
    promocodes ||--o{ purchase : "applied promo"
    promocodes ||--o{ applied_discounts : "discount snapshot"
    deliverymen ||--o{ purchase : "delivers"
    purchase ||--o{ product_purchase : "order line items"
    product ||--o{ product_purchase : "ordered in"
    purchase ||--o{ applied_discounts : "has discounts"
    purchase ||--o{ order_status_histories : "status audit trail"

    city {
        int CityID PK
        varchar CityName
    }

    adress {
        int AddressID PK
        varchar AddressName
        int City_CityID FK
    }

    user {
        int UserID PK
        varchar UserFirstName
        varchar UserSecondName
        varchar UserLastName
        varchar UserPassword
        varchar email UK
        varchar phone
        int Adress_AddressID FK
        decimal IsAdmin
        enum role
    }

    category {
        int CategoryID PK
        varchar CategoryName
        tinyint is_active
    }

    allergens {
        int AllergenID PK
        varchar AllergenName
    }

    deliverymen {
        int DeliveryMenID PK
        varchar DeliveryMenFirstName
        varchar DeliveryMenSecondName
        varchar DeliveryMenLastName
        varchar phone
        tinyint is_active
    }

    promocodes {
        int PromoCodeID PK
        varchar PromoCodeName UK
        int PromoCodeUses
        enum discount_type
        decimal discount_value
        decimal min_order_amount
        int usage_limit
        int used_count
        datetime valid_from
        datetime valid_to
        tinyint is_active
    }

    product {
        int ProductID PK
        varchar ProductName
        varchar ProductDescription
        longblob ProductImage
        decimal ProductPrice
        int ProductWeight
        int ProductRating
        int PromoCodes_PromoCodeID FK
        int stock_qty
        char currency
        tinyint is_active
        tinyint is_archived
    }

    product_category {
        int Category_CategoryID PK,FK
        int Product_ProductID PK,FK
    }

    product_allergens {
        int Allergens_AllergenID PK,FK
        int Product_ProductID PK,FK
    }

    carts {
        bigint id PK
        int user_id FK
        char currency
        enum status
    }

    cart_items {
        bigint id PK
        bigint cart_id FK
        int product_id FK
        int quantity
    }

    purchase {
        int PurchaseID PK
        int User_UserID FK
        date PurchaseDate
        decimal PurchaseTotalPrice
        decimal PurchaseIsDelivery
        int DeliveryMen_DeliveryMenID FK
        enum status
        char currency
        decimal subtotal
        decimal discount_total
        int PromoCode_PromoCodeID FK
        int DeliveryAddressID FK
        varchar contact_email
        varchar contact_phone
        varchar shipping_address
        tinyint stock_deducted
        tinyint stock_restored
        tinyint is_archived
        varchar cancelled_reason
    }

    product_purchase {
        int Purchase_PurchaseID PK,FK
        int Product_ProductID PK,FK
        int quantity
        decimal unit_price
        decimal line_total
    }

    applied_discounts {
        bigint id PK
        int purchase_id FK
        int promocode_id FK
        varchar code_snapshot
        enum discount_type_snapshot
        decimal discount_value_snapshot
        decimal discount_amount
    }

    order_status_histories {
        bigint id PK
        int purchase_id FK
        varchar from_status
        varchar to_status
        int changed_by FK
        enum stock_effect
        varchar note
        timestamp created_at
    }
```
