-- Data uji untuk dashboard distributor: PT Indomarco, pemasok mi instan.
-- Import SEKALI ke ttk_db setelah ttk_db.sql. Kalau diimport lagi akan ditolak karena email toko sudah ada.
-- Password ketiga toko uji: password123
SET @sandi = (SELECT password FROM users WHERE email = 'distributor@gmail.com');

INSERT INTO users (name, email, phone, password, role, business_type, business_name, address, status) VALUES
('Sari', 'sari@ttk.test', '081200000001', @sandi, 'member', 'toko', 'Warung Bu Sari', 'Jl. Kenanga 3, Depok', 'verified'),
('Makmur', 'makmur@ttk.test', '081200000002', @sandi, 'member', 'toko', 'Toko Makmur Jaya', 'Jl. Juanda 8, Bekasi', 'verified'),
('Anton', 'anton@ttk.test', '081200000003', @sandi, 'member', 'toko', 'Kios Pak Anton', 'Jl. Sudirman 2, Tangerang', 'verified');

SET @sari = (SELECT user_id FROM users WHERE email = 'sari@ttk.test');
SET @makmur = (SELECT user_id FROM users WHERE email = 'makmur@ttk.test');
SET @anton = (SELECT user_id FROM users WHERE email = 'anton@ttk.test');

INSERT INTO memberships (user_id, package_name, price, proof, start_date, end_date, status) VALUES
(@sari, '6 Bulan', 149900, '', CURDATE(), CURDATE() + INTERVAL 6 MONTH, 'active'),
(@makmur, '6 Bulan', 149900, '', CURDATE(), CURDATE() + INTERVAL 6 MONTH, 'active'),
(@anton, '6 Bulan', 149900, '', CURDATE(), CURDATE() + INTERVAL 6 MONTH, 'active');

UPDATE users SET name = 'PT Indomarco', business_name = 'PT Indomarco' WHERE email = 'distributor@gmail.com';

-- dua pesanan perlu disiapkan (yang kedua stoknya kurang)
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status) VALUES
(@sari, CURDATE(), 'Jl. Kenanga 3, Depok', 'COD', 'belum bayar', 2400000, 'Diteruskan');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 12, 110000, 'diteruskan'), (@o, 13, 10, 108000, 'diteruskan');

INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status) VALUES
(@makmur, CURDATE(), 'Jl. Juanda 8, Bekasi', 'Transfer', 'lunas', 2820000, 'Diteruskan');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 13, 15, 108000, 'diteruskan'), (@o, 4, 10, 120000, 'diteruskan');

-- siap dikirim ke depo
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping) VALUES
(@anton, CURDATE() - INTERVAL 1 DAY, 'Jl. Sudirman 2, Tangerang', 'Transfer', 'lunas', 2200000, 'Disiapkan', '3PL');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 20, 110000, 'diteruskan');

-- di depo, menunggu diserahkan Admin ke kurir
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping) VALUES
(@sari, CURDATE() - INTERVAL 2 DAY, 'Jl. Kenanga 3, Depok', 'COD', 'belum bayar', 1100000, 'Di Depo', '3PL');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 10, 110000, 'diteruskan');

-- sedang diantar kurir
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping) VALUES
(@makmur, CURDATE() - INTERVAL 3 DAY, 'Jl. Juanda 8, Bekasi', 'COD', 'belum bayar', 1440000, 'Dikirim', '3PL');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 4, 12, 120000, 'diteruskan');

-- sudah diterima, dengan laporan masalah
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping, received_date) VALUES
(@anton, CURDATE() - INTERVAL 6 DAY, 'Jl. Sudirman 2, Tangerang', 'Transfer', 'lunas', 1080000, 'Diterima', '3PL', CURDATE() - INTERVAL 3 DAY);
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 13, 10, 108000, 'diteruskan');
INSERT INTO complaints (item_id, complaint_type, qty, description, created_date) VALUES (LAST_INSERT_ID(), 'Rusak', 1, 'Satu dus penyok, beberapa bungkus sobek', CURDATE() - INTERVAL 3 DAY);

INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping, received_date) VALUES
(@sari, CURDATE() - INTERVAL 7 DAY, 'Jl. Kenanga 3, Depok', 'COD', 'belum bayar', 1100000, 'Diterima', '3PL', CURDATE() - INTERVAL 4 DAY);
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 10, 110000, 'diteruskan');
INSERT INTO complaints (item_id, complaint_type, qty, description, status, resolution, created_date) VALUES (LAST_INSERT_ID(), 'Kurang', 1, 'Datang 9 dus, di nota 10 dus', 'Diproses', 'Kirim kekurangan', CURDATE() - INTERVAL 4 DAY);

-- satu produk mi dibuat di bawah MOQ supaya halaman Stok bisa dites
UPDATE products SET stock = 4 WHERE product_id = 4;
