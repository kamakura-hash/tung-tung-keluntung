<?php
session_start();
include "includes/koneksi.php";

$email    = trim($_POST['email']);
$password = $_POST['password'];

if (empty($email) || empty($password)) {
    header("Location: login.php?error=Email dan password wajib diisi");
    exit;
}

$email_esc = mysqli_real_escape_string($koneksi, $email);
$query = "SELECT * FROM users WHERE email = '$email_esc'";
$hasil = mysqli_query($koneksi, $query);

if (mysqli_num_rows($hasil) === 0) {
    header("Location: login.php?error=Email atau password salah");
    exit;
}

$user = mysqli_fetch_assoc($hasil);

// Cocokkan password yang diketik dengan hash di database
if (!password_verify($password, $user['password'])) {
    header("Location: login.php?error=Email atau password salah");
    exit;
}

// Cek status verifikasi khusus untuk anggota, distributor, 3pl
if ($user['role'] !== 'admin' && $user['status_verifikasi'] !== 'Terverifikasi') {
    header("Location: login.php?error=Akun Anda belum diverifikasi Admin");
    exit;
}

// Simpan data user ke session
$_SESSION['user_id'] = $user['id'];
$_SESSION['nama']    = $user['nama'];
$_SESSION['role']    = $user['role'];

// Fitur "ingat saya": simpan email di cookie selama 30 hari
if (isset($_POST['ingat_saya'])) {
    setcookie("email_diingat", $email, time() + 30 * 24 * 60 * 60);
}

// Redirect sesuai role
switch ($user['role']) {
    case 'admin':
        header("Location: admin/dashboard.php");
        break;
    case 'distributor':
        header("Location: distributor/dashboard.php");
        break;
    case '3pl':
        header("Location: tpl/dashboard.php");
        break;
    default:
        header("Location: anggota/dashboard.php");
}
exit;
?>