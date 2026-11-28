<?php
$koneksi = mysqli_connect("localhost", "root", "", "ttk_db");
if (mysqli_connect_errno()) {
    echo "Koneksi database gagal : " . mysqli_connect_error();
}
?>