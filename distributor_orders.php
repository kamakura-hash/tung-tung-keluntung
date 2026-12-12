<?php
require_once "includes/init.php";
requireRole("distributor");
$title = "Distributor - Pesanan";
$error = "";
$success = "";
$truckLimit = 50; // kg: di bawah ini lewat 3PL (multi-drop), selebihnya truk distributor

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $orderId = (int) $_POST['order_id'];
    $action = $_POST['action'];
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE order_id = $orderId"));
    if($order && $action == "prepare" && $order['status'] == "Diteruskan"){
        $result = mysqli_query($conn, "SELECT order_items.qty, products.product_id, products.stock, products.weight_kg, products.brand
            FROM order_items JOIN products ON order_items.product_id = products.product_id
            WHERE order_items.order_id = $orderId AND order_items.status = 'diteruskan'");
        $items = array();
        $weight = 0;
        while($row = mysqli_fetch_assoc($result)){
            if($row['stock'] < $row['qty']){
                $error = "Stok " . $row['brand'] . " tidak cukup. Perbarui stok dulu.";
            }
            $weight = $weight + $row['qty'] * $row['weight_kg'];
            $items[] = $row;
        }
        if($error == ""){
            foreach($items as $item){
                $rest = (int) ($item['stock'] - $item['qty']);
                $productId = (int) $item['product_id'];
                mysqli_query($conn, "UPDATE products SET stock = $rest WHERE product_id = $productId");
            }
            $shipping = $weight < $truckLimit ? "3PL" : "Truk";
            mysqli_query($conn, "UPDATE orders SET status = 'Disiapkan', shipping = '$shipping' WHERE order_id = $orderId");
            $success = "Barang disiapkan. Berat " . $weight . " kg, dikirim lewat " . $shipping . ".";
        }
    } else if($order && $order['shipping'] == "Truk" && $action == "send" && $order['status'] == "Disiapkan"){
        mysqli_query($conn, "UPDATE orders SET status = 'Dikirim' WHERE order_id = $orderId");
        $success = "Pesanan dikirim.";
    } else if($order && $order['shipping'] == "Truk" && $action == "arrive" && $order['status'] == "Dikirim"){
        mysqli_query($conn, "UPDATE orders SET status = 'Tiba' WHERE order_id = $orderId");
        $success = "Pesanan sudah tiba di toko.";
    }
}
$orders = mysqli_query($conn, "SELECT orders.*, users.business_name FROM orders JOIN users ON orders.user_id = users.user_id
    WHERE orders.status != 'Menunggu' AND orders.status != 'Tidak diproses' ORDER BY orders.order_id DESC");
include "includes/header.php";
?>
        <div class="table-card">
            <table>
                <tr><th>No</th><th>Toko</th><th>Alamat</th><th>Barang</th><th>Pengiriman</th><th>Status</th><th>Aksi</th></tr>
                <?php if(mysqli_num_rows($orders) == 0){ ?>
                    <tr><td colspan="7">Belum ada pesanan masuk.</td></tr>
                <?php } ?>
                <?php while($order = mysqli_fetch_assoc($orders)){ ?>
                    <?php
                    $action = "";
                    $label = "";
                    if($order['status'] == "Diteruskan"){
                        $action = "prepare";
                        $label = "Konfirmasi & Siapkan";
                    } else if($order['shipping'] == "Truk" && $order['status'] == "Disiapkan"){
                        $action = "send";
                        $label = "Kirim dengan Truk";
                    } else if($order['shipping'] == "Truk" && $order['status'] == "Dikirim"){
                        $action = "arrive";
                        $label = "Tandai Tiba";
                    }
                    ?>
                    <tr>
                        <td>#<?= $order['order_id'] ?></td>
                        <td><?= e($order['business_name']) ?></td>
                        <td><?= e($order['address']) ?></td>
                        <td><?php $orderId = $order['order_id']; include "includes/order_items.php"; ?></td>
                        <td><?= e($order['shipping']) ?></td>
                        <td><span class="status-text"><?= e($order['status']) ?></span></td>
                        <td>
                            <?php if($action != ""){ ?>
                                <form method="post" action="distributor_orders.php">
                                    <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                    <input type="hidden" name="action" value="<?= $action ?>">
                                    <button type="submit" class="btn btn-primary btn-sm"><?= e($label) ?></button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
<?php include "includes/footer.php"; ?>
