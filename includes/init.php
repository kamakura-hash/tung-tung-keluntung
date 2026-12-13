<?php
//File pembuka yang dipanggil di awal setiap page. Session dimulai paling pertama. Masih ingat session di PPT sesi 7? Nah, itu dipakai di sini
session_start();
//Zona waktu disamakan ke Jakarta supaya hari jual dan jam tutup tidak meleset
date_default_timezone_set("Asia/Jakarta");
//Panggil koneksi database dan kumpulan fungsi. Cara ini diajarkan di PPT sesi 11 tentang menghubungkan PHP ke database
require_once __DIR__ . "/../config/connection.php";
require_once __DIR__ . "/functions.php";
?>
