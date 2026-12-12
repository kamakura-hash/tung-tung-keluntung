<?php include "../includes/cek_login.php"; ?>
<!DOCTYPE html>
<html>
<head><title>Dashboard Anggota</title></head>
<body>
    <h1>Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?></h1>
    <a href="../logout.php">Keluar</a>
</body>
</html>