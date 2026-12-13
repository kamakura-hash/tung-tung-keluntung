<?php
// progres gabungan hari ini, dihitung sama seperti saat Admin memproses pesanan
$orderDate = date("Y-m-d");
$stmt = mysqli_prepare($conn, "SELECT orders.user_id, orders.status AS order_status, orders.payment_method, orders.payment_status,
    order_items.qty, order_items.status AS item_status FROM order_items
    JOIN orders ON order_items.order_id = orders.order_id
    WHERE order_items.product_id = ? AND orders.order_date = ?");
mysqli_stmt_bind_param($stmt, "is", $product['product_id'], $orderDate);
mysqli_stmt_execute($stmt);
$rows = mysqli_stmt_get_result($stmt);
$collected = 0;
$unpaid = 0;
$shops = array();
$processed = false;
while($row = mysqli_fetch_assoc($rows)){
    if($row['order_status'] == "Menunggu"){
        // COD boleh langsung, Transfer/DP harus sudah dibayar
        if($row['payment_method'] == "COD" || $row['payment_status'] != "belum bayar"){
            $collected = $collected + $row['qty'];
            $shops[$row['user_id']] = true;
        } else{
            $unpaid = $unpaid + $row['qty'];
        }
    } else if($row['item_status'] == "diteruskan"){
        $collected = $collected + $row['qty'];
        $shops[$row['user_id']] = true;
        $processed = true;
    }
}
$unit = e($product['unit']);
$percent = (int) ($collected * 100 / max(1, $product['moq']));
if($percent > 100){
    $percent = 100;
}
$remaining = $product['moq'] - $collected;
$done = $remaining <= 0;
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
                <span><?= date("j") ?> <?= monthName(date("F")) ?> <?= date("Y") ?></span>
            </div>
            <div class="progress-body">
                <div class="progress-top">
                    <p class="progress-count"><b><?= $collected ?></b> dari <?= $product['moq'] ?> <?= $unit ?> terkumpul</p>
                    <span class="progress-badge<?php if($done){ echo " progress-ok"; } ?>"><?= $badge ?></span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill<?php if($done){ echo " progress-fill-ok"; } ?>" style="width: <?= $percent ?>%"></div>
                </div>
                <div class="progress-top">
                    <p><?= $message ?></p>
                    <b><?= $percent ?>%</b>
                </div>
                <p class="progress-foot">
                    <?= count($shops) ?> toko sudah ikut<?php if($unpaid > 0){ ?> &middot; <?= $unpaid ?> <?= $unit ?> menunggu pembayaran<?php } ?>
                </p>
            </div>
        </div>
