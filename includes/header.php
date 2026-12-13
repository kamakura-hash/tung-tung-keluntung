<?php
// pesan sekali tampil, misalnya setelah menambah ke keranjang
if(isset($_SESSION['flash'])){
    $success = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
// isi kolom pencarian di header
$searchKeyword = "";
$searchCategory = "";
if(isset($_GET['keyword'])){
    $searchKeyword = $_GET['keyword'];
}
if(isset($_GET['category_id'])){
    $searchCategory = $_GET['category_id'];
}
$searchResult = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");

// menu di bawah header, berbeda untuk tiap peran
$menu = array();
if(userRole() == "admin"){
    $menu = array("Anggota" => "admin_members.php", "Produk" => "admin_products.php", "Pesanan" => "admin_orders.php",
        "Pengiriman" => "delivery.php", "Pembayaran" => "admin_payments.php", "Rekap" => "admin_report.php");
} else if(userRole() == "member"){
    $orderLabel = "Keranjang";
    if(isset($_SESSION['cart'])){
        $orderLabel = "Keranjang (" . count($_SESSION['cart']) . ")";
    }
    $menu = array("Beranda" => "beranda.php", "Membership" => "membership.php", $orderLabel => "order.php", "Pesanan Saya" => "dashboard.php");
} else if(userRole() == "distributor"){
    $menu = array("Pesanan" => "distributor_orders.php", "Stok" => "distributor_stock.php",
        "Laporan" => "distributor_reports.php");
}
// staf: jumlah yang perlu ditindak ditulis di tab, seperti "Keranjang (2)" milik anggota
if(userRole() == "admin" || userRole() == "distributor"){
    include_once "includes/dash.php";
    $badges = array(
        "admin_members.php" => countRows($conn, "SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'pending'")
            + countRows($conn, "SELECT COUNT(*) FROM memberships WHERE status = 'pending'"),
        "admin_orders.php" => countRows($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Menunggu'"),
        "admin_payments.php" => countRows($conn, "SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
        "distributor_orders.php" => countRows($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Diteruskan' OR status = 'Disiapkan'"),
        "distributor_stock.php" => countRows($conn, "SELECT COUNT(*) FROM products WHERE stock < moq AND $supplierFilter"),
        "distributor_reports.php" => countRows($conn, "SELECT COUNT(*) FROM complaints WHERE status != 'Selesai'"),
        "delivery.php" => countRows($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Di Depo' OR status = 'Dikirim'")
    );
    $counted = array();
    foreach($menu as $label => $link){
        if(isset($badges[$link]) && $badges[$link] > 0){
            $label = $label . " (" . $badges[$link] . ")";
        }
        $counted[$label] = $link;
    }
    $menu = $counted;
}
// admin dan distributor mengelola, bukan berbelanja: tanpa kolom cari, menu berbentuk tab
$isStaff = userRole() == "admin" || userRole() == "distributor";
$homeLink = userRole() == "member" ? "beranda.php" : "index.php";
if($isStaff){
    foreach($menu as $link){
        $homeLink = $link;
        break;
    }
}
// halaman turunan ikut menandai tab induknya
$activeLink = currentPage();
if($activeLink == "paket.php"){
    $activeLink = "membership.php";
} else if($activeLink == "payment.php"){
    $activeLink = "dashboard.php";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TTK - <?= e($title) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=14">
    <?php if(isset($landing)){ ?>
    <link rel="stylesheet" href="assets/css/landing.css?v=2">
    <?php } ?>
</head>
<body<?php if(isset($landing)){ echo ' id="atas" class="lp-page"'; } ?>>
    <div class="navbar">
        <div class="layout navbar-inner">
            <a class="logo" href="<?= isset($landing) ? '#atas' : $homeLink ?>"><img src="assets/img/logo.png" alt="Tung Tung Keluntung"></a>
            <?php if(count($menu) > 0){ ?>
                <div class="tabs">
                    <?php foreach($menu as $label => $link){ ?>
                        <a href="<?= $link ?>"<?php if($activeLink == $link){ echo ' class="tab-active"'; } ?>><?= $label ?></a>
                    <?php } ?>
                </div>
            <?php } else if(isset($landing)){ ?>
                <nav class="tabs" id="lpNavTabs" aria-label="Navigasi bagian landing page">
                    <a href="#jadwal">Jadwal Belanja</a>
                    <a href="#produk-hari-ini">Produk Hari Ini</a>
                    <a href="#kenapa-ttk">Kenapa TTK</a>
                    <a href="#keunggulan">Ekosistem</a>
                    <a href="#membership">Membership</a>
                    <a href="#cara-belanja">Cara Belanja</a>
                </nav>
            <?php } else{ ?>
                <?php include "includes/search_bar.php"; ?>
            <?php } ?>
            <div class="nav-right">
                <?php if(isLoggedIn()){ ?>
                    <span class="nav-user">Hi, <?= e($_SESSION['name']) ?></span>
                    <a class="btn btn-outline" href="logout.php">Logout</a>
                <?php } else{ ?>
                    <a class="btn btn-outline" href="login.php">Login</a>
                    <a class="btn btn-primary btn-register" href="register.php">Register</a>
                <?php } ?>
            </div>
        </div>
        <?php if(count($menu) > 0 && !$isStaff && !isset($landing)){ ?>
            <div class="layout search-row">
                <?php include "includes/search_bar.php"; ?>
            </div>
        <?php } ?>
    </div>
    <?php if(isset($heroFile)){ include $heroFile; } ?>
    <?php if(isset($landing)){ ?>
    <div class="lp-main">
    <?php } else{ ?>
    <div class="layout container<?php if(isset($dashboard)){ echo ' dash'; } ?>">
    <?php } ?>
        <?php if(!isset($hideTitle) && !isset($dashboard)){ ?>
            <h1><?= e($title) ?></h1>
        <?php } ?>
        <?php if(isset($_SESSION['show_verified'])){ ?>
            <?php unset($_SESSION['show_verified']); ?>
            <div class="popup" id="popup">
                <div class="popup-card">
                    <div class="popup-icon popup-icon-ok">&#10003;</div>
                    <h2>Akun aktif</h2>
                    <p>Status verifikasi: <b class="status-ok">Terverifikasi</b></p>
                    <button type="button" class="btn btn-primary popup-button" onclick="closePopup()">Selesai</button>
                </div>
            </div>
            <script src="assets/js/popup.js"></script>
        <?php } ?>
        <?php if(isset($success) && $success != ""){ ?>
            <div class="popup" id="popup">
                <div class="popup-card">
                    <div class="popup-icon">&#10003;</div>
                    <h2>Berhasil</h2>
                    <p><?= e($success) ?></p>
                    <button type="button" class="btn btn-primary popup-button" onclick="closePopup()">Selesai</button>
                </div>
            </div>
            <script src="assets/js/popup.js"></script>
        <?php } ?>
        <?php if(isset($error) && $error != ""){ ?>
            <span class="error-text-top"><?= e($error) ?></span>
        <?php } ?>
