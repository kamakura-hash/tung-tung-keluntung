<?php
require_once "includes/init.php";
// Arahkan pengguna yang sudah login langsung ke halaman utamanya masing-masing
if(userRole() == "admin"){
    header("Location: admin_members.php");
    exit();
} else if(userRole() == "distributor"){
    header("Location: distributor_orders.php");
    exit();
} else if(isLoggedIn()){
    header("Location: beranda.php");
    exit();
}
$title = "Tung Tung Keluntung";
$today = date("l");
$packages = membershipPackages();
$isOpen = date("H") < $deadlineHour;
$showIntro = !isset($_SESSION['intro_seen']) || isset($_GET['intro']);
$_SESSION['intro_seen'] = true;

// Ambil maksimal 8 produk hari ini sebagai pratinjau informasi di landing page
$stmtProducts = mysqli_prepare($conn, "SELECT products.*, categories.category_name
    FROM products
    JOIN categories ON products.category_id = categories.category_id
    JOIN schedules ON categories.category_id = schedules.category_id
    WHERE schedules.day_name = ?
    ORDER BY products.product_name ASC
    LIMIT 8");
mysqli_stmt_bind_param($stmtProducts, "s", $today);
mysqli_stmt_execute($stmtProducts);
$products = mysqli_stmt_get_result($stmtProducts);

// Susun jadwal belanja 7 hari ke depan dimulai dari hari ini
$week = array();
$todayCategory = null;
$stmtSchedule = mysqli_prepare($conn, "SELECT categories.*
    FROM categories
    JOIN schedules ON categories.category_id = schedules.category_id
    WHERE schedules.day_name = ?");
for($i = 0; $i < 7; $i++){
    $day = date("l", time() + $i * 24 * 60 * 60);
    mysqli_stmt_bind_param($stmtSchedule, "s", $day);
    mysqli_stmt_execute($stmtSchedule);
    $resSchedule = mysqli_stmt_get_result($stmtSchedule);
    $category = mysqli_fetch_assoc($resSchedule);
    if($category && $i == 0){
        $todayCategory = $category;
    }
    if($category){
        $category['day'] = $i == 0 ? "Hari ini, " . dayName($day) : dayName($day);
        $week[] = $category;
    }
}
mysqli_stmt_close($stmtSchedule);

// Hitung jumlah produk yang dijadwalkan hari ini
$stmtCount = mysqli_prepare($conn, "SELECT COUNT(*)
    FROM products
    JOIN schedules ON products.category_id = schedules.category_id
    WHERE schedules.day_name = ?");
mysqli_stmt_bind_param($stmtCount, "s", $today);
mysqli_stmt_execute($stmtCount);
$countRow = mysqli_fetch_row(mysqli_stmt_get_result($stmtCount));
$todayCount = $countRow ? (int) $countRow[0] : 0;
mysqli_stmt_close($stmtCount);

// Cari produk unggulan hari ini (stok terbanyak), fallback ke produk stok terbanyak
$stmtFeatured = mysqli_prepare($conn, "SELECT products.*, categories.category_name
    FROM products
    JOIN categories ON products.category_id = categories.category_id
    JOIN schedules ON categories.category_id = schedules.category_id
    WHERE schedules.day_name = ? AND products.stock > 0
    ORDER BY products.stock DESC, products.product_name ASC
    LIMIT 1");
mysqli_stmt_bind_param($stmtFeatured, "s", $today);
mysqli_stmt_execute($stmtFeatured);
$featured = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtFeatured));
mysqli_stmt_close($stmtFeatured);

if(!$featured){
    $featured = mysqli_fetch_assoc(mysqli_query($conn, "SELECT products.*, categories.category_name
        FROM products
        JOIN categories ON products.category_id = categories.category_id
        WHERE products.stock > 0
        ORDER BY products.stock DESC
        LIMIT 1"));
}
$featuredPercent = 0;
$featuredCollected = 0;
if($featured){
    $group = groupProgress($conn, $featured['product_id']);
    $featuredCollected = (int) $group['collected'];
    $featuredPercent = (int) ($featuredCollected * 100 / max(1, (int) $featured['moq']));
    if($featuredPercent > 100){
        $featuredPercent = 100;
    }
}

// Angka metrik dari database dan konfigurasi diskon paketan
$row = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM products"));
$productTotal = $row ? (int) $row[0] : 0;
$row = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM categories"));
$categoryTotal = $row ? (int) $row[0] : 0;
$maxDiscount = 0;
foreach($packs as $size => $percent){
    if($percent > $maxDiscount){
        $maxDiscount = $percent;
    }
}

// Daftar merek yang tersedia di ekosistem TTK
$brands = array();
$brandResult = mysqli_query($conn, "SELECT DISTINCT brand FROM products ORDER BY brand ASC");
while($brandRow = mysqli_fetch_assoc($brandResult)){
    $brands[] = $brandRow['brand'];
}

// Banner promo mengarahkan guest ke halaman registrasi terlebih dahulu
$promos = array();
if(date("Y-m-d") <= "2026-12-20"){
    $promos[] = array(
        "image" => "banner-weekend.jpg",
        "url" => "register.php",
        "alt" => "Promo Weekend TTK, diskon hingga 32%, 18 - 20 Desember 2026, daftar member TTK untuk mengakses promo"
    );
    $promos[] = array(
        "image" => "banner-tepung.jpg",
        "url" => "register.php",
        "alt" => "Promo Spesial Grosir, diskon hingga 15%, 18 - 20 Desember 2026, daftar member TTK untuk mengakses promo"
    );
}

// Perhitungan harga paket membership (guest diarahkan ke register.php)
$normalPrice = $packages[0]['price'] * 2;
$saving = $normalPrice - $packages[1]['price'];

$dayList = array("Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday");

$hideTitle = true;
$landing = true;
include "includes/header.php";
?>
        <section class="lp-hero">
            <div class="lp-wrap lp-hero-inner">
                <span class="lp-pill<?php if(!$isOpen){ echo " lp-pill-closed"; } ?>">
                    <i class="lp-dot"></i>
                    <?= $isOpen ? "Pemesanan hari ini dibuka sampai jam " . e($deadlineHour) . ".00 WIB" : "Pemesanan hari ini sudah ditutup, buka lagi jam 00.00 WIB" ?>
                </span>
                <h1 class="lp-title">Belanja grosir <span class="lp-chip"><img src="assets/img/kategori/mi-beras.png" alt=""></span> untuk toko kecil, mulai dari 1 dus</h1>
                <p class="lp-lead">Pesanan anggota digabung sampai memenuhi minimum order distributor. Jadwal jelas, harga grosir bertingkat, diantar kurir ekspedisi dari depo TTK.</p>
                <div class="lp-checks">
                    <span><i class="lp-check">&#10003;</i>Khusus usaha terverifikasi</span>
                    <span><i class="lp-check">&#10003;</i>Pesanan digabung sampai MOQ</span>
                    <span><i class="lp-check">&#10003;</i>COD, Transfer, DP 30%</span>
                </div>
                <div class="lp-cta-row">
                    <a class="lp-btn lp-btn-primary" href="register.php">Daftar Sekarang <span>&rarr;</span></a>
                    <a class="lp-btn lp-btn-outline" href="#membership">Lihat Paket Membership</a>
                </div>
                <div class="lp-info-bar">
                    <div class="lp-info-bar-item">
                        <span>Jam Operasional Pesan</span>
                        <b>Setiap hari, 00.00 &ndash; <?= e($deadlineHour) ?>.00 WIB</b>
                    </div>
                    <div class="lp-info-bar-item">
                        <span>Wilayah Pengiriman</span>
                        <b>Jabodetabek (via Depo TTK)</b>
                    </div>
                    <div class="lp-info-bar-item lp-info-bar-last">
                        <span>Segmen Anggota</span>
                        <b>Toko, Korporasi &amp; Yayasan</b>
                    </div>
                    <a class="lp-info-bar-cta" href="register.php" aria-label="Daftar menjadi anggota TTK">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                </div>
                <a class="lp-float lp-float-left" href="register.php">
                    <span class="lp-float-label">Kategori hari ini</span>
                    <b><?= $todayCategory ? e($todayCategory['category_name']) : "Tidak ada jadwal" ?></b>
                    <?php if($todayCategory){ ?>
                        <img src="assets/img/kategori/<?= e($todayCategory['image']) ?>" alt="<?= e($todayCategory['category_name']) ?>">
                    <?php } ?>
                    <span class="lp-float-foot"><?= $todayCount ?> produk &middot; daftar untuk pesan</span>
                </a>
                <?php if($featured){ ?>
                    <a class="lp-float lp-float-right" href="register.php">
                        <span class="lp-float-label">Contoh produk grosir</span>
                        <?php if($featured['image'] != ""){ ?>
                            <img src="assets/img/produk/<?= e($featured['image']) ?>" alt="<?= e($featured['brand']) ?>">
                        <?php } ?>
                        <b><?= e($featured['brand']) ?> <?= e($featured['product_name']) ?></b>
                        <span class="lp-float-price"><?= e(rupiah($featured['price'])) ?> /<?= e($featured['unit']) ?></span>
                        <div class="progress-track"><div class="progress-fill<?php if($featuredPercent >= 100){ echo " progress-fill-ok"; } ?>" style="width: <?= $featuredPercent ?>%"></div></div>
                        <span class="lp-float-foot"><?= $featuredCollected ?> dari <?= (int) $featured['moq'] ?> <?= e($featured['unit']) ?> terkumpul</span>
                    </a>
                <?php } ?>
            </div>
        </section>

        <?php if(count($brands) > 0){ ?>
            <section class="lp-brands">
                <div class="lp-wrap">
                    <p>Merek distributor yang tersedia bagi anggota TTK</p>
                    <div class="lp-brand-row">
                        <?php foreach($brands as $brand){ ?>
                            <span><?= e($brand) ?></span>
                        <?php } ?>
                    </div>
                </div>
            </section>
        <?php } ?>

        <section class="lp-metrics">
            <div class="lp-wrap lp-metrics-grid">
                <div><b><?= $productTotal ?>+</b><span>Produk kebutuhan usaha</span></div>
                <div><b><?= $categoryTotal ?></b><span>Kategori terjadwal harian</span></div>
                <div><b>Hingga <?= (int) $maxDiscount ?>%</b><span>Diskon beli paketan</span></div>
                <div><b><?= e(rupiah($packages[0]['price'])) ?></b><span>Membership <?= (int) $packages[0]['months'] ?> bulan</span></div>
            </div>
        </section>

        <section class="lp-section" id="jadwal">
            <div class="lp-wrap">
                <div class="lp-head">
                    <span class="lp-eyebrow">Jadwal belanja</span>
                    <h2 class="lp-h2">Setiap hari, satu kategori dibuka</h2>
                    <p class="lp-sub"><?= e(dayName($today)) ?>, <?= e(date("j")) ?> <?= e(monthName(date("F"))) ?> <?= e(date("Y")) ?> &middot; Jam <?= e(date("H.i")) ?> WIB. Daftar akun untuk ikut pemesanan terjadwal.</p>
                </div>
                <div class="day-grid">
                    <?php foreach($week as $number => $category){ ?>
                        <a class="day-card<?php if($number == 0){ echo " day-card-today"; } ?>" href="register.php">
                            <span class="day-name"><?= e($category['day']) ?></span>
                            <span class="day-category"><?= e($category['category_name']) ?></span>
                            <img src="assets/img/kategori/<?= e($category['image']) ?>" alt="<?= e($category['category_name']) ?>">
                            <span class="day-arrow">&rarr;</span>
                        </a>
                    <?php } ?>
                    <a class="day-card lp-day-register" href="register.php">
                        <span class="day-name">Akses khusus anggota</span>
                        <span class="day-category">Daftar untuk Ikut Jadwal Kulakan</span>
                        <span class="lp-day-note">Buka setiap hari pukul 00.00 &ndash; <?= e($deadlineHour) ?>.00 WIB</span>
                        <span class="day-arrow">&rarr;</span>
                    </a>
                </div>
            </div>
        </section>

        <section class="lp-section lp-section-soft" id="produk-hari-ini">
            <div class="lp-wrap">
                <div class="lp-head">
                    <span class="lp-eyebrow">Produk hari ini</span>
                    <h2 class="lp-h2">Pratinjau produk yang dibuka hari ini</h2>
                    <p class="lp-sub">Harga grosir dan pemesanan khusus anggota terdaftar. Klik kartu produk mana pun untuk mendaftar terlebih dahulu.</p>
                </div>
                <?php if(mysqli_num_rows($products) == 0){ ?>
                    <div class="card"><p>Belum ada jadwal produk untuk hari ini. <a class="link-detail" href="register.php">Daftar anggota</a> agar siap memesan pada jadwal berikutnya.</p></div>
                <?php } else { ?>
                    <div class="product-grid">
                        <?php while($product = mysqli_fetch_assoc($products)){ ?>
                            <div class="card doctor-card product-card lp-preview-card">
                                <div class="product-body">
                                    <a href="register.php">
                                        <?php if($product['image'] != ""){ ?>
                                            <img class="product-image" src="assets/img/produk/<?= e($product['image']) ?>" alt="<?= e($product['brand']) ?>">
                                        <?php } ?>
                                    </a>
                                    <span class="product-tag">Min. gabungan <?= (int) $product['moq'] ?> <?= e($product['unit']) ?></span>
                                    <a class="product-name" href="register.php"><?= e($product['brand']) ?> <?= e($product['product_name']) ?></a>
                                    <p class="price"><?= e(rupiah($product['price'])) ?> /<?= e($product['unit']) ?></p>
                                    <p class="product-min">Minimal beli 1 <?= e($product['unit']) ?></p>
                                    <p class="product-info">
                                        <?= e($product['category_name']) ?> &middot; Khusus member terdaftar
                                    </p>
                                    <a class="product-detail" href="register.php">
                                        <span>Minimal beli</span>
                                        <b>1 <?= e($product['unit']) ?></b>
                                        <span>Target MOQ</span>
                                        <b><?= (int) $product['moq'] ?> <?= e($product['unit']) ?></b>
                                        <small>Daftar akun usaha &amp; aktifkan membership untuk memesan produk ini.</small>
                                        <?php if($product['pack_content'] != ""){ ?>
                                            <span>Isi 1 <?= e($product['unit']) ?></span>
                                            <b><?= e($product['pack_content']) ?></b>
                                        <?php } ?>
                                        <span>Harga grosir</span>
                                        <b class="product-detail-price"><?= e(rupiah($product['price'])) ?></b>
                                    </a>
                                </div>
                                <a class="btn btn-primary product-button" href="register.php">Daftar untuk Pesan</a>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </section>

        <section class="lp-section" id="kenapa-ttk">
            <div class="lp-wrap">
                <div class="lp-head">
                    <span class="lp-eyebrow">Kenapa TTK</span>
                    <h2 class="lp-h2">Grosir yang terasa pas untuk toko kecil</h2>
                    <p class="lp-sub">Kamu pesan sesuai kebutuhan modal, kami gabungkan bersama anggota lain sampai memenuhi minimum order distributor.</p>
                </div>
                <div class="lp-bento">
                    <div class="lp-bento-card lp-span-2">
                        <span class="lp-icon-badge" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        </span>
                        <h3>Gabung Pesanan, Penuhi MOQ</h3>
                        <p>Pesanan anggota digabung otomatis sesuai jadwal kategori harian.</p>
                        <div class="lp-mock">
                            <span class="lp-mock-tag">Ilustrasi kuota gabungan</span>
                            <div class="progress-track"><div class="progress-fill" style="width: 75%"></div></div>
                            <span class="lp-mock-text">15 dari 20 dus terkumpul</span>
                        </div>
                        <img class="lp-bento-img" src="assets/img/produk/raja-beras.png" alt="Beras Raja Platinum">
                    </div>
                    <div class="lp-bento-card lp-span-2">
                        <span class="lp-icon-badge" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        </span>
                        <h3>Jadwal Kategori Harian</h3>
                        <p>Tiap hari fokus satu kategori sehingga arus modal kulakan lebih teratur.</p>
                        <div class="lp-mock lp-mock-days">
                            <?php foreach($dayList as $dayItem){ ?>
                                <span<?php if($dayItem == $today){ echo ' class="lp-mock-today"'; } ?>><?= e(substr(dayName($dayItem), 0, 3)) ?></span>
                            <?php } ?>
                        </div>
                        <img class="lp-bento-img" src="assets/img/kategori/minyak-goreng.png" alt="Minyak goreng">
                    </div>
                    <div class="lp-bento-card lp-span-2">
                        <span class="lp-icon-badge" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="5" x2="5" y2="19"></line><circle cx="6.5" cy="6.5" r="2.5"></circle><circle cx="17.5" cy="17.5" r="2.5"></circle></svg>
                        </span>
                        <h3>Diskon Paketan Bertingkat</h3>
                        <p>Potongan harga grosir otomatis dihitung saat jumlah dus bertambah.</p>
                        <div class="lp-mock lp-mock-tiers">
                            <div><span>Min. 5 satuan</span><b>Diskon 3%</b></div>
                            <div><span>Min. 10 satuan</span><b>Diskon 5%</b></div>
                        </div>
                        <img class="lp-bento-img" src="assets/img/produk/beng-beng.png" alt="Beng-Beng">
                    </div>
                    <div class="lp-bento-card lp-span-3">
                        <span class="lp-icon-badge" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                        </span>
                        <h3>Skema Pembayaran Fleksibel</h3>
                        <p>Sesuaikan metode bayar dengan perputaran kas harian usahamu.</p>
                        <div class="lp-pay">
                            <span>COD di Tempat</span>
                            <span>Transfer Bank</span>
                            <span>DP 30%</span>
                        </div>
                        <p class="lp-note">Catatan: Opsi DP 30% tidak berlaku untuk kategori Mi Instan &amp; Beras serta Minyak Goreng &amp; Air Minum.</p>
                    </div>
                    <div class="lp-bento-card lp-bento-wide lp-span-3">
                        <span class="lp-icon-badge" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                        </span>
                        <h3> Konsolidasi &amp; Kirim via Depo TTK</h3>
                        <p>Distributor memasok ke depo TTK, lalu kurir ekspedisi mengantar rute multidrop ke toko-toko anggota di Jabodetabek.</p>
                        <span class="lp-depot"><?= e($depot) ?></span>
                        <div class="lp-stack">
                            <img src="assets/img/kategori/gula.png" alt="Gula">
                            <img src="assets/img/kategori/tepung.png" alt="Tepung">
                            <img src="assets/img/kategori/deterjen.png" alt="Deterjen">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="lp-section lp-section-soft" id="keunggulan">
            <div class="lp-wrap">
                <div class="lp-split">
                    <div class="lp-split-intro">
                        <span class="lp-eyebrow">Ekosistem TTK</span>
                        <h2 class="lp-h2">Sistem kulakan terpadu untuk menjaga kelancaran stok usaha</h2>
                        <p class="lp-sub">Seluruh proses mulai dari pemantauan kuota MOQ, verifikasi pembayaran, pelacakan armada ekspedisi, hingga jaminan pelaporan kendala tercatat rapi dalam satu dashboard anggota.</p>
                        <div class="lp-tags">
                            <span>Progres MOQ Real-Time</span>
                            <span>Lacak Pengiriman 4 Tahap</span>
                            <span>Proteksi Komplain Barang</span>
                            <span>Khusus Jabodetabek</span>
                        </div>
                        <div class="lp-split-action">
                            <a class="lp-btn lp-btn-primary" href="register.php">Daftar Akun Usaha <span>&rarr;</span></a>
                        </div>
                    </div>
                    <div class="lp-feature-grid">
                        <a class="lp-feature-card" href="register.php">
                            <div class="lp-feature-top">
                                <span class="lp-icon-badge" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                                </span>
                                <span class="lp-feature-chip">Transparan</span>
                            </div>
                            <h3>Pantau Kuota MOQ Langsung</h3>
                            <p>Cek berapa dus pesanan gabungan yang sudah terkumpul dari toko lain sebelum batas tutup order pukul <?= e($deadlineHour) ?>.00 WIB.</p>
                        </a>
                        <a class="lp-feature-card" href="register.php">
                            <div class="lp-feature-top">
                                <span class="lp-icon-badge" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                </span>
                                <span class="lp-feature-chip">4 Status</span>
                            </div>
                            <h3>Pelacakan Kirim Terstruktur</h3>
                            <p>Ikuti status pesanan dari <b>Menunggu</b>, <b>Disiapkan Distributor</b>, <b>Di Depo TTK</b>, sampai <b>Dikirim</b> ke lokasimu.</p>
                        </a>
                        <a class="lp-feature-card" href="register.php">
                            <div class="lp-feature-top">
                                <span class="lp-icon-badge" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                </span>
                                <span class="lp-feature-chip">Aman</span>
                            </div>
                            <h3>Garansi Laporan Kendala</h3>
                            <p>Jika barang rusak atau jumlah tidak sesuai saat diterima, kirim laporan beserta bukti foto langsung ke distributor dari akunmu.</p>
                        </a>
                        <a class="lp-feature-card" href="register.php">
                            <div class="lp-feature-top">
                                <span class="lp-icon-badge" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                                </span>
                                <span class="lp-feature-chip">Resmi</span>
                            </div>
                            <h3>Komunitas Usaha Terverifikasi</h3>
                            <p>Hanya anggota berdokumen usaha valid yang dapat bergabung sehingga pesanan gabungan selalu kredibel dan tepat jadwal.</p>
                        </a>
                    </div>
                </div>

                <div class="lp-segment-block">
                    <div class="lp-segment-head">
                        <div>
                            <span class="lp-eyebrow">Segmen anggota</span>
                            <h3 class="lp-h3">Siapa saja yang dapat mendaftar di TTK?</h3>
                        </div>
                        <p>Siapkan data penanggung jawab, alamat usaha di wilayah Jabodetabek, dan unggah dokumen usaha (.jpg, .png, atau .pdf maks. 2 MB).</p>
                    </div>
                    <div class="lp-segment-grid">
                        <a class="lp-segment-card" href="register.php">
                            <div class="lp-segment-top">
                                <span class="lp-segment-num">01</span>
                                <span class="lp-segment-pill">Ritel Harian</span>
                            </div>
                            <h4>Toko Kelontong &amp; Warung</h4>
                            <p>Restock sembako dan kebutuhan harian mulai 1 dus tanpa harus menyimpan stok berlebih di gudang toko.</p>
                            <span class="lp-segment-link">Daftar sebagai Toko &rarr;</span>
                        </a>
                        <a class="lp-segment-card" href="register.php">
                            <div class="lp-segment-top">
                                <span class="lp-segment-num">02</span>
                                <span class="lp-segment-pill">Kebutuhan Kantor</span>
                            </div>
                            <h4>Korporasi &amp; Koperasi</h4>
                            <p>Penuhi pasokan pantry perusahaan, koperasi karyawan, atau katering bisnis dengan histori pesanan dan pembayaran tercatat.</p>
                            <span class="lp-segment-link">Daftar sebagai Korporasi &rarr;</span>
                        </a>
                        <a class="lp-segment-card" href="register.php">
                            <div class="lp-segment-top">
                                <span class="lp-segment-num">03</span>
                                <span class="lp-segment-pill">Lembaga &amp; Sosial</span>
                            </div>
                            <h4>Yayasan &amp; Instansi</h4>
                            <p>Pengadaan beras, minyak, air minum, dan bahan pokok untuk asrama, sekolah, maupun program sosial secara hemat.</p>
                            <span class="lp-segment-link">Daftar sebagai Yayasan &rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <?php if(count($promos) > 0){ ?>
            <section class="lp-section">
                <div class="lp-wrap">
                    <div class="lp-head">
                        <span class="lp-eyebrow">Info promo member</span>
                        <h2 class="lp-h2">Penawaran spesial bagi anggota aktif</h2>
                        <p class="lp-sub">Daftar akun terlebih dahulu untuk menikmati program diskon berkala khusus anggota TTK.</p>
                    </div>
                    <div class="lp-promo" id="lpPromoSlider">
                        <?php foreach($promos as $number => $promo){ ?>
                            <a class="lp-promo-slide<?php if($number == 0){ echo " lp-promo-active"; } ?>" href="<?= e($promo['url']) ?>">
                                <img src="assets/img/promo/<?= e($promo['image']) ?>" alt="<?= e($promo['alt']) ?>">
                            </a>
                        <?php } ?>
                        <?php if(count($promos) > 1){ ?>
                            <div class="lp-promo-dots">
                                <?php foreach($promos as $number => $promo){ ?>
                                    <button type="button" class="lp-promo-dot<?php if($number == 0){ echo " lp-promo-dot-active"; } ?>" data-promo-index="<?= (int) $number ?>" aria-label="Banner promo <?= (int) ($number + 1) ?>"></button>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </section>
        <?php } ?>

        <section class="lp-section<?php if(count($promos) == 0){ echo " lp-section-top-line"; } ?>" id="membership">
            <div class="lp-wrap">
                <div class="lp-head">
                    <span class="lp-eyebrow">Membership</span>
                    <h2 class="lp-h2">Gabung dulu, baru bisa mengakses &amp; memesan</h2>
                    <p class="lp-sub">Daftar akun usaha, tunggu verifikasi Admin, lalu aktifkan paket membership pilihanmu.</p>
                </div>
                <div class="member-grid">
                    <div class="member-card">
                        <div class="member-head member-head-pass">
                            <div class="member-top">
                                <span class="member-brand"><span class="member-ring"></span><span class="member-ring member-ring-next"></span>MEMBER PASS</span>
                                <span class="member-badge">Reguler</span>
                            </div>
                            <p class="member-name">Akses Penuh<br>3 Bulan</p>
                        </div>
                        <div class="member-body">
                            <p class="member-price"><?= e(rupiah($packages[0]['price'])) ?> <span>/ 3 bulan</span></p>
                            <p class="member-per">Setara <?= e(rupiah($packages[0]['price'] / 3)) ?> per bulan</p>
                            <ul class="member-list">
                                <li><span class="member-check">&#10003;</span><span>Akses penuh katalog &amp; checkout produk grosir TTK</span></li>
                                <li><span class="member-check">&#10003;</span><span>Pesanan digabung untuk memenuhi minimum order distributor</span></li>
                                <li><span class="member-check">&#10003;</span><span>Bayar dengan COD, Transfer, atau DP 30%</span></li>
                            </ul>
                            <a class="btn member-button member-button-light" href="register.php">Daftar &amp; Pilih 3 Bulan</a>
                        </div>
                    </div>
                    <div class="member-card member-card-plus">
                        <div class="member-head member-head-plus">
                            <div class="member-top">
                                <span class="member-brand"><span class="member-ring"></span><span class="member-ring member-ring-next"></span>MEMBER PLUS</span>
                                <span class="member-badge member-badge-discount">DISKON <?= (int) round($saving / $normalPrice * 100) ?>%</span>
                            </div>
                            <p class="member-name">Hemat Lebih<br>6 Bulan</p>
                        </div>
                        <div class="member-body">
                            <p class="member-old"><s><?= e(rupiah($normalPrice)) ?></s> <span>Hemat <?= e(rupiah($saving)) ?></span></p>
                            <p class="member-price"><?= e(rupiah($packages[1]['price'])) ?> <span>/ 6 bulan</span></p>
                            <p class="member-per member-per-best">Setara <?= e(rupiah($packages[1]['price'] / 6)) ?> per bulan &bull; Paling Hemat</p>
                            <ul class="member-list">
                                <li><span class="member-check">&#10003;</span><span>Semua keuntungan paket 3 Bulan</span></li>
                                <li><span class="member-check">&#10003;</span><span>Belanja 6 bulan penuh, cukup bayar sekali</span></li>
                                <li><span class="member-check">&#10003;</span><span>Biaya keanggotaan terkunci hemat selama 6 bulan</span></li>
                            </ul>
                            <a class="btn member-button btn-primary" href="register.php">Daftar &amp; Ambil Diskon 6 Bulan</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="lp-section lp-section-soft" id="cara-belanja">
            <div class="lp-wrap lp-how">
                <div>
                    <span class="lp-eyebrow">Cara belanja</span>
                    <h2 class="lp-h2">Dari registrasi sampai barang tiba di lokasi</h2>
                    <p class="lp-sub">Lima tahapan ringkas dan terstandar untuk menjaga keamanan transaksi setiap anggota TTK.</p>
                    <div class="lp-tags">
                        <span>1. Registrasi Usaha</span>
                        <span>2. Verifikasi Admin</span>
                        <span>3. Aktivasi Membership</span>
                        <span>4. Cutoff <?= e($deadlineHour) ?>.00 WIB</span>
                    </div>
                    <div class="lp-split-action">
                        <a class="lp-btn lp-btn-primary" href="register.php">Mulai Registrasi <span>&rarr;</span></a>
                    </div>
                </div>
                <div class="lp-steps">
                    <div class="lp-step"><b>1. Daftar akun &amp; unggah dokumen usaha</b><p>Isi data penanggung jawab, jenis usaha (Toko/Korporasi/Yayasan), alamat Jabodetabek, dan unggah dokumen verifikasi.</p></div>
                    <div class="lp-step"><b>2. Verifikasi Admin &amp; aktivasi membership</b><p>Setelah akun disetujui Admin, pilih paket membership 3 atau 6 bulan untuk membuka fitur pemesanan.</p></div>
                    <div class="lp-step"><b>3. Pesan sesuai jadwal kategori harian</b><p>Masukkan produk yang dibuka hari itu ke keranjang sebelum batas waktu pukul <?= e($deadlineHour) ?>.00 WIB.</p></div>
                    <div class="lp-step"><b>4. Pilih metode pembayaran</b><p>Gunakan COD, Transfer Bank, atau DP 30% sesuai ketentuan masing-masing kategori produk.</p></div>
                    <div class="lp-step"><b>5. Pengiriman multidrop &amp; konfirmasi terima</b><p>Barang dikirim dari depo TTK ke alamatmu; periksa pesanan dan gunakan fitur laporan jika terdapat kendala.</p></div>
                </div>
            </div>
        </section>

        <section class="lp-cta">
            <div class="lp-wrap">
                <div class="lp-cta-card">
                    <div>
                        <h2>Siap kulakan lebih hemat?</h2>
                        <p>Daftarkan usahamu sekarang. Membership mulai <?= e(rupiah($packages[0]['price'])) ?> untuk <?= (int) $packages[0]['months'] ?> bulan, pesan mulai 1 dus.</p>
                        <a class="lp-btn lp-btn-light" href="register.php">Daftar Sekarang <span>&rarr;</span></a>
                    </div>
                </div>
            </div>
        </section>
<?php if($showIntro){ include "includes/intro.php"; } ?>
        <script src="assets/js/landing.js?v=2"></script>
<?php include "includes/footer.php"; ?>
