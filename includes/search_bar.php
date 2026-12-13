<form class="search-bar" method="get" action="katalog.php">
    <?php categorySelect($searchResult, $searchCategory, "Semua Kategori"); ?>
    <input type="text" name="keyword" placeholder="Cari produk atau merek" value="<?= e($searchKeyword) ?>">
    <button type="submit" class="btn btn-primary">Cari</button>
</form>
