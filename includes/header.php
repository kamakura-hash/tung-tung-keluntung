<?php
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
        "Pembayaran" => "admin_payments.php", "Rekap" => "admin_report.php");
} else if(userRole() == "member"){
    $menu = array("Membership" => "membership.php", "Pesan" => "order.php", "Pesanan Saya" => "dashboard.php");
} else if(userRole() == "distributor"){
    $menu = array("Pesanan" => "distributor_orders.php", "Stok" => "distributor_stock.php",
        "Laporan" => "distributor_reports.php");
} else if(userRole() == "3pl"){
    $menu = array("Pengiriman" => "delivery.php");
}
// admin, distributor, dan 3PL mengelola, bukan berbelanja: tanpa kolom cari, menu berbentuk tab
$isStaff = userRole() == "admin" || userRole() == "distributor" || userRole() == "3pl";
$homeLink = "index.php";
if($isStaff){
    foreach($menu as $link){
        $homeLink = $link;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TTK - <?= e($title) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="layout navbar-inner">
            <a class="logo" href="<?= $homeLink ?>"><img src="assets/img/logo.png" alt="Tung Tung Keluntung"></a>
            <?php if($isStaff){ ?>
                <div class="tabs">
                    <?php foreach($menu as $label => $link){ ?>
                        <a href="<?= $link ?>"<?php if(currentPage() == $link){ echo ' class="tab-active"'; } ?>><?= $label ?></a>
                    <?php } ?>
                </div>
            <?php } else{ ?>
                <form class="search-bar" method="get" action="katalog.php">
                    <select name="category_id">
                        <option value="">Semua Kategori</option>
                        <?php while($searchRow = mysqli_fetch_assoc($searchResult)){ ?>
                            <option value="<?= $searchRow['category_id'] ?>"
                                <?php if($searchCategory == $searchRow['category_id']){ echo "selected"; } ?>>
                                <?= e($searchRow['category_name']) ?>
                            </option>
                        <?php } ?>
                    </select>
                    <input type="text" name="keyword" placeholder="Cari produk atau merek" value="<?= e($searchKeyword) ?>">
                    <button type="submit" class="btn btn-primary">Cari</button>
                </form>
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
        <?php if(count($menu) > 0 && !$isStaff){ ?>
            <div class="layout nav-links">
                <?php foreach($menu as $label => $link){ ?>
                    <a href="<?= $link ?>"><?= $label ?></a>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <div class="layout container">
        <h1><?= e($title) ?></h1>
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
