                <div class="card doctor-card product-card">
                    <div class="product-body">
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
                        <a class="product-detail" href="produk.php?product_id=<?= $product['product_id'] ?>">
                            <span>Minimal beli</span>
                            <b>1 <?= e($product['unit']) ?></b>
                            <span>Min. diantar</span>
                            <b><?= $product['moq'] ?> <?= e($product['unit']) ?></b>
                            <small>Digabung dengan pesanan anggota lain hari ini. Baru diantar kalau totalnya <?= $product['moq'] ?> <?= e($product['unit']) ?>.</small>
                            <?php if($product['pack_content'] != ""){ ?>
                                <span>Isi 1 <?= e($product['unit']) ?></span>
                                <b><?= e($product['pack_content']) ?></b>
                            <?php } ?>
                            <span>Harga 1 <?= e($product['unit']) ?></span>
                            <b class="product-detail-price"><?= rupiah($product['price']) ?></b>
                        </a>
                    </div>
                    <?php if($isStaff){ ?>
                        <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Lihat Produk</a>
                    <?php } else if(!isOpenToday($conn, $product['category_id'])){ ?>
                        <?php
                        $saleDays = categoryDays($conn, $product['category_id']);
                        $tomorrow = dayName(date("l", time() + 24 * 60 * 60));
                        ?>
                        <?php if(strpos($saleDays, $tomorrow) !== false){ ?>
                            <a class="btn btn-outline product-button product-soon" href="produk.php?product_id=<?= $product['product_id'] ?>">Tersedia Besok</a>
                        <?php } else{ ?>
                            <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Dijual <?= $saleDays ?></a>
                        <?php } ?>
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
