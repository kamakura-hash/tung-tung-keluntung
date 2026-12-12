<?php
session_start();
// tanpa ini XAMPP memakai jam Eropa, sehingga "hari ini" bisa salah
date_default_timezone_set("Asia/Jakarta");
require_once __DIR__ . "/../config/connection.php";
require_once __DIR__ . "/functions.php";
?>
