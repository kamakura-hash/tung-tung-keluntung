<?php
//Page Keranjang sekaligus tempat membuat pesanan
require_once "includes/init.php";
requireRole("member");
//ID toko yang sedang login
$userId = (int) $_SESSION['user_id'];

//Membership habis, arahkan ke page status membership
if(!hasActiveMembership($conn, $userId)){
    header("Location: membership.php");
    exit();
}
$title = "Keranjang";
$hideTitle = true;
$error = "";
//Hari ini dan status jam pesan
$today = date("l");
$isOpen = date("H") < $deadlineHour;
//Ambil hanya produk yang dijual hari ini, lengkap dengan aturan pembayaran kategorinya. Ini pakai ilmu dari PPT sesi 9 soal JOIN antar table
$result = mysqli_query($conn, "SELECT products.*, categories.category_name, categories.requires_prepay, categories.allow_dp FROM products JOIN categories ON products.category_id = categories.category_id JOIN schedules ON categories.category_id = schedules.category_id WHERE schedules.day_name = '$today' ORDER BY categories.category_name ASC, products.brand ASC");
$products = array();
//Hasil query dipindahkan ke array supaya bisa dipakai berulang

while($row = mysqli_fetch_assoc($result)){
    $products[] = $row;
}
//Alamat toko dipakai sebagai isian awal alamat pengiriman
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT address FROM users WHERE user_id = $userId"));
$address = $user['address'];
$cart = array();
if(isset($_SESSION['cart'])){
    $cart = $_SESSION['cart'];
}
$rows = array();
$kept = array();
$totalQty = 0;
$cartTotal = 0;
//Cocokkan isi cart dengan produk hari ini, sambil menghitung harga paket, total barang, dan total harga. Konsepnya sama dengan PPT sesi 7, yaitu operator hitung-hitungan
foreach($products as $product){
    $id = $product['product_id'];
    if(isset($cart[$id])){
        //Tempelkan jumlah dan harga paket ke data produk
        $product['qty'] = $cart[$id];
        $product['normal_price'] = $product['price'];
        $product['price'] = unitPrice($product['price'], $cart[$id]);
        $rows[] = $product;
        //Simpan ke daftar yang ditampilkan
        $kept[$id] = $cart[$id];
        $totalQty = $totalQty + $cart[$id];
        $cartTotal = $cartTotal + $cart[$id] * $product['price'];
    }
}
//Produk yang sudah tidak dijual hari ini otomatis keluar dari cart

