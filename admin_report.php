<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Rekap";
$dashboard = true;
//Semua angka rekap dihitung langsung dari database, jadi selalu terbaru
$today = date("Y-m-d");
$memberList = array();
//Anggota aktif dihitung per orang: user_id dijadikan key supaya yang beli 2 kali tidak dihitung dobel. Bisa dilihat lagi di PPT sesi 7, materi array
$result = mysqli_query($conn, "SELECT user_id FROM memberships WHERE status = 'active' AND end_date >= '$today'");
while($row = mysqli_fetch_assoc($result)){
    //Key yang sama akan tertimpa, jadi satu orang cuma terhitung sekali
    $memberList[$row['user_id']] = $row['user_id'];
}
$activeMembers = count($memberList);
$membershipValue = 0;
//Total uang dari membership yang aktif
$result = mysqli_query($conn, "SELECT price FROM memberships WHERE status = 'active'");
while($row = mysqli_fetch_assoc($result)){
    $membershipValue = $membershipValue + $row['price'];
}
$transactionValue = 0;
$perStatus = array();
//Hitung jumlah pesanan per status. Nilai transaksi tidak menghitung yang menunggu atau batal. Masih ingat operator hitung-hitungan di PPT sesi 7? Nah, itu dipakai di sini
$result = mysqli_query($conn, "SELECT status, total FROM orders");

while($row = mysqli_fetch_assoc($result)){
    $status = $row['status'];
    if(!isset($perStatus[$status])){
        $perStatus[$status] = 0;
    }
    //Tambah 1 untuk status ini
    $perStatus[$status]++;
    if($status != "Menunggu" && $status != "Tidak diproses" && $status != "Dibatalkan"){
        $transactionValue = $transactionValue + $row['total'];
    }
}
//Jumlah barang yang diteruskan dan yang sudah diterima, untuk melihat kinerja distributor. Cara ini diajarkan di PPT sesi 9 tentang JOIN antar table
$forwarded = mysqli_num_rows(mysqli_query($conn, "SELECT item_id FROM order_items WHERE status = 'diteruskan'"));
$received = mysqli_num_rows(mysqli_query($conn, "SELECT order_items.item_id FROM order_items JOIN orders ON order_items.order_id = orders.order_id WHERE order_items.status = 'diteruskan' AND orders.status = 'Diterima'"));
//Daftar laporan masalah dari toko
$complaints = mysqli_query($conn, "SELECT complaints.*, order_items.order_id, products.brand FROM complaints JOIN order_items ON complaints.item_id = order_items.item_id JOIN products ON order_items.product_id = products.product_id ORDER BY complaints.complaint_id DESC");
include "includes/header.php";
//Cari angka status terbesar, dipakai sebagai patokan panjang bar grafik
$mostStatus = 1;
foreach($perStatus as $amount){
    //max mengambil angka yang lebih besar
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
                    <!--Table laporan ketidaksesuaian. Referensinya PPT sesi 2 bagian membuat table di HTML-->
                    <table class="dash-table">
                        <thead>
                            <tr><th>Barang</th><th>Masalah</th><th>Penanganan</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php if(mysqli_num_rows($complaints) == 0){ ?>
                            <tr><td colspan="4" class="dash-empty">Belum ada laporan</td></tr>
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
                        <p class="panel-foot">Belum ada pesanan</p>
                    <?php } ?>
                    <!--Grafik bar sederhana: lebarnya dibandingkan dengan status yang paling banyak. Code ini sama kayak materi PPT sesi 7 tentang perulangan (looping)-->
                    <?php foreach($perStatus as $status => $count){ ?>
                        <div class="batch-item batch-light">
                            <span><?= e($status) ?></span>
                            <b><?= $count ?></b>
                            <!--Lebar bar = jumlah dibagi yang terbanyak, dikali 100-->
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
