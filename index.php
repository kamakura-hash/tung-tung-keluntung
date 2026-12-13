<?php
require_once "includes/init.php";
// beranda belanja hanya untuk tamu dan anggota; pengelola langsung ke halaman kerjanya
if(userRole() == "admin"){
    header("Location: admin_members.php");
    exit();
} else if(userRole() == "distributor"){
    header("Location: distributor_orders.php");
    exit();
} else if(userRole() == "3pl"){
    header("Location: delivery.php");
    exit();
}
$title = "Tung Tung Keluntung";
$today = date("l");
$products = mysqli_query($conn, "SELECT products.*, categories.category_name FROM products
    JOIN categories ON products.category_id = categories.category_id
    JOIN schedules ON categories.category_id = schedules.category_id
    WHERE schedules.day_name = '$today' ORDER BY products.product_name ASC");

// 7 kartu jadwal, dimulai dari hari ini
$week = array();
for($i = 0; $i < 7; $i++){
    $day = date("l", time() + $i * 24 * 60 * 60);
    $category = mysqli_fetch_assoc(mysqli_query($conn, "SELECT categories.* FROM categories
        JOIN schedules ON categories.category_id = schedules.category_id WHERE schedules.day_name = '$day'"));
    if($category){
        $category['day'] = $i == 0 ? "Hari ini, " . dayName($day) : dayName($day);
        $week[] = $category;
    }
}

// isi 3 slide: kategori hari ini, kategori besok, dan ajakan bergabung
$slides = array();
$todayText = "Pesan sebelum jam " . $deadlineHour . ".00 supaya ikut digabung.";
if(date("H") >= $deadlineHour){
    $todayText = "Pemesanan hari ini sudah ditutup jam " . $deadlineHour . ".00.";
}
foreach($week as $number => $category){
    if($number < 2){
        $slides[] = array(
            "title" => ($number == 0 ? "Hari Ini: " : "Besok: ") . $category['category_name'],
            "text" => $number == 0 ? $todayText : "Siapkan daftar belanja tokomu.",
            "button" => "Lihat Produk",
            "link" => "katalog.php?category_id=" . $category['category_id'],
            "image" => "assets/img/kategori/" . $category['image']);
    }
}
$join = array("title" => "Grosir Bareng, Lebih Ringan", "text" => "Pesanan anggota digabung untuk memenuhi minimum order distributor.",
    "button" => "Daftar Sekarang", "link" => "register.php", "image" => "assets/img/kategori/bumbu-dapur.png");
if(userRole() == "member"){
    $join['button'] = "Lihat Membership";
    $join['link'] = "membership.php";
} else if(userRole() == "admin"){
    $join['button'] = "Lihat Katalog";
    $join['link'] = "katalog.php";
}
// tamu dan anggota tanpa membership aktif: banner membership jadi slide pertama
if(!isLoggedIn() || !hasActiveMembership($conn, $_SESSION['user_id'])){
    $packages = membershipPackages();
    $banner = array("title" => "Gabung Membership Dulu",
        "text" => "Checkout hanya untuk anggota. Mulai " . rupiah($packages[0]['price']) . " untuk " . $packages[0]['months'] . " bulan.",
        "button" => "Lihat Paket", "link" => "paket.php", "image" => "");
    array_unshift($slides, $banner);
} else{
    $slides[] = $join;
}
include "includes/header.php";
?>
        <p class="subtitle">Belanja grosir bersama. Pemesanan dibuka setiap hari jam 00.00 - <?= $deadlineHour ?>.00.</p>
        <div class="slideshow">
            <?php foreach($slides as $number => $slide){ ?>
                <?php if($slide['link'] == "paket.php"){ ?>
                    <a class="slide slide-member<?php if($number == 0){ echo " slide-first"; } ?>" id="slide<?= $number ?>" href="paket.php">
                        <div>
                            <p class="slide-title"><?= e($slide['title']) ?></p>
                            <p class="slide-text"><?= e($slide['text']) ?></p>
                            <span class="btn slide-button"><?= $slide['button'] ?></span>
                        </div>
                    </a>
                <?php } else{ ?>
                    <div class="slide<?php if($number == 0){ echo " slide-first"; } ?>" id="slide<?= $number ?>">
                        <div>
                            <p class="slide-title"><?= e($slide['title']) ?></p>
                            <p class="slide-text"><?= e($slide['text']) ?></p>
                            <a class="btn slide-button" href="<?= $slide['link'] ?>"><?= $slide['button'] ?></a>
                        </div>
                        <img src="<?= e($slide['image']) ?>" alt="">
                    </div>
                <?php } ?>
            <?php } ?>
            <div class="slide-control">
                <button type="button" class="btn btn-outline btn-sm" onclick="previousSlide()">&#10094; Sebelumnya</button>
                <span id="slideCount">1 / <?= count($slides) ?></span>
                <button type="button" class="btn btn-outline btn-sm" onclick="nextSlide()">Berikutnya &#10095;</button>
            </div>
        </div>
        <script src="assets/js/slideshow.js"></script>
        <p class="today-info">
            <?= dayName($today) ?>, <?= date("j") ?> <?= monthName(date("F")) ?> <?= date("Y") ?> &middot; Jam <?= date("H.i") ?> WIB
        </p>
        <div class="day-grid">
            <?php foreach($week as $number => $category){ ?>
                <a class="day-card<?php if($number == 0){ echo " day-card-today"; } ?>" href="katalog.php?category_id=<?= $category['category_id'] ?>">
                    <span class="day-name"><?= $category['day'] ?></span>
                    <span class="day-category"><?= e($category['category_name']) ?></span>
                    <img src="assets/img/kategori/<?= e($category['image']) ?>" alt="<?= e($category['category_name']) ?>">
                </a>
            <?php } ?>
        </div>
        <h2>Produk Hari Ini</h2>
        <div class="doctor-grid">
            <?php while($product = mysqli_fetch_assoc($products)){ ?>
                <div class="card doctor-card">
                    <h3><?= e($product['brand']) ?></h3>
                    <p><?= e($product['product_name']) ?></p>
                    <p><b>Kategori:</b> <?= e($product['category_name']) ?></p>
                    <p class="price"><?= rupiah($product['price']) ?> / <?= e($product['unit']) ?></p>
                    <br>
                    <a class="btn btn-primary btn-sm" href="produk.php?product_id=<?= $product['product_id'] ?>">Lihat Produk</a>
                </div>
            <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