if(count($kept) > 0){
    //Cart di session diperbarui dengan barang yang masih valid
    $_SESSION['cart'] = $kept;
} else{
    unset($_SESSION['cart']);
}
//DP hanya tersedia kalau tidak ada satu pun kategori yang melarang DP
$noDp = array();
foreach($rows as $row){
    if($row['allow_dp'] == 0){
        //Catat kategori yang tidak boleh DP
        $noDp[$row['category_id']] = $row['category_name'];
    }
}
//Pilihan cara bayar dasar
$methods = array("COD" => "COD (bayar di tempat)", "Transfer" => "Transfer penuh");
if(count($noDp) == 0){
    //Tambahkan DP kalau diizinkan
    $methods['DP'] = "DP 30%";
}
//Ambil error dari cart.php (misalnya stok kurang), tampilkan sekali lalu dihapus
if(isset($_SESSION['cart_error'])){
    $error = $_SESSION['cart_error'];
    unset($_SESSION['cart_error']);
}
//Button Buat Pesanan ditekan, dan masih dalam jam pesan. Dasarnya dari PPT sesi 8: kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] == "POST" && $isOpen){
    $address = trim($_POST['address']);
    $method = $_POST['payment_method'];
    $items = array();
    $total = 0;
    $needPrepay = false;
    //Susun daftar barang yang akan disimpan. Rokok (requires_prepay) menandai pesanan wajib bayar di muka
    foreach($rows as $row){
        //Stok dicek lagi sesaat sebelum pesanan dibuat
        if($row['qty'] > $row['stock']){
            $error = "Stok " . $row['brand'] . " tidak cukup";
        } else{
            //Masukkan ke daftar barang, lalu tambahkan ke total
            $items[] = array("product_id" => $row['product_id'], "qty" => (int) $row['qty'], "price" => $row['price']);
            $total = $total + $row['qty'] * $row['price'];
            if($row['requires_prepay'] == 1){
                $needPrepay = true;
            }
        }
    }
    //Validasi berurutan: cart tidak kosong, alamat diisi dan di Jabodetabek, cara bayar valid. Bisa dilihat lagi di PPT sesi 8, materi validasi form di PHP
    if($error == ""){
        if(count($items) == 0){
            $error = "Keranjang masih kosong";
        } else if($address == ""){
            $error = "Alamat pengiriman harus diisi";
        } else if(!inJabodetabek($address)){
            $error = "Alamat di luar Jabodetabek, pesanan tidak bisa dibuat";
        } else if(!isset($methods[$method])){
            $error = "Pilih cara pembayaran";
        } else if($needPrepay && $method == "COD"){
            $error = "Pesanan berisi rokok wajib Transfer atau DP";
        }
    }
    if($error == ""){
        $orderDate = date("Y-m-d");
        //Simpan data utama pesanan ke tabel orders. Masih ingat menambah data pakai INSERT di PPT sesi 9? Nah, itu dipakai di sini
        $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, order_date, address, payment_method, total) VALUES (?, ?, ?, ?, ?)");
        //"isssi": integer, tiga string, lalu integer
        mysqli_stmt_bind_param($stmt, "isssi", $userId, $orderDate, $address, $method, $total);
        mysqli_stmt_execute($stmt);
        //Ambil ID pesanan yang barusan dibuat, dipakai untuk menyimpan barang-barangnya
        $last = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(order_id) AS last_id FROM orders WHERE user_id = $userId"));
        $orderId = $last['last_id'];
        //Satu pesanan bisa berisi banyak barang, jadi disimpan satu per satu ke order_items. Cara ini diajarkan di PPT sesi 7 tentang perulangan (looping)
        foreach($items as $item){
            $stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
            //Harga disimpan per barang, jadi kalau harga produk naik, pesanan lama tidak ikut berubah
            mysqli_stmt_bind_param($stmt, "iiii", $orderId, $item['product_id'], $item['qty'], $item['price']);
            mysqli_stmt_execute($stmt);
        }
        //Pesanan sudah tersimpan, cart dikosongkan
        unset($_SESSION['cart']);
        //COD langsung ke page Pesanan Saya. Transfer dan DP diarahkan ke page pembayaran
        if($method == "COD"){
            header("Location: dashboard.php?message=ordered");
        } else{
            header("Location: payment.php?order_id=" . $orderId);
        }
        exit();
    }
}
if(count($rows) == 0){
    $error = "";
}
include "includes/header.php";
?>
        <!--Kalau cart kosong, tampilkan gambar dan ajakan belanja-->
        <?php if(count($rows) == 0){ ?>
            <div class="cart-empty">
                <img src="assets/img/keranjang-kosong.svg" alt="">
                <h1>Keranjang masih kosong</h1>
                <p>Tambahkan produk yang dijual hari <?= dayName($today) ?>, lalu gabung bersama toko lain</p>
                <a href="index.php#produk-hari-ini">Lihat produk hari ini</a>
            </div>
        <?php } else{ ?>
            <div class="cart-layout">
                <!--Form ini dikirim ke cart.php, dipakai untuk semua button ubah jumlah dan hapus-->
                <form method="post" action="cart.php" id="cartForm">
                    <!--Button tersembunyi: supaya tekan Enter di input jumlah tidak dianggap menekan button hapus-->
                    <button type="submit" class="cart-hidden" name="update" value="1">Perbarui</button>
                    <div class="table-card">
                        <!--Table isi cart. Referensinya PPT sesi 2 bagian membuat table di HTML-->
                        <table class="cart-table">
                            <thead>
                                <tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach($rows as $row){ ?>
                                <!--ID produk dipakai untuk semua button di baris ini-->
                                <?php $id = $row['product_id']; ?>
                                <tr>
                                    <td>
                                        <div class="cart-product">
                                            <!--value button membawa ID produk yang mau dihapus-->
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
                                    <td>
                                        <?= rupiah($row['price']) ?>
                                        <!--Kalau dapat diskon paket, harga normalnya ditampilkan dicoret-->
                                        <?php if($row['price'] < $row['normal_price']){ ?>
                                            <del class="cart-note"><?= rupiah($row['normal_price']) ?></del>
                                            <span class="pack-save">Harga paket</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <div class="cart-qty">
                                            <button type="submit" name="minus" value="<?= $id ?>" title="Kurangi">&minus;</button>
                                            <!--Waktu angkanya diubah, form langsung dikirim lewat onchange. Code ini sama kayak materi PPT sesi 6 tentang event di JavaScript-->
                                            <input type="number" min="1" max="<?= $row['stock'] ?>" name="qty[<?= $id ?>]" value="<?= $row['qty'] ?>" onchange="document.getElementById('cartForm').submit()">
                                            <button type="submit" name="plus" value="<?= $id ?>" title="Tambah">+</button>
                                        </div>
                                        <span class="cart-note"><?= e($row['unit']) ?></span>
                                    </td>
                                    <!--Subtotal = jumlah dikali harga-->
                                    <td><b><?= rupiah($row['qty'] * $row['price']) ?></b></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="cart-actions">
                        <a class="btn btn-outline" href="index.php#produk-hari-ini">Tambah Produk Lain</a>
                        <!--confirm memunculkan pertanyaan dulu, supaya cart tidak terhapus tidak sengaja-->
                        <button type="submit" class="cart-clear" name="clear" value="1" onclick="return confirm('Kosongkan keranjang?')">Kosongkan Keranjang</button>
                    </div>
                    <h2 class="cart-progress-title">Pesanan gabungan hari ini</h2>
                    <div class="cart-progress-list">
                        <!--Untuk tiap barang, tampilkan seberapa jauh pesanan gabungannya menuju MOQ-->
                        <?php foreach($rows as $row){ ?>
                            <?php
                            //Hitung progress gabungan produk ini
                            $group = groupProgress($conn, $row['product_id']);
                            $collected = $group['collected'];
                            //Target minimal 1 supaya tidak ada pembagian dengan nol
                            $target = max(1, $row['moq']);
                            $unit = e($row['unit']);
                            //percent = bagian yang sudah terkumpul, mine = tambahan dari pesanan kita. Totalnya tidak lewat 100
                            $percent = min(100, (int) ($collected * 100 / $target));
                            $mine = min(100 - $percent, (int) ($row['qty'] * 100 / $target));
                            //Sisa yang masih dibutuhkan
                            $remaining = $row['moq'] - $collected;
                            $done = $remaining <= 0;
                            //Pesan yang ditampilkan menyesuaikan kondisi MOQ. Materinya ada di PPT sesi 7, pas bahas percabangan if dan switch
                            if($group['processed']){
                                $badge = "Diteruskan";
                                $message = "Sudah diteruskan ke distributor";
                            } else if($done){
                                $badge = "Tercapai";
                                $message = "Target terpenuhi, diproses setelah jam " . $deadlineHour . ".00";
                            } else if($row['qty'] >= $remaining){
                                $badge = "Kurang " . $remaining . " " . $row['unit'];
                                $message = "Pesananmu (" . $row['qty'] . " " . $unit . ") sudah cukup untuk memenuhi target";
                            } else{
                                $badge = "Kurang " . $remaining . " " . $row['unit'];
                                $message = "Dengan pesananmu (" . $row['qty'] . " " . $unit . "), tinggal " . ($remaining - $row['qty']) . " " . $unit . " lagi";
                            }
                            ?>
                            <div class="card cart-progress">
                                <div class="cart-progress-head">
                                    <b><?= e($row['brand']) ?> <?= e($row['product_name']) ?></b>
                                    <span class="progress-badge<?php if($done){ echo " progress-ok"; } ?>"><?= e($badge) ?></span>
                                </div>
                                <p class="cart-progress-count"><b><?= $collected ?></b> / <?= $row['moq'] ?> <?= $unit ?> terkumpul</p>
                                <div class="progress-track">
                                    <div class="progress-fill<?php if($done){ echo " progress-fill-ok"; } ?>" style="width: <?= $percent ?>%"></div>
                                    <div class="cart-progress-mine" style="width: <?= $mine ?>%"></div>
                                </div>
                                <p class="cart-note"><?= $percent ?>% terkumpul. <?= $message ?></p>
                                <?php if($group['unpaid'] > 0){ ?>
                                    <p class="cart-note"><?= $group['unpaid'] ?> <?= $unit ?> lagi menunggu pembayaran</p>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                    <p class="cart-note">Bagian oranye muda adalah pesananmu. Transfer dan DP baru dihitung setelah pembayaran diverifikasi</p>
                </form>
                <!--Ringkasan belanja di sebelah kanan-->
                <div class="card cart-summary">
                    <h3>Ringkasan Pesanan</h3>
                    <div class="cart-line"><span>Jenis produk</span><b><?= count($rows) ?></b></div>
                    <div class="cart-line"><span>Jumlah barang</span><b><?= $totalQty ?></b></div>
                    <div class="cart-line cart-total"><span>Total</span><b><?= rupiah($cartTotal) ?></b></div>
                    <!--Lewat jam tutup, form pemesanan disembunyikan-->
                    <?php if(!$isOpen){ ?>
                        <p class="cart-note">Pemesanan hari ini sudah ditutup jam <?= $deadlineHour ?>.00. Dibuka lagi besok jam 00.00</p>
                    <?php } else{ ?>
                        <!--Form kirim pesanan: alamat, cara bayar, lalu konfirmasi-->
                        <form method="post" action="order.php" onsubmit="return confirm('Kirim pesanan ini?')">
                            <label for="address">Alamat Pengiriman</label>
                            <textarea id="address" name="address"><?= e($address) ?></textarea>
                            <p class="cart-note address-note">Khusus Jabodetabek. Contoh: Jl. Melati 1, Tebet, Jakarta</p>
                            <label for="payment_method">Cara Pembayaran</label>
                            <?php dropdownBox("payment_method", $methods); ?>
                            <?php if(count($noDp) > 0){ ?>
                                <!--implode menggabungkan nama kategori dengan kata "dan"-->
                                <p class="cart-note cart-dp-note">DP 30% tidak tersedia karena keranjang berisi produk <?= e(implode(" dan ", $noDp)) ?></p>
                            <?php } ?>
                            <button type="submit" class="btn btn-primary cart-button">Buat Pesanan</button>
                        </form>
                        <p class="cart-note">Pesan sebelum jam <?= $deadlineHour ?>.00 hari ini</p>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
<?php include "includes/footer.php"; ?>
