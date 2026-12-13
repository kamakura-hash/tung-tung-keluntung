<?php
require_once "includes/init.php";
//Dokumen laporan bisa dibuka Admin, distributor, dan toko. Tamu dilempar ke login. Referensinya PPT sesi 7 bagian session
if(userRole() != "admin" && userRole() != "distributor" && userRole() != "member"){
    header("Location: login.php");
    exit();
}
//ID laporan dari URL, ditulis pakai ternary. Code ini sama kayak materi PPT sesi 8 tentang kirim data form pakai GET dan POST
$complaintId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
//Satu query menggabungkan 5 table: complaints, order_items, orders, products, dan users. Materinya ada di PPT sesi 9, pas bahas JOIN antar table
$report = mysqli_fetch_assoc(mysqli_query($conn, "SELECT complaints.*, order_items.qty AS ordered, order_items.price, orders.order_id, orders.user_id, orders.order_date, orders.received_date, orders.address, orders.payment_method, orders.payment_status, products.brand, products.product_name, products.unit, users.name, users.business_name, users.email, users.phone FROM complaints JOIN order_items ON complaints.item_id = order_items.item_id JOIN orders ON order_items.order_id = orders.order_id JOIN products ON order_items.product_id = products.product_id JOIN users ON orders.user_id = users.user_id WHERE complaints.complaint_id = $complaintId"));
//Toko hanya boleh membuka laporan miliknya sendiri
if(!$report || (userRole() == "member" && $report['user_id'] != $_SESSION['user_id'])){
    //Kalau laporan tidak ada atau bukan miliknya, dikembalikan ke home
    header("Location: index.php");
    exit();
}
//Data distributor sebagai penerima laporan
$supplier = mysqli_fetch_assoc(mysqli_query($conn, "SELECT business_name, email, phone FROM users WHERE role = 'distributor' LIMIT 1"));
//Link Kembali disesuaikan dengan role yang membuka. Ini pakai ilmu dari PPT sesi 7 soal percabangan if dan switch
$back = "dashboard.php";

if(userRole() == "admin"){
    $back = "admin_report.php";
} else if(userRole() == "distributor"){
    $back = "distributor_reports.php";
}
//Format tanggal Indonesia, strip kalau kosong
function longDate($date){
    if($date == ""){
        return "-";
    }
    //Ubah teks tanggal jadi format tanggal
    $time = strtotime($date);
    return date("j", $time) . " " . monthName(date("F", $time)) . " " . date("Y", $time);
}
//str_pad menambah angka 0 di depan sampai 4 digit, jadi nomornya LK-0007
$number = "LK-" . str_pad($report['complaint_id'], 4, "0", STR_PAD_LEFT);
$title = "Laporan " . $number;
$dashboard = true;
include "includes/header.php";
?>
        <p class="sheet-back"><a class="link-detail" href="<?= $back ?>">Kembali</a></p>
        <!--Bagian lembar dokumen dimulai di sini: kop, nomor, dan status-->
        <div class="sheet">
            <div class="sheet-head">
                <div>
                    <h1>LAPORAN KETIDAKSESUAIAN</h1>
                    <p><?= $number ?> &middot; <?= e($report['status']) ?></p>
                </div>
                <img src="assets/img/logo.png" alt="Tung Tung Keluntung">
            </div>
            <!--Pengirim (toko), penerima (distributor), dan tanggal-tanggalnya-->
            <div class="sheet-parties">
                <div>
                    <span class="sheet-label">Dari</span>
                    <p><b><?= e($report['business_name']) ?></b>
                        <?= e($report['name']) ?><br>
                        <?= e($report['address']) ?><br>
                        <?= e($report['phone']) ?><br>
                        <?= e($report['email']) ?></p>
                </div>
                <div>
                    <span class="sheet-label">Kepada</span>
                    <?php if($supplier){ ?>
                        <p><b><?= e($supplier['business_name']) ?></b>
                            <?= e($supplier['phone']) ?><br>
                            <?= e($supplier['email']) ?><br>
                            Lewat depo TTK: <?= e($depot) ?></p>
                    <?php } ?>
                </div>
                <div class="sheet-dates">
                    <span class="sheet-label">Tanggal pesan</span>
                    <p><?= longDate($report['order_date']) ?></p>
                    <span class="sheet-label">Tanggal diterima</span>
                    <p><?= longDate($report['received_date']) ?></p>
                    <span class="sheet-label">Tanggal lapor</span>
                    <p><?= longDate($report['created_date']) ?></p>
                </div>
            </div>
            <div class="table-scroll">
                <!--Table rincian barang bermasalah. Konsepnya sama dengan PPT sesi 2, yaitu membuat table di HTML-->
                <table>
                    <thead>
                        <tr><th>Barang</th><th>Dipesan</th><th>Bermasalah</th><th>Harga</th><th>Nilai bermasalah</th></tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td><?= e($report['brand'] . " " . $report['product_name']) ?></td>
                        <td><?= $report['ordered'] ?> <?= e($report['unit']) ?></td>
                        <td><?= $report['qty'] ?> <?= e($report['unit']) ?></td>
                        <td><?= rupiah($report['price']) ?></td>
                        <td><b><?= rupiah($report['qty'] * $report['price']) ?></b></td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <!--Perbandingan nilai yang dipesan dengan nilai yang bermasalah-->
            <div class="sheet-total">
                <div><span>Nilai barang dipesan</span><span><?= rupiah($report['ordered'] * $report['price']) ?></span></div>
                <div class="sheet-grand"><span>Total bermasalah</span><span><?= rupiah($report['qty'] * $report['price']) ?></span></div>
            </div>
            <div class="sheet-section">
                <span class="sheet-label">Jenis masalah</span>
                <p><b><?= e($report['complaint_type']) ?></b>: <?= e($report['description']) ?></p>
            </div>
            <div class="sheet-section">
                <!--Foto bukti, kalau toko melampirkannya-->
                <span class="sheet-label">Foto bukti</span>
                <?php if($report['photo'] != ""){ ?>
                    <a href="uploads/<?= e($report['photo']) ?>" target="_blank"><img class="sheet-photo" src="uploads/<?= e($report['photo']) ?>" alt="Foto bukti barang bermasalah"></a>
                <?php } else{ ?>
                    <p>Toko tidak melampirkan foto</p>
                <?php } ?>
            </div>
            <div class="sheet-section">
                <span class="sheet-label">Penanganan</span>
                <p><?= $report['resolution'] == "" ? "Belum ditangani distributor" : e($report['resolution']) . " (" . e($report['status']) . ")" ?></p>
            </div>
            <div>
                <span class="sheet-label">Pesanan</span>
                <p>Nomor #<?= $report['order_id'] ?> &middot; <?= e($report['payment_method']) ?> &middot; <?= e($report['payment_status']) ?></p>
            </div>
        </div>
<?php include "includes/footer.php"; ?>
