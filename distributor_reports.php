<?php
require_once "includes/init.php";
requireRole("distributor");
$title = "Distributor - Laporan Masalah";
$success = "";
$resolutions = array("Ganti barang", "Kirim kekurangan", "Pengembalian dana", "Ditolak");
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $complaintId = (int) $_POST['complaint_id'];
    $resolution = $_POST['resolution'];
    $status = $_POST['status'];
    $valid = false;
    foreach($resolutions as $item){
        if($item == $resolution){
            $valid = true;
        }
    }
    if($valid && ($status == "Diproses" || $status == "Selesai")){
        mysqli_query($conn, "UPDATE complaints SET resolution = '$resolution', status = '$status' WHERE complaint_id = $complaintId");
        $success = "Tindak lanjut dicatat.";
    }
}
$complaints = mysqli_query($conn, "SELECT complaints.*, order_items.order_id, products.brand, products.product_name FROM complaints
    JOIN order_items ON complaints.item_id = order_items.item_id
    JOIN products ON order_items.product_id = products.product_id ORDER BY complaints.complaint_id DESC");
include "includes/header.php";
?>
        <div class="table-card">
            <table>
                <tr><th>Pesanan</th><th>Barang</th><th>Masalah</th><th>Keterangan</th><th>Penanganan</th><th>Status</th><th>Aksi</th></tr>
                <?php if(mysqli_num_rows($complaints) == 0){ ?>
                    <tr><td colspan="7">Belum ada laporan.</td></tr>
                <?php } ?>
                <?php while($row = mysqli_fetch_assoc($complaints)){ ?>
                    <tr>
                        <td>#<?= $row['order_id'] ?></td>
                        <td><?= e($row['brand'] . " " . $row['product_name']) ?></td>
                        <td><?= e($row['complaint_type']) ?> (<?= $row['qty'] ?>)</td>
                        <td><?= e($row['description']) ?></td>
                        <td><?= e($row['resolution']) ?></td>
                        <td><span class="status-text"><?= e($row['status']) ?></span></td>
                        <td>
                            <?php if($row['status'] != "Selesai"){ ?>
                                <form method="post" action="distributor_reports.php">
                                    <input type="hidden" name="complaint_id" value="<?= $row['complaint_id'] ?>">
                                    <select name="resolution">
                                        <?php foreach($resolutions as $item){ ?>
                                            <option value="<?= $item ?>"><?= $item ?></option>
                                        <?php } ?>
                                    </select>
                                    <select name="status">
                                        <option value="Diproses">Diproses</option>
                                        <option value="Selesai">Selesai</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
<?php include "includes/footer.php"; ?>
