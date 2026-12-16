-- Assignment 31: RestaurantDB MySQL 8.0 Stored Procedures

DROP PROCEDURE IF EXISTS `sp_upsert_product`;
DROP PROCEDURE IF EXISTS `sp_checkout_create_order`;
DROP PROCEDURE IF EXISTS `sp_transition_order_status`;
DROP PROCEDURE IF EXISTS `sp_cancel_and_archive_order`;
DROP PROCEDURE IF EXISTS `sp_report_sales_by_category_period`;

DELIMITER $$

CREATE PROCEDURE `sp_upsert_product`(
    IN p_product_id INT,
    IN p_category_id INT,
    IN p_name VARCHAR(128),
    IN p_description VARCHAR(500),
    IN p_price DECIMAL(10,2),
    IN p_weight INT,
    IN p_rating INT,
    IN p_stock_qty INT,
    IN p_currency CHAR(3),
    IN p_is_active TINYINT,
    IN p_promo_code_id INT,
    OUT p_out_product_id INT
)
BEGIN
    DECLARE v_exists INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_name IS NULL OR TRIM(p_name) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product name is required.';
    END IF;

    IF p_price IS NULL OR p_price < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product price must be non-negative.';
    END IF;

    IF p_stock_qty IS NULL OR p_stock_qty < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product stock must be non-negative.';
    END IF;

    IF p_currency IS NULL OR p_currency NOT IN ('BGN', 'EUR', 'USD') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unsupported currency code.';
    END IF;

    IF p_rating IS NULL OR p_rating < 1 OR p_rating > 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product rating must be between 1 and 5.';
    END IF;

    SELECT COUNT(*) INTO v_exists FROM `category` WHERE `CategoryID` = p_category_id;
    IF v_exists = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Selected category does not exist.';
    END IF;

    IF p_promo_code_id IS NOT NULL THEN
        SELECT COUNT(*) INTO v_exists FROM `promocodes` WHERE `PromoCodeID` = p_promo_code_id;
        IF v_exists = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Selected promo code does not exist.';
        END IF;
    END IF;

    START TRANSACTION;

    IF p_product_id IS NULL THEN
        INSERT INTO `product` (
            `ProductName`, `ProductDescription`, `ProductImage`,
            `ProductPrice`, `ProductWeight`, `ProductRating`,
            `PromoCodes_PromoCodeID`, `stock_qty`, `currency`,
            `is_active`, `is_archived`, `created_at`, `updated_at`
        ) VALUES (
            TRIM(p_name), COALESCE(p_description, ''), NULL,
            p_price, COALESCE(p_weight, 0), p_rating,
            p_promo_code_id, p_stock_qty, p_currency,
            COALESCE(p_is_active, 1), 0, NOW(), NOW()
        );

        SET p_out_product_id = LAST_INSERT_ID();

        INSERT INTO `product_category` (`Category_CategoryID`, `Product_ProductID`)
        VALUES (p_category_id, p_out_product_id);
    ELSE
        SELECT COUNT(*) INTO v_exists FROM `product` WHERE `ProductID` = p_product_id;
        IF v_exists = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product not found.';
        END IF;

        UPDATE `product`
        SET `ProductName` = TRIM(p_name),
            `ProductDescription` = COALESCE(p_description, ''),
            `ProductPrice` = p_price,
            `ProductWeight` = COALESCE(p_weight, 0),
            `ProductRating` = p_rating,
            `PromoCodes_PromoCodeID` = p_promo_code_id,
            `stock_qty` = p_stock_qty,
            `currency` = p_currency,
            `is_active` = COALESCE(p_is_active, 1),
            `updated_at` = NOW()
        WHERE `ProductID` = p_product_id;

        INSERT IGNORE INTO `product_category` (`Category_CategoryID`, `Product_ProductID`)
        VALUES (p_category_id, p_product_id);

        SET p_out_product_id = p_product_id;
    END IF;

    COMMIT;
END$$

