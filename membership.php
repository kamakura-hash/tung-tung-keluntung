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
        $error = "Pilih paket membership";
    } else{
        $proof = saveUpload("proof", "member_" . $userId);
        if($proof == ""){
            $error = "Upload bukti transfer .jpg atau .png (maksimal 2MB)";
        } else{
            $stmt = mysqli_prepare($conn, "INSERT INTO memberships (user_id, package_name, price, proof) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isis", $userId, $choice['name'], $choice['price'], $proof);
            mysqli_stmt_execute($stmt);
            $success = "Pembayaran terkirim. Tunggu konfirmasi Admin.";
            if($autoConfirmMembership){
                $start = date("Y-m-d");
                $end = date("Y-m-d", time() + $choice['months'] * 30 * 24 * 60 * 60);
                mysqli_query($conn, "UPDATE memberships SET status = 'active', start_date = '$start', end_date = '$end'
                    WHERE user_id = $userId AND status = 'pending'");
                $success = "Membership kamu sudah aktif";
            }
            $canBuy = false;
        }
    }
}
$history = mysqli_query($conn, "SELECT * FROM memberships WHERE user_id = $userId ORDER BY membership_id DESC");
$rows = array();
while($row = mysqli_fetch_assoc($history)){
    $rows[] = $row;
}

// membership yang ditampilkan: yang masih aktif, kalau tidak ada pakai pengajuan terakhir
$today = date("Y-m-d");
$current = null;
foreach($rows as $row){
    if($current == null && $row['status'] == "active" && $row['end_date'] >= $today){
        $current = $row;
    }
}
if($current == null && count($rows) > 0){
    $current = $rows[0];
}

$status = "none";
if($current != null){
    $status = $current['status'];
    if($status == "active" && $current['end_date'] < $today){
        $status = "expired";
    }
}
$statusText = array("none" => "Belum punya", "active" => "Aktif", "pending" => "Menunggu konfirmasi",
    "rejected" => "Ditolak", "expired" => "Sudah berakhir");
$statusClass = array("none" => "badge-yellow", "active" => "badge-green", "pending" => "badge-yellow",
    "rejected" => "badge-red", "expired" => "badge-red");

// paket di kartu kiri: yang sedang dimiliki, atau yang dipilih dari halaman paket
$chosen = $packages[0];
$wanted = isset($_GET['package']) ? $_GET['package'] : "";
if($status == "active" || $status == "pending"){
    $wanted = $current['package_name'];
}
foreach($packages as $package){
    if($package['name'] == $wanted){
        $chosen = $package;
    }
}
$isPlus = $chosen['months'] == 6;
$benefits = array("Bisa checkout produk grosir di TTK", "Pesananmu digabung untuk memenuhi minimum order distributor",
    "Bayar dengan COD, Transfer, atau DP 30%", "Bisa melapor jika barang bermasalah");
if($isPlus){
    $benefits[] = "Belanja 6 bulan penuh, cukup bayar sekali";
    $benefits[] = "Harga terkunci selama 6 bulan";
}

// sisa masa aktif
$daysLeft = 0;
$percent = 0;
if($status == "active"){
    $daysLeft = (int) ((strtotime($current['end_date']) - strtotime($today)) / (24 * 60 * 60));
    $daysTotal = (int) ((strtotime($current['end_date']) - strtotime($current['start_date'])) / (24 * 60 * 60));
    $percent = (int) ($daysLeft * 100 / max(1, $daysTotal));
}

