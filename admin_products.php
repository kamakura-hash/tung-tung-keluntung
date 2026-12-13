<?php
require_once "includes/init.php";
requireRole("admin");
$title = "Admin - Produk";
$dashboard = true;
$error = "";
$success = "";
$editId = "";
$form = array("category_id" => "", "product_name" => "", "brand" => "", "price" => "", "unit" => "",
    "weight_kg" => "", "moq" => "", "stock" => "", "pack_content" => "");

if(isset($_GET['delete'])){
    $id = (int) $_GET['delete'];
    if(mysqli_num_rows(mysqli_query($conn, "SELECT item_id FROM order_items WHERE product_id = $id")) > 0){
        $error = "Produk sudah pernah dipesan, tidak bisa dihapus";
    } else{
        mysqli_query($conn, "DELETE FROM products WHERE product_id = $id");
        $success = "Produk dihapus.";
    }
}
if(isset($_GET['edit'])){
    $id = (int) $_GET['edit'];
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $id"));
    if($row){
        $editId = $id;
        $form = $row;
    }
}
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $editId = $_POST['product_id'];
    $input = array();
    foreach($form as $key => $value){
        $input[$key] = trim($_POST[$key]);
    }
    $form = $input;
    if($form['product_name'] == "" || $form['brand'] == "" || $form['unit'] == ""){
        $error = "Nama, merek, dan satuan harus diisi";
    } else if(!isOnlyNumbers($form['price']) || !isOnlyNumbers($form['moq']) || !isOnlyNumbers($form['stock'])){
        $error = "Harga, MOQ, dan stok harus berupa angka";
    } else if(!isDecimalNumber($form['weight_kg'])){
        $error = "Berat harus berupa angka";
    } else if($editId == ""){
        $stmt = mysqli_prepare($conn, "INSERT INTO products (category_id, product_name, brand, price, unit, weight_kg, moq, stock, pack_content) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ississiis", $form['category_id'], $form['product_name'], $form['brand'], $form['price'],
            $form['unit'], $form['weight_kg'], $form['moq'], $form['stock'], $form['pack_content']);
        mysqli_stmt_execute($stmt);
        $success = "Produk ditambahkan.";
    } else{
        $id = (int) $editId;
        $stmt = mysqli_prepare($conn, "UPDATE products SET category_id = ?, product_name = ?, brand = ?, price = ?, unit = ?, weight_kg = ?, moq = ?, stock = ?, pack_content = ? WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, "ississiisi", $form['category_id'], $form['product_name'], $form['brand'], $form['price'],
            $form['unit'], $form['weight_kg'], $form['moq'], $form['stock'], $form['pack_content'], $id);
        mysqli_stmt_execute($stmt);
        $success = "Produk diperbarui.";
    }
    if($error == ""){
        $editId = "";
        foreach($input as $key => $value){
            $form[$key] = "";
        }
    }
}
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
$products = mysqli_query($conn, "SELECT products.*, categories.category_name FROM products
    JOIN categories ON products.category_id = categories.category_id ORDER BY products.product_id ASC");
$fields = array("product_name" => "Nama Produk", "brand" => "Merek", "price" => "Harga", "unit" => "Satuan",
    "weight_kg" => "Berat (kg)", "moq" => "MOQ", "stock" => "Stok",
    "pack_content" => "Isi per Satuan (contoh: 40 bungkus)");
$search = "";
if(isset($_GET['q'])){
    $search = trim($_GET['q']);
}
$rows = array();
$allProducts = 0;
while($product = mysqli_fetch_assoc($products)){
    $allProducts = $allProducts + 1;
    if($search == "" || stripos($product['brand'] . " " . $product['product_name'] . " " . $product['category_name'], $search) !== false){
        $rows[] = $product;
    }
}
include "includes/header.php";
?>
        <div class="dash-columns">
            <section class="panel product-form">
                <h2><?= $editId == "" ? "Tambah produk" : "Ubah produk" ?></h2>
            <form method="post" action="admin_products.php">
                <input type="hidden" name="product_id" value="<?= e($editId) ?>">
                <label for="category_id">Kategori</label>
                <?php
                $categoryList = array();
                while($category = mysqli_fetch_assoc($categories)){
                    $categoryList[$category['category_id']] = $category['category_name'];
                }
                dropdownBox("category_id", $categoryList, $form['category_id']);
                ?>
                <?php foreach($fields as $key => $label){ ?>
                    <label for="<?= $key ?>"><?= $label ?></label>
                    <input type="text" id="<?= $key ?>" name="<?= $key ?>" value="<?= e($form[$key]) ?>">
                <?php } ?>
                <button type="submit" class="btn btn-primary btn-sm"><?= $editId == "" ? "Tambah Produk" : "Simpan Perubahan" ?></button>
                <?php if($editId != ""){ ?>
                    <a class="btn btn-outline btn-sm" href="admin_products.php">Batal</a>
                <?php } ?>
            </form>
            </section>

            <section class="panel product-list">
                <?php dashTitle("Daftar produk", count($rows)); ?>
                <div class="panel-tools">
                    <form method="get" action="admin_products.php" class="dash-search">
                        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari produk atau kategori">
                        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
                    </form>
                </div>
                <div class="table-scroll">
                    <table class="dash-table">
                        <tr><th>Produk</th><th>Harga</th><th>MOQ</th><th>Stok</th><th>Aksi</th></tr>
                        <?php if(count($rows) == 0){ ?>
                            <tr><td colspan="5" class="dash-empty">Tidak ada produk yang cocok.</td></tr>
                        <?php } ?>
                        <?php foreach($rows as $product){ ?>
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="thumb">
                                            <?php if($product['image'] != ""){ ?><img src="assets/img/produk/<?= e($product['image']) ?>" alt=""><?php } ?>
                                        </span>
                                        <div>
                                            <b><?= e($product['brand'] . " - " . $product['product_name']) ?></b>
                                            <small><?= e($product['category_name']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= rupiah($product['price']) ?><small>per <?= e($product['unit']) ?></small></td>
                                <td><?= $product['moq'] ?></td>
                                <td><?= $product['stock'] ?></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-outline btn-sm" href="admin_products.php?edit=<?= $product['product_id'] ?>">Edit</a>
                                        <a class="btn btn-outline btn-sm btn-cancel" href="admin_products.php?delete=<?= $product['product_id'] ?>"
                                           onclick="return confirm('Hapus produk ini?')">Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>
            </section>
        </div>
<?php include "includes/footer.php"; ?>