CREATE PROCEDURE `sp_checkout_create_order`(
    IN p_user_id INT,
    IN p_cart_id BIGINT UNSIGNED,
    IN p_discount_code VARCHAR(28),
    IN p_is_delivery TINYINT,
    IN p_delivery_address_id INT,
    IN p_contact_email VARCHAR(120),
    IN p_contact_phone VARCHAR(32),
    IN p_shipping_address VARCHAR(255),
    IN p_currency CHAR(3),
    IN p_notes TEXT,
    OUT p_out_purchase_id INT
)
BEGIN
    DECLARE v_cart_owner INT DEFAULT NULL;
    DECLARE v_cart_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_item_count INT DEFAULT 0;
    DECLARE v_done TINYINT DEFAULT 0;
    DECLARE v_product_id INT;
    DECLARE v_qty INT;
    DECLARE v_price DECIMAL(10,2);
    DECLARE v_stock INT;
    DECLARE v_active TINYINT;
    DECLARE v_archived TINYINT;
    DECLARE v_subtotal DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_discount_total DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_total DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_promo_id INT DEFAULT NULL;
    DECLARE v_discount_type VARCHAR(10);
    DECLARE v_discount_value DECIMAL(10,2);
    DECLARE v_min_order DECIMAL(10,2);
    DECLARE v_usage_limit INT;
    DECLARE v_used_count INT;
    DECLARE v_valid_from DATETIME;
    DECLARE v_valid_to DATETIME;
    DECLARE v_promo_active TINYINT;
    DECLARE v_has_product_scope INT DEFAULT 0;
    DECLARE v_has_category_scope INT DEFAULT 0;
    DECLARE v_eligible_subtotal DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_addr_exists INT DEFAULT 0;

    DECLARE item_cursor CURSOR FOR
        SELECT `product_id`, `quantity`
        FROM `cart_items`
        WHERE `cart_id` = p_cart_id
        ORDER BY `id` ASC;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_currency IS NULL OR p_currency NOT IN ('BGN', 'EUR', 'USD') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unsupported currency code.';
    END IF;

    IF p_contact_email IS NULL OR TRIM(p_contact_email) = '' OR p_contact_phone IS NULL OR TRIM(p_contact_phone) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Valid contact email and phone are required.';
    END IF;

    IF p_delivery_address_id IS NOT NULL THEN
        SELECT COUNT(*) INTO v_addr_exists FROM `adress` WHERE `AddressID` = p_delivery_address_id;
        IF v_addr_exists = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Delivery address does not exist.';
        END IF;
    END IF;

    START TRANSACTION;

    SELECT `user_id`, `status` INTO v_cart_owner, v_cart_status
    FROM `carts`
    WHERE `id` = p_cart_id
    FOR UPDATE;

    IF v_cart_owner IS NULL OR v_cart_owner <> p_user_id OR v_cart_status <> 'active' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Active cart not found for user.';
    END IF;

    SELECT COUNT(*) INTO v_item_count FROM `cart_items` WHERE `cart_id` = p_cart_id;
    IF v_item_count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot place order from an empty cart.';
    END IF;

    OPEN item_cursor;
    item_loop: LOOP
        FETCH item_cursor INTO v_product_id, v_qty;
        IF v_done = 1 THEN
            LEAVE item_loop;
        END IF;

        IF v_qty <= 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cart item quantity must be positive.';
        END IF;

        SELECT `ProductPrice`, `stock_qty`, `is_active`, `is_archived`
        INTO v_price, v_stock, v_active, v_archived
        FROM `product`
        WHERE `ProductID` = v_product_id
        FOR UPDATE;

        IF v_active = 0 OR v_archived = 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'One or more products are inactive or archived.';
        END IF;

        IF v_stock < v_qty THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient product stock for requested quantity.';
        END IF;

        UPDATE `product`
        SET `stock_qty` = `stock_qty` - v_qty,
            `updated_at` = NOW()
        WHERE `ProductID` = v_product_id;

        SET v_subtotal = v_subtotal + (v_price * v_qty);
    END LOOP;
    CLOSE item_cursor;

    IF p_discount_code IS NOT NULL AND TRIM(p_discount_code) <> '' THEN
        SELECT `PromoCodeID`, `discount_type`, `discount_value`, `min_order_amount`,
               `usage_limit`, `used_count`, `valid_from`, `valid_to`, `is_active`
        INTO v_promo_id, v_discount_type, v_discount_value, v_min_order,
             v_usage_limit, v_used_count, v_valid_from, v_valid_to, v_promo_active
        FROM `promocodes`
        WHERE `PromoCodeName` COLLATE utf8mb4_unicode_ci = TRIM(p_discount_code) COLLATE utf8mb4_unicode_ci
        FOR UPDATE;

        IF v_promo_id IS NULL OR v_promo_active = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Discount code is invalid or inactive.';
        END IF;

        IF (v_valid_from IS NOT NULL AND NOW() < v_valid_from)
           OR (v_valid_to IS NOT NULL AND NOW() > v_valid_to) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Discount code is outside its valid date period.';
        END IF;

        IF v_usage_limit IS NOT NULL AND v_used_count >= v_usage_limit THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Discount code usage limit has been reached.';
        END IF;

        SELECT COUNT(*) INTO v_has_product_scope
        FROM `promocode_products`
        WHERE `promocode_id` = v_promo_id;

        SELECT COUNT(*) INTO v_has_category_scope
        FROM `promocode_categories`
        WHERE `promocode_id` = v_promo_id;

        IF v_has_product_scope = 0 AND v_has_category_scope = 0 THEN
            SET v_eligible_subtotal = v_subtotal;
        ELSE
            SELECT COALESCE(SUM(ci.`quantity` * p.`ProductPrice`), 0.00)
            INTO v_eligible_subtotal
            FROM `cart_items` ci
            INNER JOIN `product` p ON p.`ProductID` = ci.`product_id`
            WHERE ci.`cart_id` = p_cart_id
              AND (
                  EXISTS (
                      SELECT 1
                      FROM `promocode_products` pp
                      WHERE pp.`promocode_id` = v_promo_id
                        AND pp.`product_id` = ci.`product_id`
                  )
                  OR EXISTS (
                      SELECT 1
                      FROM `product_category` pc
                      INNER JOIN `promocode_categories` pcat
                          ON pcat.`category_id` = pc.`Category_CategoryID`
                      WHERE pc.`Product_ProductID` = ci.`product_id`
                        AND pcat.`promocode_id` = v_promo_id
                  )
              );

            IF v_eligible_subtotal <= 0 THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Discount code does not apply to any items in your cart.';
            END IF;
        END IF;

        IF v_eligible_subtotal < v_min_order THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order subtotal does not meet the discount code minimum.';
        END IF;

        IF v_discount_type = 'percent' THEN
            SET v_discount_total = ROUND(v_eligible_subtotal * (v_discount_value / 100.0), 2);
        ELSE
            SET v_discount_total = LEAST(v_discount_value, v_eligible_subtotal);
        END IF;

        UPDATE `promocodes`
        SET `used_count` = `used_count` + 1,
            `updated_at` = NOW()
        WHERE `PromoCodeID` = v_promo_id;
    END IF;

    SET v_total = GREATEST(0.00, v_subtotal - v_discount_total);

    INSERT INTO `purchase` (
        `User_UserID`, `PurchaseDate`, `PurchaseTotalPrice`, `PurchaseIsDelivery`,
        `DeliveryMen_DeliveryMenID`, `status`, `currency`, `subtotal`, `discount_total`,
        `PromoCode_PromoCodeID`, `DeliveryAddressID`, `contact_email`, `contact_phone`,
        `shipping_address`, `stock_deducted`, `stock_restored`, `is_archived`,
        `notes`, `created_at`, `updated_at`
    ) VALUES (
        p_user_id, CURDATE(), v_total, COALESCE(p_is_delivery, 0),
        NULL, 'new', p_currency, v_subtotal, v_discount_total,
        v_promo_id, p_delivery_address_id, TRIM(p_contact_email), TRIM(p_contact_phone),
        p_shipping_address, 1, 0, 0,
        p_notes, NOW(), NOW()
    );

    SET p_out_purchase_id = LAST_INSERT_ID();

    INSERT INTO `product_purchase` (`Purchase_PurchaseID`, `Product_ProductID`, `quantity`, `unit_price`, `line_total`)
    SELECT p_out_purchase_id, ci.`product_id`, ci.`quantity`, p.`ProductPrice`, (ci.`quantity` * p.`ProductPrice`)
    FROM `cart_items` ci
    INNER JOIN `product` p ON p.`ProductID` = ci.`product_id`
    WHERE ci.`cart_id` = p_cart_id;

    IF v_promo_id IS NOT NULL THEN
        INSERT INTO `applied_discounts` (
            `purchase_id`, `promocode_id`, `code_snapshot`,
            `discount_type_snapshot`, `discount_value_snapshot`, `discount_amount`, `created_at`
        ) VALUES (
            p_out_purchase_id, v_promo_id, TRIM(p_discount_code),
            v_discount_type, v_discount_value, v_discount_total, NOW()
        );
    END IF;

    INSERT INTO `order_status_histories` (
        `purchase_id`, `from_status`, `to_status`, `changed_by`, `stock_effect`, `note`, `created_at`
    ) VALUES (
        p_out_purchase_id, NULL, 'new', p_user_id, 'deducted', 'Order placed from cart', NOW()
    );

    DELETE FROM `cart_items` WHERE `cart_id` = p_cart_id;
    UPDATE `carts` SET `status` = 'converted', `updated_at` = NOW() WHERE `id` = p_cart_id;

    COMMIT;
