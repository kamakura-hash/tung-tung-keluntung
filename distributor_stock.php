<?php
require_once "includes/init.php";
requireRole("distributor");
$title = "Distributor - Stok";
$dashboard = true;
$error = "";
$success = "";
//Update stok dari form kecil di tiap baris. Konsepnya sama dengan PPT sesi 8, yaitu kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] == "POST"){
    //Ambil ID produk dan stok baru dari form
    $productId = (int) $_POST['product_id'];
    $stock = trim($_POST['stock']);
    //Stok cuma boleh angka. Dasarnya dari PPT sesi 8: validasi form di PHP
    if(!isOnlyNumbers($stock)){
        $error = "Stok harus berupa angka";
    } else{
        //supplierFilter ikut dipasang supaya distributor tidak bisa mengubah produk merek lain. Bisa dilihat lagi di PPT sesi 9, materi query UPDATE
        $stmt = mysqli_prepare($conn, "UPDATE products SET stock = ? WHERE product_id = ? AND $supplierFilter");
        //Pasang stok dan ID ke query
        mysqli_stmt_bind_param($stmt, "ii", $stock, $productId);
        mysqli_stmt_execute($stmt);
        $success = "Stok diperbarui";
    }
}
$tabs = array("semua" => "Semua", "aman" => "Aman", "menipis" => "Di bawah MOQ", "habis" => "Habis");
$filter = "semua";
if(isset($_GET['filter']) && isset($tabs[$_GET['filter']])){
    $filter = $_GET['filter'];
}
$search = "";
if(isset($_GET['q'])){
    $search = trim($_GET['q']);
}
//Ambil produk milik distributor saja
$result = mysqli_query($conn, "SELECT * FROM products WHERE $supplierFilter ORDER BY product_id ASC");
$count = array("semua" => 0, "aman" => 0, "menipis" => 0, "habis" => 0);
$rows = array();
//Tiap produk dikelompokkan: habis (stok 0), menipis (di bawah MOQ), atau aman. Masih ingat percabangan if dan switch di PPT sesi 7? Nah, itu dipakai di sini
while($product = mysqli_fetch_assoc($result)){
    $group = "aman";
    if($product['stock'] == 0){
        $group = "habis";
    } else if($product['stock'] < $product['moq']){
        $group = "menipis";
    }
    $product['group'] = $group;
    $count['semua'] = $count['semua'] + 1;
    $count[$group] = $count[$group] + 1;
    //Tampil kalau cocok dengan tab DAN pencarian
    if(($filter == "semua" || $filter == $group)
        && ($search == "" || stripos($product['brand'] . " " . $product['product_name'], $search) !== false)){
        $rows[] = $product;
    }
}
$stockDot = array("aman" => "ok", "menipis" => "low", "habis" => "empty");
//URL ini dipakai supaya setelah update, filter dan pencarian tidak hilang
$self = "distributor_stock.php?filter=" . $filter . "&q=" . urlencode($search);
include "includes/header.php";
?>
        <div class="stat-row">
            <div class="stat"><p>Semua produk</p><b><?= $count['semua'] ?></b><span class="key">terdaftar</span></div>
            <div class="stat"><p>Aman</p><b><?= $count['aman'] ?></b><span class="key key-ok">cukup untuk MOQ</span></div>
            <div class="stat"><p>Di bawah MOQ</p><b><?= $count['menipis'] ?></b><span class="key key-low">segera tambah</span></div>
            <div class="stat"><p>Habis</p><b><?= $count['habis'] ?></b><span class="key key-empty">stok 0</span></div>
        </div>
        <section class="panel">
            <?php dashTitle("Stok produk", $count['semua']); ?>
            <div class="panel-tools">
                <div class="filter-tabs">
                    <?php foreach($tabs as $key => $label){ ?>
                        <a href="distributor_stock.php?filter=<?= $key ?>"<?php if($filter == $key){ echo ' class="filter-active"'; } ?>><?= $label ?> <span><?= $count[$key] ?></span></a>
                    <?php } ?>
                </div>
                <form method="get" action="distributor_stock.php" class="dash-search">
                    <input type="hidden" name="filter" value="<?= $filter ?>">
                    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari produk">
                    <button type="submit" class="btn btn-outline btn-sm">Cari</button>
                </form>
            </div>
            <div class="table-scroll">
                <!--Table stok. Cara ini diajarkan di PPT sesi 2 tentang membuat table di HTML-->
                <table class="dash-table">
                    <thead>
                        <tr><th>Produk</th><th>MOQ</th><th>Keadaan</th><th>Stok</th></tr>
                    </thead>
                    <tbody>
                    <?php if(count($rows) == 0){ ?>
                        <tr><td colspan="4" class="dash-empty">Tidak ada produk yang cocok</td></tr>
                    <?php } ?>
                    <?php foreach($rows as $product){ ?>
                        <tr>
                            <td>
                                <div class="who">
                                    <span class="thumb">
                                        <?php if($product['image'] != ""){ ?><img src="assets/img/produk/<?= e($product['image']) ?>" alt=""><?php } ?>
                                    </span>
                                    <div>
                                        <b><?= e($product['brand']) ?></b>
                                        <small><?= e($product['product_name']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= $product['moq'] ?> <?= e($product['unit']) ?></td>
                            <td><span class="key key-<?= $stockDot[$product['group']] ?>"><?= $tabs[$product['group']] ?></span></td>
                            <td>
                                <!--Form update stok per produk-->
                                <form method="post" action="<?= e($self) ?>" class="stock-form">
                                    <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                    <input type="text" name="stock" value="<?= $product['stock'] ?>">
                                    <span><?= e($product['unit']) ?></span>
                                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="panel-foot">Menampilkan <?= count($rows) ?> dari <?= $count['semua'] ?> produk</p>
        </section>
<?php include "includes/footer.php"; ?>
