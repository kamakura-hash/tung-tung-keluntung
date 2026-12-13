<?php
require_once "includes/init.php";
requireRole("member");
$title = "Pesanan Saya";
$error = "";
$success = "";
$userId = (int) $_SESSION['user_id'];
if(isset($_GET['message'])){
    if($_GET['message'] == "ordered"){
        $success = "Pesanan dibuat. Menunggu digabung dengan anggota lain.";
    } else if($_GET['message'] == "paid"){
        $success = "Bukti pembayaran terkirim. Tunggu verifikasi Admin.";
    }
}

// boleh batal selama pesanan gabungan belum ditutup dan belum ada uang yang dikirim
function canCancel($conn, $order){
    global $deadlineHour;
    if($order['status'] != "Menunggu" || $order['payment_status'] != "belum bayar"){
        return false;
    }
    if($order['order_date'] != date("Y-m-d") || date("H") >= $deadlineHour){
        return false;
    }
    $orderId = (int) $order['order_id'];
    $result = mysqli_query($conn, "SELECT payment_id FROM payments WHERE order_id = $orderId AND status = 'pending'");
    return mysqli_num_rows($result) == 0;
}

// batalkan pesanan sendiri
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['cancel_id'])){
    $orderId = (int) $_POST['cancel_id'];
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE order_id = $orderId AND user_id = $userId"));
    if($order && canCancel($conn, $order)){
        mysqli_query($conn, "UPDATE orders SET status = 'Dibatalkan' WHERE order_id = $orderId");
        $success = "Pesanan #" . $orderId . " dibatalkan.";
    } else{
        $error = "Pesanan ini sudah tidak bisa dibatalkan";
    }
}

// konfirmasi barang diterima
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['receive_id'])){
    $orderId = (int) $_POST['receive_id'];
    $today = date("Y-m-d");
    mysqli_query($conn, "UPDATE orders SET status = 'Diterima', payment_status = 'lunas', received_date = '$today'
        WHERE order_id = $orderId AND user_id = $userId AND status = 'Tiba'");
    $success = "Penerimaan barang dicatat.";
}

// laporan barang kurang / rusak / tidak sesuai
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['item_id'])){
    $itemId = (int) $_POST['item_id'];
    $type = $_POST['complaint_type'];
    $qty = trim($_POST['qty']);
    $description = trim($_POST['description']);
    $reportDate = $_POST['report_date'];
    $item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT order_items.qty, orders.order_date FROM order_items
        JOIN orders ON order_items.order_id = orders.order_id
        WHERE order_items.item_id = $itemId AND orders.user_id = $userId AND orders.status IN ('Tiba', 'Diterima') AND order_items.status = 'diteruskan'"));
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
        $photo = saveUpload("photo", "laporan_" . $itemId);
        $chosen = isset($_FILES['photo']) && $_FILES['photo']['name'] != "";
        // barang rusak atau tidak sesuai wajib difoto; barang kurang boleh tanpa foto
        if($photo == "" && ($chosen || $type != "Kurang")){
            $error = "Upload foto bukti barang .jpg atau .png (maksimal 2MB)";
        } else{
            $stmt = mysqli_prepare($conn, "INSERT INTO complaints (item_id, complaint_type, qty, description, photo, created_date) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isisss", $itemId, $type, $qty, $description, $photo, $reportDate);
            mysqli_stmt_execute($stmt);
            $success = "Laporan dikirim ke distributor.";
        }
    }
}

// semua pesanan milik member, yang terbaru paling atas
$orders = array();
$result = mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $userId ORDER BY order_id DESC");
while($row = mysqli_fetch_assoc($result)){
    $orders[] = $row;
}

// pesanan yang sedang dilihat
$selectedId = 0;
if(isset($_GET['order_id'])){
    $selectedId = (int) $_GET['order_id'];
}
if(isset($_GET['report'])){
    $selectedId = (int) $_GET['report'];
}
$order = null;
$options = array();
foreach($orders as $row){
    $time = strtotime($row['order_date']);
    $options[$row['order_id']] = "#" . $row['order_id'] . " - " . date("j", $time) . " " . monthName(date("F", $time)) . " - " . $row['status'];
    if($order == null || $row['order_id'] == $selectedId){
        $order = $row;
    }
}

function dateText($date){
    $time = strtotime($date);
    return date("j", $time) . " " . monthName(date("F", $time)) . " " . date("Y", $time);
}

