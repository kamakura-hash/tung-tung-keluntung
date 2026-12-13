<?php
require_once "includes/init.php";
requireRole("member");
$userId = (int) $_SESSION['user_id'];
if(!hasActiveMembership($conn, $userId)){
    header("Location: membership.php");
    exit();
}
$title = "Pesan";
$error = "";
$today = date("l");
$isOpen = date("H") < $deadlineHour;

// produk yang kategorinya dibuka hari ini
$result = mysqli_query($conn, "SELECT products.*, categories.category_name, categories.requires_prepay FROM products
    JOIN categories ON products.category_id = categories.category_id
    JOIN schedules ON categories.category_id = schedules.category_id
    WHERE schedules.day_name = '$today' ORDER BY categories.category_name ASC, products.brand ASC");
$products = array();
while($row = mysqli_fetch_assoc($result)){
    $products[] = $row;
}
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT address FROM users WHERE user_id = $userId"));
$address = $user['address'];

if($_SERVER['REQUEST_METHOD'] == "POST" && $isOpen){
    $address = trim($_POST['address']);
    $method = $_POST['payment_method'];
    $items = array();
    $total = 0;
    $needPrepay = false;
    foreach($products as $product){
        $id = $product['product_id'];
        $qty = "";
        if(isset($_POST['qty'][$id])){
            $qty = trim($_POST['qty'][$id]);
        }
        if($qty != "" && $qty != "0"){
            if(!isOnlyNumbers($qty)){
                $error = "Jumlah harus berupa angka";
            } else if($qty > $product['stock']){
                $error = "Stok " . $product['brand'] . " tidak cukup";
            } else{
                $items[] = array("product_id" => $id, "qty" => (int) $qty, "price" => $product['price']);
                $total = $total + $qty * $product['price'];
                if($product['requires_prepay'] == 1){
                    $needPrepay = true;
                }
            }
        }
    }
    if($error == ""){
        if(count($items) == 0){
            $error = "Isi jumlah minimal satu produk";
        } else if($address == ""){
            $error = "Alamat pengiriman harus diisi";
        } else if($method != "COD" && $method != "Transfer" && $method != "DP"){
            $error = "Pilih cara pembayaran";
        } else if($needPrepay && $method == "COD"){
            $error = "Pesanan berisi rokok wajib Transfer atau DP";
        }
    }
    if($error == ""){
        $orderDate = date("Y-m-d");
        $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, order_date, address, payment_method, total) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isssi", $userId, $orderDate, $address, $method, $total);
        mysqli_stmt_execute($stmt);
        $last = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(order_id) AS last_id FROM orders WHERE user_id = $userId"));
        $orderId = $last['last_id'];
        foreach($items as $item){
            $stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iiii", $orderId, $item['product_id'], $item['qty'], $item['price']);
            mysqli_stmt_execute($stmt);
        }
        unset($_SESSION['cart']);
        if($method == "COD"){
            header("Location: dashboard.php?message=ordered");
        } else{
            header("Location: payment.php?order_id=" . $orderId);
        }
        exit();
    }
}
include "includes/header.php";
?>
        <p class="subtitle">Hari ini <?= dayName($today) ?>. Pemesanan dibuka jam 00.00 - <?= $deadlineHour ?>.00.</p>
        <?php if(!$isOpen){ ?>
            <div class="card"><p>Pemesanan hari ini sudah ditutup jam <?= $deadlineHour ?>.00. Dibuka lagi besok jam 00.00.</p></div>
        <?php } else{ ?>
            <form method="post" action="order.php" onsubmit="return confirm('Kirim pesanan ini?')">
                <div class="table-card">
                    <table>
                        <tr><th>Kategori</th><th>Produk</th><th>Harga</th><th>Stok</th><th>Jumlah</th></tr>
                        <?php foreach($products as $product){ ?>
                            <tr>
                                <td><?= e($product['category_name']) ?></td>
                                <td><?= e($product['brand']) ?> - <?= e($product['product_name']) ?></td>
                                <td><?= rupiah($product['price']) ?> / <?= e($product['unit']) ?></td>
                                <td><?= $product['stock'] ?></td>
                                <td><input type="number" min="0" name="qty[<?= $product['product_id'] ?>]" value="<?= isset($_SESSION['cart'][$product['product_id']]) ? $_SESSION['cart'][$product['product_id']] : 0 ?>"></td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>
                <div class="card">
                    <label for="address">Alamat Pengiriman</label>
                    <textarea id="address" name="address"><?= e($address) ?></textarea>
                    <label for="payment_method">Cara Pembayaran</label>
                    <select id="payment_method" name="payment_method">
                        <option value="COD">COD (bayar di tempat)</option>
                        <option value="Transfer">Transfer penuh</option>
                        <option value="DP">DP 30%</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Buat Pesanan</button>
                </div>
            </form>
        <?php } ?>
<?php include "includes/footer.php"; ?>
