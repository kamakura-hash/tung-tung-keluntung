<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Anggota";
$success = "";
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['user_id'])){
    $id = (int) $_POST['user_id'];
    $status = $_POST['status'];
    if($status == "verified" || $status == "rejected"){
        mysqli_query($conn, "UPDATE users SET status = '$status' WHERE user_id = $id AND role = 'member'");
        $success = "Status akun diperbarui.";
    }
}
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['membership_id'])){
    $id = (int) $_POST['membership_id'];
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE membership_id = $id AND status = 'pending'"));
    if($row && $_POST['status'] == "active"){
        $months = 1;
        foreach(membershipPackages() as $package){
            if($package['name'] == $row['package_name']){
                $months = $package['months'];
            }
        }
        $start = date("Y-m-d");
        $end = date("Y-m-d", time() + $months * 30 * 24 * 60 * 60);
        mysqli_query($conn, "UPDATE memberships SET status = 'active', start_date = '$start', end_date = '$end' WHERE membership_id = $id");
        $success = "Membership diaktifkan.";
    } else if($row && $_POST['status'] == "rejected"){
        mysqli_query($conn, "UPDATE memberships SET status = 'rejected' WHERE membership_id = $id");
        $success = "Pembayaran membership ditolak.";
    }
}
$users = mysqli_query($conn, "SELECT * FROM users WHERE role = 'member' ORDER BY user_id DESC");
$memberships = mysqli_query($conn, "SELECT memberships.*, users.name FROM memberships
    JOIN users ON memberships.user_id = users.user_id ORDER BY memberships.membership_id DESC");
include "includes/header.php";
?>
        <h2>Verifikasi Akun</h2>
        <div class="table-card">
            <table>
                <tr><th>Nama</th><th>Email</th><th>Usaha</th><th>Alamat</th><th>Dokumen</th><th>Status</th><th>Aksi</th></tr>
                <?php while($user = mysqli_fetch_assoc($users)){ ?>
                    <tr>
                        <td><?= e($user['name']) ?></td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e($user['business_name']) ?> (<?= e($user['business_type']) ?>)</td>
                        <td><?= e($user['address']) ?></td>
                        <td>
                            <?php if($user['document'] != ""){ ?>
                                <a href="uploads/<?= e($user['document']) ?>" target="_blank">Lihat</a>
                            <?php } else{ echo "-"; } ?>
                        </td>
                        <td><span class="status-text"><?= e($user['status']) ?></span></td>
                        <td>
                            <form method="post" action="admin_members.php">
                                <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                <select name="status">
                                    <option value="verified">verified</option>
                                    <option value="rejected" <?php if($user['status'] == "rejected"){ echo "selected"; } ?>>rejected</option>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
        <h2>Transaksi Membership</h2>
        <div class="table-card">
            <table>
                <tr><th>Anggota</th><th>Paket</th><th>Biaya</th><th>Bukti</th><th>Berlaku</th><th>Status</th><th>Aksi</th></tr>
                <?php while($row = mysqli_fetch_assoc($memberships)){ ?>
                    <tr>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['package_name']) ?></td>
                        <td><?= rupiah($row['price']) ?></td>
                        <td>
                            <?php if($row['proof'] != ""){ ?>
                                <a href="uploads/<?= e($row['proof']) ?>" target="_blank"><img class="proof-image" src="uploads/<?= e($row['proof']) ?>" alt="Bukti"></a>
                            <?php } else{ echo "-"; } ?>
                        </td>
                        <td><?= e($row['start_date']) ?> s/d <?= e($row['end_date']) ?></td>
                        <td><span class="status-text"><?= e($row['status']) ?></span></td>
                        <td>
                            <?php if($row['status'] == "pending"){ ?>
                                <form method="post" action="admin_members.php">
                                    <input type="hidden" name="membership_id" value="<?= $row['membership_id'] ?>">
                                    <select name="status">
                                        <option value="active">active</option>
                                        <option value="rejected">rejected</option>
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
