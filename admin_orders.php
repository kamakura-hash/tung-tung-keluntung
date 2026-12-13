<?php
require_once "includes/init.php";
//Halaman inti Admin: menggabungkan pesanan semua toko
requireRole("admin");
$title = "Admin - Pesanan";
$dashboard = true;
$error = "";
$success = "";
//Jalan waktu button Proses Pesanan ditekan, memproses satu tanggal sekaligus. Cara ini diajarkan di PPT sesi 8 tentang kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $date = $_POST['order_date'];
    //Langkah 1: pastikan tidak ada bukti transfer yang belum diperiksa di tanggal itu. Referensinya PPT sesi 9 bagian JOIN antar table
    $stmt = mysqli_prepare($conn, "SELECT payments.payment_id FROM payments JOIN orders ON payments.order_id = orders.order_id WHERE orders.order_date = ? AND orders.status = 'Menunggu' AND payments.status = 'pending'");
    //Isi tanda tanya dengan tanggalnya, lalu jalankan
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    //Kalau ketemu satu saja, proses dibatalkan
    if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
        $error = "Masih ada pembayaran yang belum diverifikasi. Verifikasi dulu di menu Pembayaran";
    } else{
        //Langkah 2: ambil semua barang yang dipesan, lengkap dengan MOQ dan status bayarnya
        $stmt = mysqli_prepare($conn, "SELECT order_items.item_id, order_items.order_id, order_items.product_id, order_items.qty, products.moq, orders.payment_method, orders.payment_status FROM order_items JOIN orders ON order_items.order_id = orders.order_id JOIN products ON order_items.product_id = products.product_id WHERE orders.order_date = ? AND orders.status = 'Menunggu'");
        mysqli_stmt_bind_param($stmt, "s", $date);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $items = array();
        $totalQty = array();
        //Langkah 3: jumlahkan qty tiap produk dari semua toko. Yang dihitung cuma COD atau yang sudah bayar. Code ini sama kayak materi PPT sesi 7 tentang array
        while($row = mysqli_fetch_assoc($result)){
            //Tandai barang ini sudah aman pembayarannya atau belum
            $row['paid'] = $row['payment_method'] == "COD" || $row['payment_status'] != "belum bayar";
            if($row['paid']){
                if(!isset($totalQty[$row['product_id']])){
                    //Kalau produk ini belum ada hitungannya, mulai dari 0
                    $totalQty[$row['product_id']] = 0;
                }
                //Tambahkan jumlahnya
                $totalQty[$row['product_id']] = $totalQty[$row['product_id']] + $row['qty'];
            }
            $items[] = $row;
        }
        $orderIds = array();
        //Langkah 4: barang diteruskan kalau sudah bayar DAN total gabungannya mencapai MOQ, kalau tidak dibatalkan. Materinya ada di PPT sesi 7, pas bahas percabangan if dan switch
        foreach($items as $item){
            $status = "batal";
            if($item['paid'] && $totalQty[$item['product_id']] >= $item['moq']){
                $status = "diteruskan";
            }
            $itemId = (int) $item['item_id'];
            //Simpan status barang, dan catat pesanan mana saja yang kena
            mysqli_query($conn, "UPDATE order_items SET status = '$status' WHERE item_id = $itemId");
            $orderIds[$item['order_id']] = $item['order_id'];
        }
        //Langkah 5: hitung ulang total tiap pesanan, hanya dari barang yang lolos. Ini pakai ilmu dari PPT sesi 7 soal operator hitung-hitungan
        foreach($orderIds as $orderId){
            $orderId = (int) $orderId;
            //Ambil barang yang lolos dari pesanan ini
            $rows = mysqli_query($conn, "SELECT qty, price FROM order_items WHERE order_id = $orderId AND status = 'diteruskan'");
            $total = 0;
            while($row = mysqli_fetch_assoc($rows)){
                $total = $total + $row['qty'] * $row['price'];
            }
            //Kalau tidak ada satu pun barang yang lolos, pesanannya tidak diproses
            if($total == 0){
                mysqli_query($conn, "UPDATE orders SET status = 'Tidak diproses' WHERE order_id = $orderId");
            } else{
                //Ada yang lolos: status jadi Diteruskan dengan total yang baru
                mysqli_query($conn, "UPDATE orders SET status = 'Diteruskan', total = $total WHERE order_id = $orderId");
            }
        }
        $success = count($orderIds) . " pesanan diproses";
    }
}
//Kumpulkan tanggal yang masih punya pesanan Menunggu. Tanggal dipakai sebagai key supaya tidak dobel
$dates = array();
$result = mysqli_query($conn, "SELECT order_date FROM orders WHERE status = 'Menunggu' ORDER BY order_date ASC");
while($row = mysqli_fetch_assoc($result)){
    $dates[$row['order_date']] = $row['order_date'];
}
//Semua pesanan beserta nama usaha tokonya. Konsepnya sama dengan PPT sesi 9, yaitu JOIN antar table
$orders = mysqli_query($conn, "SELECT orders.*, users.business_name FROM orders JOIN users ON orders.user_id = users.user_id ORDER BY orders.order_id DESC");
$tabs = array("semua" => "Semua", "menunggu" => "Menunggu", "jalan" => "Berjalan", "selesai" => "Selesai", "batal" => "Batal");
$count = array("semua" => 0, "menunggu" => 0, "jalan" => 0, "selesai" => 0, "batal" => 0);
$dot = array("menunggu" => "low", "jalan" => "ready", "selesai" => "ok", "batal" => "empty");
$filter = "semua";
if(isset($_GET['filter']) && isset($tabs[$_GET['filter']])){
    $filter = $_GET['filter'];
}
$rows = array();
//Status pesanan dikelompokkan jadi 4 (menunggu, jalan, selesai, batal) untuk tab dan angka ringkasan
while($order = mysqli_fetch_assoc($orders)){
    //Default-nya "jalan", lalu disesuaikan dengan statusnya
    $group = "jalan";
    if($order['status'] == "Menunggu"){
        $group = "menunggu";
    } else if($order['status'] == "Diterima"){
        $group = "selesai";
    } else if($order['status'] == "Tidak diproses" || $order['status'] == "Dibatalkan"){
        $group = "batal";
    }
    $order['group'] = $group;
    $count['semua'] = $count['semua'] + 1;
    //Tambah hitungan total dan per kelompok
    $count[$group] = $count[$group] + 1;
    if($filter == "semua" || $filter == $group){
        $rows[] = $order;
    }
}
include "includes/header.php";
?>
        <div class="stat-row">
            <?php dashStat("Menunggu", $count['menunggu'], "key-low", "belum diproses"); ?>
            <?php dashStat("Berjalan", $count['jalan'], "key-ready", "gudang sampai toko"); ?>
            <?php dashStat("Selesai", $count['selesai'], "key-ok", "diterima"); ?>
            <?php dashStat("Batal", $count['batal'], "key-empty", "tidak diproses"); ?>
        </div>
        <!--Satu panel untuk tiap tanggal yang menunggu diproses-->
        <?php foreach($dates as $date){ ?>
            <?php
            //Ambil barang pesanan di tanggal itu beserta kategorinya
            $summary = mysqli_query($conn, "SELECT products.product_id, products.brand, products.product_name, products.moq, order_items.qty, categories.category_id, categories.category_name FROM order_items JOIN orders ON order_items.order_id = orders.order_id JOIN products ON order_items.product_id = products.product_id JOIN categories ON products.category_id = categories.category_id WHERE orders.order_date = '$date' AND orders.status = 'Menunggu' ORDER BY categories.category_id ASC, products.brand ASC");
            $list = array();
            $legend = array();
            //Gabungkan baris yang produknya sama, jumlahnya ditambahkan
            while($item = mysqli_fetch_assoc($summary)){
                $id = $item['product_id'];
                $legend[$item['category_id']] = $item['category_name'];
                //Produk yang baru ketemu didaftarkan dulu dengan qty 0
                if(!isset($list[$id])){
                    $list[$id] = array("name" => $item['brand'] . " " . $item['product_name'], "moq" => $item['moq'], "qty" => 0, "category" => $item['category_id']);
                }
                $list[$id]['qty'] = $list[$id]['qty'] + $item['qty'];
            }
            ?>
            <section class="panel panel-note batch">
                <h2>Gabungan pesanan <?= e($date) ?></h2>
                <p>Terkumpul dibanding MOQ. Batas jam <?= $deadlineHour ?>.00</p>
                <!--Keterangan warna kategori-->
                <ul class="batch-legend">
                    <?php foreach($legend as $categoryId => $categoryName){ ?>
                        <li><i class="cat-<?= $categoryId ?>"></i><?= e($categoryName) ?></li>
                    <?php } ?>
                </ul>
                <div class="batch-list">
                    <!--Bar tiap produk menunjukkan jumlah terkumpul dibanding MOQ-->
                    <?php foreach($list as $item){ ?>
                        <?php
                        $percent = 100;
                        //Persentase dihitung kalau belum tembus, kalau sudah tembus tetap 100
                        if($item['moq'] > 0 && $item['qty'] < $item['moq']){
                            $percent = (int) ($item['qty'] * 100 / $item['moq']);
                        }
                        ?>
                        <div class="batch-item">
                            <span><?= e($item['name']) ?></span>
                            <b><?= $item['qty'] ?> / <?= $item['moq'] ?></b>
                            <div class="batch-bar"><i class="cat-<?= $item['category'] ?>" style="width:<?= $percent ?>%"></i></div>
                        </div>
                    <?php } ?>
                </div>
                <!--confirm mencegah Admin salah pencet, karena proses ini tidak bisa dibatalkan. Dasarnya dari PPT sesi 6: event di JavaScript-->
                <form method="post" action="admin_orders.php" onsubmit="return confirm('Tutup dan proses pesanan tanggal ini?')">
                    <input type="hidden" name="order_date" value="<?= e($date) ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Proses Pesanan</button>
                </form>
            </section>
        <?php } ?>
        <section class="panel">
            <?php dashTitle("Semua pesanan"); ?>
            <div class="panel-tools">
                <?php dashTabs("admin_orders.php", $tabs, $count, $filter); ?>
            </div>
            <div class="table-scroll">
                <!--Table semua pesanan. Bisa dilihat lagi di PPT sesi 2, materi membuat table di HTML-->
                <table class="dash-table">
                    <thead>
                        <tr><th>Toko</th><th>Barang</th><th>Total</th><th>Pembayaran</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if(count($rows) == 0){ ?>
                        <tr><td colspan="5" class="dash-empty">Belum ada pesanan di bagian ini</td></tr>
                    <?php } ?>
                    <?php foreach($rows as $order){ ?>
                        <tr>
                            <td>
                                <div class="who">
                                    <div>
                                        <b><?= e($order['business_name']) ?></b>
                                        <small>#<?= $order['order_id'] ?> &middot; <?= e($order['order_date']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <!--Isi barang tiap pesanan diambil dari file order_items.php-->
                            <td><?php $orderId = $order['order_id']; include "includes/order_items.php"; ?></td>
                            <td><?= rupiah($order['total']) ?></td>
                            <td><?= e($order['payment_method']) ?><small><?= e($order['payment_status']) ?></small></td>
                            <td><span class="key key-<?= $dot[$order['group']] ?>"><?= e($order['status']) ?></span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
<?php include "includes/footer.php"; ?>
