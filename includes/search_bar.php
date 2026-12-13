<!--Search bar pakai method get, jadi hasil pencariannya kelihatan di URL dan bisa dibagikan. Masih ingat bedanya GET dan POST di PPT sesi 8? Nah, itu dipakai di sini-->
<form class="search-bar" method="get" action="katalog.php">
    <!--Dropdown kategori-->
    <?php categorySelect($searchResult, $searchCategory, "Semua Kategori"); ?>
    <!--Input keyword, diisi lagi dengan pencarian terakhir-->
    <input type="text" name="keyword" placeholder="Cari produk atau merek" value="<?= e($searchKeyword) ?>">
    <button type="submit" class="btn btn-primary">Cari</button>
</form>
