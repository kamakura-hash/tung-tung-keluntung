<?php
require_once "includes/init.php";
$title = "Katalog Produk";
$keyword = "";
$categoryId = "";
if(isset($_GET['keyword'])){
    $keyword = $_GET['keyword'];
}
if(isset($_GET['category_id'])){
    $categoryId = $_GET['category_id'];
}
$keywordLike = "%" . $keyword . "%";
$categoryNumber = (int) $categoryId;
$stmt = mysqli_prepare($conn, "SELECT products.*, categories.category_name FROM products
    JOIN categories ON products.category_id = categories.category_id
    WHERE (products.product_name LIKE ? OR products.brand LIKE ?) AND (products.category_id = ? OR ? = 0)
    ORDER BY categories.category_name ASC, products.brand ASC");
mysqli_stmt_bind_param($stmt, "ssii", $keywordLike, $keywordLike, $categoryNumber, $categoryNumber);
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);
include "includes/header.php";
?>
        <?php if(mysqli_num_rows($products) == 0){ ?>
            <div class="card"><p>Produk tidak ditemukan.</p></div>
        <?php } ?>
        <div class="doctor-grid">
            <?php while($product = mysqli_fetch_assoc($products)){ ?>
                <div class="card doctor-card">
                    <h3><?= e($product['brand']) ?></h3>
                    <p><?= e($product['product_name']) ?></p>
                    <p><b>Kategori:</b> <?= e($product['category_name']) ?></p>
                    <p class="price"><?= rupiah($product['price']) ?> / <?= e($product['unit']) ?></p>
                    <p><b>Stok:</b> <?= $product['stock'] > 0 ? "Tersedia" : "Habis" ?></p>
                    <p><b>Dijual hari:</b> <?= categoryDays($conn, $product['category_id']) ?></p>
                    <br>
                    <a class="btn btn-outline btn-sm" href="produk.php?product_id=<?= $product['product_id'] ?>">Lihat Produk</a>
                </div>
            <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
