<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Rekap";
$today = date("Y-m-d");

$memberList = array();
$result = mysqli_query($conn, "SELECT user_id FROM memberships WHERE status = 'active' AND end_date >= '$today'");
while($row = mysqli_fetch_assoc($result)){
    $memberList[$row['user_id']] = $row['user_id'];
}
$activeMembers = count($memberList);

$membershipValue = 0;
$result = mysqli_query($conn, "SELECT price FROM memberships WHERE status = 'active'");
while($row = mysqli_fetch_assoc($result)){
    $membershipValue = $membershipValue + $row['price'];
}

$transactionValue = 0;
$perStatus = array();
$result = mysqli_query($conn, "SELECT status, total FROM orders");
while($row = mysqli_fetch_assoc($result)){
    $status = $row['status'];
    if(!isset($perStatus[$status])){
        $perStatus[$status] = 0;
    }
    $perStatus[$status]++;
    if($status != "Menunggu" && $status != "Tidak diproses" && $status != "Dibatalkan"){
        $transactionValue = $transactionValue + $row['total'];
    }
}

// kinerja distributor: barang yang diteruskan, yang sudah diterima, dan yang dilaporkan
$forwarded = mysqli_num_rows(mysqli_query($conn, "SELECT item_id FROM order_items WHERE status = 'diteruskan'"));
$received = mysqli_num_rows(mysqli_query($conn, "SELECT order_items.item_id FROM order_items
    JOIN orders ON order_items.order_id = orders.order_id WHERE order_items.status = 'diteruskan' AND orders.status = 'Diterima'"));
$complaints = mysqli_query($conn, "SELECT complaints.*, order_items.order_id, products.brand FROM complaints
    JOIN order_items ON complaints.item_id = order_items.item_id
    JOIN products ON order_items.product_id = products.product_id ORDER BY complaints.complaint_id DESC");
include "includes/header.php";
?>
        <div class="doctor-grid">
            <div class="card"><p>Anggota aktif</p><h2><?= $activeMembers ?></h2></div>
            <div class="card"><p>Nilai membership</p><h2><?= rupiah($membershipValue) ?></h2></div>
            <div class="card"><p>Nilai transaksi pembelian</p><h2><?= rupiah($transactionValue) ?></h2></div>
        </div>
        <h2>Pesanan per Status</h2>
        <div class="table-card">
            <table>
                <tr><th>Status</th><th>Jumlah</th></tr>
                <?php foreach($perStatus as $status => $count){ ?>
                    <tr><td><?= e($status) ?></td><td><?= $count ?></td></tr>
                <?php } ?>
            </table>
        </div>
        <h2>Kinerja Distributor</h2>
        <div class="table-card">
            <table>
                <tr><th>Barang diteruskan</th><th>Sudah diterima anggota</th><th>Jumlah laporan masalah</th></tr>
                <tr><td><?= $forwarded ?></td><td><?= $received ?></td><td><?= mysqli_num_rows($complaints) ?></td></tr>
            </table>
        </div>
        <h2>Laporan Ketidaksesuaian</h2>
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
<?php include "includes/footer.php"; ?>