$hideTitle = true;
include "includes/header.php";
?>
        <div class="track">
        <?php if($order == null){ ?>
            <div class="card empty-orders">
                <img src="assets/img/kosong-pesanan.png" alt="">
                <h2>Belum ada pesanan</h2>
                <p>Setelah kamu memesan, status pembayaran dan pengiriman pesananmu muncul di sini.</p>
            </div>
        <?php } else{ ?>
            <?php
            $orderId = $order['order_id'];
            $status = $order['status'];
            $stopped = $status == "Dibatalkan" || $status == "Tidak diproses";
            $waiting = mysqli_num_rows(mysqli_query($conn, "SELECT payment_id FROM payments WHERE order_id = $orderId AND status = 'pending'")) > 0;
            $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name, phone, business_name FROM users WHERE user_id = $userId"));

            // urutan status dari dipesan sampai diterima
            $flow = array("Menunggu", "Diteruskan", "Disiapkan", "Di Depo", "Dikirim", "Tiba", "Diterima");
            $step = 0;
            for($i = 0; $i < count($flow); $i++){
                if($flow[$i] == $status){
                    $step = $i;
                }
            }
            // bar di atas hanya punya 5 titik
            $barSteps = array("Dipesan", "Diteruskan", "Di Depo", "Dikirim", "Diterima");
            $barLevels = array(1, 2, 2, 3, 4, 4, 5);
            $level = $barLevels[$step];
            $timeline = array(
                array("Pesanan dibuat", "Menunggu digabung dengan pesanan toko lain."),
                array("Diteruskan ke distributor", "MOQ tercapai, pesanan dikirim ke distributor."),
                array("Disiapkan", "Distributor sedang menyiapkan barang."),
                array("Di depo TTK", "Barang sudah di depo, menunggu diambil kurir ekspedisi."),
                array("Dikirim", "Kurir mengantar ke beberapa toko sekaligus, termasuk tokomu."),
                array("Tiba", "Barang sampai, periksa lalu tekan Terima Barang."),
                array("Diterima", "Barang sudah kamu terima.")
            );
            if($status == "Dibatalkan"){
                $timeline = array($timeline[0], array("Dibatalkan", "Pesanan ini kamu batalkan."));
                $step = 1;
            } else if($status == "Tidak diproses"){
                $timeline = array($timeline[0], array("Tidak diproses", "MOQ atau pembayaran tidak terpenuhi."));
                $step = 1;
            }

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
            $methodNames = array("COD" => "COD (bayar di tempat)", "Transfer" => "Transfer penuh", "DP" => "DP 30%");
            ?>
            <?php if(count($orders) > 1){ ?>
                <div class="card">
                    <h3>Cari Pesanan</h3>
                    <form method="get" action="dashboard.php" class="track-find">
                        <?php dropdownBox("order_id", $options, $orderId); ?>
                        <button type="submit" class="btn btn-primary">Lihat Pesanan</button>
                    </form>
                </div>
            <?php } ?>

            <div class="card track-order">
                <div>
                    <h2>Pesanan #<?= $orderId ?> <span class="track-badge<?= $badgeClass ?>"><?= e($status) ?></span></h2>
                    <p class="track-muted">Dibuat pada <?= dateText($order['order_date']) ?></p>
                </div>
                <div class="track-actions">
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
                    <div class="track-bar"><div style="width: <?= $level * 20 ?>%"></div></div>
                    <div class="track-steps">
                        <?php for($i = 0; $i < count($barSteps); $i++){ ?>
                            <div>
                                <span class="track-dot<?php if($i < $level){ echo " track-dot-done"; } ?>"><?= $i < $level ? "&#10003;" : $i + 1 ?></span>
                                <b><?= $barSteps[$i] ?></b>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>

            <?php if(!$stopped){ ?>
                <div class="card">
                    <h3>Lacak Pengiriman</h3>
                    <?php if(inJabodetabek($order['address'])){ ?>
                        <?php
                        // Google Maps: rute saat diantar kurir, selain itu satu titik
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
                        <iframe class="track-map" src="https://maps.google.com/maps?<?= e($map) ?>&output=embed" title="Peta pengiriman pesanan #<?= $orderId ?>" loading="lazy"></iframe>
                        <p class="track-muted">Posisi diperkirakan dari status pesanan, bukan lokasi kurir secara langsung.</p>
                    <?php } else{ ?>
                        <p class="track-muted">Peta pelacakan hanya tersedia untuk alamat di Jabodetabek.</p>
                    <?php } ?>
                </div>
            <?php } ?>

            <div class="card">
                <h3>Riwayat Pesanan</h3>
                <?php for($i = 0; $i < count($timeline); $i++){ ?>
                    <?php
                    $last = $i == count($timeline) - 1;
                    $dotClass = $i <= $step ? " track-dot-done" : "";
                    if($stopped && $i == 1){
                        $dotClass = " track-dot-off";
                    }
                    ?>
                    <div class="track-line">
                        <div class="track-mark">
                            <span class="track-dot<?= $dotClass ?>"><?php if($stopped && $i == 1){ echo "&times;"; } else if($i <= $step){ echo "&#10003;"; } else{ echo $i + 1; } ?></span>
                            <?php if(!$last){ ?>
                                <div class="track-stem<?php if($i < $step){ echo " track-stem-done"; } ?>"></div>
                            <?php } ?>
                        </div>
                        <div class="track-text">
                            <b><?= $timeline[$i][0] ?></b>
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
                $items = mysqli_query($conn, "SELECT order_items.*, products.brand, products.product_name, products.unit, products.image FROM order_items
                    JOIN products ON order_items.product_id = products.product_id WHERE order_items.order_id = $orderId");
                $itemCount = mysqli_num_rows($items);
                ?>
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
                    <h3>Alamat Pengiriman</h3>
                    <p><b><?= e($user['business_name']) ?></b></p>
                    <p><?= e($user['name']) ?></p>
                    <p><?= e($order['address']) ?></p>
                    <p class="track-muted"><?= e($user['phone']) ?></p>
                    <p class="track-muted">Cara kirim: kurir ekspedisi dari depo TTK</p>
                </div>
                <div class="card">
                    <h3>Pembayaran</h3>
                    <p><b><?= e($methodNames[$order['payment_method']]) ?></b></p>
                    <p>Status: <?= e($order['payment_status']) ?></p>
                    <?php if($waiting){ ?>
                        <p class="status-text">Menunggu verifikasi Admin</p>
                    <?php } ?>
                    <?php if($order['payment_method'] == "DP"){ ?>
                        <p class="track-muted">DP: <?= rupiah($order['total'] * 30 / 100) ?></p>
                    <?php } ?>
                    <p class="track-muted">Total: <?= rupiah($order['total']) ?></p>
                </div>
            </div>

            <div class="card track-help">
                <h3>Butuh bantuan dengan pesananmu?</h3>
                <p class="track-muted">Lihat cara belanja atau tambah pesanan baru.</p>
                <a class="btn btn-outline btn-sm" href="bantuan.php">Buka Bantuan</a>
                <a class="btn btn-outline btn-sm" href="index.php#produk-hari-ini">Pesan Lagi</a>
            </div>
        <?php } ?>

        <?php if(isset($_GET['report'])){ ?>
            <?php
            $reportId = (int) $_GET['report'];
            $items = mysqli_query($conn, "SELECT order_items.item_id, products.brand, products.product_name FROM order_items
                JOIN products ON order_items.product_id = products.product_id
                JOIN orders ON order_items.order_id = orders.order_id
                WHERE orders.order_id = $reportId AND orders.user_id = $userId AND orders.status IN ('Tiba', 'Diterima') AND order_items.status = 'diteruskan'");
            ?>
            <div class="card">
                <h3>Lapor Masalah Pesanan #<?= $reportId ?></h3>
                <form method="post" action="dashboard.php?report=<?= $reportId ?>" enctype="multipart/form-data">
                    <label for="item_id">Barang</label>
                    <?php
                    $itemList = array();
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
        $complaints = mysqli_query($conn, "SELECT complaints.*, orders.order_id, products.brand, products.product_name, products.unit, products.image FROM complaints
            JOIN order_items ON complaints.item_id = order_items.item_id
            JOIN orders ON order_items.order_id = orders.order_id
            JOIN products ON order_items.product_id = products.product_id
            WHERE orders.user_id = $userId ORDER BY complaints.complaint_id DESC");
        ?>
        <?php if(mysqli_num_rows($complaints) > 0){ ?>
            <?php while($row = mysqli_fetch_assoc($complaints)){ ?>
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
