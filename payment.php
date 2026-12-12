<?php
require_once "includes/init.php";
requireRole("member");
$title = "Pembayaran";
$error = "";
$userId = (int) $_SESSION['user_id'];
$orderId = 0;
if(isset($_GET['order_id'])){
    $orderId = (int) $_GET['order_id'];
}
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $orderId, $userId);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if(!$order || $order['payment_method'] == "COD" || $order['payment_status'] != "belum bayar" || $order['status'] != "Menunggu"){
    header("Location: dashboard.php");
    exit();
}
$due = $order['total'];
if($order['payment_method'] == "DP"){
    $due = $order['total'] * 30 / 100;
}
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $amount = trim($_POST['amount']);
    if(!isOnlyNumbers($amount)){
        $error = "Nominal transfer harus diisi dengan angka.";
    } else if($amount < $due){
        $error = "Nominal transfer kurang dari tagihan.";
    } else{
        $proof = saveUpload("proof", "proof_" . $orderId);
        if($proof == ""){
            $error = "Upload bukti transfer .jpg atau .png (maksimal 2MB).";
        } else{
            // bukti lama yang belum diverifikasi diganti dengan yang baru
            mysqli_query($conn, "DELETE FROM payments WHERE order_id = $orderId AND status = 'pending'");
            $stmt = mysqli_prepare($conn, "INSERT INTO payments (order_id, amount, payment_proof) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iis", $orderId, $amount, $proof);
            mysqli_stmt_execute($stmt);
            header("Location: dashboard.php?message=paid");
            exit();
        }
    }
}
include "includes/header.php";
?>
        <div class="card">
            <p>Pesanan #<?= $orderId ?></p>
            <p>Total pesanan: <?= rupiah($order['total']) ?></p>
            <p>Yang harus ditransfer (<?= e($order['payment_method']) ?>): <span class="grand-total"><?= rupiah($due) ?></span></p>
        </div>
        <div class="card">
            <form method="post" action="payment.php?order_id=<?= $orderId ?>" enctype="multipart/form-data">
                <label for="amount">Nominal Transfer</label>
                <input type="text" id="amount" name="amount">
                <label for="proof">Upload Bukti Transfer (.jpg / .png)</label>
                <input type="file" id="proof" name="proof">
                <button type="submit" class="btn btn-primary btn-sm">Kirim Pembayaran</button>
            </form>
        </div>
<?php include "includes/footer.php"; ?>
