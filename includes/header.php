<?php
//Flash message: pesan disimpan di session, ditampilkan sekali, lalu langsung dihapus
//supaya tidak muncul lagi waktu page di-refresh. Code ini sama kayak materi PPT sesi 7 tentang session
if(isset($_SESSION['flash'])){
    //Ambil pesannya, lalu hapus dari session
    $success = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
//Isi search bar dipertahankan, jadi keyword dan kategori terakhir tidak hilang setelah mencari
$searchKeyword = "";
$searchCategory = "";
if(isset($_GET['keyword'])){
    //Kalau ada keyword di URL, simpan untuk diisikan lagi ke search bar
    $searchKeyword = $_GET['keyword'];
}
if(isset($_GET['category_id'])){
    $searchCategory = $_GET['category_id'];
}
//Daftar kategori untuk dropdown di search bar
$searchResult = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
//Menu di navbar beda-beda tergantung siapa yang login. Key itu tulisan menunya, value itu file tujuannya. Materinya ada di PPT sesi 7, pas bahas array
$menu = array();
//Menu Admin
if(userRole() == "admin"){
    $menu = array("Anggota" => "admin_members.php", "Produk" => "admin_products.php", "Pesanan" => "admin_orders.php",
        "Pengiriman" => "delivery.php", "Pembayaran" => "admin_payments.php", "Rekap" => "admin_report.php");
//Menu toko
} else if(userRole() == "member"){
    //Khusus toko: tulisan menu Keranjang ditambah jumlah jenis barang yang ada di dalamnya
    $orderLabel = "Keranjang";
    if(isset($_SESSION['cart'])){
        //count menghitung berapa jenis barang di cart
        $orderLabel = "Keranjang (" . count($_SESSION['cart']) . ")";
    }
    $menu = array("Beranda" => "beranda.php", "Membership" => "membership.php", $orderLabel => "order.php", "Pesanan Saya" => "dashboard.php");
//Menu distributor
} else if(userRole() == "distributor"){
    $menu = array("Pesanan" => "distributor_orders.php", "Stok" => "distributor_stock.php",
        "Laporan" => "distributor_reports.php");
}
//Admin dan distributor dapat angka di samping menu, tandanya ada yang harus dikerjakan
if(userRole() == "admin" || userRole() == "distributor"){
    //include_once supaya file fungsinya tidak terpanggil dua kali
    include_once "includes/dash.php";
    //Tiap angka dihitung dengan SELECT COUNT dari tabel terkait. Ini pakai ilmu dari PPT sesi 9 soal mengambil data pakai SELECT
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
    //Menu disusun ulang: yang jumlahnya lebih dari 0 ditambahkan angka dalam kurung. Konsepnya sama dengan PPT sesi 7, yaitu perulangan (looping)
    $counted = array();
    foreach($menu as $label => $link){
        //Kalau menu ini punya angka lebih dari 0, tempel di belakang namanya
        if(isset($badges[$link]) && $badges[$link] > 0){
            $label = $label . " (" . $badges[$link] . ")";
        }
        $counted[$label] = $link;
    }
    $menu = $counted;
}
//Untuk Admin dan distributor, klik logo membawa ke menu pertama mereka, bukan ke home toko
$isStaff = userRole() == "admin" || userRole() == "distributor";
$homeLink = userRole() == "member" ? "beranda.php" : "index.php";
if($isStaff){
    foreach($menu as $link){
        //Ambil link pertama lalu berhenti
        $homeLink = $link;
        break;
    }
}
//paket.php dan payment.php tidak punya menu sendiri, jadi menu induknya yang ditandai aktif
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
    <!--Judul di tab browser diambil dari variabel $title tiap page-->
    <title>TTK - <?= e($title) ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <!--?v=34 supaya browser mengambil CSS yang baru, bukan yang tersimpan di cache-->
    <link rel="stylesheet" href="assets/css/style.css?v=34">
    <?php if(isset($landing)){ ?>
    <link rel="stylesheet" href="assets/css/landing.css?v=2">
    <?php } ?>
</head>
<body<?php if(isset($landing)){ echo ' id="atas" class="lp-page"'; } ?>>
    <!--Navbar: logo di kiri, menu di tengah, button login atau logout di kanan. Dasarnya dari PPT sesi 4: menyusun layout pakai flexbox-->
    <header class="navbar">
        <div class="layout navbar-inner">
            <a class="logo" href="<?= isset($landing) ? '#atas' : $homeLink ?>"><img src="assets/img/logo.png" alt="Tung Tung Keluntung"></a>
            <!--Kalau ada menu, tampilkan menu. Kalau tamu (menu kosong), tempatnya diisi search bar-->
            <?php if(count($menu) > 0){ ?>
                <nav class="tabs">
                    <!--Menu yang cocok dengan page sekarang diberi class tab-active-->
                    <?php foreach($menu as $label => $link){ ?>
                        <a href="<?= $link ?>"<?php if($activeLink == $link){ echo ' class="tab-active"'; } ?>><?= $label ?></a>
                    <?php } ?>
                </nav>
            <?php } else if(isset($landing)){ ?>
                <nav class="tabs" id="lpNavTabs" aria-label="Navigasi bagian landing page">
                    <a href="#jadwal">Jadwal Belanja</a>
                    <a href="#kenapa-ttk">Kenapa TTK</a>
                    <a href="#keunggulan">Ekosistem</a>
                    <a href="#membership">Membership</a>
                    <a href="#cara-belanja">Cara Belanja</a>
                </nav>
            <?php } else{ ?>
                <?php include "includes/search_bar.php"; ?>
            <?php } ?>
            <div class="nav-right">
                <!--Sudah login: sapaan nama dan button Logout. Belum: button Login dan Register-->
                <?php if(isLoggedIn()){ ?>
                    <!--Nama user ditampilkan lewat e() supaya aman-->
                    <span class="nav-user">Hi, <?= e($_SESSION['name']) ?></span>
                    <a class="btn btn-outline" href="logout.php">Logout</a>
                <?php } else{ ?>
                    <a class="btn btn-outline" href="login.php">Login</a>
                    <a class="btn btn-primary btn-register" href="register.php">Register</a>
                <?php } ?>
            </div>
        </div>
        <!--Untuk toko, search bar ditaruh di baris kedua di bawah menu-->
        <?php if(count($menu) > 0 && !$isStaff && !isset($landing)){ ?>
            <div class="layout search-row">
                <?php include "includes/search_bar.php"; ?>
            </div>
        <?php } ?>
    </header>
    <!--Slideshow dipasang di sini, tapi cuma kalau page-nya minta (yaitu home)-->
    <?php if(isset($heroFile)){ include $heroFile; } ?>
    <?php if(isset($landing)){ ?>
    <div class="lp-main">
    <?php } else{ ?>
    <!--Page dashboard diberi class tambahan dash supaya lebih lebar-->
    <div class="layout container<?php if(isset($dashboard)){ echo ' dash'; } ?>">
    <?php } ?>
        <!--Judul page. Dashboard dan beberapa page sengaja tidak pakai judul-->
        <?php if(!isset($hideTitle) && !isset($dashboard)){ ?>
            <h1><?= e($title) ?></h1>
        <?php } ?>
        <!--Pop up "Akun aktif", muncul sekali saja saat toko pertama kali login setelah diverifikasi-->
        <?php if(isset($_SESSION['show_verified'])){ ?>
            <!--Penandanya langsung dihapus supaya pop up tidak muncul dua kali-->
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
        <!--Pop up untuk success message, misalnya setelah berhasil menambah barang. Bisa dilihat lagi di PPT sesi 6, materi event di JavaScript-->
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
        <!--Error message ditampilkan di atas isi page-->
        <?php if(isset($error) && $error != ""){ ?>
            <span class="error-text-top"><?= e($error) ?></span>
        <?php } ?>
