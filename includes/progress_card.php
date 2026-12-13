<?php
//Card progress MOQ di page detail produk. Datanya diambil dari fungsi groupProgress
$group = groupProgress($conn, $product['product_id']);
$collected = $group['collected'];
$unpaid = $group['unpaid'];
$shops = $group['shops'];
$processed = $group['processed'];
$unit = e($product['unit']);
//Persentase = jumlah terkumpul dibagi MOQ. max(1, ...) mencegah pembagian dengan nol. Dasarnya dari PPT sesi 7: operator hitung-hitungan
$percent = (int) ($collected * 100 / max(1, $product['moq']));
//Walaupun pesanan melebihi MOQ, bar-nya mentok di 100 persen
if($percent > 100){
    $percent = 100;
}
//Sisa barang yang dibutuhkan. Kalau nol atau minus berarti sudah tercapai
$remaining = $product['moq'] - $collected;
$done = $remaining <= 0;
//Label dan keterangan dipilih sesuai kondisi: sudah diteruskan, MOQ tercapai,
//masih mengumpulkan, atau sedang ditutup. Bisa dilihat lagi di PPT sesi 7, materi percabangan if dan switch
if($processed){
    $badge = "Diteruskan";
    $message = "Pesanan gabungan hari ini sudah diteruskan ke distributor";
} else if($done){
    $badge = "MOQ tercapai";
    $message = "Target terpenuhi, pesanan diproses setelah ditutup jam " . $deadlineHour . ".00";
} else if(isOpenToday($conn, $product['category_id'])){
    $badge = "Mengumpulkan";
    $message = "Kurang <b>" . $remaining . " " . $unit . "</b> lagi supaya pesanan diproses";
} else{
    $badge = "Ditutup";
    $message = "Pengumpulan pesanan dibuka hari " . categoryDays($conn, $product['category_id']) . " sampai jam " . $deadlineHour . ".00";
}
?>
        <div class="progress-card">
            <div class="progress-head">
                <span>Pesanan gabungan hari ini</span>
                <!--Tanggal hari ini-->
                <span><?= date("j") ?> <?= monthName(date("F")) ?> <?= date("Y") ?></span>
            </div>
            <div class="progress-body">
                <div class="progress-top">
                    <p class="progress-count"><b><?= $collected ?></b> dari <?= $product['moq'] ?> <?= $unit ?> terkumpul</p>
                    <!--Class progress-ok ditambahkan kalau MOQ sudah tercapai-->
                    <span class="progress-badge<?php if($done){ echo " progress-ok"; } ?>"><?= $badge ?></span>
                </div>
                <!--Panjang bar diatur lewat style width sesuai persentase. Warnanya berubah kalau target tercapai-->
                <div class="progress-track">
                    <div class="progress-fill<?php if($done){ echo " progress-fill-ok"; } ?>" style="width: <?= $percent ?>%"></div>
                </div>
                <div class="progress-top">
                    <p><?= $message ?></p>
                    <b><?= $percent ?>%</b>
                </div>
                <!--Jumlah toko yang ikut, plus info barang yang masih menunggu pembayaran kalau ada-->
                <p class="progress-foot">
                    <?= count($shops) ?> toko sudah ikut<?php if($unpaid > 0){ ?> &middot; <?= $unpaid ?> <?= $unit ?> menunggu pembayaran<?php } ?>
                </p>
            </div>
        </div>
