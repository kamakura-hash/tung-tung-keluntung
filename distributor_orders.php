<?php
require_once "includes/init.php";
requireRole("distributor");
$title = "Distributor - Pesanan";
$dashboard = true;
$error = "";
$success = "";

//Dua aksi distributor: Siapkan dan Kirim ke Depo. Code ini sama kayak materi PPT sesi 8 tentang kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $orderId = (int) $_POST['order_id'];
    $action = $_POST['action'];
    //Ambil pesanannya dulu untuk dicek statusnya
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE order_id = $orderId"));
    //Siapkan hanya bisa untuk pesanan yang statusnya Diteruskan
    if($order && $action == "prepare" && $order['status'] == "Diteruskan"){
        $result = mysqli_query($conn, "SELECT order_items.qty, products.product_id, products.stock, products.weight_kg, products.brand FROM order_items JOIN products ON order_items.product_id = products.product_id WHERE order_items.order_id = $orderId AND order_items.status = 'diteruskan'");
        $items = array();
        $weight = 0;
        //Cek stok tiap barang sekaligus menjumlahkan berat totalnya (qty dikali berat). Materinya ada di PPT sesi 7, pas bahas operator hitung-hitungan
        while($row = mysqli_fetch_assoc($result)){
            if($row['stock'] < $row['qty']){
                $error = "Stok " . $row['brand'] . " tidak cukup. Perbarui stok dulu";
            }
            $weight = $weight + $row['qty'] * $row['weight_kg'];
            $items[] = $row;
        }
        //Kalau semua stok cukup, stok dikurangi lalu status jadi Disiapkan. Ini pakai ilmu dari PPT sesi 9 soal mengubah data pakai UPDATE
        if($error == ""){
            foreach($items as $item){
                //Sisa stok = stok sekarang dikurangi jumlah pesanan
                $rest = (int) ($item['stock'] - $item['qty']);
                $productId = (int) $item['product_id'];
                mysqli_query($conn, "UPDATE products SET stock = $rest WHERE product_id = $productId");
            }
            //Status pindah ke Disiapkan. 3PL artinya pakai kurir pihak ketiga
            mysqli_query($conn, "UPDATE orders SET status = 'Disiapkan', shipping = '3PL' WHERE order_id = $orderId");
            $success = "Barang disiapkan. Berat " . $weight . " kg, kirim ke depo TTK";
        }
    //Kirim ke Depo: status pindah ke Di Depo, selanjutnya urusan Admin dan kurir
    } else if($order && $action == "send" && $order['status'] == "Disiapkan"){
        mysqli_query($conn, "UPDATE orders SET status = 'Di Depo', shipping = '3PL' WHERE order_id = $orderId");
        $success = "Barang dikirim ke depo TTK. Selanjutnya diambil kurir ekspedisi";
    }
}
//Nama tampilan, warna, dan tab untuk tiap status. Konsepnya sama dengan PPT sesi 7, yaitu array
$statusText = array("Diteruskan" => "Perlu disiapkan", "Disiapkan" => "Siap ke depo", "Di Depo" => "Di depo",
    "Dikirim" => "Diantar kurir", "Tiba" => "Tiba di toko", "Diterima" => "Selesai");
$statusDot = array("Diteruskan" => "todo", "Disiapkan" => "ready", "Di Depo" => "depo",
    "Dikirim" => "road", "Tiba" => "road", "Diterima" => "done");
$tabs = array("semua" => "Semua", "todo" => "Perlu disiapkan", "ready" => "Siap ke depo", "depo" => "Di depo",
    "road" => "Diantar", "done" => "Selesai");
