<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Verifikasi Pembayaran";
$success = "";
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $paymentId = (int) $_POST['payment_id'];
    $status = $_POST['status'];
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT payments.order_id, orders.payment_method FROM payments
        JOIN orders ON payments.order_id = orders.order_id
        WHERE payments.payment_id = $paymentId AND payments.status = 'pending' AND orders.status = 'Menunggu'"));
    if($row && ($status == "approved" || $status == "rejected")){
        mysqli_query($conn, "UPDATE payments SET status = '$status' WHERE payment_id = $paymentId");
        if($status == "approved"){
            $paymentStatus = $row['payment_method'] == "DP" ? "DP dibayar" : "lunas";
            $orderId = (int) $row['order_id'];
            mysqli_query($conn, "UPDATE orders SET payment_status = '$paymentStatus' WHERE order_id = $orderId");
        }
        $success = "Status pembayaran diperbarui.";
    }
}
$payments = mysqli_query($conn, "SELECT payments.*, orders.payment_method, orders.total, users.business_name FROM payments
    JOIN orders ON payments.order_id = orders.order_id
    JOIN users ON orders.user_id = users.user_id ORDER BY payments.payment_id DESC");
include "includes/header.php";
?>
        <div class="table-card">
            <table>
                <tr><th>ID</th><th>Pesanan</th><th>Toko</th><th>Cara</th><th>Total Pesanan</th><th>Ditransfer</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
                <?php if(mysqli_num_rows($payments) == 0){ ?>
                    <tr><td colspan="9">Belum ada pembayaran.</td></tr>
                <?php } ?>
                <?php while($payment = mysqli_fetch_assoc($payments)){ ?>
                    <tr>
                        <td><?= $payment['payment_id'] ?></td>
                        <td>#<?= $payment['order_id'] ?></td>
                        <td><?= e($payment['business_name']) ?></td>
                        <td><?= e($payment['payment_method']) ?></td>
                        <td><?= rupiah($payment['total']) ?></td>
                        <td><?= rupiah($payment['amount']) ?></td>
                        <td><a href="uploads/<?= e($payment['payment_proof']) ?>" target="_blank"><img class="proof-image" src="uploads/<?= e($payment['payment_proof']) ?>" alt="Bukti"></a></td>
                        <td><span class="status-text"><?= e($payment['status']) ?></span></td>
                        <td>
                            <?php if($payment['status'] == "pending"){ ?>
                                <form method="post" action="admin_payments.php">
                                    <input type="hidden" name="payment_id" value="<?= $payment['payment_id'] ?>">
                                    <select name="status">
                                        <option value="approved">approved</option>
                                        <option value="rejected">rejected</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
<?php include "includes/footer.php"; ?>
