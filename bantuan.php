<?php
require_once "includes/init.php";
$title = "Bantuan";
//Jadwal jual diambil dari database supaya selalu sesuai. Materinya ada di PPT sesi 9, pas bahas JOIN antar table
$schedule = mysqli_query($conn, "SELECT categories.category_name, schedules.day_name FROM schedules JOIN categories ON schedules.category_id = categories.category_id ORDER BY schedules.schedule_id ASC");
include "includes/header.php";
?>
        <!--Tiap card punya id, jadi link di footer bisa langsung lompat ke bagiannya. Ini pakai ilmu dari PPT sesi 3 soal id dan class di CSS-->
        <div class="card" id="tentang">
            <h2>Tentang TTK</h2>
            <p>Tung Tung Keluntung menggabungkan pesanan toko kelontong, korporasi, dan yayasan supaya bisa memenuhi minimum order distributor</p>
        </div>
        <div class="card" id="cara-belanja">
            <h2>Cara Belanja</h2>
            <!--Daftar bernomor pakai ol dan li. Konsepnya sama dengan PPT sesi 2, yaitu membuat list di HTML-->
            <ol class="help-list">
                <li>Daftar dan unggah dokumen verifikasi</li>
                <li>Tunggu verifikasi Admin, lalu bayar membership</li>
                <li>Pesan produk yang dibuka hari itu</li>
                <li>Pilih pembayaran COD, Transfer, atau DP 30%. DP tidak berlaku untuk Mi Instan &amp; Beras serta Minyak Goreng &amp; Air Minum</li>
                <li>Terima barang, periksa, lalu laporkan jika ada masalah</li>
            </ol>
        </div>
        <div class="card" id="ketentuan">
            <h2>Syarat &amp; Ketentuan</h2>
            <ol class="help-list">
                <li>Pemesanan dibuka jam 00.00 - <?= $deadlineHour ?>.00 setiap hari</li>
                <li>Hanya anggota dengan membership aktif yang bisa memesan</li>
                <li>Layanan hanya untuk alamat di Jabodetabek</li>
                <li>Beli paketan lebih murah: mulai 5 satuan diskon 3%, mulai 10 satuan diskon 5%</li>
                <li>Produk diteruskan ke distributor jika total pesanan gabungan memenuhi MOQ</li>
                <li>Pesanan Transfer atau DP baru dihitung setelah pembayaran diverifikasi</li>
                <li>Distributor mengirim barang ke depo TTK, lalu kurir ekspedisi mengantarnya ke beberapa toko sekaligus (multidrop)</li>
            </ol>
        </div>
        <div class="card" id="membership">
            <h2>Membership</h2>
            <!--Harga paket diulang dari array. Dasarnya dari PPT sesi 7: array-->
            <?php foreach(membershipPackages() as $package){ ?>
                <p><?= $package['name'] ?>: <?= rupiah($package['price']) ?></p>
            <?php } ?>
        </div>
        <div class="card" id="jadwal">
            <h2>Jadwal Jual</h2>
            <!--Jadwal ditampilkan satu baris per hari. Bisa dilihat lagi di PPT sesi 7, materi perulangan (looping)-->
            <?php while($row = mysqli_fetch_assoc($schedule)){ ?>
                <p><?= dayName($row['day_name']) ?>: <?= e($row['category_name']) ?></p>
            <?php } ?>
        </div>
<?php include "includes/footer.php"; ?>
