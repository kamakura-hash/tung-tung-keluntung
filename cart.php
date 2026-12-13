<?php
require_once "includes/init.php";
// tombol "+ Keranjang": simpan pilihan di session, jumlahnya diisikan di halaman Pesan
requireRole("member");
if(!hasActiveMembership($conn, $_SESSION['user_id'])){
    header("Location: paket.php");
    exit();
}
$back = "index.php";
if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['from'] == "katalog.php"){
        $back = "katalog.php?category_id=" . (int) $_POST['category_id'];
    }
    $productId = (int) $_POST['product_id'];
    $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $productId"));
    if($product && isOpenToday($conn, $product['category_id']) && date("H") < $deadlineHour){
        $qty = 1;
        if(isset($_SESSION['cart'][$productId])){
            $qty = $_SESSION['cart'][$productId] + 1;
        }
        if($qty <= $product['stock']){
            $_SESSION['cart'][$productId] = $qty;
            $_SESSION['flash'] = $product['brand'] . " " . $product['product_name'] . " masuk keranjang (" . $qty . " " . $product['unit'] . ")";
        }
    }
}
header("Location: " . $back);
exit();
?>
