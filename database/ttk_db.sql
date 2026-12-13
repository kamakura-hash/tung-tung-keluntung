-- Script untuk membuat database dari nol. Hati-hati: database ttk_db yang lama dihapus dulu. Bisa dilihat lagi di PPT sesi 9, materi pengenalan MySQL
DROP DATABASE IF EXISTS ttk_db;
CREATE DATABASE ttk_db;
USE ttk_db;
-- Table akun. Satu table dipakai untuk Admin, distributor, dan toko, dibedakan lewat kolom role. Masih ingat membuat table database di PPT sesi 9? Nah, itu dipakai di sini
CREATE TABLE users (
    -- ID otomatis bertambah dan jadi primary key
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    -- UNIQUE supaya satu email tidak bisa daftar dua kali
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    -- Panjang 255 karena yang disimpan hasil hash, bukan password asli
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    business_type VARCHAR(20),
    business_name VARCHAR(150),
    address TEXT,
    document VARCHAR(255),
    -- Akun baru otomatis pending sampai diverifikasi Admin
    status VARCHAR(20) NOT NULL DEFAULT 'pending'
);
-- Table pembelian membership. Cara ini diajarkan di PPT sesi 9 tentang membuat table database
CREATE TABLE memberships (
    membership_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_name VARCHAR(50) NOT NULL,
    price INT NOT NULL,
    proof VARCHAR(255) NOT NULL,
    start_date DATE,
    end_date DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    -- Foreign key: user_id harus ada di table users. Referensinya PPT sesi 9 bagian JOIN antar table
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);
-- Table kategori barang, termasuk aturan pembayarannya. Code ini sama kayak materi PPT sesi 9 tentang membuat table database
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL,
    image VARCHAR(100) NOT NULL,
    requires_prepay INT NOT NULL DEFAULT 0,
    allow_dp INT NOT NULL DEFAULT 1
);
-- Jadwal: kategori mana dijual di hari apa
CREATE TABLE schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    day_name VARCHAR(10) NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);
-- Table produk. INT untuk angka bulat, DECIMAL untuk berat, VARCHAR untuk teks. Materinya ada di PPT sesi 9, pas bahas tipe data MySQL
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    price INT NOT NULL,
    unit VARCHAR(20) NOT NULL,
    weight_kg DECIMAL(6,2) NOT NULL,
    pack_content VARCHAR(50),
    moq INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(100) NOT NULL DEFAULT '',
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);
-- Data utama pesanan: siapa, kapan, ke mana, bayar pakai apa. Ini pakai ilmu dari PPT sesi 9 soal membuat table database
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date DATE NOT NULL,
    address TEXT NOT NULL,
    payment_method VARCHAR(20) NOT NULL,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'belum bayar',
    total INT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Menunggu',
    shipping VARCHAR(10),
    received_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);
-- Isi tiap pesanan. Satu pesanan bisa punya banyak barang
CREATE TABLE order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    qty INT NOT NULL,
    price INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);
