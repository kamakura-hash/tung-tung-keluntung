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
    $item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT order_items.qty FROM order_items
        JOIN orders ON order_items.order_id = orders.order_id
        WHERE order_items.item_id = $itemId AND orders.user_id = $userId AND orders.status = 'Diterima' AND order_items.status = 'diteruskan'"));
    if(!$item){
        $error = "Barang yang dilaporkan tidak ditemukan.";
    } else if($type != "Kurang" && $type != "Rusak" && $type != "Tidak sesuai"){
        $error = "Pilih jenis masalah.";
    } else if(!isOnlyNumbers($qty) || $qty < 1 || $qty > $item['qty']){
        $error = "Jumlah bermasalah tidak sesuai jumlah pesanan.";
    } else if($description == ""){
        $error = "Keterangan harus diisi.";
    } else{
        $stmt = mysqli_prepare($conn, "INSERT INTO complaints (item_id, complaint_type, qty, description) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isis", $itemId, $type, $qty, $description);
        mysqli_stmt_execute($stmt);
        $success = "Laporan dikirim ke distributor.";
    }
}

$orders = mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $userId ORDER BY order_id DESC");
include "includes/header.php";
?>
        <div class="table-card">
            <table>
                <tr><th>No</th><th>Tanggal</th><th>Barang</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr>
                <?php if(mysqli_num_rows($orders) == 0){ ?>
                    <tr><td colspan="7">Belum ada pesanan.</td></tr>
                <?php } ?>
                <?php while($order = mysqli_fetch_assoc($orders)){ ?>
                    <?php
                    $orderId = $order['order_id'];
                    $waiting = mysqli_num_rows(mysqli_query($conn, "SELECT payment_id FROM payments WHERE order_id = $orderId AND status = 'pending'")) > 0;
                    ?>
                    <tr>
                        <td>#<?= $orderId ?></td>
                        <td><?= e($order['order_date']) ?></td>
                        <td><?php include "includes/order_items.php"; ?></td>
                        <td><?= rupiah($order['total']) ?></td>
                        <td>
                            <?= e($order['payment_method']) ?> - <?= e($order['payment_status']) ?>
                            <?php if($waiting){ echo "<br>(menunggu verifikasi)"; } ?>
                        </td>
                        <td><span class="status-text"><?= e($order['status']) ?></span></td>
                        <td>
                            <?php if($order['payment_method'] != "COD" && $order['payment_status'] == "belum bayar" && $order['status'] == "Menunggu"){ ?>
                                <a class="btn btn-outline btn-sm" href="payment.php?order_id=<?= $orderId ?>">Bayar</a>
                            <?php } ?>
                            <?php if($order['status'] == "Tiba"){ ?>
                                <form method="post" action="dashboard.php" onsubmit="return confirm('Barang sudah diperiksa dan diterima?')">
                                    <input type="hidden" name="receive_id" value="<?= $orderId ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Terima Barang</button>
                                </form>
                            <?php } ?>
                            <?php if($order['status'] == "Diterima"){ ?>
                                <a class="btn btn-outline btn-sm" href="dashboard.php?report=<?= $orderId ?>">Lapor Masalah</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

        <?php if(isset($_GET['report'])){ ?>
            <?php
            $reportId = (int) $_GET['report'];
            $items = mysqli_query($conn, "SELECT order_items.item_id, products.brand, products.product_name FROM order_items
                JOIN products ON order_items.product_id = products.product_id
                JOIN orders ON order_items.order_id = orders.order_id
                WHERE orders.order_id = $reportId AND orders.user_id = $userId AND orders.status = 'Diterima' AND order_items.status = 'diteruskan'");
            ?>
            <div class="card">
                <h3>Lapor Masalah Pesanan #<?= $reportId ?></h3>
                <form method="post" action="dashboard.php?report=<?= $reportId ?>">
                    <label for="item_id">Barang</label>
                    <select id="item_id" name="item_id">
                        <?php while($item = mysqli_fetch_assoc($items)){ ?>
                            <option value="<?= $item['item_id'] ?>"><?= e($item['brand'] . " " . $item['product_name']) ?></option>
                        <?php } ?>
                    </select>
                    <label for="complaint_type">Jenis Masalah</label>
                    <select id="complaint_type" name="complaint_type">
                        <option value="Kurang">Kurang</option>
                        <option value="Rusak">Rusak</option>
                        <option value="Tidak sesuai">Tidak sesuai</option>
                    </select>
                    <label for="qty">Jumlah Bermasalah</label>
                    <input type="number" id="qty" name="qty" min="1">
                    <label for="description">Keterangan</label>
                    <textarea id="description" name="description"></textarea>
                    <button type="submit" class="btn btn-primary btn-sm">Kirim Laporan</button>
                </form>
            </div>
        <?php } ?>

        <?php
        $complaints = mysqli_query($conn, "SELECT complaints.*, orders.order_id, products.brand FROM complaints
            JOIN order_items ON complaints.item_id = order_items.item_id
            JOIN orders ON order_items.order_id = orders.order_id
            JOIN products ON order_items.product_id = products.product_id
            WHERE orders.user_id = $userId ORDER BY complaints.complaint_id DESC");
        ?>
        <?php if(mysqli_num_rows($complaints) > 0){ ?>
            <h2>Laporan Saya</h2>
            <div class="table-card">
                <table>
                    <tr><th>Pesanan</th><th>Barang</th><th>Masalah</th><th>Keterangan</th><th>Penanganan</th><th>Status</th></tr>
                    <?php while($row = mysqli_fetch_assoc($complaints)){ ?>
                        <tr>
                            <td>#<?= $row['order_id'] ?></td>
                            <td><?= e($row['brand']) ?></td>
                            <td><?= e($row['complaint_type']) ?> (<?= $row['qty'] ?>)</td>
                            <td><?= e($row['description']) ?></td>
                            <td><?= e($row['resolution']) ?></td>
                            <td><?= e($row['status']) ?></td>
                        </tr>
                    <?php } ?>
                </table>
            </div>
        <?php } ?>
<?php include "includes/footer.php"; ?>
