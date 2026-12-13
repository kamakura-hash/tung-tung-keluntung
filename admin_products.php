<?php
require_once "includes/init.php";
//Page kelola produk: tambah, ubah, hapus, dan cari. Ini contoh CRUD lengkap. Ini pakai ilmu dari PPT sesi 11 soal CRUD (tambah, lihat, ubah, hapus)
requireRole("admin");
$title = "Admin - Produk";
$dashboard = true;
$error = "";
$success = "";
//editId kosong berarti mode tambah, kalau ada isinya berarti mode ubah
$editId = "";
$form = array("category_id" => "", "product_name" => "", "brand" => "", "price" => "", "unit" => "",
    "weight_kg" => "", "moq" => "", "stock" => "", "pack_content" => "");
//Delete: produk yang sudah pernah dipesan tidak boleh dihapus, supaya history pesanan tidak rusak. Konsepnya sama dengan PPT sesi 11, yaitu hapus data
if(isset($_GET['delete'])){
    //ID dari URL dipaksa jadi angka
    $id = (int) $_GET['delete'];
    if(mysqli_num_rows(mysqli_query($conn, "SELECT item_id FROM order_items WHERE product_id = $id")) > 0){
        $error = "Produk sudah pernah dipesan, tidak bisa dihapus";
    } else{
        mysqli_query($conn, "DELETE FROM products WHERE product_id = $id");
        $success = "Produk dihapus";
    }
}
//Waktu button Edit diklik, data produknya dimasukkan ke form. Dasarnya dari PPT sesi 11: form ubah data
if(isset($_GET['edit'])){
    $id = (int) $_GET['edit'];
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $id"));
    if($row){
        $editId = $id;
        $form = $row;
    }
}

//Simpan produk, baik tambah maupun ubah. Bisa dilihat lagi di PPT sesi 11, materi form tambah data
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $editId = $_POST['product_id'];
    $input = array();
    //Semua input diambil lewat looping berdasarkan key di $form, jadi tidak ditulis satu per satu. Masih ingat perulangan (looping) di PPT sesi 7? Nah, itu dipakai di sini
    foreach($form as $key => $value){
        //Ambil isian sesuai nama kolomnya
        $input[$key] = trim($_POST[$key]);
    }
    $form = $input;
    //Validasi: teks wajib diisi, angka harus benar-benar angka. Cara ini diajarkan di PPT sesi 8 tentang validasi form di PHP
    if($form['product_name'] == "" || $form['brand'] == "" || $form['unit'] == ""){
        $error = "Nama, merek, dan satuan harus diisi";
    } else if(!isOnlyNumbers($form['price']) || !isOnlyNumbers($form['moq']) || !isOnlyNumbers($form['stock'])){
        $error = "Harga, MOQ, dan stok harus berupa angka";
    } else if(!isDecimalNumber($form['weight_kg'])){
        $error = "Berat harus berupa angka";
    } else if($editId == ""){
        //Create: tambah produk baru. Huruf di bind_param menunjukkan tipenya (i = integer, s = string). Referensinya PPT sesi 9 bagian query INSERT
        $stmt = mysqli_prepare($conn, "INSERT INTO products (category_id, product_name, brand, price, unit, weight_kg, moq, stock, pack_content) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        //Pasang nilai ke tanda tanya, sesuai urutan
        mysqli_stmt_bind_param($stmt, "ississiis", $form['category_id'], $form['product_name'], $form['brand'], $form['price'],
            $form['unit'], $form['weight_kg'], $form['moq'], $form['stock'], $form['pack_content']);
        mysqli_stmt_execute($stmt);
        $success = "Produk ditambahkan";
    } else{
        //Update: ubah produk yang ID-nya sedang diedit. Code ini sama kayak materi PPT sesi 9 tentang query UPDATE
        $id = (int) $editId;
        $stmt = mysqli_prepare($conn, "UPDATE products SET category_id = ?, product_name = ?, brand = ?, price = ?, unit = ?, weight_kg = ?, moq = ?, stock = ?, pack_content = ? WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, "ississiisi", $form['category_id'], $form['product_name'], $form['brand'], $form['price'],
            $form['unit'], $form['weight_kg'], $form['moq'], $form['stock'], $form['pack_content'], $id);
        mysqli_stmt_execute($stmt);
        $success = "Produk diperbarui";
    }
    //Kalau berhasil, form dikosongkan lagi
    if($error == ""){
        $editId = "";
        foreach($input as $key => $value){
            //Kosongkan satu per satu
            $form[$key] = "";
        }
    }
}
//Read: ambil kategori untuk dropdown dan semua produk untuk table. Materinya ada di PPT sesi 9, pas bahas mengambil data pakai SELECT
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
$products = mysqli_query($conn, "SELECT products.*, categories.category_name FROM products JOIN categories ON products.category_id = categories.category_id ORDER BY products.product_id ASC");
//Daftar input form ditaruh di array, key-nya nama kolom di database. Ini pakai ilmu dari PPT sesi 7 soal array
$fields = array("product_name" => "Nama Produk", "brand" => "Merek", "price" => "Harga", "unit" => "Satuan",
    "weight_kg" => "Berat (kg)", "moq" => "MOQ", "stock" => "Stok",
    "pack_content" => "Isi per Satuan (contoh: 40 bungkus)");
$search = "";
if(isset($_GET['q'])){
    $search = trim($_GET['q']);
}
$rows = array();
$allProducts = 0;
//Search: stripos mencocokkan kata tanpa peduli huruf besar kecil
while($product = mysqli_fetch_assoc($products)){
    //Hitung semua produk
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
            <!--Satu form dipakai untuk tambah dan ubah, judul dan button-nya yang berganti-->
            <form method="post" action="admin_products.php">
                <input type="hidden" name="product_id" value="<?= e($editId) ?>">
                <label for="category_id">Kategori</label>
                <?php categorySelect($categories, $form['category_id']); ?>
                <!--Input dibuat otomatis dari array $fields-->
                <?php foreach($fields as $key => $label){ ?>
                    <label for="<?= $key ?>"><?= $label ?></label>
                    <input type="text" id="<?= $key ?>" name="<?= $key ?>" value="<?= e($form[$key]) ?>">
                <?php } ?>
                <!--Tulisan button berubah sesuai mode tambah atau ubah-->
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
                    <!--Table produk. Konsepnya sama dengan PPT sesi 11, yaitu menampilkan data dari database-->
                    <table class="dash-table">
                        <thead>
                            <tr><th>Produk</th><th>Harga</th><th>MOQ</th><th>Stok</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                        <?php if(count($rows) == 0){ ?>
                            <tr><td colspan="5" class="dash-empty">Tidak ada produk yang cocok</td></tr>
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
                                        <!--Edit mengirim ID lewat URL-->
                                        <a class="btn btn-outline btn-sm" href="admin_products.php?edit=<?= $product['product_id'] ?>">Edit</a>
                                        <!--Link hapus mengirim ID lewat URL, ditanya dulu pakai confirm. Dasarnya dari PPT sesi 6: event di JavaScript-->
                                        <a class="btn btn-outline btn-sm btn-cancel" href="admin_products.php?delete=<?= $product['product_id'] ?>"
                                           onclick="return confirm('Hapus produk ini?')">Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
<?php include "includes/footer.php"; ?>
