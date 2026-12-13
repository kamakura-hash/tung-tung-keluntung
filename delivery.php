<?php
require_once "includes/init.php";
requireRole("3pl");
$title = "Kurir - Pengiriman";
$success = "";
if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['action'] == "pickup"){
        // satu kali jalan: semua barang yang ada di depo diambil sekaligus
        mysqli_query($conn, "UPDATE orders SET status = 'Dikirim' WHERE status = 'Di Depo'");
        $success = "Barang diambil dari depo. Antar sesuai urutan titik di bawah.";
    } else if($_POST['action'] == "arrive"){
        $orderId = (int) $_POST['order_id'];
        mysqli_query($conn, "UPDATE orders SET status = 'Tiba' WHERE order_id = $orderId AND status = 'Dikirim'");
        $success = "Pesanan sudah tiba di toko.";
    }
}

$query = "SELECT orders.*, users.business_name, users.phone FROM orders JOIN users ON orders.user_id = users.user_id";
$waiting = mysqli_query($conn, $query . " WHERE orders.status = 'Di Depo' ORDER BY orders.order_id ASC");
$onRoad = mysqli_query($conn, $query . " WHERE orders.status = 'Dikirim' ORDER BY orders.order_id ASC");
$done = mysqli_query($conn, $query . " WHERE orders.status = 'Tiba' OR orders.status = 'Diterima' ORDER BY orders.order_id DESC");

// rute multidrop di Google Maps: depo lalu tiap toko secara berurutan
$drops = array();
while($row = mysqli_fetch_assoc($onRoad)){
    $drops[] = $row;
}
$route = "https://www.google.com/maps/dir/" . urlencode($depot);
foreach($drops as $drop){
    $route = $route . "/" . urlencode($drop['address']);
}
include "includes/header.php";
?>
        <h2>Menunggu di depo</h2>
        <div class="table-card">
            <table>
                <tr><th>No</th><th>Toko</th><th>Alamat</th><th>Barang</th></tr>
                <?php if(mysqli_num_rows($waiting) == 0){ ?>
                    <tr><td colspan="4">Tidak ada barang di depo.</td></tr>
                <?php } ?>
                <?php while($order = mysqli_fetch_assoc($waiting)){ ?>
                    <tr>
                        <td>#<?= $order['order_id'] ?></td>
                        <td><?= e($order['business_name']) ?></td>
                        <td><?= e($order['address']) ?></td>
                        <td><?php $orderId = $order['order_id']; include "includes/order_items.php"; ?></td>
                    </tr>
                <?php } ?>
            </table>
        </div>
        <?php if(mysqli_num_rows($waiting) > 0){ ?>
            <form method="post" action="delivery.php" class="pickup-form">
                <input type="hidden" name="action" value="pickup">
                <button type="submit" class="btn btn-primary">Ambil Semua &amp; Berangkat</button>
            </form>
        <?php } ?>

        <h2>Rute multidrop</h2>
        <div class="table-card">
            <table>
                <tr><th>Titik</th><th>No</th><th>Toko</th><th>Telepon</th><th>Alamat</th><th>Barang</th><th>Aksi</th></tr>
                <?php if(count($drops) == 0){ ?>
                    <tr><td colspan="7">Belum ada barang yang sedang diantar.</td></tr>
                <?php } ?>
                <?php for($i = 0; $i < count($drops); $i++){ ?>
                    <?php $order = $drops[$i]; ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>#<?= $order['order_id'] ?></td>
                        <td><?= e($order['business_name']) ?></td>
                        <td><?= e($order['phone']) ?></td>
                        <td><?= e($order['address']) ?></td>
                        <td><?php $orderId = $order['order_id']; include "includes/order_items.php"; ?></td>
                        <td>
                            <form method="post" action="delivery.php">
                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                <input type="hidden" name="action" value="arrive">
                                <button type="submit" class="btn btn-primary btn-sm">Tandai Tiba</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
        <?php if(count($drops) > 0){ ?>
            <div class="pickup-form">
                <a class="btn btn-outline" href="<?= e($route) ?>" target="_blank">Buka Rute di Google Maps</a>
                <p class="track-muted">Berangkat dari depo: <?= e($depot) ?></p>
            </div>
        <?php } ?>

        <h2>Sudah diantar</h2>
        <div class="table-card">
            <table>
                <tr><th>No</th><th>Toko</th><th>Alamat</th><th>Status</th></tr>
                <?php if(mysqli_num_rows($done) == 0){ ?>
                    <tr><td colspan="4">Belum ada.</td></tr>
                <?php } ?>
                <?php while($order = mysqli_fetch_assoc($done)){ ?>
                    <tr>
                        <td>#<?= $order['order_id'] ?></td>
                        <td><?= e($order['business_name']) ?></td>
                        <td><?= e($order['address']) ?></td>
                        <td><span class="status-text"><?= e($order['status']) ?></span></td>
                    </tr>
                <?php } ?>
            </table>
        </div>
<?php include "includes/footer.php"; ?>
