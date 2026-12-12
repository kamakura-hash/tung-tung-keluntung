<?php
session_start();

// 1. Harus login dulu
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?redirect=katalog.php");
    exit;
}

// 2. Harus anggota (bukan admin/distributor/3pl)
if ($_SESSION['role'] !== 'anggota') {
    header("Location: ../login.php?error=Hanya anggota yang bisa membeli");
    exit;
}

// 3. Harus punya membership yang masih aktif
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM membership
          WHERE user_id = $user_id AND status = 'aktif' AND tgl_berakhir >= CURDATE()
          ORDER BY tgl_berakhir DESC LIMIT 1";
$hasil = mysqli_query($koneksi, $query);

if (mysqli_num_rows($hasil) === 0) {
    header("Location: ../membership.php?pesan=Aktifkan membership dulu untuk mulai belanja");
    exit;
}
?>