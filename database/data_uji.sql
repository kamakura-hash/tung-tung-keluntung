-- Data testing: hapus dulu pesanan contoh yang lama supaya tidak menumpuk. Bisa dilihat lagi di PPT sesi 9, materi query DELETE
DELETE FROM order_items WHERE order_id IN (SELECT order_id FROM orders WHERE address = 'DATA UJI' AND status = 'Menunggu');
DELETE FROM orders WHERE address = 'DATA UJI' AND status = 'Menunggu';
-- Buat satu pesanan contoh untuk toko pertama. Masih ingat menambah data pakai INSERT di PPT sesi 9? Nah, itu dipakai di sini
INSERT INTO orders (user_id, order_date, address, payment_method, payment_status, total)
    SELECT user_id, CURDATE(), 'DATA UJI', 'Transfer', 'lunas', 0 FROM users
    WHERE role = 'member' ORDER BY user_id LIMIT 1;
-- ID pesanan barusan disimpan ke variabel supaya bisa dipakai lagi
SET @pesanan = LAST_INSERT_ID();
-- Tiap produk dipesan MOQ dikurangi 1, jadi tinggal kurang satu lagi untuk tembus. Cara ini diajarkan di PPT sesi 9 tentang mengambil data pakai SELECT
INSERT INTO order_items (order_id, product_id, qty, price)
    SELECT @pesanan, product_id, moq - 1, price FROM products WHERE moq > 1;
-- Total pesanan dihitung dari isinya pakai SUM. Referensinya PPT sesi 9 bagian mengubah data pakai UPDATE
UPDATE orders SET total = (SELECT SUM(qty * price) FROM order_items WHERE order_id = @pesanan)
    WHERE order_id = @pesanan;
