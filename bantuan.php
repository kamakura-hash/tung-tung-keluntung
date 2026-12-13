<?php
require_once "includes/init.php";
$title = "Bantuan";
$schedule = mysqli_query($conn, "SELECT categories.category_name, schedules.day_name FROM schedules
    JOIN categories ON schedules.category_id = categories.category_id ORDER BY schedules.schedule_id ASC");
include "includes/header.php";
?>
        <div class="card" id="tentang">
            <h2>Tentang TTK</h2>
            <p>Tung Tung Keluntung menggabungkan pesanan toko kelontong, korporasi, dan yayasan supaya bisa memenuhi minimum order distributor.</p>
        </div>
        <div class="card" id="cara-belanja">
            <h2>Cara Belanja</h2>
            <ol class="help-list">
                <li>Daftar dan unggah dokumen verifikasi.</li>
                <li>Tunggu verifikasi Admin, lalu bayar membership.</li>
                <li>Pesan produk yang dibuka hari itu.</li>
                <li>Pilih pembayaran COD, Transfer, atau DP 30%.</li>
                <li>Terima barang, periksa, lalu laporkan jika ada masalah.</li>
            </ol>
        </div>
        <div class="card" id="ketentuan">
            <h2>Syarat &amp; Ketentuan</h2>
            <ol class="help-list">
                <li>Pemesanan dibuka jam 00.00 - <?= $deadlineHour ?>.00 setiap hari.</li>
                <li>Hanya anggota dengan membership aktif yang bisa memesan.</li>
                <li>Produk diteruskan ke distributor jika total pesanan gabungan memenuhi MOQ.</li>
                <li>Pesanan Transfer atau DP baru dihitung setelah pembayaran diverifikasi.</li>
                <li>Pengiriman di bawah 50 kg lewat kargo, selebihnya memakai truk distributor.</li>
            </ol>
        </div>
        <div class="card" id="membership">
            <h2>Membership</h2>
            <?php foreach(membershipPackages() as $package){ ?>
                <p><?= $package['name'] ?>: <?= rupiah($package['price']) ?></p>
            <?php } ?>
        </div>
        <div class="card" id="jadwal">
            <h2>Jadwal Jual</h2>
            <?php while($row = mysqli_fetch_assoc($schedule)){ ?>
                <p><?= dayName($row['day_name']) ?>: <?= e($row['category_name']) ?></p>
            <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
