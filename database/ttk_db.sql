-- Database Tung Tung Keluntung. Import file ini lewat phpMyAdmin.
DROP DATABASE IF EXISTS ttk_db;
CREATE DATABASE ttk_db;
USE ttk_db;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    business_type VARCHAR(20),
    business_name VARCHAR(150),
    address TEXT,
    document VARCHAR(255),
    status VARCHAR(20) NOT NULL DEFAULT 'pending'
);

CREATE TABLE memberships (
    membership_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_name VARCHAR(50) NOT NULL,
    price INT NOT NULL,
    proof VARCHAR(255) NOT NULL,
    start_date DATE,
    end_date DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL,
    image VARCHAR(100) NOT NULL,
    requires_prepay INT NOT NULL DEFAULT 0
);

CREATE TABLE schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    day_name VARCHAR(10) NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    price INT NOT NULL,
    unit VARCHAR(20) NOT NULL,
    weight_kg DECIMAL(6,2) NOT NULL,
    moq INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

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

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount INT NOT NULL,
    payment_proof VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
);

CREATE TABLE complaints (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    complaint_type VARCHAR(30) NOT NULL,
    qty INT NOT NULL,
    description TEXT NOT NULL,
    resolution VARCHAR(50),
    status VARCHAR(20) NOT NULL DEFAULT 'Dilaporkan',
    FOREIGN KEY (item_id) REFERENCES order_items(item_id)
);

-- Data awal. Password semua akun: password123
INSERT INTO users (name, email, phone, password, role, business_type, business_name, address, status) VALUES
('Admin', 'admin@gmail.com', '081100000001', '$2y$10$dM5i1ifhjnTDzhgcZmorYeKu6tg.YkT4VePf8KHvdQCPAa12dDyuK', 'admin', NULL, NULL, NULL, 'verified'),
('Distributor', 'distributor@gmail.com', '081100000002', '$2y$10$dM5i1ifhjnTDzhgcZmorYeKu6tg.YkT4VePf8KHvdQCPAa12dDyuK', 'distributor', NULL, 'Distributor Utama', 'Bekasi', 'verified'),
('Kargo', 'kargo@gmail.com', '081100000003', '$2y$10$dM5i1ifhjnTDzhgcZmorYeKu6tg.YkT4VePf8KHvdQCPAa12dDyuK', '3pl', NULL, 'Kargo Cepat', 'Jakarta', 'verified'),
('Budi', 'toko@gmail.com', '081100000004', '$2y$10$dM5i1ifhjnTDzhgcZmorYeKu6tg.YkT4VePf8KHvdQCPAa12dDyuK', 'member', 'toko', 'Toko Budi', 'Jl. Melati 1, Tebet, Jakarta', 'verified');

INSERT INTO memberships (user_id, package_name, price, proof, start_date, end_date, status) VALUES
(4, '6 Bulan', 149900, '', '2026-12-01', '2027-06-01', 'active');

-- satu kategori per hari
INSERT INTO categories (category_name, image, requires_prepay) VALUES
('Minyak Goreng', 'minyak-goreng.png', 0),
('Mi Instan', 'mi-instan.png', 0),
('Gula', 'gula.png', 0),
('Tepung', 'tepung.png', 0),
('Bumbu Dapur', 'bumbu-dapur.png', 0),
('Tisu', 'tisu.png', 0),
('Deterjen', 'deterjen.png', 0);

INSERT INTO schedules (category_id, day_name) VALUES
(1, 'Monday'), (2, 'Tuesday'), (3, 'Wednesday'), (4, 'Thursday'), (5, 'Friday'), (6, 'Saturday'), (7, 'Sunday');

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
