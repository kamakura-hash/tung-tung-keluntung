<?php
//Panggil session, koneksi database, dan fungsi-fungsi
require_once "includes/init.php";
//Home ini untuk toko dan tamu. Admin dan distributor dialihkan ke page kerja masing-masing. Referensinya PPT sesi 7 bagian percabangan if dan switch
if(userRole() == "admin"){
    header("Location: admin_members.php");
    exit();
} else if(userRole() == "distributor"){
    header("Location: distributor_orders.php");
    exit();
}
$title = "Tung Tung Keluntung";
//Nama hari ini, dipakai untuk mencocokkan jadwal
$today = date("l");
//Produk hari ini: products digabung ke categories lalu ke schedules, difilter sesuai nama hari sekarang. Code ini sama kayak materi PPT sesi 9 tentang JOIN antar table
$products = mysqli_query($conn, "SELECT products.*, categories.category_name FROM products JOIN categories ON products.category_id = categories.category_id JOIN schedules ON categories.category_id = schedules.category_id WHERE schedules.day_name = '$today' ORDER BY products.product_name ASC");
//Array untuk menampung jadwal seminggu
$week = array();
$todayCategory = null;
//Susun jadwal 7 hari ke depan, mulai dari hari ini. Materinya ada di PPT sesi 7, pas bahas perulangan (looping)
for($i = 0; $i < 7; $i++){
    //time() ditambah sekian hari (dalam detik) untuk dapat nama harinya
    $day = date("l", time() + $i * 24 * 60 * 60);
    //Cari kategori yang dijual di hari itu
    $category = mysqli_fetch_assoc(mysqli_query($conn, "SELECT categories.* FROM categories JOIN schedules ON categories.category_id = schedules.category_id WHERE schedules.day_name = '$day'"));
    //Kategori hari pertama disimpan terpisah, dipakai di card "Dijual hari ini"
    if($category && $i == 0){
        $todayCategory = $category;
    }
    //Hari yang ada jadwalnya dimasukkan ke array, hari ini diberi tulisan khusus
    if($category){
        $category['day'] = $i == 0 ? "Hari ini, " . dayName($day) : dayName($day);
        //$week[] menambah data baru di akhir array
        $week[] = $category;
    }
}
//Isi 3 slide banner disimpan di array, nanti ditampilkan oleh includes/slideshow.php. Ini pakai ilmu dari PPT sesi 7 soal array
$slides = array();
$packages = membershipPackages();
//Slide 1: ajakan membership, harganya diambil dari daftar paket
$slides[] = array("title" => "Gabung Membership Dulu",
    "text" => "Checkout hanya untuk anggota. Mulai " . rupiah($packages[0]['price']) . " untuk " . $packages[0]['months'] . " bulan",
    "button" => "Lihat Paket", "link" => "paket.php", "image" => "");
//Slide 2 dan 3: banner promo
$slides[] = array("link" => "promo", "url" => "katalog.php", "image" => "banner-weekend.jpg", "label" => "Promo Weekend TTK",
    "discount" => "32%", "date" => "Jumat - Minggu, 18 - 20 Desember 2026", "note" => "Berlaku untuk semua member TTK");
$slides[] = array("link" => "promo", "url" => "katalog.php?category_id=4", "image" => "banner-segitiga.jpg", "label" => "Promo Spesial Grosir",
    "discount" => "15%", "date" => "18 - 20 Desember 2026", "note" => "Tepung Segitiga Biru Bogasari 1 kg, khusus member TTK");
//Pop up sambutan cuma untuk tamu yang baru pertama datang (atau kalau URL-nya pakai ?intro). Konsepnya sama dengan PPT sesi 7, yaitu session
$showIntro = !isLoggedIn() && (!isset($_SESSION['intro_seen']) || isset($_GET['intro']));
//Tandai supaya pop up tidak muncul lagi selama session masih ada
$_SESSION['intro_seen'] = true;
$packages = membershipPackages();
//Dua kondisi yang menentukan tampilan card info: masih jam pesan atau tidak, dan sudah member atau belum
$isOpen = date("H") < $deadlineHour;
$isActiveMember = isLoggedIn() && hasActiveMembership($conn, $_SESSION['user_id']);
//Home tidak pakai judul, tapi pakai slideshow
$hideTitle = true;
$heroFile = "includes/slideshow.php";
include "includes/header.php";
?>
        <!--Card info pemesanan hari ini. Warna dan tulisannya berubah kalau sudah tutup-->
        <div class="hero-card">
            <p class="hero-status<?php if(!$isOpen){ echo " hero-status-closed"; } ?>">
                <!--Tulisannya dipilih pakai ternary sesuai jam sekarang-->
                <?= $isOpen ? "Pemesanan hari ini dibuka sampai jam " . $deadlineHour . ".00" : "Pemesanan hari ini sudah ditutup, buka lagi jam 00.00" ?>
            </p>
            <div class="hero-grid">
                <div class="hero-item">
                    <span>Dijual hari ini</span>
                    <!--Kategori hari ini, atau "Tidak ada jadwal" kalau kosong-->
                    <b><?= $todayCategory ? e($todayCategory['category_name']) : "Tidak ada jadwal" ?></b>
                </div>
                <div class="hero-item">
                    <span>Jam pesan</span>
                    <b>00.00 - <?= $deadlineHour ?>.00 WIB</b>
                </div>
                <div class="hero-item">
                    <span>Membership</span>
                    <!--Sudah member tampil "Sudah aktif", belum member diarahkan ke page paket-->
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
            <!--Tiga langkah singkat cara belanja-->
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
                    <!--Tanggal dan jam sekarang-->
                    <?= dayName($today) ?>, <?= date("j") ?> <?= monthName(date("F")) ?> <?= date("Y") ?> &middot; Jam <?= date("H.i") ?> WIB
                </p>
            </div>
            <div class="day-grid">
                <!--Satu card untuk tiap hari. Kalau diklik, buka katalog sesuai kategorinya. Dasarnya dari PPT sesi 4: menyusun layout pakai grid-->
                <?php foreach($week as $number => $category){ ?>
                    <!--Card pertama (hari ini) diberi class khusus supaya menonjol-->
                    <a class="day-card<?php if($number == 0){ echo " day-card-today"; } ?>" href="katalog.php?category_id=<?= $category['category_id'] ?>">
                        <span class="day-name"><?= $category['day'] ?></span>
                        <span class="day-category"><?= e($category['category_name']) ?></span>
                        <img src="assets/img/kategori/<?= e($category['image']) ?>" alt="<?= e($category['category_name']) ?>">
                        <span class="day-arrow">&rarr;</span>
                    </a>
                <?php } ?>
                <!--Card terakhir untuk melihat semua kategori-->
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
            <!--Selama masih ada baris produk, tampilkan satu card. Bisa dilihat lagi di PPT sesi 11, materi menampilkan data dari database-->
            <?php while($product = mysqli_fetch_assoc($products)){ ?>
                <?php include "includes/product_card.php"; ?>
            <?php } ?>
        </div>
<!--Pop up sambutan baru dipasang kalau syaratnya terpenuhi-->
<?php if($showIntro){ include "includes/intro.php"; } ?>
<?php include "includes/footer.php"; ?>
