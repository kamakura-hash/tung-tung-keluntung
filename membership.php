<?php
require_once "includes/init.php";
requireRole("member");
$title = "Membership";
$error = "";
$success = "";
$userId = (int) $_SESSION['user_id'];
//Cek apakah toko boleh beli paket: tidak ada yang menunggu dan tidak ada yang masih aktif
$packages = membershipPackages();
$pending = mysqli_num_rows(mysqli_query($conn, "SELECT membership_id FROM memberships WHERE user_id = $userId AND status = 'pending'")) > 0;
$canBuy = !$pending && !hasActiveMembership($conn, $userId);
//Proses pembelian paket. Bisa dilihat lagi di PPT sesi 8, materi kirim data form pakai GET dan POST

if($_SERVER['REQUEST_METHOD'] == "POST" && $canBuy){
    //Belum ada paket yang dipilih
    $choice = null;
    //Paket yang dikirim dicocokkan dengan daftar resmi, jadi harganya tidak bisa diubah dari luar
    foreach($packages as $package){
        if(isset($_POST['package']) && $_POST['package'] == $package['name']){
            $choice = $package;
        }
    }
    if($choice == null){
        $error = "Pilih paket membership";
    } else{
        //Upload bukti transfer
        $proof = saveUpload("proof", "member_" . $userId);
        if($proof == ""){
            $error = "Upload bukti transfer .jpg atau .png (maksimal 2MB)";
        } else{
            //Simpan pengajuan, statusnya pending. Masih ingat query INSERT di PPT sesi 9? Nah, itu dipakai di sini
            $stmt = mysqli_prepare($conn, "INSERT INTO memberships (user_id, package_name, price, proof) VALUES (?, ?, ?, ?)");
            //"isis": user_id, nama paket, harga, nama file bukti
            mysqli_stmt_bind_param($stmt, "isis", $userId, $choice['name'], $choice['price'], $proof);
            mysqli_stmt_execute($stmt);
            $success = "Pembayaran terkirim. Tunggu konfirmasi Admin";
            //Mode testing: langsung diaktifkan. Tiap bulan dihitung 30 hari
            if($autoConfirmMembership){
                $start = date("Y-m-d");
                //Tanggal berakhir = hari ini + jumlah bulan x 30 hari
                $end = date("Y-m-d", time() + $choice['months'] * 30 * 24 * 60 * 60);
                mysqli_query($conn, "UPDATE memberships SET status = 'active', start_date = '$start', end_date = '$end' WHERE user_id = $userId AND status = 'pending'");
                $success = "Membership kamu sudah aktif";
            }
            //Form beli disembunyikan karena sudah membeli
            $canBuy = false;
        }
    }
}
//Ambil semua riwayat membership toko ini. Cara ini diajarkan di PPT sesi 9 tentang mengambil data pakai SELECT
$history = mysqli_query($conn, "SELECT * FROM memberships WHERE user_id = $userId ORDER BY membership_id DESC");
$rows = array();
while($row = mysqli_fetch_assoc($history)){
    //Simpan semua history ke array
    $rows[] = $row;
}
$today = date("Y-m-d");
$current = null;
//Cari membership yang masih aktif. Kalau tidak ada, pakai pengajuan paling baru. Referensinya PPT sesi 7 bagian perulangan (looping)
foreach($rows as $row){
    if($current == null && $row['status'] == "active" && $row['end_date'] >= $today){
        //Ketemu membership yang masih berlaku
        $current = $row;
    }
}
if($current == null && count($rows) > 0){
    $current = $rows[0];
}
//Tentukan status yang ditampilkan. Aktif tapi tanggalnya lewat dianggap berakhir
$status = "none";
if($current != null){
    $status = $current['status'];
    if($status == "active" && $current['end_date'] < $today){
        //Tanggalnya sudah lewat
        $status = "expired";
    }
}
//Tulisan dan warna badge untuk tiap status. Code ini sama kayak materi PPT sesi 7 tentang array
$statusText = array("none" => "Belum punya", "active" => "Aktif", "pending" => "Menunggu konfirmasi",
    "rejected" => "Ditolak", "expired" => "Sudah berakhir");
$statusClass = array("none" => "badge-yellow", "active" => "badge-green", "pending" => "badge-yellow",
    "rejected" => "badge-red", "expired" => "badge-red");
//Paket yang ditampilkan di card: paket miliknya, atau yang dipilih dari page paket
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
//Daftar keuntungan. Paket 6 bulan dapat tambahan 2 poin
$benefits = array("Bisa checkout produk grosir di TTK", "Pesananmu digabung untuk memenuhi minimum order distributor",
    "Bayar dengan COD, Transfer, atau DP 30%", "Bisa melapor jika barang bermasalah");
if($isPlus){
    $benefits[] = "Belanja 6 bulan penuh, cukup bayar sekali";
    $benefits[] = "Harga terkunci selama 6 bulan";
}
//Hitung sisa hari dan persentasenya untuk progress bar. Selisih strtotime hasilnya detik, dibagi jadi hari
$daysLeft = 0;
$percent = 0;
if($status == "active"){
    $daysLeft = (int) ((strtotime($current['end_date']) - strtotime($today)) / (24 * 60 * 60));
    $daysTotal = (int) ((strtotime($current['end_date']) - strtotime($current['start_date'])) / (24 * 60 * 60));
    //Persentase sisa masa aktif
    $percent = (int) ($daysLeft * 100 / max(1, $daysTotal));
}
//Format tanggal. Kalau kosong ditampilkan tanda strip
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
            <!--Card paket di sebelah kiri-->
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
            <!--Status membership di sebelah kanan-->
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
                    <p class="membership-note">Bukti transfer sudah terkirim. Tunggu konfirmasi Admin</p>
                <?php } ?>
                <!--Form beli hanya muncul kalau memang boleh beli-->
                <?php if($canBuy){ ?>
                    <form method="post" action="membership.php" enctype="multipart/form-data">
                        <label for="package">Pilih Paket</label>
                        <?php
                        $packageList = array();
                        foreach($packages as $package){
                            //Teks pilihan: nama paket dan harganya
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
        <!--History ditampilkan kalau sudah lebih dari satu. Materinya ada di PPT sesi 2, pas bahas membuat table di HTML-->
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
