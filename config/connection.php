<?php
//Data untuk masuk ke MySQL di XAMPP: server lokal, user root, tanpa password
$host = "localhost";
$user = "root";
$password = "";
$database = "ttk_db";
//Sambungkan PHP ke database ttk_db. Referensinya PPT sesi 10 bagian koneksi database pakai MySQLi
$conn = mysqli_connect($host, $user, $password, $database);
//Kalau gagal tersambung, program dihentikan dan penyebabnya ditampilkan
if(mysqli_connect_errno()){
    //die menghentikan script dan menampilkan pesan errornya
    die("Database connection failed: " . mysqli_connect_error());
}
?>
