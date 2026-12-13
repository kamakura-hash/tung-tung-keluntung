-- Password akun tambahan disamakan dengan akun distributor, diambil hash-nya saja. Code ini sama kayak materi PPT sesi 9 tentang mengambil data pakai SELECT
SET @sandi = (SELECT password FROM users WHERE email = 'distributor@gmail.com');
-- Tambah 3 toko contoh dari kota yang berbeda. Materinya ada di PPT sesi 9, pas bahas menambah data pakai INSERT
INSERT INTO users (name, email, phone, password, role, business_type, business_name, address, status) VALUES
('Sari', 'sari@ttk.test', '081200000001', @sandi, 'member', 'toko', 'Warung Bu Sari', 'Jl. Kenanga 3, Depok', 'verified'),
('Makmur', 'makmur@ttk.test', '081200000002', @sandi, 'member', 'toko', 'Toko Makmur Jaya', 'Jl. Juanda 8, Bekasi', 'verified'),
('Anton', 'anton@ttk.test', '081200000003', @sandi, 'member', 'toko', 'Kios Pak Anton', 'Jl. Sudirman 2, Tangerang', 'verified');
-- Simpan ID tiap toko ke variabel
SET @sari = (SELECT user_id FROM users WHERE email = 'sari@ttk.test');
SET @makmur = (SELECT user_id FROM users WHERE email = 'makmur@ttk.test');
SET @anton = (SELECT user_id FROM users WHERE email = 'anton@ttk.test');
-- Ketiganya diberi membership aktif 6 bulan
INSERT INTO memberships (user_id, package_name, price, proof, start_date, end_date, status) VALUES
(@sari, '6 Bulan', 149900, '', CURDATE(), CURDATE() + INTERVAL 6 MONTH, 'active'),
(@makmur, '6 Bulan', 149900, '', CURDATE(), CURDATE() + INTERVAL 6 MONTH, 'active'),
(@anton, '6 Bulan', 149900, '', CURDATE(), CURDATE() + INTERVAL 6 MONTH, 'active');
-- Akun distributor diganti namanya jadi PT Indomarco. Ini pakai ilmu dari PPT sesi 9 soal mengubah data pakai UPDATE
UPDATE users SET name = 'PT Indomarco', business_name = 'PT Indomarco' WHERE email = 'distributor@gmail.com';
-- Pesanan contoh dengan status yang berbeda-beda, supaya semua tampilan bisa dicoba. Konsepnya sama dengan PPT sesi 9, yaitu menambah data pakai INSERT
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status) VALUES
(@sari, CURDATE(), 'Jl. Kenanga 3, Depok', 'COD', 'belum bayar', 2400000, 'Diteruskan');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 12, 110000, 'diteruskan'), (@o, 13, 10, 108000, 'diteruskan');
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status) VALUES
(@makmur, CURDATE(), 'Jl. Juanda 8, Bekasi', 'Transfer', 'lunas', 2820000, 'Diteruskan');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 13, 15, 108000, 'diteruskan'), (@o, 4, 10, 120000, 'diteruskan');
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping) VALUES
(@anton, CURDATE() - INTERVAL 1 DAY, 'Jl. Sudirman 2, Tangerang', 'Transfer', 'lunas', 2200000, 'Disiapkan', '3PL');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 20, 110000, 'diteruskan');
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping) VALUES
(@sari, CURDATE() - INTERVAL 2 DAY, 'Jl. Kenanga 3, Depok', 'COD', 'belum bayar', 1100000, 'Di Depo', '3PL');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 10, 110000, 'diteruskan');
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping) VALUES
(@makmur, CURDATE() - INTERVAL 3 DAY, 'Jl. Juanda 8, Bekasi', 'COD', 'belum bayar', 1440000, 'Dikirim', '3PL');
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 4, 12, 120000, 'diteruskan');
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping, received_date) VALUES
(@anton, CURDATE() - INTERVAL 6 DAY, 'Jl. Sudirman 2, Tangerang', 'Transfer', 'lunas', 1080000, 'Diterima', '3PL', CURDATE() - INTERVAL 3 DAY);
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 13, 10, 108000, 'diteruskan');
-- Contoh laporan barang bermasalah, satu baru dan satu sudah ditangani
INSERT INTO complaints (item_id, complaint_type, qty, description, created_date) VALUES (LAST_INSERT_ID(), 'Rusak', 1, 'Satu dus penyok, beberapa bungkus sobek', CURDATE() - INTERVAL 3 DAY);
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total, status, shipping, received_date) VALUES
(@sari, CURDATE() - INTERVAL 7 DAY, 'Jl. Kenanga 3, Depok', 'COD', 'belum bayar', 1100000, 'Diterima', '3PL', CURDATE() - INTERVAL 4 DAY);
SET @o = LAST_INSERT_ID();
INSERT INTO order_items (order_id, product_id, qty, price, status) VALUES (@o, 3, 10, 110000, 'diteruskan');
INSERT INTO complaints (item_id, complaint_type, qty, description, status, resolution, created_date) VALUES (LAST_INSERT_ID(), 'Kurang', 1, 'Datang 9 dus, di nota 10 dus', 'Diproses', 'Kirim kekurangan', CURDATE() - INTERVAL 4 DAY);
-- Stok dibuat menipis untuk mencoba peringatan stok. Dasarnya dari PPT sesi 9: mengubah data pakai UPDATE
UPDATE products SET stock = 4 WHERE product_id = 4;
