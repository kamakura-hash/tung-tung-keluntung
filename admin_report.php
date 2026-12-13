<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Rekap";
$dashboard = true;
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
$mostStatus = 1;
foreach($perStatus as $amount){
    $mostStatus = max($mostStatus, $amount);
}
?>
        <div class="stat-row">
            <?php dashStat("Anggota aktif", $activeMembers, "key-ok", "membership berjalan"); ?>
            <?php dashStat("Nilai membership", rupiah($membershipValue), "key-low", "paket aktif"); ?>
            <?php dashStat("Nilai transaksi pembelian", rupiah($transactionValue), "key-ready", "pesanan diproses"); ?>
        </div>
        <div class="dash-columns">
            <section class="panel">
                <?php dashTitle("Laporan ketidaksesuaian", mysqli_num_rows($complaints)); ?>
                <div class="table-scroll">
                    <table class="dash-table">
                        <thead>
                            <tr><th>Barang</th><th>Masalah</th><th>Penanganan</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php if(mysqli_num_rows($complaints) == 0){ ?>
                            <tr><td colspan="4" class="dash-empty">Belum ada laporan.</td></tr>
                        <?php } ?>
                        <?php while($row = mysqli_fetch_assoc($complaints)){ ?>
                            <tr>
                                <td><b><?= e($row['brand']) ?></b><small>Pesanan #<?= $row['order_id'] ?></small>
                                    <a class="link-detail" href="laporan.php?id=<?= $row['complaint_id'] ?>">Lihat detail</a></td>
                                <td><?= e($row['complaint_type']) ?> (<?= $row['qty'] ?>)<small><?= e($row['description']) ?></small></td>
                                <td><?= $row['resolution'] == "" ? "-" : e($row['resolution']) ?></td>
                                <td><span class="key key-<?= $row['status'] == "Selesai" ? "ok" : "low" ?>"><?= e($row['status']) ?></span></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <div class="dash-right">
                <section class="panel">
                    <h2>Pesanan per status</h2>
                    <?php if(count($perStatus) == 0){ ?>
                        <p class="panel-foot">Belum ada pesanan.</p>
                    <?php } ?>
                    <?php foreach($perStatus as $status => $count){ ?>
                        <div class="batch-item batch-light">
                            <span><?= e($status) ?></span>
                            <b><?= $count ?></b>
                            <div class="batch-bar"><i style="width:<?= (int) ($count * 100 / $mostStatus) ?>%"></i></div>
                        </div>
                    <?php } ?>
                </section>
                <section class="panel panel-note">
                    <h2>Kinerja distributor</h2>
                    <ol class="ladder">
                        <li><span>Barang diteruskan</span><b><?= $forwarded ?></b></li>
                        <li><span>Sudah diterima anggota</span><b><?= $received ?></b></li>
                        <li><span>Laporan masalah</span><b><?= mysqli_num_rows($complaints) ?></b></li>
                    </ol>
                </section>
            </div>
        </div>
<?php include "includes/footer.php"; ?>
