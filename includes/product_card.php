                <!--Satu card produk. File ini di-include berulang, dipakai di home dan katalog-->
                <div class="card doctor-card product-card">
                    <div class="product-body">
                        <!--Gambar dan nama produk bisa diklik untuk buka detailnya, ID produk dikirim lewat URL. Ini pakai materi dari PPT sesi 8 soal method GET dan POST-->
                        <a href="produk.php?product_id=<?= $product['product_id'] ?>">
                            <!--Gambar hanya ditampilkan kalau produknya punya file gambar-->
                            <?php if($product['image'] != ""){ ?>
                                <img class="product-image" src="assets/img/produk/<?= e($product['image']) ?>" alt="<?= e($product['brand']) ?>">
                            <?php } ?>
                        </a>
                        
                        <span class="product-tag">Min. gabungan <?= $product['moq'] ?> <?= e($product['unit']) ?></span>
                        <a class="product-name" href="produk.php?product_id=<?= $product['product_id'] ?>"><?= e($product['brand']) ?> <?= e($product['product_name']) ?></a>
                        <p class="price"><?= rupiah($product['price']) ?> /<?= e($product['unit']) ?></p>
                        <p class="product-min">Minimal beli 1 <?= e($product['unit']) ?></p>
                        <p class="product-info">
                            <!--Ternary: stok lebih dari 0 berarti tersedia, selain itu habis-->
                            <?= e($product['category_name']) ?> &middot; <?= $product['stock'] > 0 ? "Stok tersedia" : "Stok habis" ?>
                        </p>
                        <!--Info tambahan yang muncul waktu card disorot: minimal beli, isi per unit, dan harga-->
                        <a class="product-detail" href="produk.php?product_id=<?= $product['product_id'] ?>">
                            <span>Minimal beli</span>
                            <b>1 <?= e($product['unit']) ?></b>
                            <span>Min. diantar</span>
                            <b><?= $product['moq'] ?> <?= e($product['unit']) ?></b>
                            <small>Digabung dengan pesanan anggota lain hari ini. Baru diantar kalau totalnya <?= $product['moq'] ?> <?= e($product['unit']) ?></small>
                            <?php if($product['pack_content'] != ""){ ?>
                                <span>Isi 1 <?= e($product['unit']) ?></span>
                                <b><?= e($product['pack_content']) ?></b>
                            <?php } ?>
                            <span>Harga 1 <?= e($product['unit']) ?></span>
                            <b class="product-detail-price"><?= rupiah($product['price']) ?></b>
                        </a>
                    </div>
                    <!--Button di bawah card berubah sesuai keadaan. Admin dan distributor cuma bisa melihat-->
                    <?php if($isStaff){ ?>
                        <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Lihat Produk</a>
                    <!--Bukan hari jualnya: cek apakah besok dijual-->
                    <?php } else if(!isOpenToday($conn, $product['category_id'])){ ?>
                        <?php
                        //Ambil hari jual, dan nama hari besok
                        $saleDays = categoryDays($conn, $product['category_id']);
                        //time() + 24 jam (dalam detik) = besok
                        $tomorrow = dayName(date("l", time() + 24 * 60 * 60));
                        ?>
                        <!--Kalau besok buka, tulisannya "Tersedia Besok". Kalau bukan, ditulis hari jualnya-->
                        <?php if(strpos($saleDays, $tomorrow) !== false){ ?>
                            <a class="btn btn-outline product-button product-soon" href="produk.php?product_id=<?= $product['product_id'] ?>">Tersedia Besok</a>
                        <?php } else{ ?>
                            <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Dijual <?= $saleDays ?></a>
                        <?php } ?>
                    <!--Sudah lewat jam tutup atau stok habis, belum bisa dipesan-->
                    <?php } else if(date("H") >= $deadlineHour || $product['stock'] <= 0){ ?>
                        <a class="btn btn-outline product-button" href="produk.php?product_id=<?= $product['product_id'] ?>">Belum bisa dipesan</a>
                    <!--Semua syarat lolos, baru muncul button tambah ke cart. Data dikirim pakai form post. Konsepnya sama dengan PPT sesi 8, yaitu form HTML-->
                    <?php } else{ ?>
                        <form method="post" action="cart.php">
                            <!--Input hidden: datanya ikut terkirim tapi tidak kelihatan-->
                            <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                            <input type="hidden" name="category_id" value="<?= $product['category_id'] ?>">
                            <!--Nama page asal ikut dikirim, supaya sesudahnya user dikembalikan ke page yang sama-->
                            <input type="hidden" name="from" value="<?= currentPage() ?>">
                            <button type="submit" class="btn btn-primary product-button">+ Keranjang</button>
                        </form>
                    <?php } ?>
                </div>
