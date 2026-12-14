<?php
//Data untuk masuk ke MySQL: pakai environment variable jika di-hosting (Docker/Altare), atau default XAMPP lokal
$host = getenv("DB_HOST") ?: "localhost";
$user = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASS") !== false ? getenv("DB_PASS") : "";
$database = getenv("DB_NAME") ?: "ttk_db";
$port = (int)(getenv("DB_PORT") ?: 3306);
//Sambungkan PHP ke database ttk_db. Referensinya PPT sesi 10 bagian koneksi database pakai MySQLi
$conn = mysqli_connect($host, $user, $password, $database, $port);
//Kalau gagal tersambung, program dihentikan dan penyebabnya ditampilkan
if(mysqli_connect_errno()){
    //die menghentikan script dan menampilkan pesan errornya
    die("Database connection failed: " . mysqli_connect_error());
}
?>
