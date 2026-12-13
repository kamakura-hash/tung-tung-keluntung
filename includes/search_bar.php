<form class="search-bar" method="get" action="katalog.php">
    <?php
    $categoryList = array("" => "Semua Kategori");
    while($searchRow = mysqli_fetch_assoc($searchResult)){
        $categoryList[$searchRow['category_id']] = $searchRow['category_name'];
    }
    if(!isset($categoryList[$searchCategory])){
        $searchCategory = "";
    }
    ?>
    <input type="hidden" id="category_id" name="category_id" value="<?= e($searchCategory) ?>">
    <div class="category-box">
        <button type="button" class="category-button" onclick="toggleCategory()">
            <span id="categoryText"><?= e($categoryList[$searchCategory]) ?></span>
            <span>&#9662;</span>
        </button>
        <div class="category-menu" id="categoryMenu">
            <?php foreach($categoryList as $id => $name){ ?>
                <button type="button"<?php if((string) $id == $searchCategory){ echo ' class="category-active"'; } ?> onclick="chooseCategory('<?= $id ?>', this)"><?= e($name) ?></button>
            <?php } ?>
        </div>
    </div>
    <script src="assets/js/kategori.js"></script>
    <input type="text" name="keyword" placeholder="Cari produk atau merek" value="<?= e($searchKeyword) ?>">
    <button type="submit" class="btn btn-primary">Cari</button>
</form>
