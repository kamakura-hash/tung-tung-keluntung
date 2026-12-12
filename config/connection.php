<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "ttk_db";
$conn = mysqli_connect($host, $user, $password, $database);
if(mysqli_connect_errno()){
    die("Database connection failed: " . mysqli_connect_error());
}
?>
