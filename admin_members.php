<?php
//Panggil session, koneksi database, dan fungsi-fungsi
require_once "includes/init.php";
//requireRole dipasang paling atas, jadi selain Admin langsung dilempar ke page login
requireRole("admin");
$title = "Admin - Anggota";
//Variabel ini memberi tahu header.php untuk pakai tampilan dashboard
$dashboard = true;
$success = "";
//Verifikasi atau tolak akun toko. Jalan kalau form yang dikirim membawa user_id. Code ini sama kayak materi PPT sesi 8 tentang kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['user_id'])){
    //Ambil ID akun dan status yang diklik
    $id = (int) $_POST['user_id'];
    $status = $_POST['status'];
    //Status yang diterima cuma verified atau rejected, selain itu diabaikan
    if($status == "verified" || $status == "rejected"){
        mysqli_query($conn, "UPDATE users SET status = '$status' WHERE user_id = $id AND role = 'member'");
        $success = "Status akun diperbarui";
    }
}
//Proses pembayaran membership, dibedakan dari form di atas lewat membership_id
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['membership_id'])){
    $id = (int) $_POST['membership_id'];
    //Ambil datanya dulu, dan hanya yang masih pending
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE membership_id = $id AND status = 'pending'"));
    //Kalau disetujui
    if($row && $_POST['status'] == "active"){
        //Cari paket yang namanya cocok untuk tahu berapa bulan masa berlakunya. Materinya ada di PPT sesi 7, pas bahas perulangan (looping)
        $months = 1;
        foreach(membershipPackages() as $package){
            if($package['name'] == $row['package_name']){
                $months = $package['months'];
            }
        }
        //Tanggal mulai = hari ini, tanggal berakhir = jumlah bulan dikali 30 hari
        $start = date("Y-m-d");
        $end = date("Y-m-d", time() + $months * 30 * 24 * 60 * 60);
        mysqli_query($conn, "UPDATE memberships SET status = 'active', start_date = '$start', end_date = '$end' WHERE membership_id = $id");
        $success = "Membership diaktifkan";
    //Kalau ditolak cukup statusnya saja yang diubah. Ini pakai ilmu dari PPT sesi 11 soal form ubah data
    } else if($row && $_POST['status'] == "rejected"){
        mysqli_query($conn, "UPDATE memberships SET status = 'rejected' WHERE membership_id = $id");
        $success = "Pembayaran membership ditolak";
    }
}
//Ambil semua akun toko, dan semua transaksi membership beserta nama pemiliknya. Konsepnya sama dengan PPT sesi 9, yaitu JOIN antar table
$users = mysqli_query($conn, "SELECT * FROM users WHERE role = 'member' ORDER BY user_id DESC");
$memberships = mysqli_query($conn, "SELECT memberships.*, users.name FROM memberships JOIN users ON memberships.user_id = users.user_id ORDER BY memberships.membership_id DESC");
//Disiapkan penghitung untuk tiap status dan daftar tab filternya
$userRows = array();
$userCount = array("semua" => 0, "pending" => 0, "verified" => 0, "rejected" => 0);
$userTabs = array("semua" => "Semua", "pending" => "Menunggu", "verified" => "Terverifikasi", "rejected" => "Ditolak");
$filter = "semua";
//Filter dibaca dari URL, tapi hanya dipakai kalau memang salah satu nama tab
if(isset($_GET['filter']) && isset($userTabs[$_GET['filter']])){
    $filter = $_GET['filter'];
}
//Sekali looping: semua akun dihitung, lalu yang sesuai filter dimasukkan ke daftar tampil. Dasarnya dari PPT sesi 7: perulangan (looping)
while($user = mysqli_fetch_assoc($users)){
    $userCount['semua'] = $userCount['semua'] + 1;
    //Hitung per status
    if(isset($userCount[$user['status']])){
        $userCount[$user['status']] = $userCount[$user['status']] + 1;
    }
    if($filter == "semua" || $filter == $user['status']){
        //Masukkan ke daftar yang ditampilkan
        $userRows[] = $user;
    }
}
//Warna titik status untuk akun dan membership
$userDot = array("pending" => "low", "verified" => "ok", "rejected" => "empty");
$memberDot = array("pending" => "low", "active" => "ok", "rejected" => "empty");
$memberText = array("pending" => "Menunggu", "active" => "Aktif", "rejected" => "Ditolak");
include "includes/header.php";
//Jumlah pembayaran membership yang belum dicek
$pendingMember = countRows($conn, "SELECT COUNT(*) FROM memberships WHERE status = 'pending'");
?>
        <!--Empat kotak angka ringkasan di bagian atas-->
        <div class="stat-row">
            <?php dashStat("Semua akun", $userCount['semua'], "", "anggota"); ?>
            <?php dashStat("Menunggu verifikasi", $userCount['pending'], "key-low", "perlu dicek"); ?>
            <?php dashStat("Terverifikasi", $userCount['verified'], "key-ok", "bisa beli membership"); ?>
            <?php dashStat("Membership pending", $pendingMember, "key-ready", "cek bukti bayar"); ?>
        </div>
        <section class="panel">
            <?php dashTitle("Verifikasi akun"); ?>
            <div class="panel-tools">
                <!--Tab filter dari fungsi dashTabs-->
                <?php dashTabs("admin_members.php", $userTabs, $userCount, $filter); ?>
            </div>
            <div class="table-scroll">
                <!--Table akun toko: usaha, alamat, dokumen, status, dan button aksi. Bisa dilihat lagi di PPT sesi 2, materi membuat table di HTML-->
                <table class="dash-table">
                    <thead>
                        <tr><th>Usaha</th><th>Alamat</th><th>Dokumen</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <!--Kalau kosong, tampilkan keterangan supaya table tidak terlihat rusak-->
                    <?php if(count($userRows) == 0){ ?>
                        <tr><td colspan="5" class="dash-empty">Tidak ada akun di bagian ini</td></tr>
                    <?php } ?>
                    <!--Satu baris table untuk tiap akun-->
                    <?php foreach($userRows as $user){ ?>
                        <tr>
                            <td>
                                <div class="who">
                                    <div>
                                        <b><?= e($user['business_name']) ?></b>
                                        <small><?= e($user['name']) ?> &middot; <?= e($user['business_type']) ?></small>
                                        <small><?= e($user['email']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($user['address']) ?></td>
                            <td>
                                <?php if($user['document'] != ""){ ?>
                                    <!--Dokumen dibuka di tab baru lewat target _blank-->
                                    <a class="dash-link" href="uploads/<?= e($user['document']) ?>" target="_blank">Lihat</a>
                                <?php } else{ echo "-"; } ?>
                            </td>
                            <!--Titik warna dan nama status. Kalau status tidak dikenal, pakai nilai cadangan-->
                            <td><span class="key key-<?= isset($userDot[$user['status']]) ? $userDot[$user['status']] : "low" ?>"><?= isset($userTabs[$user['status']]) ? $userTabs[$user['status']] : e($user['status']) ?></span></td>
                            <td>
                                <!--Button Verifikasi dan Tolak ada dalam satu form. Value button yang diklik jadi nilai status-->
                                <form method="post" action="admin_members.php?filter=<?= $filter ?>" class="row-actions">
                                    <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                    <?php if($user['status'] != "verified"){ ?>
                                        <button type="submit" name="status" value="verified" class="btn btn-primary btn-sm">Verifikasi</button>
                                    <?php } ?>
                                    <?php if($user['status'] != "rejected"){ ?>
                                        <button type="submit" name="status" value="rejected" class="btn btn-outline btn-sm btn-cancel">Tolak</button>
                                    <?php } ?>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel">
            <h2>Transaksi membership</h2>
            <div class="table-scroll">
                <!--Table transaksi membership. Masih ingat menampilkan data dari database di PPT sesi 11? Nah, itu dipakai di sini-->
                <table class="dash-table">
                    <thead>
                        <tr><th>Anggota</th><th>Paket</th><th>Bukti</th><th>Berlaku</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php if(mysqli_num_rows($memberships) == 0){ ?>
                        <tr><td colspan="6" class="dash-empty">Belum ada transaksi membership</td></tr>
                    <?php } ?>
                    <!--Satu baris untuk tiap transaksi-->
                    <?php while($row = mysqli_fetch_assoc($memberships)){ ?>
                        <tr>
                            <td><b><?= e($row['name']) ?></b></td>
                            <td><?= e($row['package_name']) ?><small><?= rupiah($row['price']) ?></small></td>
                            <td>
                                <?php if($row['proof'] != ""){ ?>
                                    <!--Foto bukti transfer bisa diklik untuk dilihat ukuran penuh-->
                                    <a href="uploads/<?= e($row['proof']) ?>" target="_blank"><img class="proof-image" src="uploads/<?= e($row['proof']) ?>" alt="Bukti"></a>
                                <?php } else{ echo "-"; } ?>
                            </td>
                            <!--Tanggal berlaku hanya ada kalau sudah aktif-->
                            <td><?php if($row['start_date'] != ""){ echo e($row['start_date']) . " s/d " . e($row['end_date']); } else{ echo "-"; } ?></td>
                            <td><span class="key key-<?= isset($memberDot[$row['status']]) ? $memberDot[$row['status']] : "low" ?>"><?= isset($memberText[$row['status']]) ? $memberText[$row['status']] : e($row['status']) ?></span></td>
                            <td>
                                <!--Button Aktifkan dan Tolak hanya muncul untuk yang masih menunggu-->
                                <?php if($row['status'] == "pending"){ ?>
                                    <form method="post" action="admin_members.php?filter=<?= $filter ?>" class="row-actions">
                                        <input type="hidden" name="membership_id" value="<?= $row['membership_id'] ?>">
                                        <button type="submit" name="status" value="active" class="btn btn-primary btn-sm">Aktifkan</button>
                                        <button type="submit" name="status" value="rejected" class="btn btn-outline btn-sm btn-cancel">Tolak</button>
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