END$$

CREATE PROCEDURE `sp_transition_order_status`(
    IN p_purchase_id INT,
    IN p_new_status VARCHAR(20),
    IN p_changed_by INT,
    IN p_note VARCHAR(255)
)
BEGIN
    DECLARE v_old_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_deducted TINYINT DEFAULT 0;
    DECLARE v_restored TINYINT DEFAULT 0;
    DECLARE v_stock_effect VARCHAR(20) DEFAULT 'none';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_new_status NOT IN ('new', 'paid', 'fulfilled', 'cancelled', 'refunded') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid target order status.';
    END IF;

    START TRANSACTION;

    SELECT `status`, `stock_deducted`, `stock_restored`
    INTO v_old_status, v_deducted, v_restored
    FROM `purchase`
    WHERE `PurchaseID` = p_purchase_id
    FOR UPDATE;

    IF v_old_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order not found.';
    END IF;

    IF NOT (
        (v_old_status = 'new' AND p_new_status IN ('paid', 'cancelled'))
        OR (v_old_status = 'paid' AND p_new_status IN ('fulfilled', 'cancelled', 'refunded'))
        OR (v_old_status = 'fulfilled' AND p_new_status = 'refunded')
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid order status transition.';
    END IF;

    IF p_new_status IN ('cancelled', 'refunded') AND v_deducted = 1 AND v_restored = 0 THEN
        UPDATE `product` p
        INNER JOIN `product_purchase` pp ON pp.`Product_ProductID` = p.`ProductID`
        SET p.`stock_qty` = p.`stock_qty` + pp.`quantity`,
            p.`updated_at` = NOW()
        WHERE pp.`Purchase_PurchaseID` = p_purchase_id;

        SET v_restored = 1;
        SET v_stock_effect = 'restored';
    END IF;

    UPDATE `purchase`
    SET `status` = p_new_status,
        `stock_restored` = v_restored,
        `updated_at` = NOW()
    WHERE `PurchaseID` = p_purchase_id;

    INSERT INTO `order_status_histories` (
        `purchase_id`, `from_status`, `to_status`, `changed_by`, `stock_effect`, `note`, `created_at`
    ) VALUES (
        p_purchase_id, v_old_status, p_new_status, p_changed_by, v_stock_effect,
        COALESCE(p_note, CONCAT('Status changed from ', v_old_status, ' to ', p_new_status)),
        NOW()
    );

    COMMIT;
END$$

CREATE PROCEDURE `sp_cancel_and_archive_order`(
    IN p_purchase_id INT,
    IN p_changed_by INT,
    IN p_reason VARCHAR(255)
)
BEGIN
    DECLARE v_old_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_deducted TINYINT DEFAULT 0;
    DECLARE v_restored TINYINT DEFAULT 0;
    DECLARE v_archived TINYINT DEFAULT 0;
    DECLARE v_stock_effect VARCHAR(20) DEFAULT 'none';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT `status`, `stock_deducted`, `stock_restored`, `is_archived`
    INTO v_old_status, v_deducted, v_restored, v_archived
    FROM `purchase`
    WHERE `PurchaseID` = p_purchase_id
    FOR UPDATE;

    IF v_old_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order not found.';
    END IF;

    IF v_old_status IN ('fulfilled', 'refunded') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fulfilled or refunded orders cannot be cancelled and archived.';
    END IF;

    IF v_old_status = 'cancelled' AND v_archived = 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order is already cancelled and archived.';
    END IF;

    IF v_deducted = 1 AND v_restored = 0 THEN
        UPDATE `product` p
        INNER JOIN `product_purchase` pp ON pp.`Product_ProductID` = p.`ProductID`
        SET p.`stock_qty` = p.`stock_qty` + pp.`quantity`,
            p.`updated_at` = NOW()
        WHERE pp.`Purchase_PurchaseID` = p_purchase_id;

        SET v_restored = 1;
        SET v_stock_effect = 'restored';
    END IF;

    UPDATE `purchase`
    SET `status` = 'cancelled',
        `is_archived` = 1,
        `stock_restored` = v_restored,
        `cancelled_reason` = COALESCE(p_reason, 'Cancelled and archived'),
        `updated_at` = NOW()
    WHERE `PurchaseID` = p_purchase_id;

    INSERT INTO `order_status_histories` (
        `purchase_id`, `from_status`, `to_status`, `changed_by`, `stock_effect`, `note`, `created_at`
    ) VALUES (
        p_purchase_id, v_old_status, 'cancelled', p_changed_by, v_stock_effect,
        COALESCE(p_reason, 'Order cancelled and archived'), NOW()
    );

    COMMIT;
END$$

CREATE PROCEDURE `sp_report_sales_by_category_period`(
    IN p_date_from DATE,
    IN p_date_to DATE,
    IN p_category_id INT,
    IN p_status VARCHAR(20)
)
BEGIN
    SELECT
        c.`CategoryID` AS `category_id`,
        c.`CategoryName` AS `category_name`,
        COUNT(DISTINCT o.`PurchaseID`) AS `order_count`,
        COALESCE(SUM(pp.`quantity`), 0) AS `units_sold`,
        COALESCE(SUM(pp.`line_total`), 0.00) AS `gross_revenue`,
        COALESCE(ROUND(AVG(pp.`unit_price`), 2), 0.00) AS `avg_unit_price`
    FROM `category` c
    INNER JOIN `product_category` pc ON pc.`Category_CategoryID` = c.`CategoryID`
    INNER JOIN `product` p ON p.`ProductID` = pc.`Product_ProductID`
    INNER JOIN `product_purchase` pp ON pp.`Product_ProductID` = p.`ProductID`
    INNER JOIN `purchase` o ON o.`PurchaseID` = pp.`Purchase_PurchaseID`
    WHERE (p_date_from IS NULL OR o.`PurchaseDate` >= p_date_from)
      AND (p_date_to IS NULL OR o.`PurchaseDate` <= p_date_to)
      AND (p_category_id IS NULL OR c.`CategoryID` = p_category_id)
      AND (p_status IS NULL OR o.`status` COLLATE utf8mb4_unicode_ci = p_status COLLATE utf8mb4_unicode_ci)
    GROUP BY c.`CategoryID`, c.`CategoryName`
    ORDER BY `gross_revenue` DESC, c.`CategoryName` ASC;
END$$

DELIMITER ;