// contoh: 2026-12-13 menjadi 13 Desember 2026
function shortDate($date){
    if($date == ""){
        return "-";
    }
    return date("j", strtotime($date)) . " " . monthName(date("F", strtotime($date))) . " " . date("Y", strtotime($date));
}
$hideTitle = true;
include "includes/header.php";
?>
        <div class="membership-grid">
            <div class="member-card<?php if($isPlus){ echo " member-card-plus"; } ?>">
                <div class="member-head <?= $isPlus ? "member-head-plus" : "member-head-pass" ?>">
                    <div class="member-top">
                        <span class="member-brand"><span class="member-ring"></span><span class="member-ring member-ring-next"></span><?= $isPlus ? "MEMBER PLUS" : "MEMBER PASS" ?></span>
                        <span class="member-badge"><?= $status == "active" ? "Paketmu" : "Paket pilihan" ?></span>
                    </div>
                    <p class="member-name">Akses Penuh <?= $chosen['name'] ?></p>
                </div>
                <div class="member-body">
                    <p class="member-price"><?= rupiah($chosen['price']) ?> <span>/ <?= $chosen['months'] ?> bulan</span></p>
                    <p class="member-per">Setara <?= rupiah($chosen['price'] / $chosen['months']) ?> per bulan</p>
                    <ul class="member-list">
                        <?php foreach($benefits as $benefit){ ?>
                            <li><span class="member-check">&#10003;</span><span><?= $benefit ?></span></li>
                        <?php } ?>
                    </ul>
                    <a class="btn member-button member-button-light" href="paket.php">Lihat Semua Paket</a>
                </div>
            </div>
            <div class="membership-status">
                <div class="membership-status-head">
                    <h2>Status Membership</h2>
                    <span class="info-badge <?= $statusClass[$status] ?>"><?= $statusText[$status] ?></span>
                </div>
                <?php if($status == "active"){ ?>
                    <p class="membership-days"><b><?= $daysLeft ?></b> hari lagi</p>
                    <div class="progress-track">
                        <div class="progress-fill progress-fill-ok" style="width: <?= $percent ?>%"></div>
                    </div>
                <?php } ?>
                <?php if($current != null){ ?>
                    <div class="detail-row"><span>Paket</span><b><?= e($current['package_name']) ?></b></div>
                    <div class="detail-row"><span>Biaya</span><b><?= rupiah($current['price']) ?></b></div>
                    <div class="detail-row"><span>Mulai</span><b><?= shortDate($current['start_date']) ?></b></div>
                    <div class="detail-row"><span>Berakhir</span><b><?= shortDate($current['end_date']) ?></b></div>
                <?php } ?>
                <?php if($status == "active"){ ?>
                    <a class="btn btn-primary detail-button" href="order.php">Mulai Belanja</a>
                <?php } else if($status == "pending"){ ?>
                    <p class="membership-note">Bukti transfer sudah terkirim. Tunggu konfirmasi Admin.</p>
                <?php } ?>
                <?php if($canBuy){ ?>
                    <form method="post" action="membership.php" enctype="multipart/form-data">
                        <label for="package">Pilih Paket</label>
                        <?php
                        $packageList = array();
                        foreach($packages as $package){
                            $packageList[$package['name']] = $package['name'] . " - " . rupiah($package['price']);
                        }
                        dropdownBox("package", $packageList, $chosen['name']);
                        ?>
                        <label for="proof">Upload Bukti Transfer (.jpg / .png)</label>
                        <input type="file" id="proof" name="proof">
                        <button type="submit" class="btn btn-primary detail-button">Bayar Membership</button>
                    </form>
                <?php } ?>
            </div>
        </div>
        <?php if(count($rows) > 1){ ?>
            <h2>Riwayat Membership</h2>
            <div class="table-card">
                <table>
                    <thead>
                        <tr><th>Paket</th><th>Biaya</th><th>Mulai</th><th>Berakhir</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($rows as $row){ ?>
                        <tr>
                            <td><?= e($row['package_name']) ?></td>
                            <td><?= rupiah($row['price']) ?></td>
                            <td><?= shortDate($row['start_date']) ?></td>
                            <td><?= shortDate($row['end_date']) ?></td>
                            <td><span class="status-text"><?= e($row['status']) ?></span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
<?php include "includes/footer.php"; ?>
