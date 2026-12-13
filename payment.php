<?php
//Panggil session, koneksi database, dan fungsi-fungsi
require_once "includes/init.php";
requireRole("member");
$title = "Pembayaran";
$error = "";
//Siapa yang login dan pesanan mana yang mau dibayar
$userId = (int) $_SESSION['user_id'];
$orderId = 0;
//ID pesanan dari URL
if(isset($_GET['order_id'])){
    $orderId = (int) $_GET['order_id'];
}
//Pesanan dicari berdasarkan ID dan pemiliknya, jadi toko tidak bisa membayar pesanan orang lain. Konsepnya sama dengan PPT sesi 9, yaitu mengambil data pakai SELECT
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
//"ii": dua-duanya integer
mysqli_stmt_bind_param($stmt, "ii", $orderId, $userId);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

//Ditolak kalau pesanannya COD, sudah dibayar, atau sudah tidak berstatus Menunggu
if(!$order || $order['payment_method'] == "COD" || $order['payment_status'] != "belum bayar" || $order['status'] != "Menunggu"){
    header("Location: dashboard.php");
    exit();
}
//Tagihan penuh, kecuali DP yang cukup 30 persen. Dasarnya dari PPT sesi 7: operator hitung-hitungan
$due = $order['total'];
if($order['payment_method'] == "DP"){
    $due = $order['total'] * 30 / 100;
}
//Proses kirim bukti transfer. Bisa dilihat lagi di PPT sesi 8, materi validasi form di PHP
if($_SERVER['REQUEST_METHOD'] == "POST"){
    //Ambil nominal yang diketik
    $amount = trim($_POST['amount']);
    //Nominal harus angka dan tidak boleh kurang dari tagihan
    if(!isOnlyNumbers($amount)){
        $error = "Nominal transfer harus diisi dengan angka";
    } else if($amount < $due){
        $error = "Nominal transfer kurang dari tagihan";
    } else{
        //Upload foto bukti transfer
        $proof = saveUpload("proof", "proof_" . $orderId);
        if($proof == ""){
            $error = "Upload bukti transfer .jpg atau .png (maksimal 2MB)";
        } else{
            //Bukti lama yang belum diverifikasi dihapus, diganti yang baru. Masih ingat query DELETE di PPT sesi 9? Nah, itu dipakai di sini
            mysqli_query($conn, "DELETE FROM payments WHERE order_id = $orderId AND status = 'pending'");
            //Simpan data pembayaran. Admin yang nanti menyetujui atau menolak. Cara ini diajarkan di PPT sesi 9 tentang menambah data pakai INSERT
            $stmt = mysqli_prepare($conn, "INSERT INTO payments (order_id, amount, payment_proof) VALUES (?, ?, ?)");
            //Status pembayarannya otomatis pending dari database
            mysqli_stmt_bind_param($stmt, "iis", $orderId, $amount, $proof);
            mysqli_stmt_execute($stmt);
            //Kembali ke Pesanan Saya dengan pesan berhasil
            header("Location: dashboard.php?message=paid");
            exit();
        }
    }
}
include "includes/header.php";
?>
        <!--Rincian yang harus dibayar-->
        <div class="card">
            <p>Pesanan #<?= $orderId ?></p>
            <p>Total pesanan: <?= rupiah($order['total']) ?></p>
            <p>Yang harus ditransfer (<?= e($order['payment_method']) ?>): <span class="grand-total"><?= rupiah($due) ?></span></p>
        </div>
        <div class="card">
            <!--Form upload bukti, wajib pakai enctype multipart. Referensinya PPT sesi 2 bagian macam-macam tipe input form-->
            <form method="post" action="payment.php?order_id=<?= $orderId ?>" enctype="multipart/form-data">
                <label for="amount">Nominal Transfer</label>
                <input type="text" id="amount" name="amount">
                <label for="proof">Upload Bukti Transfer (.jpg / .png)</label>
                <input type="file" id="proof" name="proof">
                <button type="submit" class="btn btn-primary btn-sm">Kirim Pembayaran</button>
            </form>
        </div>
<?php include "includes/footer.php"; ?>
