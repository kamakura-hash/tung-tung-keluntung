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
// nama produk ditulis di dalam kartu, bukan di atasnya
$hideTitle = true;
include "includes/header.php";
?>
        <div class="card detail-card">
            <div class="detail-photo">
                <?php if($product['image'] != ""){ ?>
                    <img src="assets/img/produk/<?= e($product['image']) ?>" alt="<?= e($title) ?>">
                <?php } else{ ?>
                    <span>Belum ada foto</span>
                <?php } ?>
            </div>
            <div>
                <h1 class="detail-name"><?= e($title) ?></h1>
                <p class="detail-price"><?= rupiah($product['price']) ?> <span>/ <?= e($product['unit']) ?></span></p>
                <div class="detail-row"><span>Kategori</span><b><?= e($product['category_name']) ?></b></div>
                <div class="detail-row"><span>Minimal beli</span><b>1 <?= e($product['unit']) ?></b></div>
                <div class="detail-row"><span>Stok</span><b><?= $product['stock'] ?> <?= e($product['unit']) ?></b></div>
                <div class="detail-row"><span>Minimum order gabungan (MOQ)</span><b><?= $product['moq'] ?> <?= e($product['unit']) ?></b></div>
                <div class="detail-row"><span>Dijual hari</span><b><?= categoryDays($conn, $product['category_id']) ?></b></div>
                <div class="detail-row"><span>Pembayaran</span><b><?= $product['requires_prepay'] == 1 ? "Wajib Transfer atau DP" : "COD atau Transfer" ?></b></div>
                <?php if(!isOpenToday($conn, $product['category_id'])){ ?>
                    <p class="detail-closed">Kategori ini tidak dibuka untuk dipesan sekarang</p>
                <?php } else if(userRole() == "member"){ ?>
                    <form method="post" action="cart.php">
                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                        <input type="hidden" name="category_id" value="<?= $product['category_id'] ?>">
                        <input type="hidden" name="from" value="order.php">
                        <button type="submit" class="btn btn-primary detail-button">Pesan</button>
                    </form>
                <?php } else if(userRole() == "guest"){ ?>
                    <a class="btn btn-primary detail-button" href="register.php">Daftar untuk Memesan</a>
                <?php } ?>
            </div>
        </div>
<?php include "includes/progress_card.php"; ?>
<?php include "includes/footer.php"; ?>
