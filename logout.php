<?php
require_once "includes/init.php";
//Kosongkan data session
$_SESSION = array();
//Hancurkan session, lalu kembali ke beranda sebagai tamu. Dasarnya dari PPT sesi 7: session
session_destroy();
header("Location: beranda.php");
exit();
?>
