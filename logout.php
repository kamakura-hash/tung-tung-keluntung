<?php
require_once "includes/init.php";
//Kosongkan data session
$_SESSION = array();
//Hancurkan session, lalu kembali ke landing page (index.php) sebagai tamu. Dasarnya dari PPT sesi 7: session
session_destroy();
header("Location: index.php");
exit();
?>
