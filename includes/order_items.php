<?php
// Menampilkan isi sebuah pesanan. Perlu $conn dan $orderId
$itemResult = mysqli_query($conn, "SELECT order_items.*, products.brand, products.product_name, products.unit FROM order_items
    JOIN products ON order_items.product_id = products.product_id WHERE order_items.order_id = " . (int) $orderId);
while($item = mysqli_fetch_assoc($itemResult)){
    echo e($item['brand'] . " " . $item['product_name']) . " x " . $item['qty'] . " " . e($item['unit']);
    if($item['status'] == "batal"){
        echo " <span class=\"status-text\">(dibatalkan: MOQ/pembayaran tidak terpenuhi)</span>";
    }
    echo "<br>";
}
?>
