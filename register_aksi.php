<?php
include "includes/koneksi.php";

// Ambil data dari form
$nama       = trim($_POST['nama']);
$email      = trim($_POST['email']);
$password   = $_POST['password'];
$tipe       = $_POST['tipe'];
$nama_usaha = trim($_POST['nama_usaha']);
$alamat     = trim($_POST['alamat']);
$kota       = $_POST['kota'];
$kecamatan  = trim($_POST['kecamatan']);

// 1. Validasi field kosong
if (empty($nama) || empty($email) || empty($password) || empty($nama_usaha) || empty($alamat) || empty($kecamatan)) {
    header("Location: register.php?error=Semua field wajib diisi");
    exit;
}

// 2. Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: register.php?error=Format email tidak valid");
    exit;
}

// 3. Cek email sudah terdaftar atau belum
$cek = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '" . mysqli_real_escape_string($koneksi, $email) . "'");
if (mysqli_num_rows($cek) > 0) {
    header("Location: register.php?error=Email sudah terdaftar");
    exit;
}

// 4. Validasi panjang password
if (strlen($password) < 6) {
    header("Location: register.php?error=Password minimal 6 karakter");
    exit;
}

// 5. Validasi upload file
if ($_FILES['dokumen']['error'] !== 0) {
    header("Location: register.php?error=Upload dokumen gagal");
    exit;
}

$ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'pdf'];
$nama_asli = $_FILES['dokumen']['name'];
$ekstensi  = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
$ukuran    = $_FILES['dokumen']['size'];

if (!in_array($ekstensi, $ekstensi_diizinkan)) {
    header("Location: register.php?error=Format dokumen harus JPG, PNG, atau PDF");
    exit;
}

if ($ukuran > 2 * 1024 * 1024) {
    header("Location: register.php?error=Ukuran dokumen maksimal 2MB");
    exit;
}

// 6. Ganti nama file jadi acak (keamanan, sesuai PRD)
$nama_file_baru = uniqid("dok_") . "." . $ekstensi;
$tujuan = "uploads/" . $nama_file_baru;
move_uploaded_file($_FILES['dokumen']['tmp_name'], $tujuan);

// 7. Hash password sebelum disimpan
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// 8. Simpan ke tabel users
$nama_esc = mysqli_real_escape_string($koneksi, $nama);
$email_esc = mysqli_real_escape_string($koneksi, $email);

$query_user = "INSERT INTO users (nama, email, password, role, status_verifikasi)
               VALUES ('$nama_esc', '$email_esc', '$password_hash', 'anggota', 'menunggu')";
mysqli_query($koneksi, $query_user);
$user_id = mysqli_insert_id($koneksi);

// 9. Simpan ke tabel anggota_profil
$tipe_esc       = mysqli_real_escape_string($koneksi, $tipe);
$nama_usaha_esc = mysqli_real_escape_string($koneksi, $nama_usaha);
$alamat_esc     = mysqli_real_escape_string($koneksi, $alamat);
$kota_esc       = mysqli_real_escape_string($koneksi, $kota);
$kecamatan_esc  = mysqli_real_escape_string($koneksi, $kecamatan);

$query_profil = "INSERT INTO anggota_profil (user_id, tipe, nama_usaha, alamat, kota, kecamatan, file_dokumen)
                  VALUES ($user_id, '$tipe_esc', '$nama_usaha_esc', '$alamat_esc', '$kota_esc', '$kecamatan_esc', '$nama_file_baru')";
mysqli_query($koneksi, $query_profil);

header("Location: login.php?pesan=Registrasi berhasil, tunggu verifikasi Admin");
exit;
?>