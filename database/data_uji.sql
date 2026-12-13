-- DATA UJI: tiap produk tinggal kurang 1 unit dari MOQ untuk pesanan HARI INI.
-- Jalankan di phpMyAdmin (database ttk_db). Ulangi setiap hari sebelum tes.

-- buang data uji lama yang belum diproses
DELETE FROM order_items WHERE order_id IN (SELECT order_id FROM orders WHERE address = 'DATA UJI' AND status = 'Menunggu');
DELETE FROM orders WHERE address = 'DATA UJI' AND status = 'Menunggu';

-- satu pesanan contoh atas nama anggota pertama, sudah lunas
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total)
    SELECT user_id, CURDATE(), 'DATA UJI', 'Transfer', 'lunas', 0 FROM users
    WHERE role = 'member' ORDER BY user_id LIMIT 1;

SET @pesanan = LAST_INSERT_ID();

INSERT INTO order_items (order_id, product_id, qty, price)
    SELECT @pesanan, product_id, moq - 1, price FROM products WHERE moq > 1;

UPDATE orders SET total = (SELECT SUM(qty * price) FROM order_items WHERE order_id = @pesanan)
    WHERE order_id = @pesanan;
