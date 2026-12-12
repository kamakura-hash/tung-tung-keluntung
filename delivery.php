<?php
require_once "includes/init.php";
requireRole("3pl");
$title = "3PL - Pengiriman";
$success = "";
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $orderId = (int) $_POST['order_id'];
    if($_POST['action'] == "pickup"){
        mysqli_query($conn, "UPDATE orders SET status = 'Dikirim' WHERE order_id = $orderId AND shipping = '3PL' AND status = 'Disiapkan'");
        $success = "Barang sudah diambil dari distributor.";
    } else if($_POST['action'] == "arrive"){
        mysqli_query($conn, "UPDATE orders SET status = 'Tiba' WHERE order_id = $orderId AND shipping = '3PL' AND status = 'Dikirim'");
        $success = "Pesanan sudah tiba di toko.";
    }
}
$orders = mysqli_query($conn, "SELECT orders.*, users.business_name, users.phone FROM orders JOIN users ON orders.user_id = users.user_id
    WHERE orders.shipping = '3PL' ORDER BY orders.order_id DESC");
include "includes/header.php";
?>
        <div class="table-card">
            <table>
                <tr><th>No</th><th>Toko</th><th>Telepon</th><th>Alamat</th><th>Barang</th><th>Status</th><th>Aksi</th></tr>
                <?php if(mysqli_num_rows($orders) == 0){ ?>
                    <tr><td colspan="7">Belum ada kiriman.</td></tr>
                <?php } ?>
                <?php while($order = mysqli_fetch_assoc($orders)){ ?>
                    <tr>
                        <td>#<?= $order['order_id'] ?></td>
                        <td><?= e($order['business_name']) ?></td>
                        <td><?= e($order['phone']) ?></td>
                        <td><?= e($order['address']) ?></td>
                        <td><?php $orderId = $order['order_id']; include "includes/order_items.php"; ?></td>
                        <td><span class="status-text"><?= e($order['status']) ?></span></td>
                        <td>
                            <?php if($order['status'] == "Disiapkan" || $order['status'] == "Dikirim"){ ?>
                                <form method="post" action="delivery.php">
                                    <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                    <input type="hidden" name="action" value="<?= $order['status'] == "Disiapkan" ? "pickup" : "arrive" ?>">
                                    <button type="submit" class="btn btn-primary btn-sm"><?= $order['status'] == "Disiapkan" ? "Ambil Barang" : "Tandai Tiba" ?></button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
<?php include "includes/footer.php"; ?>
