<?php
require_once "includes/init.php";
requireRole("member");
$userId = (int) $_SESSION['user_id'];
if(!hasActiveMembership($conn, $userId)){
    header("Location: membership.php");
    exit();
}
$title = "Keranjang";
$hideTitle = true;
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

// isi keranjang: hanya produk yang dibuka hari ini, sisanya dibuang
$cart = array();
if(isset($_SESSION['cart'])){
    $cart = $_SESSION['cart'];
}
$rows = array();
$kept = array();
$totalQty = 0;
$cartTotal = 0;
foreach($products as $product){
    $id = $product['product_id'];
    if(isset($cart[$id])){
        $product['qty'] = $cart[$id];
        $rows[] = $product;
        $kept[$id] = $cart[$id];
        $totalQty = $totalQty + $cart[$id];
        $cartTotal = $cartTotal + $cart[$id] * $product['price'];
    }
}
if(count($kept) > 0){
    $_SESSION['cart'] = $kept;
} else{
    unset($_SESSION['cart']);
}
if(isset($_SESSION['cart_error'])){
    $error = $_SESSION['cart_error'];
    unset($_SESSION['cart_error']);
}

if($_SERVER['REQUEST_METHOD'] == "POST" && $isOpen){
    $address = trim($_POST['address']);
    $method = $_POST['payment_method'];
    $items = array();
    $total = 0;
    $needPrepay = false;
    foreach($rows as $row){
        if($row['qty'] > $row['stock']){
            $error = "Stok " . $row['brand'] . " tidak cukup";
        } else{
            $items[] = array("product_id" => $row['product_id'], "qty" => (int) $row['qty'], "price" => $row['price']);
            $total = $total + $row['qty'] * $row['price'];
            if($row['requires_prepay'] == 1){
                $needPrepay = true;
            }
        }
    }
    if($error == ""){
        if(count($items) == 0){
            $error = "Keranjang masih kosong";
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
        <div class="cart-heading">
            <h1>Keranjang</h1>
            <p><a href="index.php">Beranda</a> / Keranjang</p>
        </div>
        <?php if(count($rows) == 0){ ?>
            <div class="card cart-empty">
                <p>Keranjang masih kosong. Tambahkan produk yang dijual hari <?= dayName($today) ?>.</p>
                <a class="btn btn-primary" href="index.php#produk-hari-ini">Lihat Produk Hari Ini</a>
            </div>
        <?php } else{ ?>
            <div class="cart-layout">
                <form method="post" action="cart.php" id="cartForm">
                    <!-- tombol pertama di form, dipakai saat menekan Enter di kolom jumlah -->
                    <button type="submit" class="cart-hidden" name="update" value="1">Perbarui</button>
                    <div class="table-card">
                        <table class="cart-table">
                            <tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr>
                            <?php foreach($rows as $row){ ?>
                                <?php $id = $row['product_id']; ?>
                                <tr>
                                    <td>
                                        <div class="cart-product">
                                            <button type="submit" class="cart-remove" name="remove" value="<?= $id ?>" title="Hapus">&times;</button>
                                            <div class="cart-photo">
                                                <?php if($row['image'] != ""){ ?>
                                                    <img src="assets/img/produk/<?= e($row['image']) ?>" alt="<?= e($row['brand']) ?>">
                                                <?php } ?>
                                            </div>
                                            <div>
                                                <a class="cart-name" href="produk.php?product_id=<?= $id ?>"><?= e($row['brand']) ?> <?= e($row['product_name']) ?></a>
                                                <span class="cart-note"><?= e($row['category_name']) ?></span>
                                                <span class="cart-note">Min. diantar <?= $row['moq'] ?> <?= e($row['unit']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= rupiah($row['price']) ?></td>
                                    <td>
                                        <div class="cart-qty">
                                            <button type="submit" name="minus" value="<?= $id ?>" title="Kurangi">&minus;</button>
                                            <input type="number" min="1" max="<?= $row['stock'] ?>" name="qty[<?= $id ?>]" value="<?= $row['qty'] ?>" onchange="document.getElementById('cartForm').submit()">
                                            <button type="submit" name="plus" value="<?= $id ?>" title="Tambah">+</button>
                                        </div>
                                        <span class="cart-note"><?= e($row['unit']) ?></span>
                                    </td>
                                    <td><b><?= rupiah($row['qty'] * $row['price']) ?></b></td>
                                </tr>
                            <?php } ?>
                        </table>
                    </div>
                    <div class="cart-actions">
                        <a class="btn btn-outline" href="index.php#produk-hari-ini">Tambah Produk Lain</a>
                        <button type="submit" class="cart-clear" name="clear" value="1" onclick="return confirm('Kosongkan keranjang?')">Kosongkan Keranjang</button>
                    </div>
                </form>
                <div class="card cart-summary">
                    <h3>Ringkasan Pesanan</h3>
                    <div class="cart-line"><span>Jenis produk</span><b><?= count($rows) ?></b></div>
                    <div class="cart-line"><span>Jumlah barang</span><b><?= $totalQty ?></b></div>
                    <div class="cart-line cart-total"><span>Total</span><b><?= rupiah($cartTotal) ?></b></div>
                    <?php if(!$isOpen){ ?>
                        <p class="cart-note">Pemesanan hari ini sudah ditutup jam <?= $deadlineHour ?>.00. Dibuka lagi besok jam 00.00.</p>
                    <?php } else{ ?>
                        <form method="post" action="order.php" onsubmit="return confirm('Kirim pesanan ini?')">
                            <label for="address">Alamat Pengiriman</label>
                            <textarea id="address" name="address"><?= e($address) ?></textarea>
                            <label for="payment_method">Cara Pembayaran</label>
                            <?php dropdownBox("payment_method", array("COD" => "COD (bayar di tempat)", "Transfer" => "Transfer penuh", "DP" => "DP 30%")); ?>
                            <button type="submit" class="btn btn-primary cart-button">Buat Pesanan</button>
                        </form>
                        <p class="cart-note">Pesan sebelum jam <?= $deadlineHour ?>.00 hari ini.</p>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
<?php include "includes/footer.php"; ?>
