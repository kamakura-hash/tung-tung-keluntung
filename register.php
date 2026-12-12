<?php include "includes/koneksi.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Registrasi - TTK</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <h1>Registrasi Anggota TTK</h1>

    <?php if (isset($_GET['error'])): ?>
        <p style="color:red;"><?= htmlspecialchars($_GET['error']) ?></p>
    <?php endif; ?>

    <form action="register_aksi.php" method="post" enctype="multipart/form-data">
        <label>Nama Penanggung Jawab</label><br>
        <input type="text" name="nama" required><br><br>

        <label>Email</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password</label><br>
        <input type="password" name="password" required><br><br>

        <label>Tipe</label><br>
        <select name="tipe" required>
            <option value="toko">Toko Kelontong</option>
            <option value="korporasi">Korporasi</option>
            <option value="institusi">Institusi</option>
        </select><br><br>

        <label>Nama Usaha/Organisasi</label><br>
        <input type="text" name="nama_usaha" required><br><br>

        <label>Alamat</label><br>
        <textarea name="alamat" rows="3" cols="40" required></textarea><br><br>

        <label>Kota</label><br>
        <select name="kota" required>
            <option value="Jakarta">Jakarta</option>
            <option value="Bogor">Bogor</option>
            <option value="Depok">Depok</option>
            <option value="Tangerang">Tangerang</option>
            <option value="Bekasi">Bekasi</option>
        </select><br><br>

        <label>Kecamatan</label><br>
        <input type="text" name="kecamatan" required><br><br>

        <label>Dokumen Verifikasi (KTP/NIB, format JPG/PNG/PDF, maks 2MB)</label><br>
        <input type="file" name="dokumen" accept=".jpg,.jpeg,.png,.pdf" required><br><br>

        <button type="submit">Daftar</button>
    </form>

    <p>Sudah punya akun? <a href="login.php">Masuk</a></p>
</body>
</html>