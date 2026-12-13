<?php
//Page Pesanan Saya: lacak pesanan, batalkan, terima barang, dan lapor masalah
require_once "includes/init.php";
requireRole("member");
$title = "Pesanan Saya";
$error = "";
$success = "";
//ID toko yang sedang login
$userId = (int) $_SESSION['user_id'];

//Pesan sukses dibaca dari URL, misalnya sesudah membuat pesanan atau membayar. Code ini sama kayak materi PPT sesi 8 tentang kirim data form pakai GET dan POST
if(isset($_GET['message'])){
    if($_GET['message'] == "ordered"){
        $success = "Pesanan dibuat. Menunggu digabung dengan anggota lain";
    } else if($_GET['message'] == "paid"){
        $success = "Bukti pembayaran terkirim. Tunggu verifikasi Admin";
    }
}
//Aturan batal pesanan: masih Menunggu, belum bayar, masih di hari yang sama sebelum jam tutup,
//dan tidak ada bukti transfer yang sedang diperiksa. Materinya ada di PPT sesi 7, pas bahas percabangan if dan switch
function canCancel($conn, $order){
    //Ambil jam tutup dari functions.php
    global $deadlineHour;
    if($order['status'] != "Menunggu" || $order['payment_status'] != "belum bayar"){
        return false;
    }
    if($order['order_date'] != date("Y-m-d") || date("H") >= $deadlineHour){
        return false;
    }
    $orderId = (int) $order['order_id'];
    //Cek apakah ada bukti bayar yang masih diperiksa
    $result = mysqli_query($conn, "SELECT payment_id FROM payments WHERE order_id = $orderId AND status = 'pending'");
    //true kalau tidak ada
    return mysqli_num_rows($result) == 0;
}
//Proses button Batalkan. Dicek lagi di server, jadi tidak bisa diakali dari luar
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['cancel_id'])){
    $orderId = (int) $_POST['cancel_id'];
    //user_id ikut dicek supaya tidak bisa membatalkan pesanan toko lain
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE order_id = $orderId AND user_id = $userId"));
    if($order && canCancel($conn, $order)){
        mysqli_query($conn, "UPDATE orders SET status = 'Dibatalkan' WHERE order_id = $orderId");
        $success = "Pesanan #" . $orderId . " dibatalkan";
    } else{
        $error = "Pesanan ini sudah tidak bisa dibatalkan";
    }
}
//Toko menekan Terima Barang: status jadi Diterima, pembayaran lunas, tanggal terima dicatat. Ini pakai ilmu dari PPT sesi 9 soal mengubah data pakai UPDATE
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['receive_id'])){
    $orderId = (int) $_POST['receive_id'];
    $today = date("Y-m-d");
    mysqli_query($conn, "UPDATE orders SET status = 'Diterima', payment_status = 'lunas', received_date = '$today' WHERE order_id = $orderId AND user_id = $userId AND status = 'Tiba'");
    $success = "Penerimaan barang dicatat";
}
//Proses form laporan barang bermasalah
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['item_id'])){
    //Ambil semua isian form laporan
    $itemId = (int) $_POST['item_id'];
    $type = $_POST['complaint_type'];
    $qty = trim($_POST['qty']);
    $description = trim($_POST['description']);
    $reportDate = $_POST['report_date'];
    //Pastikan barangnya memang milik toko ini dan sudah sampai
    $item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT order_items.qty, orders.order_date FROM order_items JOIN orders ON order_items.order_id = orders.order_id WHERE order_items.item_id = $itemId AND orders.user_id = $userId AND orders.status IN ('Tiba', 'Diterima') AND order_items.status = 'diteruskan'"));
    //Validasi satu per satu: jenis masalah, jumlah, tanggal, dan keterangan. Konsepnya sama dengan PPT sesi 8, yaitu validasi form di PHP
    if(!$item){
        $error = "Barang yang dilaporkan tidak ditemukan";
    } else if($type != "Kurang" && $type != "Rusak" && $type != "Tidak sesuai"){
        $error = "Pilih jenis masalah";
    } else if(!isOnlyNumbers($qty) || $qty < 1 || $qty > $item['qty']){
        $error = "Jumlah bermasalah tidak sesuai jumlah pesanan";
    } else if(empty($reportDate) || $reportDate < $item['order_date'] || $reportDate > date("Y-m-d")){
        $error = "Tanggal laporan harus di antara tanggal pesan dan hari ini";
    } else if($description == ""){
        $error = "Keterangan harus diisi";
    } else{
        //Foto wajib untuk barang Rusak atau Tidak sesuai. Untuk Kurang boleh tanpa foto
        $photo = saveUpload("photo", "laporan_" . $itemId);
        //$chosen = user memilih file, walaupun bisa saja ditolak
        $chosen = isset($_FILES['photo']) && $_FILES['photo']['name'] != "";
        if($photo == "" && ($chosen || $type != "Kurang")){
            $error = "Upload foto bukti barang .jpg atau .png (maksimal 2MB)";
        } else{
            //Laporan disimpan, nanti dibaca distributor. Dasarnya dari PPT sesi 9: menambah data pakai INSERT
            $stmt = mysqli_prepare($conn, "INSERT INTO complaints (item_id, complaint_type, qty, description, photo, created_date) VALUES (?, ?, ?, ?, ?, ?)");
            //"isisss" sesuai urutan tipe data 6 kolomnya
            mysqli_stmt_bind_param($stmt, "isisss", $itemId, $type, $qty, $description, $photo, $reportDate);
            mysqli_stmt_execute($stmt);
            $success = "Laporan dikirim ke distributor";
        }
    }
}
$orders = array();
//Ambil semua pesanan toko ini, yang paling baru di atas. Bisa dilihat lagi di PPT sesi 9, materi mengambil data pakai SELECT
$result = mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $userId ORDER BY order_id DESC");
while($row = mysqli_fetch_assoc($result)){
    $orders[] = $row;
}
//Tentukan pesanan mana yang mau ditampilkan, dari URL
$selectedId = 0;
if(isset($_GET['order_id'])){
    $selectedId = (int) $_GET['order_id'];
}
if(isset($_GET['report'])){
    $selectedId = (int) $_GET['report'];
}
$order = null;
$options = array();
//Sekalian menyusun pilihan dropdown. Kalau tidak ada yang dipilih, pakai pesanan terbaru
foreach($orders as $row){
    $time = strtotime($row['order_date']);
    //Teks pilihan dropdown: nomor, tanggal, dan status
    $options[$row['order_id']] = "#" . $row['order_id'] . " - " . date("j", $time) . " " . monthName(date("F", $time)) . " - " . $row['status'];
    if($order == null || $row['order_id'] == $selectedId){
        $order = $row;
    }
}
//Ubah tanggal database jadi format seperti 13 Desember 2026
function dateText($date){
    //strtotime mengubah teks tanggal jadi angka waktu yang dipahami date()
    $time = strtotime($date);
    return date("j", $time) . " " . monthName(date("F", $time)) . " " . date("Y", $time);
}
$hideTitle = true;
include "includes/header.php";
?>
        <div class="track">
        <!--Belum punya pesanan sama sekali-->
        <?php if($order == null){ ?>
            <div class="card empty-orders">
                <img src="assets/img/kosong-pesanan.png" alt="">
                <h2>Belum ada pesanan</h2>
                <p>Setelah kamu memesan, status pembayaran dan pengiriman pesananmu muncul di sini</p>
            </div>
        <?php } else{ ?>
            <?php
            $orderId = $order['order_id'];
            $status = $order['status'];
            //Pesanan yang dibatalkan atau tidak diproses, alurnya berhenti di tengah
            $stopped = $status == "Dibatalkan" || $status == "Tidak diproses";
            //Ada bukti bayar yang belum diverifikasi atau tidak
            $waiting = mysqli_num_rows(mysqli_query($conn, "SELECT payment_id FROM payments WHERE order_id = $orderId AND status = 'pending'")) > 0;
            //Data toko untuk bagian alamat
            $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name, phone, business_name FROM users WHERE user_id = $userId"));
            //Urutan status pesanan dari awal sampai akhir. Posisi status sekarang dicari pakai looping. Masih ingat perulangan (looping) di PPT sesi 7? Nah, itu dipakai di sini
            $flow = array("Menunggu", "Diteruskan", "Disiapkan", "Di Depo", "Dikirim", "Tiba", "Diterima");
            $step = 0;
            for($i = 0; $i < count($flow); $i++){
                if($flow[$i] == $status){
                    $step = $i;
                }
            }
            //Bar di atas cuma 5 tahap, jadi 7 status dipetakan ke 5 tahap itu. Cara ini diajarkan di PPT sesi 7 tentang array
            $barSteps = array("Dipesan", "Diteruskan", "Di Depo", "Dikirim", "Diterima");
            $barLevels = array(1, 2, 2, 3, 4, 4, 5);
            $level = $barLevels[$step];
            //Judul dan penjelasan tiap tahap untuk riwayat pesanan
            $timeline = array(
                array("Pesanan dibuat", "Menunggu digabung dengan pesanan toko lain"),
                array("Diteruskan ke distributor", "MOQ tercapai, pesanan dikirim ke distributor"),
                array("Disiapkan", "Distributor sedang menyiapkan barang"),
                array("Di depo TTK", "Barang sudah di depo, menunggu diambil kurir ekspedisi"),
                array("Dikirim", "Kurir mengantar ke beberapa toko sekaligus, termasuk tokomu"),
                array("Tiba", "Barang sampai, periksa lalu tekan Terima Barang"),
                array("Diterima", "Barang sudah kamu terima")
            );
            //Kalau batal, riwayatnya dipotong jadi 2 tahap saja
            if($status == "Dibatalkan"){
                $timeline = array($timeline[0], array("Dibatalkan", "Pesanan ini kamu batalkan"));
                //$step = 1 supaya berhenti di tahap kedua
                $step = 1;
            } else if($status == "Tidak diproses"){
                $timeline = array($timeline[0], array("Tidak diproses", "MOQ atau pembayaran tidak terpenuhi"));
                $step = 1;
            }
            //Warna label status. Dua case yang ditumpuk berarti hasilnya sama. Referensinya PPT sesi 7 bagian percabangan if dan switch
            switch($status){
                case "Dibatalkan":
                case "Tidak diproses":
                    $badgeClass = " track-badge-off";
                    break;
                case "Diterima":
                    $badgeClass = " track-badge-done";
                    break;
                default:
                    $badgeClass = "";
                    break;
            }
            //Nama lengkap tiap cara bayar
            $methodNames = array("COD" => "COD (bayar di tempat)", "Transfer" => "Transfer penuh", "DP" => "DP 30%");
            ?>
            <?php if(count($orders) > 1){ ?>
                <div class="card">
                    <h3>Cari Pesanan</h3>
                    <!--Dropdown pindah pesanan, pakai method get supaya pilihannya ada di URL. Code ini sama kayak materi PPT sesi 8 tentang kapan pakai method GET-->
                    <form method="get" action="dashboard.php" class="track-find">
                        <?php dropdownBox("order_id", $options, $orderId); ?>
                        <button type="submit" class="btn btn-primary">Lihat Pesanan</button>
                    </form>
                </div>
            <?php } ?>
            <div class="card track-order">
                <div>
                    <!--Nomor pesanan dan label statusnya-->
                    <h2>Pesanan #<?= $orderId ?> <span class="track-badge<?= $badgeClass ?>"><?= e($status) ?></span></h2>
                    <p class="track-muted">Dibuat pada <?= dateText($order['order_date']) ?></p>
                </div>
                <div class="track-actions">
                    <!--Button yang muncul tergantung status: Bayar, Batalkan, Terima Barang, atau Lapor Masalah-->
                    <?php if($order['payment_method'] != "COD" && $order['payment_status'] == "belum bayar" && $status == "Menunggu"){ ?>
                        <a class="btn btn-primary btn-sm" href="payment.php?order_id=<?= $orderId ?>">Bayar</a>
                    <?php } ?>
                    <?php if(canCancel($conn, $order)){ ?>
                        <form method="post" action="dashboard.php?order_id=<?= $orderId ?>" onsubmit="return confirm('Batalkan pesanan #<?= $orderId ?>?')">
                            <input type="hidden" name="cancel_id" value="<?= $orderId ?>">
                            <button type="submit" class="btn btn-outline btn-sm btn-cancel">Batalkan</button>
                        </form>
                    <?php } ?>
                    <?php if($status == "Tiba"){ ?>
                        <form method="post" action="dashboard.php?order_id=<?= $orderId ?>" onsubmit="return confirm('Barang sudah diperiksa dan diterima?')">
                            <input type="hidden" name="receive_id" value="<?= $orderId ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Terima Barang</button>
                        </form>
                    <?php } ?>
                    <?php if($status == "Tiba" || $status == "Diterima"){ ?>
                        <a class="btn btn-outline btn-sm" href="dashboard.php?report=<?= $orderId ?>">Lapor Masalah</a>
                    <?php } ?>
                </div>
            </div>
            <?php if(!$stopped){ ?>
                <div class="card">
                    <h3>Progres Pesanan</h3>
                    <!--Lebar garis = level dikali 20 persen, karena ada 5 tahap-->
                    <div class="track-bar"><div style="width: <?= $level * 20 ?>%"></div></div>
                    <div class="track-steps">
                        <?php for($i = 0; $i < count($barSteps); $i++){ ?>
                            <div>
                                <!--Tahap yang sudah lewat diberi centang, yang belum diberi nomor-->
                                <span class="track-dot<?php if($i < $level){ echo " track-dot-done"; } ?>"><?= $i < $level ? "&#10003;" : $i + 1 ?></span>
                                <!--Nama tahapnya-->
                                <b><?= $barSteps[$i] ?></b>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
            <?php if(!$stopped){ ?>
                <div class="card">
                    <h3>Lacak Pengiriman</h3>
                    <!--Peta hanya ditampilkan untuk alamat Jabodetabek-->
                    <?php if(inJabodetabek($order['address'])){ ?>
                        <?php
                        //Titik di peta menyesuaikan status: depo, perjalanan dari depo ke toko, atau sudah di toko
                        if($status == "Dikirim"){
                            $place = "Diantar kurir dari depo ke tokomu";
                            $map = "saddr=" . urlencode($depot) . "&daddr=" . urlencode($order['address']);
                        } else if($status == "Tiba" || $status == "Diterima"){
                            $place = "Sudah sampai di tokomu";
                            $map = "q=" . urlencode($order['address']);
                        } else if($status == "Di Depo"){
                            $place = "Di depo TTK, menunggu kurir";
                            $map = "q=" . urlencode($depot);
                        } else{
                            $place = "Masih di distributor, nanti singgah di depo TTK";
                            $map = "q=" . urlencode($depot);
                        }
                        ?>
                        <p class="track-place"><b><?= $place ?></b></p>
                        <p class="track-muted">Depo: <?= e($depot) ?></p>
                        <p class="track-muted">Ke: <?= e($order['address']) ?></p>
                        <!--Google Maps ditempel pakai iframe. urlencode membuat alamat aman ditaruh di URL-->
                        <iframe class="track-map" src="https://maps.google.com/maps?<?= e($map) ?>&output=embed" title="Peta pengiriman pesanan #<?= $orderId ?>" loading="lazy"></iframe>
                        <p class="track-muted">Posisi diperkirakan dari status pesanan, bukan lokasi kurir secara langsung</p>
                    <?php } else{ ?>
                        <p class="track-muted">Peta pelacakan hanya tersedia untuk alamat di Jabodetabek</p>
                    <?php } ?>
                </div>
            <?php } ?>
            <div class="card">
                <h3>Riwayat Pesanan</h3>
                <!--Gambar riwayat ke bawah: titik, garis penghubung, judul, dan tanggalnya-->
                <?php for($i = 0; $i < count($timeline); $i++){ ?>
                    <?php
                    //Penanda tahap terakhir, supaya tidak digambar garis lagi di bawahnya
                    $last = $i == count($timeline) - 1;
                    $dotClass = $i <= $step ? " track-dot-done" : "";
                    if($stopped && $i == 1){
                        $dotClass = " track-dot-off";
                    }
                    ?>
                    <div class="track-line">
                        <div class="track-mark">
                            <!--Tanda silang kalau batal, centang kalau sudah lewat, nomor kalau belum-->
                            <span class="track-dot<?= $dotClass ?>"><?php if($stopped && $i == 1){ echo "&times;"; } else if($i <= $step){ echo "&#10003;"; } else{ echo $i + 1; } ?></span>
                            <?php if(!$last){ ?>
                                <div class="track-stem<?php if($i < $step){ echo " track-stem-done"; } ?>"></div>
                            <?php } ?>
                        </div>
                        <div class="track-text">
                            <b><?= $timeline[$i][0] ?></b>
                            <!--Label "Sekarang" di tahap yang sedang berjalan-->
                            <?php if($i == $step && !$last){ ?><span class="track-now">Sekarang</span><?php } ?>
                            <p><?= $timeline[$i][1] ?></p>
                            <?php if($i == 0){ ?>
                                <small><?= dateText($order['order_date']) ?></small>
                            <?php } else if($i == 6 && $order['received_date'] != ""){ ?>
                                <small><?= dateText($order['received_date']) ?></small>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div class="card">
                <h3>Barang Pesanan</h3>
                <?php
                //Ambil barang di pesanan ini lengkap dengan nama dan foto produknya. Materinya ada di PPT sesi 9, pas bahas JOIN antar table
                $items = mysqli_query($conn, "SELECT order_items.*, products.brand, products.product_name, products.unit, products.image FROM order_items JOIN products ON order_items.product_id = products.product_id WHERE order_items.order_id = $orderId");
                //Hitung jenis barangnya
                $itemCount = mysqli_num_rows($items);
                ?>
                <!--Barang yang batal diberi keterangan alasannya-->
                <?php while($item = mysqli_fetch_assoc($items)){ ?>
                    <div class="track-item">
                        <img src="assets/img/produk/<?= e($item['image']) ?>" alt="">
                        <div class="track-item-name">
                            <b><?= e($item['brand']) ?> <?= e($item['product_name']) ?></b>
                            <p class="track-muted">Jumlah: <?= $item['qty'] ?> <?= e($item['unit']) ?></p>
                            <?php if($item['status'] == "batal"){ ?>
                                <p class="status-text">Tidak diproses: MOQ atau pembayaran tidak terpenuhi</p>
                            <?php } ?>
                        </div>
                        <div class="track-price">
                            <b><?= rupiah($item['price']) ?></b>
                            <p class="track-muted"><?= rupiah($item['price'] * $item['qty']) ?> total</p>
                        </div>
                    </div>
                <?php } ?>
                <div class="track-total">
                    <span><?= $itemCount ?> jenis barang</span>
                    <b>Total: <?= rupiah($order['total']) ?></b>
                </div>
            </div>
            <div class="track-two">
                <div class="card">
                    <!--Alamat tujuan dan data penerima-->
                    <h3>Alamat Pengiriman</h3>
                    <p><b><?= e($user['business_name']) ?></b></p>
                    <p><?= e($user['name']) ?></p>
                    <p><?= e($order['address']) ?></p>
                    <p class="track-muted"><?= e($user['phone']) ?></p>
                    <p class="track-muted">Cara kirim: kurir ekspedisi dari depo TTK</p>
                </div>
                <div class="card">
                    <!--Info cara bayar, status bayar, dan nilai DP kalau ada-->
                    <h3>Pembayaran</h3>
                    <p><b><?= e($methodNames[$order['payment_method']]) ?></b></p>
                    <p>Status: <?= e($order['payment_status']) ?></p>
                    <?php if($waiting){ ?>
                        <p class="status-text">Menunggu verifikasi Admin</p>
                    <?php } ?>
                    <?php if($order['payment_method'] == "DP"){ ?>
                        <!--DP dihitung 30 persen dari total-->
                        <p class="track-muted">DP: <?= rupiah($order['total'] * 30 / 100) ?></p>
                    <?php } ?>
                    <p class="track-muted">Total: <?= rupiah($order['total']) ?></p>
                </div>
            </div>
            <div class="card track-help">
                <h3>Butuh bantuan dengan pesananmu?</h3>
                <p class="track-muted">Lihat cara belanja atau tambah pesanan baru</p>
                <a class="btn btn-outline btn-sm" href="bantuan.php">Buka Bantuan</a>
                <a class="btn btn-outline btn-sm" href="index.php#produk-hari-ini">Pesan Lagi</a>
            </div>
        <?php } ?>
        <!--Form lapor masalah baru muncul setelah button Lapor Masalah diklik (ada ?report di URL)-->
        <?php if(isset($_GET['report'])){ ?>
            <?php
            $reportId = (int) $_GET['report'];
            //Yang bisa dilaporkan cuma barang yang benar-benar diteruskan dan sudah sampai
            $items = mysqli_query($conn, "SELECT order_items.item_id, products.brand, products.product_name FROM order_items JOIN products ON order_items.product_id = products.product_id JOIN orders ON order_items.order_id = orders.order_id WHERE orders.order_id = $reportId AND orders.user_id = $userId AND orders.status IN ('Tiba', 'Diterima') AND order_items.status = 'diteruskan'");
            ?>
            <div class="card">
                <h3>Lapor Masalah Pesanan #<?= $reportId ?></h3>
                <!--Form laporan, bisa upload foto. Ini pakai ilmu dari PPT sesi 2 soal macam-macam tipe input form-->
                <form method="post" action="dashboard.php?report=<?= $reportId ?>" enctype="multipart/form-data">
                    <label for="item_id">Barang</label>
                    <?php
                    $itemList = array();
                    //Susun pilihan barang: item_id jadi value, nama produk jadi tulisannya
                    while($item = mysqli_fetch_assoc($items)){
                        $itemList[$item['item_id']] = $item['brand'] . " " . $item['product_name'];
                    }
                    dropdownBox("item_id", $itemList);
                    ?>
                    <label for="complaint_type">Jenis Masalah</label>
                    <?php dropdownBox("complaint_type", array("Kurang" => "Kurang", "Rusak" => "Rusak", "Tidak sesuai" => "Tidak sesuai")); ?>
                    <label for="qty">Jumlah Bermasalah</label>
                    <input type="number" id="qty" name="qty" min="1" required>
                    <label for="report_date">Tanggal Laporan</label>
                    <input type="date" id="report_date" name="report_date" value="<?= date("Y-m-d") ?>" max="<?= date("Y-m-d") ?>" required>
                    <label for="description">Keterangan</label>
                    <textarea id="description" name="description" required></textarea>
                    <label for="photo">Foto Bukti (.jpg / .png, wajib jika rusak atau tidak sesuai)</label>
                    <input type="file" id="photo" name="photo">
                    <button type="submit" class="btn btn-primary btn-sm">Kirim Laporan</button>
                </form>
            </div>
        <?php } ?>
        <?php
        //Riwayat laporan toko beserta status penanganan dari distributor. Konsepnya sama dengan PPT sesi 9, yaitu JOIN antar table
        $complaints = mysqli_query($conn, "SELECT complaints.*, orders.order_id, products.brand, products.product_name, products.unit, products.image FROM complaints JOIN order_items ON complaints.item_id = order_items.item_id JOIN orders ON order_items.order_id = orders.order_id JOIN products ON order_items.product_id = products.product_id WHERE orders.user_id = $userId ORDER BY complaints.complaint_id DESC");
        ?>
        <?php if(mysqli_num_rows($complaints) > 0){ ?>
            <?php while($row = mysqli_fetch_assoc($complaints)){ ?>
                <!--Warna label berbeda kalau laporannya sudah selesai-->
                <?php $badge = $row['status'] == "Selesai" ? " track-badge-done" : ""; ?>
                <div class="card">
                    <div class="track-report-head">
                        <h3>Laporan Pesanan #<?= $row['order_id'] ?></h3>
                        <span class="track-badge<?= $badge ?>"><?= e($row['status']) ?></span>
                    </div>
                    <div class="track-item">
                        <img src="assets/img/produk/<?= e($row['image']) ?>" alt="">
                        <div class="track-item-name">
                            <b><?= e($row['brand']) ?> <?= e($row['product_name']) ?></b>
                            <p class="track-muted"><?= e($row['complaint_type']) ?>, <?= $row['qty'] ?> <?= e($row['unit']) ?></p>
                            <p><?= e($row['description']) ?></p>
                            <?php if($row['resolution'] != ""){ ?>
                                <p class="track-muted">Penanganan: <?= e($row['resolution']) ?></p>
                            <?php } ?>
                        </div>
                        <a class="link-detail" href="laporan.php?id=<?= $row['complaint_id'] ?>">Lihat detail</a>
                    </div>
                </div>
            <?php } ?>
        <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
