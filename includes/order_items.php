<?php
//Tampilkan isi satu pesanan: nama barang, jumlah, dan satuannya. Materinya ada di PPT sesi 9, pas bahas JOIN antar table
$itemResult = mysqli_query($conn, "SELECT order_items.*, products.brand, products.product_name, products.unit FROM order_items JOIN products ON order_items.product_id = products.product_id WHERE order_items.order_id = " . (int) $orderId);
//Cetak barangnya satu per satu
while($item = mysqli_fetch_assoc($itemResult)){
    //Formatnya: merek nama x jumlah satuan
    echo e($item['brand'] . " " . $item['product_name']) . " x " . $item['qty'] . " " . e($item['unit']);
    //Barang yang batal diberi keterangan alasannya
    if($item['status'] == "batal"){
        echo " <span class=\"status-text\">(dibatalkan: MOQ/pembayaran tidak terpenuhi)</span>";
    }
    //Pindah baris untuk barang berikutnya
    echo "<br>";
}
?>
