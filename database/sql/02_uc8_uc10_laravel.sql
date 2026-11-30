
USE saigonbite_laravel_dev;

START TRANSACTION;

-- 1. Get existing reference IDs
SET @hub_id = (
    SELECT id FROM hubs
    WHERE name = 'District 1 Hub'
    LIMIT 1
);

SET @chicken_id = (
    SELECT id FROM menu_items
    WHERE name = 'Chicken Rice Bowl'
    LIMIT 1
);

SET @beef_id = (
    SELECT id FROM menu_items
    WHERE name = 'Beef Noodle Bowl'
    LIMIT 1
);

-- 2. Create orders
INSERT INTO orders (
    hub_id,
    customer_name,
    customer_phone,
    delivery_address,
    payment_method,
    subtotal,
    discount_amount,
    total_amount,
    status,
    notes,
    created_at,
    updated_at
)
VALUES
(
    @hub_id,
    'Nguyen Minh Anh',
    '0912345678',
    'District 1, Ho Chi Minh City',
    'online',
    205000,
    10000,
    195000,
    'accepted',
    'Customer requested careful packaging',
    NOW(),
    NOW()
),
(
    @hub_id,
    'Tran Quoc Bao',
    '0987654321',
    'District 3, Ho Chi Minh City',
    'cash',
    215000,
    0,
    215000,
    'ready',
    'Ready for shipper pickup',
    NOW(),
    NOW()
),
(
    @hub_id,
    'Le Thanh Ha',
    '0934567890',
    'Binh Thanh District, Ho Chi Minh City',
    'cash',
    205000,
    5000,
    200000,
    'delivering',
    'Customer requested delivery at the front desk',
    NOW(),
    NOW()
);

-- 3. Get generated order IDs
SET @order_1 = LAST_INSERT_ID();

SET @order_2 = @order_1 + 1;
SET @order_3 = @order_1 + 2;

-- 4. Create order items
INSERT INTO order_items (
    order_id,
    menu_item_id,
    item_name,
    quantity,
    unit_price,
    line_total,
    created_at,
    updated_at
)
VALUES
-- Order 1: SB-10482
(@order_1, @chicken_id, 'Chicken Rice Bowl', 2, 65000, 130000, NOW(), NOW()),
(@order_1, @beef_id, 'Beef Noodle Bowl', 1, 75000, 75000, NOW(), NOW()),

-- Order 2: SB-10483
(@order_2, @chicken_id, 'Chicken Rice Bowl', 1, 65000, 65000, NOW(), NOW()),
(@order_2, @beef_id, 'Beef Noodle Bowl', 2, 75000, 150000, NOW(), NOW()),

-- Order 3: SB-10484
(@order_3, @chicken_id, 'Chicken Rice Bowl', 2, 65000, 130000, NOW(), NOW()),
(@order_3, @beef_id, 'Beef Noodle Bowl', 1, 75000, 75000, NOW(), NOW());

-- 5. Create deliveries
INSERT INTO deliveries (
    order_id,
    shipper_name,
    shipper_phone,
    status,
    picked_up_at,
    delivered_at,
    cod_amount,
    failure_reason,
    created_at,
    updated_at
)
VALUES
(
    @order_1,
    NULL,
    NULL,
    'waiting',
    NULL,
    NULL,
    NULL,
    NULL,
    NOW(),
    NOW()
),
(
    @order_2,
    'Nguyen Van Long',
    '0908123456',
    'assigned',
    NULL,
    NULL,
    215000,
    NULL,
    NOW(),
    NOW()
),
(
    @order_3,
    'Tran Duc Nam',
    '0918765432',
    'picked_up',
    NOW(),
    NULL,
    200000,
    NULL,
    NOW(),
    NOW()
);

-- 6. Create payments
INSERT INTO payments (
    order_id,
    payment_method,
    payment_status,
    amount,
    collected_amount,
    paid_at,
    created_at,
    updated_at
)
VALUES
(
    @order_1,
    'online',
    'paid',
    195000,
    0,
    NOW(),
    NOW(),
    NOW()
),
(
    @order_2,
    'cash',
    'pending',
    215000,
    0,
    NULL,
    NOW(),
    NOW()
),
(
    @order_3,
    'cash',
    'pending',
    200000,
    0,
    NULL,
    NOW(),
    NOW()
);

COMMIT;
