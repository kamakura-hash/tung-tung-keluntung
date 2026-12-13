# Tung Tung Keluntung (TTK)

## Cara menjalankan
1. Taruh folder di `C:\xampp\htdocs\`, lalu start Apache dan MySQL di XAMPP.
2. Buka `http://localhost/phpmyadmin`, tab Import, pilih `database/ttk_db.sql`.
   File ini membuat ulang database `ttk_db` (data lama terhapus).
3. Buka `http://localhost/ttk/`.

## Akun contoh (password semua: password123)
| Peran | Email |
|---|---|
| Admin | admin@gmail.com |
| Anggota | toko@gmail.com |
| Distributor | distributor@gmail.com |
| 3PL | kargo@gmail.com |

## Jadwal jual
| Hari | Kategori |
|---|---|
| Senin | Mi Instan & Beras |
| Selasa | Minyak Goreng & Air Minum |
| Rabu | Gula & Garam |
| Kamis | Tepung & Minuman Kemasan |
| Jumat | Bumbu Dapur |
| Sabtu | Tisu & Snack |
| Minggu | Deterjen & Sabun |

Pemesanan dibuka jam 00.00 dan ditutup (close order) jam 15.00 setiap hari.

## Alur
1. Tamu melihat katalog lalu daftar (upload dokumen).
2. Admin memverifikasi akun. Anggota membayar membership, Admin mengaktifkan.
3. Anggota memesan produk yang dibuka hari itu. Transfer/DP diverifikasi Admin.
4. Admin menekan "Proses Pesanan": produk yang memenuhi MOQ diteruskan.
5. Distributor menyiapkan barang lalu mengirimnya ke depo TTK.
6. Kurir ekspedisi (akun 3PL) mengambil semua barang di depo dan mengantar multidrop sampai Tiba. Anggota menerima dan bisa melapor.
7. Distributor menangani laporan, Admin melihat rekap.
