<?php
require_once "includes/init.php";
requireRole("member");
$title = "Membership";
$error = "";
$success = "";
$userId = (int) $_SESSION['user_id'];
$packages = membershipPackages();

$pending = mysqli_num_rows(mysqli_query($conn, "SELECT membership_id FROM memberships WHERE user_id = $userId AND status = 'pending'")) > 0;
$canBuy = !$pending && !hasActiveMembership($conn, $userId);

if($_SERVER['REQUEST_METHOD'] == "POST" && $canBuy){
    $choice = null;
    foreach($packages as $package){
        if(isset($_POST['package']) && $_POST['package'] == $package['name']){
            $choice = $package;
        }
    }
    if($choice == null){
        $error = "Pilih paket membership.";
    } else{
        $proof = saveUpload("proof", "member_" . $userId);
        if($proof == ""){
            $error = "Upload bukti transfer .jpg atau .png (maksimal 2MB).";
        } else{
            $stmt = mysqli_prepare($conn, "INSERT INTO memberships (user_id, package_name, price, proof) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isis", $userId, $choice['name'], $choice['price'], $proof);
            mysqli_stmt_execute($stmt);
            $success = "Pembayaran terkirim. Tunggu konfirmasi Admin.";
            $canBuy = false;
        }
    }
}
$history = mysqli_query($conn, "SELECT * FROM memberships WHERE user_id = $userId ORDER BY membership_id DESC");
include "includes/header.php";
?>
        <div class="table-card">
            <table>
                <tr><th>Paket</th><th>Biaya</th><th>Mulai</th><th>Berakhir</th><th>Status</th></tr>
                <?php if(mysqli_num_rows($history) == 0){ ?>
                    <tr><td colspan="5">Belum ada transaksi membership.</td></tr>
                <?php } ?>
                <?php while($row = mysqli_fetch_assoc($history)){ ?>
                    <tr>
                        <td><?= e($row['package_name']) ?></td>
                        <td><?= rupiah($row['price']) ?></td>
                        <td><?= e($row['start_date']) ?></td>
                        <td><?= e($row['end_date']) ?></td>
                        <td><span class="status-text"><?= e($row['status']) ?></span></td>
                    </tr>
                <?php } ?>
            </table>
        </div>
        <?php if($canBuy){ ?>
            <div class="card">
                <form method="post" action="membership.php" enctype="multipart/form-data">
                    <label for="package">Pilih Paket</label>
                    <select id="package" name="package">
                        <?php foreach($packages as $package){ ?>
                            <option value="<?= $package['name'] ?>"<?php if(isset($_GET['package']) && $_GET['package'] == $package['name']){ echo " selected"; } ?>><?= $package['name'] ?> - <?= rupiah($package['price']) ?></option>
                        <?php } ?>
                    </select>
                    <label for="proof">Upload Bukti Transfer (.jpg / .png)</label>
                    <input type="file" id="proof" name="proof">
                    <button type="submit" class="btn btn-primary btn-sm">Bayar Membership</button>
                </form>
            </div>
        <?php } ?>
<?php include "includes/footer.php"; ?>
