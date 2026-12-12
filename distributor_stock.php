<?php
require_once "includes/init.php";
requireRole("distributor");
$title = "Distributor - Stok";
$error = "";
$success = "";
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $productId = (int) $_POST['product_id'];
    $stock = trim($_POST['stock']);
    if(!isOnlyNumbers($stock)){
        $error = "Stok harus berupa angka.";
    } else{
        $stmt = mysqli_prepare($conn, "UPDATE products SET stock = ? WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $stock, $productId);
        mysqli_stmt_execute($stmt);
        $success = "Stok diperbarui.";
    }
}
$products = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id ASC");
include "includes/header.php";
?>
        <div class="table-card">
            <table>
                <tr><th>Produk</th><th>Satuan</th><th>Stok</th></tr>
                <?php while($product = mysqli_fetch_assoc($products)){ ?>
                    <tr>
                        <td><?= e($product['brand'] . " - " . $product['product_name']) ?></td>
                        <td><?= e($product['unit']) ?></td>
                        <td>
                            <form method="post" action="distributor_stock.php" class="filter-row">
                                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                <input type="text" name="stock" value="<?= $product['stock'] ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
<?php include "includes/footer.php"; ?>
