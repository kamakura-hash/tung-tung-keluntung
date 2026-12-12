<?php
require_once "includes/init.php";
$title = "Tung Tung Keluntung";
$today = date("l");
$products = mysqli_query($conn, "SELECT products.*, categories.category_name FROM products
    JOIN categories ON products.category_id = categories.category_id
    JOIN schedules ON categories.category_id = schedules.category_id
    WHERE schedules.day_name = '$today' ORDER BY products.product_name ASC");
include "includes/header.php";
?>
        <p class="subtitle">Belanja grosir bersama. Hari ini <?= dayName($today) ?>, pemesanan dibuka sampai jam <?= $deadlineHour ?>.00 untuk:</p>
        <div class="doctor-grid">
            <?php while($product = mysqli_fetch_assoc($products)){ ?>
                <div class="card doctor-card">
                    <h3><?= e($product['brand']) ?></h3>
                    <p><?= e($product['product_name']) ?></p>
                    <p><b>Kategori:</b> <?= e($product['category_name']) ?></p>
                    <p><b>Harga:</b> <?= rupiah($product['price']) ?> / <?= e($product['unit']) ?></p>
                    <br>
                    <a class="btn btn-primary btn-sm" href="produk.php?product_id=<?= $product['product_id'] ?>">Lihat Produk</a>
                </div>
            <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
