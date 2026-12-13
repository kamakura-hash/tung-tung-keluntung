<?php
require_once "includes/init.php";
requireRole("distributor");
$title = "Distributor - Laporan Masalah";
$dashboard = true;
$success = "";
//Pilihan penanganan yang boleh dipakai
$resolutions = array("Ganti barang", "Kirim kekurangan", "Pengembalian dana", "Ditolak");

//Jalan waktu button Simpan ditekan. Cara ini diajarkan di PPT sesi 8 tentang kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $complaintId = (int) $_POST['complaint_id'];
    $resolution = $_POST['resolution'];
    $status = $_POST['status'];
    //Anggap tidak valid dulu
    $valid = false;
    //Pastikan penanganan yang dikirim memang ada di daftar. Referensinya PPT sesi 7 bagian perulangan (looping)
    foreach($resolutions as $item){
        if($item == $resolution){
            $valid = true;
        }
    }
    //Simpan penanganan dan status laporannya. Code ini sama kayak materi PPT sesi 9 tentang mengubah data pakai UPDATE
    if($valid && ($status == "Diproses" || $status == "Selesai")){
        mysqli_query($conn, "UPDATE complaints SET resolution = '$resolution', status = '$status' WHERE complaint_id = $complaintId");
        $success = "Tindak lanjut dicatat";
    }
}
//Ambil semua laporan beserta nama barangnya. Materinya ada di PPT sesi 9, pas bahas JOIN antar table
$complaints = mysqli_query($conn, "SELECT complaints.*, order_items.order_id, products.brand, products.product_name FROM complaints JOIN order_items ON complaints.item_id = order_items.item_id JOIN products ON order_items.product_id = products.product_id ORDER BY complaints.complaint_id DESC");
$tabs = array("semua" => "Semua", "Dilaporkan" => "Baru", "Diproses" => "Diproses", "Selesai" => "Selesai");
$filter = "semua";
if(isset($_GET['filter']) && isset($tabs[$_GET['filter']])){
    $filter = $_GET['filter'];
}
$count = array("semua" => 0, "Dilaporkan" => 0, "Diproses" => 0, "Selesai" => 0);
$rows = array();
//Hitung per status untuk tab, lalu saring yang mau ditampilkan
while($row = mysqli_fetch_assoc($complaints)){
    $count['semua'] = $count['semua'] + 1;
    //Tambah hitungan sesuai statusnya
    if(isset($count[$row['status']])){
        $count[$row['status']] = $count[$row['status']] + 1;
    }
    if($filter == "semua" || $filter == $row['status']){
        $rows[] = $row;
    }
}
$reportDot = array("Dilaporkan" => "low", "Diproses" => "ready", "Selesai" => "ok");
include "includes/header.php";
?>
        <div class="stat-row">
            <div class="stat"><p>Semua laporan</p><b><?= $count['semua'] ?></b><span class="key">dari toko</span></div>
            <div class="stat"><p>Baru</p><b><?= $count['Dilaporkan'] ?></b><span class="key key-low">belum ditangani</span></div>
            <div class="stat"><p>Diproses</p><b><?= $count['Diproses'] ?></b><span class="key key-ready">sedang ditangani</span></div>
            <div class="stat"><p>Selesai</p><b><?= $count['Selesai'] ?></b><span class="key key-ok">beres</span></div>
        </div>
        <section class="panel">
            <?php dashTitle("Laporan dari toko", $count['semua']); ?>
            <div class="panel-tools">
                <div class="filter-tabs">
                    <?php foreach($tabs as $key => $label){ ?>
                        <a href="distributor_reports.php?filter=<?= $key ?>"<?php if($filter == $key){ echo ' class="filter-active"'; } ?>><?= $label ?> <span><?= $count[$key] ?></span></a>
                    <?php } ?>
                </div>
            </div>
            <div class="table-scroll report-table">
                <!--Table laporan dari toko. Ini pakai ilmu dari PPT sesi 2 soal membuat table di HTML-->
                <table class="dash-table">
                    <thead>
                        <tr><th>Barang</th><th>Masalah</th><th>Penanganan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php if(count($rows) == 0){ ?>
                        <tr><td colspan="5" class="dash-empty">Belum ada laporan</td></tr>
                    <?php } ?>
                    <?php foreach($rows as $row){ ?>
                        <tr>
                            <td>
                                <b><?= e($row['brand'] . " " . $row['product_name']) ?></b>
                                <small>Pesanan #<?= $row['order_id'] ?></small>
                                <a class="link-detail" href="laporan.php?id=<?= $row['complaint_id'] ?>">Lihat detail</a>
                            </td>
                            <td><?= e($row['complaint_type']) ?> (<?= $row['qty'] ?>)<small><?= e($row['description']) ?></small></td>
                            <td><?= e($row['resolution']) ?></td>
                            <td><span class="key key-<?= isset($reportDot[$row['status']]) ? $reportDot[$row['status']] : "low" ?>"><?= e($row['status']) ?></span></td>
                            <td>
                                <!--Laporan yang sudah Selesai tidak bisa diubah lagi-->
                                <?php if($row['status'] != "Selesai"){ ?>
                                    <form method="post" action="distributor_reports.php?filter=<?= $filter ?>" class="report-form">
                                        <input type="hidden" name="complaint_id" value="<?= $row['complaint_id'] ?>">
                                        <?php
                                        $resolutionList = array();
                                        //Susun pilihan dropdown dari array penanganan
                                        foreach($resolutions as $item){
                                            $resolutionList[$item] = $item;
                                        }
                                        dropdownBox("resolution", $resolutionList);
                                        ?>
                                        <?php dropdownBox("status", array("Diproses" => "Diproses", "Selesai" => "Selesai")); ?>
                                        <button type="submit" class="link-save">Simpan</button>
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
