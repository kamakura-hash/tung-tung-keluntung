<?php
require_once "includes/init.php";
// beranda belanja hanya untuk tamu dan anggota; pengelola langsung ke halaman kerjanya
if(userRole() == "admin"){
    header("Location: admin_members.php");
    exit();
} else if(userRole() == "distributor"){
    header("Location: distributor_orders.php");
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
$todayCategory = null;
for($i = 0; $i < 7; $i++){
    $day = date("l", time() + $i * 24 * 60 * 60);
    $category = mysqli_fetch_assoc(mysqli_query($conn, "SELECT categories.* FROM categories
        JOIN schedules ON categories.category_id = schedules.category_id WHERE schedules.day_name = '$day'"));
    if($category && $i == 0){
        $todayCategory = $category;
    }
    if($category){
        $category['day'] = $i == 0 ? "Hari ini, " . dayName($day) : dayName($day);
        $week[] = $category;
    }
}

// isi 3 slide: ajakan membership, promo weekend, dan promo tepung
$slides = array();
$packages = membershipPackages();
$slides[] = array("title" => "Gabung Membership Dulu",
    "text" => "Checkout hanya untuk anggota. Mulai " . rupiah($packages[0]['price']) . " untuk " . $packages[0]['months'] . " bulan.",
    "button" => "Lihat Paket", "link" => "paket.php", "image" => "");
$slides[] = array("link" => "promo", "url" => "katalog.php", "image" => "banner-weekend.jpg", "label" => "Promo Weekend TTK",
    "discount" => "32%", "date" => "Jumat - Minggu, 18 - 20 Desember 2026", "note" => "Berlaku untuk semua member TTK");
$slides[] = array("link" => "promo", "url" => "katalog.php?category_id=4", "image" => "banner-segitiga.jpg", "label" => "Promo Spesial Grosir",
    "discount" => "15%", "date" => "18 - 20 Desember 2026", "note" => "Tepung Segitiga Biru Bogasari 1 kg, khusus member TTK");
// pop up sambutan untuk tamu, sekali tiap kunjungan (index.php?intro=1 untuk melihat lagi)
$showIntro = !isLoggedIn() && (!isset($_SESSION['intro_seen']) || isset($_GET['intro']));
$_SESSION['intro_seen'] = true;
// keterangan untuk kartu informasi di bawah slideshow
$packages = membershipPackages();
$isOpen = date("H") < $deadlineHour;
$isActiveMember = isLoggedIn() && hasActiveMembership($conn, $_SESSION['user_id']);
// beranda tidak memakai judul halaman, langsung slideshow selebar halaman
$hideTitle = true;
$heroFile = "includes/slideshow.php";
include "includes/header.php";
?>
        <div class="hero-card">
            <p class="hero-status<?php if(!$isOpen){ echo " hero-status-closed"; } ?>">
                <?= $isOpen ? "Pemesanan hari ini dibuka sampai jam " . $deadlineHour . ".00" : "Pemesanan hari ini sudah ditutup, buka lagi jam 00.00" ?>
            </p>
            <div class="hero-grid">
                <div class="hero-item">
                    <span>Dijual hari ini</span>
                    <b><?= $todayCategory ? e($todayCategory['category_name']) : "Tidak ada jadwal" ?></b>
                </div>
                <div class="hero-item">
                    <span>Jam pesan</span>
                    <b>00.00 - <?= $deadlineHour ?>.00 WIB</b>
                </div>
                <div class="hero-item">
                    <span>Membership</span>
                    <?php if($isActiveMember){ ?>
                        <b>Sudah aktif</b>
                    <?php } else{ ?>
                        <b><a href="paket.php">Mulai <?= rupiah($packages[0]['price']) ?></a></b>
                    <?php } ?>
                </div>
                <div class="hero-item">
                    <span>Pembayaran</span>
                    <b>COD, Transfer, DP 30%</b>
                </div>
                <a class="btn btn-primary hero-button" href="#produk-hari-ini">Lihat Produk Hari Ini</a>
            </div>
            <div class="hero-steps">
                <p><b>1</b> Daftar, lalu tunggu verifikasi Admin</p>
                <p><b>2</b> Aktifkan membership</p>
                <p><b>3</b> Pesan mulai 1 dus, kami gabungkan</p>
            </div>
        </div>

        <div class="week-box" id="jadwal">
            <div class="week-head">
                <h2>Jadwal Belanja Minggu Ini</h2>
                <p class="today-info">
                    <?= dayName($today) ?>, <?= date("j") ?> <?= monthName(date("F")) ?> <?= date("Y") ?> &middot; Jam <?= date("H.i") ?> WIB
                </p>
            </div>
            <div class="day-grid">
                <?php foreach($week as $number => $category){ ?>
                    <a class="day-card<?php if($number == 0){ echo " day-card-today"; } ?>" href="katalog.php?category_id=<?= $category['category_id'] ?>">
                        <span class="day-name"><?= $category['day'] ?></span>
                        <span class="day-category"><?= e($category['category_name']) ?></span>
                        <img src="assets/img/kategori/<?= e($category['image']) ?>" alt="<?= e($category['category_name']) ?>">
                        <span class="day-arrow">&rarr;</span>
                    </a>
                <?php } ?>
                <a class="day-card day-card-all" href="katalog.php">
                    <span class="day-name">Semua kategori</span>
                    <span class="day-category">Lihat Katalog</span>
                    <span class="day-arrow">&rarr;</span>
                </a>
            </div>
        </div>
        <div class="section-head" id="produk-hari-ini">
            <h2>Produk Hari Ini</h2>
            <a class="link-detail" href="katalog.php">Lihat semua produk</a>
        </div>
        <div class="product-grid">
            <?php while($product = mysqli_fetch_assoc($products)){ ?>
                <?php include "includes/product_card.php"; ?>
            <?php } ?>
        </div>
<?php if($showIntro){ include "includes/intro.php"; } ?>
<?php include "includes/footer.php"; ?>
