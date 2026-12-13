<?php
require_once "includes/init.php";
$title = "Katalog Produk";
$keyword = "";
$categoryId = "";
//$_REQUEST bisa membaca kiriman dari GET maupun POST. Masih ingat kirim data form pakai GET dan POST di PPT sesi 8? Nah, itu dipakai di sini
if(isset($_REQUEST['keyword'])){
    //Ambil keyword yang diketik
    $keyword = $_REQUEST['keyword'];
}
if(isset($_REQUEST['category_id'])){
    //Ambil kategori yang dipilih
    $categoryId = $_REQUEST['category_id'];
}
//Tanda % di depan dan belakang artinya keyword boleh ada di bagian mana saja
$keywordLike = "%" . $keyword . "%";
$categoryNumber = (int) $categoryId;
//Cari di nama produk atau merek. Kalau kategori 0, semua kategori ikut tampil. Cara ini diajarkan di PPT sesi 9 tentang mengambil data pakai SELECT
$stmt = mysqli_prepare($conn, "SELECT products.*, categories.category_name FROM products JOIN categories ON products.category_id = categories.category_id WHERE (products.product_name LIKE ? OR products.brand LIKE ?) AND (products.category_id = ? OR ? = 0) ORDER BY categories.category_name ASC, products.brand ASC");
//"ssii": dua teks keyword, dua angka kategori
mysqli_stmt_bind_param($stmt, "ssii", $keywordLike, $keywordLike, $categoryNumber, $categoryNumber);
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);
include "includes/header.php";
?>
        <!--Tidak ada hasil, kasih tahu user-->
        <?php if(mysqli_num_rows($products) == 0){ ?>
            <div class="card"><p>Produk tidak ditemukan</p></div>
        <?php } ?>
        <div class="product-grid">
            <!--Tiap produk ditampilkan pakai card yang sama dengan home-->
            <?php while($product = mysqli_fetch_assoc($products)){ ?>
                <?php include "includes/product_card.php"; ?>
            <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
