<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Verifikasi Pembayaran";
$dashboard = true;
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
$tabs = array("semua" => "Semua", "pending" => "Menunggu", "approved" => "Disetujui", "rejected" => "Ditolak");
$count = array("semua" => 0, "pending" => 0, "approved" => 0, "rejected" => 0);
$dot = array("pending" => "low", "approved" => "ok", "rejected" => "empty");
$filter = "semua";
if(isset($_GET['filter']) && isset($tabs[$_GET['filter']])){
    $filter = $_GET['filter'];
}
$rows = array();
$approvedTotal = 0;
while($payment = mysqli_fetch_assoc($payments)){
    $count['semua'] = $count['semua'] + 1;
    if(isset($count[$payment['status']])){
        $count[$payment['status']] = $count[$payment['status']] + 1;
    }
    if($payment['status'] == "approved"){
        $approvedTotal = $approvedTotal + $payment['amount'];
    }
    if($filter == "semua" || $filter == $payment['status']){
        $rows[] = $payment;
    }
}
include "includes/header.php";
?>
        <div class="stat-row">
            <?php dashStat("Menunggu", $count['pending'], "key-low", "cek buktinya"); ?>
            <?php dashStat("Disetujui", $count['approved'], "key-ok", "sudah masuk"); ?>
            <?php dashStat("Ditolak", $count['rejected'], "key-empty", "bukti tidak sah"); ?>
            <?php dashStat("Dana disetujui", rupiah($approvedTotal), "key-ok", "total transfer"); ?>
        </div>
        <section class="panel">
            <?php dashTitle("Bukti pembayaran"); ?>
            <div class="panel-tools">
                <?php dashTabs("admin_payments.php", $tabs, $count, $filter); ?>
            </div>
            <div class="table-scroll">
                <table class="dash-table">
                    <thead>
                        <tr><th>Toko</th><th>Total pesanan</th><th>Ditransfer</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php if(count($rows) == 0){ ?>
                        <tr><td colspan="6" class="dash-empty">Belum ada pembayaran di bagian ini.</td></tr>
                    <?php } ?>
                    <?php foreach($rows as $payment){ ?>
                        <tr>
                            <td>
                                <div class="who">
                                    <div>
                                        <b><?= e($payment['business_name']) ?></b>
                                        <small>Pesanan #<?= $payment['order_id'] ?> &middot; <?= e($payment['payment_method']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= rupiah($payment['total']) ?></td>
                            <td><b><?= rupiah($payment['amount']) ?></b></td>
                            <td><a href="uploads/<?= e($payment['payment_proof']) ?>" target="_blank"><img class="proof-image" src="uploads/<?= e($payment['payment_proof']) ?>" alt="Bukti"></a></td>
                            <td><span class="key key-<?= isset($dot[$payment['status']]) ? $dot[$payment['status']] : "low" ?>"><?= isset($tabs[$payment['status']]) ? $tabs[$payment['status']] : e($payment['status']) ?></span></td>
                            <td>
                                <?php if($payment['status'] == "pending"){ ?>
                                    <form method="post" action="admin_payments.php?filter=<?= $filter ?>" class="row-actions">
                                        <input type="hidden" name="payment_id" value="<?= $payment['payment_id'] ?>">
                                        <button type="submit" name="status" value="approved" class="btn btn-primary btn-sm">Setujui</button>
                                        <button type="submit" name="status" value="rejected" class="btn btn-outline btn-sm btn-cancel">Tolak</button>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
<?php include "includes/footer.php"; ?>
