<?php
include "includes/koneksi.php";
session_start(); // tetap mulai session untuk tahu status login, tapi tidak memaksa redirect

$keyword = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$keyword_esc = mysqli_real_escape_string($koneksi, $keyword);

$query = "SELECT produk.*, kategori.nama AS nama_kategori, distributor.nama_perusahaan
          FROM produk
          JOIN kategori ON produk.kategori_id = kategori.id
          JOIN distributor ON produk.distributor_id = distributor.id
          WHERE produk.nama LIKE '%$keyword_esc%'
          ORDER BY produk.nama ASC";
$hasil = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Katalog Produk - TTK</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <h1>Katalog Produk</h1>

    <?php if (isset($_SESSION['user_id'])): ?>
        <p>Halo, <?= htmlspecialchars($_SESSION['nama']) ?> | <a href="logout.php">Keluar</a></p>
    <?php else: ?>
        <p><a href="login.php">Masuk</a> atau <a href="register.php">Daftar</a> untuk mulai belanja</p>
    <?php endif; ?>

    <form action="katalog.php" method="get">
        <input type="text" name="cari" placeholder="Cari produk..." value="<?= htmlspecialchars($keyword) ?>">
        <button type="submit">Cari</button>
    </form>

    <div class="grid-produk">
        <?php while ($produk = mysqli_fetch_assoc($hasil)): ?>
            <div class="kartu-produk">
                <h3><?= htmlspecialchars($produk['nama']) ?></h3>
                <p><?= htmlspecialchars($produk['nama_kategori']) ?> · <?= htmlspecialchars($produk['nama_perusahaan']) ?></p>
                <p>Rp <?= number_format($produk['harga'], 0, ',', '.') ?> / <?= htmlspecialchars($produk['satuan']) ?></p>

                <?php if ($produk['stok'] <= 0): ?>
                    <p style="color:red;">Stok habis</p>
                <?php else: ?>
                    <form action="anggota/tambah_keranjang.php" method="post">
                        <input type="hidden" name="produk_id" value="<?= $produk['id'] ?>">
                        <button type="submit">Tambah ke Keranjang</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>