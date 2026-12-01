-- Demo data for local use only. Run after schema.sql.
USE boxreward;

INSERT INTO users (id, name, email, phone, password_hash, role, points_balance, created_at) VALUES
(1, 'Demo Customer', 'demo@boxreward.test', NULL, '$2y$10$8utdaMcVTQ2eJ.dM7NJnIe6YbEuSAqP/UibR3mZCioLhWBb734Lfa', 'customer', 300, NOW() - INTERVAL 30 DAY);

INSERT INTO products (id, sku, name, description, points) VALUES
(1, 'BULB-9W',   'LED Bulb 9W',          'Energy saving bulb, single box.', 50),
(2, 'BOTTLE-1L', 'Steel Water Bottle 1L', 'Stainless steel bottle.',        120),
(3, 'STORE-SET', 'Kitchen Storage Set',   'Six airtight containers.',       200),
(4, 'POWER-4',   '4-Way Power Strip',     'Surge protected power strip.',   80);

INSERT INTO product_batches (id, product_id, batch_code, quantity) VALUES
(1, 1, 'DEMO-BULB', 5), (2, 2, 'DEMO-BOTTLE', 4), (3, 3, 'DEMO-STORE', 4), (4, 4, 'DEMO-POWER', 3);

-- Codes 1-4 are already used by the demo customer.
INSERT INTO product_codes (id, product_id, batch_id, code, status, redeemed_by, redeemed_at, points_awarded) VALUES
(1, 3, 3, 'BXR-USED-AAAA-2222', 'redeemed', 1, NOW() - INTERVAL 20 DAY, 200),
(2, 2, 2, 'BXR-USED-BBBB-3333', 'redeemed', 1, NOW() - INTERVAL 14 DAY, 120),
(3, 1, 1, 'BXR-USED-CCCC-4444', 'redeemed', 1, NOW() - INTERVAL 9 DAY, 50),
(4, 4, 4, 'BXR-USED-DDDD-5555', 'redeemed', 1, NOW() - INTERVAL 3 DAY, 80);

-- Unused demo codes you can type on the scan page.
INSERT INTO product_codes (product_id, batch_id, code) VALUES
(1, 1, 'BXR-DEMA-BUBS-2345'), (1, 1, 'BXR-DEMA-BUBS-6789'), (1, 1, 'BXR-DEMA-BUBS-ABCD'),
(2, 2, 'BXR-DEMA-BTTE-2345'), (2, 2, 'BXR-DEMA-BTTE-6789'), (2, 2, 'BXR-DEMA-BTTE-ABCD'),
(3, 3, 'BXR-DEMA-STRE-2345'), (3, 3, 'BXR-DEMA-STRE-6789'), (3, 3, 'BXR-DEMA-STRE-ABCD'),
(4, 4, 'BXR-DEMA-PWRS-2345'), (4, 4, 'BXR-DEMA-PWRS-6789');

-- One disabled code for testing the error message.
INSERT INTO product_codes (product_id, batch_id, code, status) VALUES
(1, 1, 'BXR-DEMA-BUBS-XXXX', 'disabled');

INSERT INTO rewards (id, title, description, type, points_required, stock, image, is_featured) VALUES
(1, '10% off coupon',        'Ten percent off your next factory outlet purchase.', 'discount',    150,  100, 'coupon.svg',   1),
(2, 'Ceramic coffee mug',    'A 350 ml mug with the BoxReward mark.',              'merchandise', 250,  25,  'mug.svg',      1),
(3, 'Rs. 500 product voucher','Use it against any product from our range.',        'voucher',     400,  40,  'voucher.svg',  1),
(4, 'Cotton T-shirt',        'Soft cotton tee. Size is confirmed at collection.',  'merchandise', 600,  15,  'tshirt.svg',   0),
(5, 'Everyday backpack',     'Water resistant 20 litre backpack.',                 'merchandise', 500,  0,   'backpack.svg', 0),
(6, 'Double points weekend', 'One weekend offer pass for double points in store.', 'offer',       900,  10,  'offer.svg',    0),
(7, 'Wireless headphones',   'Over-ear Bluetooth headphones.',                     'merchandise', 2500, 5,   'headphones.svg', 0);

INSERT INTO reward_redemptions (id, user_id, reward_id, reference, request_token, points_spent, status, created_at) VALUES
(1, 1, 1, 'RDM-DEMO-0001', '00000000000000000000000000000001', 150, 'fulfilled', NOW() - INTERVAL 6 DAY);

INSERT INTO point_transactions (user_id, type, points, balance_after, product_code_id, redemption_id, description, created_at) VALUES
(1, 'earn',    200, 200, 1,    NULL, 'Kitchen Storage Set',   NOW() - INTERVAL 20 DAY),
(1, 'earn',    120, 320, 2,    NULL, 'Steel Water Bottle 1L', NOW() - INTERVAL 14 DAY),
(1, 'earn',     50, 370, 3,    NULL, 'LED Bulb 9W',           NOW() - INTERVAL 9 DAY),
(1, 'redeem', -150, 220, NULL, 1,    '10% off coupon',        NOW() - INTERVAL 6 DAY),
(1, 'earn',     80, 300, 4,    NULL, '4-Way Power Strip',     NOW() - INTERVAL 3 DAY);

INSERT INTO settings (setting_key, setting_value) VALUES
('claim_limit_user', '10'), ('claim_limit_ip', '30'), ('claim_window_minutes', '10');
