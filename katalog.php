<?php
require_once "includes/init.php";
$title = "Katalog Produk";
$keyword = "";
$categoryId = "";
// $_REQUEST menerima pencarian baik dikirim lewat GET maupun POST
if(isset($_REQUEST['keyword'])){
    $keyword = $_REQUEST['keyword'];
}
if(isset($_REQUEST['category_id'])){
    $categoryId = $_REQUEST['category_id'];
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
        <div class="product-grid">
            <?php while($product = mysqli_fetch_assoc($products)){ ?>
                <?php include "includes/product_card.php"; ?>
            <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
