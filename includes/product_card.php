                <div class="card doctor-card product-card">
                    <a href="produk.php?product_id=<?= $product['product_id'] ?>">
                        <?php if($product['image'] != ""){ ?>
                            <img class="product-image" src="assets/img/produk/<?= e($product['image']) ?>" alt="<?= e($product['brand']) ?>">
                        <?php } ?>
                    </a>
                    <span class="product-tag">Min. gabungan <?= $product['moq'] ?> <?= e($product['unit']) ?></span>
                    <a class="product-name" href="produk.php?product_id=<?= $product['product_id'] ?>"><?= e($product['brand']) ?> <?= e($product['product_name']) ?></a>
                    <p class="price"><?= rupiah($product['price']) ?> /<?= e($product['unit']) ?></p>
                    <p class="product-min">Minimal beli 1 <?= e($product['unit']) ?></p>
                    <p class="product-info">
                        <?= e($product['category_name']) ?> &middot; <?= $product['stock'] > 0 ? "Stok tersedia" : "Stok habis" ?>
                    </p>
                    <?php if($isStaff){ ?>
                        <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Lihat Produk</a>
                    <?php } else if(!isOpenToday($conn, $product['category_id'])){ ?>
                        <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Dijual <?= categoryDays($conn, $product['category_id']) ?></a>
                    <?php } else if(date("H") >= $deadlineHour || $product['stock'] <= 0){ ?>
                        <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Belum bisa dipesan</a>
                    <?php } else{ ?>
                        <form method="post" action="cart.php">
                            <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                            <input type="hidden" name="category_id" value="<?= $product['category_id'] ?>">
                            <input type="hidden" name="from" value="<?= currentPage() ?>">
                            <button type="submit" class="btn btn-primary product-button">+ Keranjang</button>
                        </form>
                    <?php } ?>
                </div>
