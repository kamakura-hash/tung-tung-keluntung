<?php
require_once "includes/init.php";
// tombol "+ Keranjang": simpan pilihan di session, ditampilkan di halaman Keranjang
requireRole("member");
if(!hasActiveMembership($conn, $_SESSION['user_id'])){
    header("Location: paket.php");
    exit();
}
// tombol di tabel keranjang: ubah jumlah, hapus, atau kosongkan
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['qty'])){
    foreach($_POST['qty'] as $id => $value){
        $id = (int) $id;
        $value = trim($value);
        if(isset($_SESSION['cart'][$id]) && isOnlyNumbers($value) && $value > 0){
            $_SESSION['cart'][$id] = (int) $value;
        }
    }
    if(isset($_POST['plus']) && isset($_SESSION['cart'][(int) $_POST['plus']])){
        $id = (int) $_POST['plus'];
        $_SESSION['cart'][$id] = $_SESSION['cart'][$id] + 1;
    }
    if(isset($_POST['minus']) && isset($_SESSION['cart'][(int) $_POST['minus']])){
        $id = (int) $_POST['minus'];
        if($_SESSION['cart'][$id] > 1){
            $_SESSION['cart'][$id] = $_SESSION['cart'][$id] - 1;
        }
    }
    // jumlah tidak boleh melebihi stok
    foreach($_SESSION['cart'] as $id => $qty){
        $id = (int) $id;
        $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $id"));
        if($product && $qty > $product['stock']){
            $_SESSION['cart'][$id] = (int) $product['stock'];
            $_SESSION['cart_error'] = "Stok " . $product['brand'] . " tinggal " . $product['stock'] . " " . $product['unit'];
        }
    }
    if(isset($_POST['remove'])){
        unset($_SESSION['cart'][(int) $_POST['remove']]);
    }
    if(isset($_POST['clear']) || count($_SESSION['cart']) == 0){
        unset($_SESSION['cart']);
    }
    header("Location: order.php");
    exit();
}
$back = "index.php";
if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['from'] == "katalog.php"){
        $back = "katalog.php?category_id=" . (int) $_POST['category_id'];
    } else if($_POST['from'] == "order.php"){
        $back = "order.php";
    } else if($_POST['from'] == "beranda.php"){
        $back = "beranda.php";
    }
    $productId = (int) $_POST['product_id'];
    $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $productId"));
    if($product && isOpenToday($conn, $product['category_id']) && date("H") < $deadlineHour){
        // jumlah dari halaman produk (minimal 1), tombol lain menambah 1
        $add = 1;
        if(isset($_POST['amount']) && isOnlyNumbers($_POST['amount']) && $_POST['amount'] > 0){
            $add = (int) $_POST['amount'];
        }
        $qty = $add;
        if(isset($_SESSION['cart'][$productId])){
            $qty = $_SESSION['cart'][$productId] + $add;
        }
        if($qty <= $product['stock']){
            $_SESSION['cart'][$productId] = $qty;
            $_SESSION['flash'] = $product['brand'] . " " . $product['product_name'] . " masuk keranjang (" . $qty . " " . $product['unit'] . ")";
        } else{
            $_SESSION['cart_error'] = "Stok " . $product['brand'] . " tinggal " . $product['stock'] . " " . $product['unit'];
        }
    }
}
header("Location: " . $back);
exit();
?>
