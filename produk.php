<?php
require_once "includes/init.php";
$productId = 0;
if(isset($_GET['product_id'])){
    $productId = (int) $_GET['product_id'];
}
$stmt = mysqli_prepare($conn, "SELECT products.*, categories.category_name, categories.requires_prepay FROM products
    JOIN categories ON products.category_id = categories.category_id WHERE products.product_id = ?");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if(mysqli_num_rows($result) == 0){
    header("Location: katalog.php");
    exit();
}
$product = mysqli_fetch_assoc($result);
$title = $product['brand'] . " - " . $product['product_name'];
include "includes/header.php";
?>
        <div class="card doctor-card">
            <p><b>Kategori:</b> <?= e($product['category_name']) ?></p>
            <p><b>Harga:</b> <?= rupiah($product['price']) ?> / <?= e($product['unit']) ?></p>
            <p><b>Stok:</b> <?= $product['stock'] ?></p>
            <p><b>Minimum order gabungan (MOQ):</b> <?= $product['moq'] ?> <?= e($product['unit']) ?></p>
            <p><b>Dijual hari:</b> <?= categoryDays($conn, $product['category_id']) ?></p>
            <p><b>Pembayaran:</b> <?= $product['requires_prepay'] == 1 ? "wajib Transfer atau DP" : "COD atau Transfer" ?></p>
        </div>
        <?php if(!isOpenToday($conn, $product['category_id'])){ ?>
            <p class="form-note">Kategori ini tidak dibuka untuk dipesan sekarang.</p>
        <?php } else if(userRole() == "member"){ ?>
            <a class="btn btn-primary" href="order.php">Pesan</a>
        <?php } else if(userRole() == "guest"){ ?>
            <a class="btn btn-primary" href="register.php">Daftar untuk Memesan</a>
        <?php } ?>
<?php include "includes/footer.php"; ?>
