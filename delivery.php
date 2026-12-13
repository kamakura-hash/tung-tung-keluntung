<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Pengiriman";
$dashboard = true;
$success = "";
//Dua aksi pengiriman, dibedakan lewat input hidden "action". Dasarnya dari PPT sesi 8: kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['action'] == "pickup"){
        //pickup: semua barang di depo diserahkan ke kurir sekaligus. Bisa dilihat lagi di PPT sesi 9, materi mengubah data pakai UPDATE
        mysqli_query($conn, "UPDATE orders SET status = 'Dikirim' WHERE status = 'Di Depo'");
        $success = "Barang diserahkan ke kurir ekspedisi";
    //arrive: satu pesanan ditandai sudah tiba di toko
    } else if($_POST['action'] == "arrive"){
        //ID pesanan yang ditandai tiba
        $orderId = (int) $_POST['order_id'];
        mysqli_query($conn, "UPDATE orders SET status = 'Tiba' WHERE order_id = $orderId AND status = 'Dikirim'");
        $success = "Pesanan sudah tiba di toko";
    }
}
//Query dasarnya sama, tinggal ditambah kondisi status yang berbeda. Masih ingat JOIN antar table di PPT sesi 9? Nah, itu dipakai di sini
$query = "SELECT orders.*, users.business_name, users.phone FROM orders JOIN users ON orders.user_id = users.user_id";
$waiting = mysqli_query($conn, $query . " WHERE orders.status = 'Di Depo' ORDER BY orders.order_id ASC");
$onRoad = mysqli_query($conn, $query . " WHERE orders.status = 'Dikirim' ORDER BY orders.order_id ASC");
$done = mysqli_query($conn, $query . " WHERE orders.status = 'Tiba' OR orders.status = 'Diterima' ORDER BY orders.order_id DESC");
//Barang yang di jalan disimpan ke array, urutannya jadi titik antar kurir
$drops = array();
while($row = mysqli_fetch_assoc($onRoad)){
    $drops[] = $row;
}
//Susun link rute Google Maps: berangkat dari depo, lalu lewat alamat tiap toko (multidrop). Cara ini diajarkan di PPT sesi 7 tentang perulangan (looping)
$route = "https://www.google.com/maps/dir/" . urlencode($depot);
foreach($drops as $drop){
    //Tiap alamat disambung ke link rute
    $route = $route . "/" . urlencode($drop['address']);
}
//Hitung jumlah barisnya
$waitCount = mysqli_num_rows($waiting);
$doneCount = mysqli_num_rows($done);
include "includes/header.php";
?>
        <div class="stat-row">
            <?php dashStat("Menunggu di depo", $waitCount, "key-low", "belum diambil kurir"); ?>
            <?php dashStat("Sedang diantar", count($drops), "key-road", "titik antar"); ?>
            <?php dashStat("Sudah diantar", $doneCount, "key-ok", "sampai di toko"); ?>
        </div>
        <div class="dash-columns dash-equal">
            <div>
                <section class="panel">
                    <?php dashTitle("Rute multidrop", count($drops) . " titik"); ?>
                    <div class="table-scroll">
                        <!--Table titik antar beserta button Tandai Tiba. Referensinya PPT sesi 2 bagian membuat table di HTML-->
                        <table class="dash-table">
                            <thead>
                                <tr><th>Titik</th><th>Toko</th><th>Barang</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                            <?php if(count($drops) == 0){ ?>
                                <tr><td colspan="4" class="dash-empty">Belum ada barang yang sedang diantar</td></tr>
                            <?php } ?>
                            <?php for($i = 0; $i < count($drops); $i++){ ?>
                                <?php $order = $drops[$i]; ?>
                                <tr>
                                    <td><b><?= $i + 1 ?></b></td>
                                    <td>
                                        <b><?= e($order['business_name']) ?></b>
                                        <small>#<?= $order['order_id'] ?> &middot; <?= e($order['address']) ?></small>
                                        <small><?= e($order['phone']) ?></small>
                                    </td>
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
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="panel">
                    <h2>Sudah diantar <span><?= $doneCount ?></span></h2>
                    <div class="table-scroll">
                        <!--Table pesanan yang sudah sampai-->
                        <table class="dash-table">
                            <thead>
                                <tr><th>Toko</th><th>Alamat</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                            <?php if($doneCount == 0){ ?>
                                <tr><td colspan="3" class="dash-empty">Belum ada</td></tr>
                            <?php } ?>
                            <?php while($order = mysqli_fetch_assoc($done)){ ?>
                                <tr>
                                    <td><b><?= e($order['business_name']) ?></b><small>#<?= $order['order_id'] ?></small></td>
                                    <td><?= e($order['address']) ?></td>
                                    <td><span class="key key-<?= $order['status'] == "Diterima" ? "ok" : "road" ?>"><?= e($order['status']) ?></span></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="dash-right">
                <section class="panel">
                    <h2>Menunggu di depo <span><?= $waitCount ?></span></h2>
                    <?php if($waitCount == 0){ ?>
                        <p class="panel-foot">Tidak ada barang di depo</p>
                    <?php } ?>
                    <!--Daftar pesanan yang masih menunggu di depo-->
                    <?php while($order = mysqli_fetch_assoc($waiting)){ ?>
                        <div class="need">
                            <div>
                                <b><?= e($order['business_name']) ?></b>
                                <small>#<?= $order['order_id'] ?> &middot; <?= e($order['address']) ?></small>
                                <small><?php $orderId = $order['order_id']; include "includes/order_items.php"; ?></small>
                            </div>
                        </div>
                    <?php } ?>
                    <?php if($waitCount > 0){ ?>
                        <!--Satu button untuk menyerahkan semuanya ke kurir-->
                        <form method="post" action="delivery.php" class="pickup-form">
                            <input type="hidden" name="action" value="pickup">
                            <button type="submit" class="btn btn-primary">Serahkan Semua ke Kurir</button>
                        </form>
                    <?php } ?>
                </section>
                <section class="panel panel-note">
                    <h2>Rute untuk kurir</h2>
                    <p>Berangkat dari depo: <?= e($depot) ?></p>
                    <!--Urutan alamat untuk dibaca kurir-->
                    <ol class="ladder">
                        <?php for($i = 0; $i < count($drops); $i++){ ?>
                            <li><span><?= $i + 1 ?>. <?= e($drops[$i]['address']) ?></span></li>
                        <?php } ?>
                    </ol>
                    <?php if(count($drops) > 0){ ?>
                        <a class="btn btn-primary" href="<?= e($route) ?>" target="_blank">Buka Rute di Google Maps</a>
                    <?php } ?>
                </section>
            </div>
        </div>
<?php include "includes/footer.php"; ?>