$filter = "semua";
if(isset($_GET['filter']) && isset($tabs[$_GET['filter']])){
    $filter = $_GET['filter'];
}
$search = "";
if(isset($_GET['q'])){
    $search = trim($_GET['q']);
}
//Pesanan yang belum diteruskan atau sudah batal tidak perlu dilihat distributor. Dasarnya dari PPT sesi 9: JOIN antar table
$result = mysqli_query($conn, "SELECT orders.*, users.business_name FROM orders JOIN users ON orders.user_id = users.user_id WHERE orders.status != 'Menunggu' AND orders.status != 'Tidak diproses' AND orders.status != 'Dibatalkan' ORDER BY orders.order_id DESC");
$count = array("semua" => 0, "todo" => 0, "ready" => 0, "depo" => 0, "road" => 0, "done" => 0);
$urgent = array();
$others = array();
//Hitung per kelompok, saring sesuai tab dan pencarian. continue melewati status yang tidak dikenal. Bisa dilihat lagi di PPT sesi 7, materi perulangan (looping)
while($row = mysqli_fetch_assoc($result)){
    if(!isset($statusDot[$row['status']])){
        continue;
    }
    $group = $statusDot[$row['status']];
    $count['semua'] = $count['semua'] + 1;
    $count[$group] = $count[$group] + 1;
    //Tampil kalau cocok dengan tab DAN pencarian
    if(($filter == "semua" || $filter == $group)
        && ($search == "" || stripos($row['business_name'] . " #" . $row['order_id'] . " " . $row['address'], $search) !== false)){
        //Yang masih harus dikerjakan ditaruh paling atas lewat array_merge
        if($group == "todo" || $group == "ready"){
            $urgent[] = $row;
        } else{
            $others[] = $row;
        }
    }
}
//Gabungkan dua daftar jadi satu
$rows = array_merge($urgent, $others);
//Total tiap produk yang harus disiapkan. SUM dan GROUP BY menjumlahkan produk yang sama
$needs = mysqli_query($conn, "SELECT products.brand, products.product_name, products.unit, products.stock, SUM(order_items.qty) AS qty FROM order_items JOIN orders ON order_items.order_id = orders.order_id JOIN products ON order_items.product_id = products.product_id WHERE orders.status = 'Diteruskan' AND order_items.status = 'diteruskan' GROUP BY products.product_id, products.brand, products.product_name, products.unit, products.stock ORDER BY qty DESC");
include "includes/header.php";
?>
        <div class="stat-row">
            <div class="stat"><p>Perlu disiapkan</p><b><?= $count['todo'] ?></b><span class="key key-low">tunggu kamu</span></div>
            <div class="stat"><p>Siap ke depo</p><b><?= $count['ready'] ?></b><span class="key key-ready">belum dikirim</span></div>
            <div class="stat"><p>Di depo</p><b><?= $count['depo'] ?></b><span class="key key-depo">tunggu kurir</span></div>
            <div class="stat"><p>Diantar</p><b><?= $count['road'] ?></b><span class="key key-road">ke toko</span></div>
            <div class="stat"><p>Selesai</p><b><?= $count['done'] ?></b><span class="key key-ok">diterima</span></div>
        </div>
        <div class="dash-columns">
            <section class="panel">
                <?php dashTitle("Pesanan masuk", $count['semua']); ?>
                <div class="panel-tools">
                    <div class="filter-tabs">
                        <?php foreach($tabs as $key => $label){ ?>
                            <a href="distributor_orders.php?filter=<?= $key ?>"<?php if($filter == $key){ echo ' class="filter-active"'; } ?>><?= $label ?> <span><?= $count[$key] ?></span></a>
                        <!--Cetak satu tab, lengkap dengan jumlah pesanannya-->
                        <?php } ?>
                    </div>
                    <form method="get" action="distributor_orders.php" class="dash-search">
                        <input type="hidden" name="filter" value="<?= $filter ?>">
                        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari toko atau nomor">
                        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
                    </form>
                </div>
                <div class="table-scroll">
                    <!--Table pesanan masuk. Masih ingat membuat table di HTML di PPT sesi 2? Nah, itu dipakai di sini-->
                    <table class="dash-table">
                        <thead>
                            <tr><th>Toko</th><th>Barang</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                        <?php if(count($rows) == 0){ ?>
                            <tr><td colspan="4" class="dash-empty"><?= $count['semua'] == 0 ? "Belum ada pesanan masuk. Pesanan muncul di sini setelah Admin meneruskannya" : "Tidak ada pesanan yang cocok" ?></td></tr>
                        <?php } ?>
                        <?php foreach($rows as $order){ ?>
                            <?php
                            $action = "";
                            $label = "";
                            //Button mengikuti status pesanan
                            if($order['status'] == "Diteruskan"){
                                $action = "prepare";
                                $label = "Konfirmasi & Siapkan";
                            } else if($order['status'] == "Disiapkan"){
                                $action = "send";
                                $label = "Kirim ke Depo";
                            }
                            //Hitung berat pesanan ini, barang yang batal tidak ikut
                            $orderId = (int) $order['order_id'];
                            //Berat total satu pesanan, dipakai untuk info pengiriman
                            $weight = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(order_items.qty * products.weight_kg) AS kg FROM order_items JOIN products ON order_items.product_id = products.product_id WHERE order_items.order_id = $orderId AND order_items.status != 'batal'"));
                            ?>
                            <tr>
                                <td>
                                    <div class="who">
                                        <div>
                                            <b><?= e($order['business_name']) ?></b>
                                            <small>#<?= $orderId ?> &middot; <?= e($order['address']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php include "includes/order_items.php"; ?><small><?= (float) $weight['kg'] ?> kg</small></td>
                                <td><span class="key key-<?= $statusDot[$order['status']] ?>"><?= $statusText[$order['status']] ?></span></td>
                                <td>
                                    <?php if($action != ""){ ?>
                                        <form method="post" action="distributor_orders.php?filter=<?= $filter ?>">
                                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                            <input type="hidden" name="action" value="<?= $action ?>">
                                            <button type="submit" class="btn btn-primary btn-sm"><?= e($label) ?></button>
                                        </form>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
                <p class="panel-foot">Menampilkan <?= count($rows) ?> dari <?= $count['semua'] ?> pesanan</p>
            </section>
            <div class="dash-right">
                <section class="panel">
                    <h2>Harus disiapkan</h2>
                    <?php if(mysqli_num_rows($needs) == 0){ ?>
                        <p class="panel-foot">Tidak ada barang yang menunggu disiapkan</p>
                    <?php } ?>
                    <?php while($need = mysqli_fetch_assoc($needs)){ ?>
                        <!--Barang yang stoknya kurang diberi peringatan-->
                        <div class="need">
                            <div>
                                <b><?= e($need['brand'] . " " . $need['product_name']) ?></b>
                                <!--Bandingkan stok dengan kebutuhan-->
                                <?php if($need['stock'] < $need['qty']){ ?>
                                    <small class="need-short">Stok kurang: <?= $need['stock'] ?> <?= e($need['unit']) ?></small>
                                <?php } else{ ?>
                                    <small>Stok <?= $need['stock'] ?> <?= e($need['unit']) ?></small>
                                <?php } ?>
                            </div>
                            <span><?= $need['qty'] ?> <?= e($need['unit']) ?></span>
                        </div>
                    <?php } ?>
                </section>
                <section class="panel panel-note">
                    <h2>Alur pengiriman</h2>
                    <p>Jumlah pesanan di tiap tahap</p>
                    <ol class="ladder">
                        <!--Class ladder-on dipasang kalau tahap itu ada pesanannya-->
                        <li<?php if($count['todo'] > 0){ echo ' class="ladder-on"'; } ?>><span>Disiapkan gudang</span><b><?= $count['todo'] ?></b></li>
                        <li<?php if($count['ready'] > 0){ echo ' class="ladder-on"'; } ?>><span>Dikirim ke depo</span><b><?= $count['ready'] ?></b></li>
                        <li<?php if($count['depo'] > 0){ echo ' class="ladder-on"'; } ?>><span>Diambil kurir</span><b><?= $count['depo'] ?></b></li>
                        <li<?php if($count['road'] > 0){ echo ' class="ladder-on"'; } ?>><span>Diantar ke toko</span><b><?= $count['road'] ?></b></li>
                    </ol>
                    <p class="ladder-depo">Depo: <?= e($depot) ?></p>
                </section>
            </div>
        </div>
<?php include "includes/footer.php"; ?>