-- Bukti transfer yang dikirim toko dan menunggu persetujuan Admin
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount INT NOT NULL,
    payment_proof VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
);
-- Laporan barang kurang, rusak, atau tidak sesuai
CREATE TABLE complaints (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    complaint_type VARCHAR(30) NOT NULL,
    qty INT NOT NULL,
    description TEXT NOT NULL,
    resolution VARCHAR(50),
    status VARCHAR(20) NOT NULL DEFAULT 'Dilaporkan',
    photo VARCHAR(255),
    created_date DATE,
    FOREIGN KEY (item_id) REFERENCES order_items(item_id)
);
-- Akun contoh untuk Admin, distributor, dan satu toko. Password disimpan dalam bentuk hash. Konsepnya sama dengan PPT sesi 9, yaitu menambah data pakai INSERT
INSERT INTO users (user_id, name, email, phone, password, role, business_type, business_name, address, status) VALUES
(1, 'Admin', 'admin@gmail.com', '081100000001', '$2y$10$dM5i1ifhjnTDzhgcZmorYeKu6tg.YkT4VePf8KHvdQCPAa12dDyuK', 'admin', NULL, NULL, NULL, 'verified'),
(2, 'Distributor', 'distributor@gmail.com', '081100000002', '$2y$10$dM5i1ifhjnTDzhgcZmorYeKu6tg.YkT4VePf8KHvdQCPAa12dDyuK', 'distributor', NULL, 'Distributor Utama', 'Bekasi', 'verified'),
(4, 'Budi', 'toko@gmail.com', '081100000004', '$2y$10$dM5i1ifhjnTDzhgcZmorYeKu6tg.YkT4VePf8KHvdQCPAa12dDyuK', 'member', 'toko', 'Toko Budi', 'Jl. Melati 1, Tebet, Jakarta', 'verified');
-- Toko contoh langsung punya membership aktif
INSERT INTO memberships (user_id, package_name, price, proof, start_date, end_date, status) VALUES
(4, '6 Bulan', 149900, '', '2026-12-01', '2027-06-01', 'active');
-- 7 kategori, satu untuk tiap hari
INSERT INTO categories (category_name, image, requires_prepay) VALUES
('Minyak Goreng & Air Minum', 'minyak-air.png', 0),
('Mi Instan & Beras', 'mi-beras.png', 0),
('Gula & Garam', 'gula-garam.png', 0),
('Tepung & Minuman Kemasan', 'tepung-minuman.png', 0),
('Bumbu Dapur', 'bumbu-dapur.png', 0),
('Tisu & Snack', 'tisu-snack.png', 0),
('Deterjen & Sabun', 'deterjen-sabun.png', 0);
-- Kategori 1 dan 2 tidak boleh bayar DP. Dasarnya dari PPT sesi 9: query UPDATE
UPDATE categories SET allow_dp = 0 WHERE category_id IN (1, 2);
-- Jadwal jual Senin sampai Minggu
INSERT INTO schedules (category_id, day_name) VALUES
(2, 'Monday'), (1, 'Tuesday'), (3, 'Wednesday'), (4, 'Thursday'), (5, 'Friday'), (6, 'Saturday'), (7, 'Sunday');
-- Produk awal beserta harga, satuan, berat, MOQ, dan stok. Bisa dilihat lagi di PPT sesi 9, materi query INSERT
INSERT INTO products (category_id, product_name, brand, price, unit, weight_kg, moq, stock) VALUES
(1, 'Minyak Goreng 2L', 'Bimoli', 210000, 'dus', 12, 8, 100),
(1, 'Minyak Goreng 2L', 'Sania', 205000, 'dus', 12, 8, 100),
(2, 'Mi Goreng', 'Indomie', 110000, 'dus', 3.5, 10, 200),
(2, 'Mi Instan Cup', 'Pop Mie', 120000, 'dus', 2, 10, 150),
(3, 'Gula Pasir 1kg', 'Gulaku', 195000, 'dus', 12, 10, 100),
(4, 'Tepung Terigu 1kg', 'Segitiga Biru', 140000, 'dus', 12, 10, 100),
(5, 'Marinasi Ayam, Ikan & Tempe', 'Desaku', 45000, 'pak', 0.5, 20, 200),
(5, 'Bawang Putih Bubuk', 'Desaku', 38000, 'pak', 0.3, 20, 200),
(5, 'Merica Bubuk', 'Ladaku', 42000, 'pak', 0.2, 20, 200),
(6, 'Tisu Dapur Calorie Absorb', 'Paseo', 260000, 'dus', 6, 5, 80),
(7, 'Deterjen Bubuk Japanese Peach', 'Rinso', 230000, 'dus', 10, 8, 80);
-- Melengkapi nama file foto produk
UPDATE products SET image = 'indomie-goreng.png' WHERE brand = 'Indomie' AND product_name = 'Mi Goreng';
UPDATE products SET product_name = 'Mi Cup Ayam Bawang', image = 'popmie-ayam-bawang.png' WHERE brand = 'Pop Mie' AND product_name = 'Mi Instan Cup';
-- Tambahan produk untuk kategori yang lain
INSERT INTO products (category_id, product_name, brand, price, unit, weight_kg, moq, stock, image) VALUES
(2, 'Mi Goreng', 'Mie Sedaap', 105000, 'dus', 3.5, 10, 200, 'sedaap-goreng.png'),
(2, 'Mi Instan Ayam Bawang', 'Indomie', 108000, 'dus', 3, 10, 200, 'indomie-ayam-bawang.png'),
(2, 'Mi Goreng Korean Spicy Chicken', 'Mie Sedaap', 125000, 'dus', 3.5, 10, 200, 'sedaap-korean.png');
INSERT INTO products (category_id, product_name, brand, price, unit, weight_kg, moq, stock, image) VALUES
(3, 'Garam Beryodium 500g', 'Cap Kapal', 65000, 'dus', 10, 10, 100, 'garam-kapal.png'),
(6, 'Share It 285g', 'Beng-Beng', 175000, 'dus', 4, 8, 100, 'beng-beng.png'),
(7, 'Sabun Mandi Cair Family', 'Nuvo', 190000, 'dus', 10, 8, 100, 'nuvo.png');
INSERT INTO products (category_id, product_name, brand, price, unit, weight_kg, moq, stock, image) VALUES
(2, 'Platinum Beras Premium 5kg', 'Raja', 78000, 'sak', 5, 20, 200, 'raja-beras.png'),
(2, 'Beras Premium 5kg', 'Maknyuss', 75000, 'sak', 5, 20, 200, 'maknyuss-beras.png'),
(2, 'Beras Premium 5kg', 'Sania', 76000, 'sak', 5, 20, 200, 'sania-beras.png'),
(7, 'Sabun Cuci Piring Lemon', 'Mama Lemon', 132000, 'dus', 9, 8, 100, 'mama-lemon.png'),
(7, 'Sabun Batang Intense Cool', 'Dettol', 288000, 'dus', 8, 8, 100, 'dettol-cool.png'),
(7, 'Sabun Batang Total Merah', 'Lifebuoy', 216000, 'dus', 8, 8, 100, 'lifebuoy-merah.png'),
(7, 'Sabun Batang Mild Care', 'Lifebuoy', 216000, 'dus', 8, 8, 100, 'lifebuoy-mild.png'),
(6, 'Tisu Wajah Gantung 1000 Ply', 'Paseo', 240000, 'dus', 8, 5, 80, 'paseo-wajah.png'),
(4, 'Teh Pucuk Harum Botol', 'Mayora', 65000, 'dus', 9, 10, 150, 'teh-pucuk.png');
INSERT INTO products (category_id, product_name, brand, price, unit, weight_kg, moq, stock, image) VALUES
(1, 'Air Mineral Galon 5L', 'Le Minerale', 80000, 'dus', 20, 10, 100, 'leminerale-galon.png'),
(1, 'Air Mineral Botol 600ml', 'Le Minerale', 48000, 'dus', 15, 20, 150, 'leminerale-botol.png');
UPDATE products SET image = 'sania-minyak.png' WHERE brand = 'Sania' AND product_name = 'Minyak Goreng 2L';
UPDATE products SET image = 'bimoli-minyak.png' WHERE brand = 'Bimoli' AND product_name = 'Minyak Goreng 2L';
UPDATE products SET image = 'gulaku-gula.png' WHERE brand = 'Gulaku' AND product_name = 'Gula Pasir 1kg';
UPDATE products SET image = 'segitiga-biru.png' WHERE brand = 'Segitiga Biru' AND product_name = 'Tepung Terigu 1kg';
UPDATE products SET image = 'desaku-marinasi.webp' WHERE brand = 'Desaku' AND product_name = 'Marinasi Ayam, Ikan & Tempe';
UPDATE products SET image = 'desaku-bawang-putih.png' WHERE brand = 'Desaku' AND product_name = 'Bawang Putih Bubuk';
UPDATE products SET image = 'ladaku-merica.png' WHERE brand = 'Ladaku' AND product_name = 'Merica Bubuk';
UPDATE products SET image = 'paseo-dapur.webp' WHERE brand = 'Paseo' AND product_name = 'Tisu Dapur Calorie Absorb';
UPDATE products SET image = 'rinso-peach.webp' WHERE brand = 'Rinso' AND product_name = 'Deterjen Bubuk Japanese Peach';
-- Mengisi keterangan isi tiap satuan, misalnya 1 dus isi berapa. Masih ingat mengubah data pakai UPDATE di PPT sesi 9? Nah, itu dipakai di sini
UPDATE products SET pack_content = '6 botol x 2 L' WHERE brand = 'Bimoli' AND product_name = 'Minyak Goreng 2L';
UPDATE products SET pack_content = '6 pouch x 2 L' WHERE brand = 'Sania' AND product_name = 'Minyak Goreng 2L';
UPDATE products SET pack_content = '4 galon x 5 L' WHERE brand = 'Le Minerale' AND product_name = 'Air Mineral Galon 5L';
UPDATE products SET pack_content = '24 botol x 600 ml' WHERE brand = 'Le Minerale' AND product_name = 'Air Mineral Botol 600ml';
UPDATE products SET pack_content = '40 bungkus' WHERE brand = 'Indomie' AND product_name = 'Mi Goreng';
UPDATE products SET pack_content = '24 cup' WHERE brand = 'Pop Mie' AND product_name = 'Mi Cup Ayam Bawang';
UPDATE products SET pack_content = '40 bungkus' WHERE brand = 'Mie Sedaap' AND product_name = 'Mi Goreng';
UPDATE products SET pack_content = '40 bungkus' WHERE brand = 'Indomie' AND product_name = 'Mi Instan Ayam Bawang';
UPDATE products SET pack_content = '40 bungkus' WHERE brand = 'Mie Sedaap' AND product_name = 'Mi Goreng Korean Spicy Chicken';
UPDATE products SET pack_content = '1 karung 5 kg' WHERE brand = 'Raja' AND product_name = 'Platinum Beras Premium 5kg';
UPDATE products SET pack_content = '1 karung 5 kg' WHERE brand = 'Maknyuss' AND product_name = 'Beras Premium 5kg';
UPDATE products SET pack_content = '1 karung 5 kg' WHERE brand = 'Sania' AND product_name = 'Beras Premium 5kg';
UPDATE products SET pack_content = '12 bungkus x 1 kg' WHERE brand = 'Gulaku' AND product_name = 'Gula Pasir 1kg';
UPDATE products SET pack_content = '20 bungkus x 500 g' WHERE brand = 'Cap Kapal' AND product_name = 'Garam Beryodium 500g';
UPDATE products SET pack_content = '12 bungkus x 1 kg' WHERE brand = 'Segitiga Biru' AND product_name = 'Tepung Terigu 1kg';
UPDATE products SET pack_content = '24 botol' WHERE brand = 'Mayora' AND product_name = 'Teh Pucuk Harum Botol';
UPDATE products SET pack_content = '10 sachet' WHERE brand = 'Desaku' AND product_name = 'Marinasi Ayam, Ikan & Tempe';
UPDATE products SET pack_content = '12 sachet' WHERE brand = 'Desaku' AND product_name = 'Bawang Putih Bubuk';
UPDATE products SET pack_content = '12 sachet' WHERE brand = 'Ladaku' AND product_name = 'Merica Bubuk';
UPDATE products SET pack_content = '24 rol' WHERE brand = 'Paseo' AND product_name = 'Tisu Dapur Calorie Absorb';
UPDATE products SET pack_content = '12 bungkus x 285 g' WHERE brand = 'Beng-Beng' AND product_name = 'Share It 285g';
UPDATE products SET pack_content = '24 pak' WHERE brand = 'Paseo' AND product_name = 'Tisu Wajah Gantung 1000 Ply';
UPDATE products SET pack_content = '12 bungkus' WHERE brand = 'Rinso' AND product_name = 'Deterjen Bubuk Japanese Peach';
UPDATE products SET pack_content = '24 pouch' WHERE brand = 'Nuvo' AND product_name = 'Sabun Mandi Cair Family';
UPDATE products SET pack_content = '12 pouch' WHERE brand = 'Mama Lemon' AND product_name = 'Sabun Cuci Piring Lemon';
UPDATE products SET pack_content = '72 batang' WHERE brand = 'Dettol' AND product_name = 'Sabun Batang Intense Cool';
UPDATE products SET pack_content = '72 batang' WHERE brand = 'Lifebuoy' AND product_name = 'Sabun Batang Total Merah';
UPDATE products SET pack_content = '72 batang' WHERE brand = 'Lifebuoy' AND product_name = 'Sabun Batang Mild Care';
