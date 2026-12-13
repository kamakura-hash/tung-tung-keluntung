<form class="search-bar" method="get" action="katalog.php">
    <?php
    $categoryList = array("" => "Semua Kategori");
    while($searchRow = mysqli_fetch_assoc($searchResult)){
        $categoryList[$searchRow['category_id']] = $searchRow['category_name'];
    }
    ?>
    <?php dropdownBox("category_id", $categoryList, $searchCategory); ?>
    <input type="text" name="keyword" placeholder="Cari produk atau merek" value="<?= e($searchKeyword) ?>">
    <button type="submit" class="btn btn-primary">Cari</button>
</form>
