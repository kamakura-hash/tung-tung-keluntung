<?php
require_once "includes/init.php";
$title = "Paket Membership";
$hideTitle = true;
//Harga paket, lalu hitung berapa hemat kalau ambil 6 bulan dibanding 2 kali paket 3 bulan. Ini pakai ilmu dari PPT sesi 7 soal operator hitung-hitungan
$packages = membershipPackages();
//Harga kalau beli 3 bulan sebanyak dua kali
$normalPrice = $packages[0]['price'] * 2;
$saving = $normalPrice - $packages[1]['price'];
$links = array();
//Link button beda: yang sudah login ke pembayaran, tamu ke register
foreach($packages as $package){
    //urlencode supaya nama paket yang ada spasinya aman di URL
    $links[] = isLoggedIn() ? "membership.php?package=" . urlencode($package['name']) : "register.php";
}
include "includes/header.php";
?>
        <h1 class="member-title">Gabung membership dulu, baru bisa checkout</h1>
        <p class="subtitle member-subtitle">Daftar, tunggu verifikasi Admin, lalu bayar paketnya. Setelah aktif, kamu bisa memesan</p>
        <div class="member-grid">
            <!--Card paket 3 bulan-->
            <div class="member-card">
                <div class="member-head member-head-pass">
                    <div class="member-top">
                        <span class="member-brand"><span class="member-ring"></span><span class="member-ring member-ring-next"></span>MEMBER PASS</span>
                        <span class="member-badge">Reguler</span>
                    </div>
                    <p class="member-name">Akses Penuh<br>3 Bulan</p>
                </div>
                <div class="member-body">
                    <p class="member-price"><?= rupiah($packages[0]['price']) ?> <span>/ 3 bulan</span></p>
                    <p class="member-per">Setara <?= rupiah($packages[0]['price'] / 3) ?> per bulan</p>
                    <ul class="member-list">
                        <li><span class="member-check">&#10003;</span><span>Bisa checkout produk grosir di TTK</span></li>
                        <li><span class="member-check">&#10003;</span><span>Pesananmu digabung untuk memenuhi minimum order distributor</span></li>
                        <li><span class="member-check">&#10003;</span><span>Bayar dengan COD, Transfer, atau DP 30%</span></li>
                        <li><span class="member-check">&#10003;</span><span>Bisa melapor jika barang bermasalah</span></li>
                    </ul>
                    <a class="btn member-button member-button-light" href="<?= $links[0] ?>">Pilih Paket 3 Bulan</a>
                </div>
            </div>
            <!--Card paket 6 bulan, lengkap dengan persen diskon-->
            <div class="member-card member-card-plus">
                <div class="member-head member-head-plus">
                    <div class="member-top">
                        <span class="member-brand"><span class="member-ring"></span><span class="member-ring member-ring-next"></span>MEMBER PLUS</span>
                        <!--round membulatkan persen diskon-->
                        <span class="member-badge member-badge-discount">DISKON <?= round($saving / $normalPrice * 100) ?>%</span>
                    </div>
                    <p class="member-name">Hemat Lebih<br>6 Bulan</p>
                </div>
                <div class="member-body">
                    <p class="member-old"><s><?= rupiah($normalPrice) ?></s> <span>Hemat <?= rupiah($saving) ?></span></p>
                    <p class="member-price"><?= rupiah($packages[1]['price']) ?> <span>/ 6 bulan</span></p>
                    <p class="member-per member-per-best">Setara <?= rupiah($packages[1]['price'] / 6) ?> per bulan &bull; Paling Hemat</p>
                    <ul class="member-list">
                        <li><span class="member-check">&#10003;</span><span>Semua keuntungan paket 3 Bulan</span></li>
                        <li><span class="member-check">&#10003;</span><span>Belanja 6 bulan penuh, cukup bayar sekali</span></li>
                        <li><span class="member-check">&#10003;</span><span>Lebih murah per bulan daripada paket 3 Bulan</span></li>
                        <li><span class="member-check">&#10003;</span><span>Harga terkunci selama 6 bulan</span></li>
                    </ul>
                    <a class="btn member-button btn-primary" href="<?= $links[1] ?>">Ambil Diskon 6 Bulan</a>
                </div>
            </div>
        </div>
<!--Toko yang baru daftar dan belum member diberi pilihan daftar sekarang atau nanti-->
<?php if(userRole() == "member" && !hasActiveMembership($conn, $_SESSION['user_id'])){ ?>
            <div class="member-choice">
                <a class="btn btn-primary" href="membership.php">Daftar Member</a>
                <a class="btn btn-outline" href="index.php">Nanti Dulu</a>
            </div>
        <?php } ?>
<?php include "includes/footer.php"; ?>
