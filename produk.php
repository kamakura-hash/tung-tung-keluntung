<?php
require_once "includes/init.php";
$productId = 0;
if(isset($_GET['product_id'])){
    $productId = (int) $_GET['product_id'];
}
$stmt = mysqli_prepare($conn, "SELECT products.*, categories.category_name, categories.requires_prepay, categories.allow_dp FROM products
    JOIN categories ON products.category_id = categories.category_id WHERE products.product_id = ?");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if(mysqli_num_rows($result) == 0){
    header("Location: katalog.php");
    exit();
}
$product = mysqli_fetch_assoc($result);
$title = $product['brand'] . " - " . $product['product_name'];
// nama produk ditulis di dalam kartu, bukan di atasnya
$hideTitle = true;
include "includes/header.php";
?>
        <div class="card detail-card">
            <div class="detail-photo">
                <?php if($product['image'] != ""){ ?>
                    <img src="assets/img/produk/<?= e($product['image']) ?>" alt="<?= e($title) ?>">
                <?php } else{ ?>
                    <span>Belum ada foto</span>
                <?php } ?>
            </div>
            <div>
                <h1 class="detail-name"><?= e($title) ?></h1>
                <p class="detail-price"><?= rupiah($product['price']) ?> <span>/ <?= e($product['unit']) ?></span></p>
                <div class="spec-grid">
                <div class="detail-row"><span>Kategori</span><b><?= e($product['category_name']) ?></b></div>
                <div class="detail-row"><span>Minimal beli</span><b>1 <?= e($product['unit']) ?></b></div>
                <div class="detail-row"><span>Stok</span><b><?= $product['stock'] ?> <?= e($product['unit']) ?></b></div>
                <div class="detail-row"><span>MOQ gabungan</span><b><?= $product['moq'] ?> <?= e($product['unit']) ?></b></div>
                <div class="detail-row"><span>Dijual hari</span><b><?= categoryDays($conn, $product['category_id']) ?></b></div>
                <?php
                if($product['requires_prepay'] == 1){
                    $payText = $product['allow_dp'] == 1 ? "Wajib Transfer atau DP 30%" : "Wajib Transfer";
                } else{
                    $payText = $product['allow_dp'] == 1 ? "COD, Transfer, atau DP 30%" : "COD atau Transfer";
                }
                ?>
                <div class="detail-row"><span>Pembayaran</span><b><?= $payText ?></b></div>
                </div>
                <?php
                $canOrder = isOpenToday($conn, $product['category_id']) && userRole() == "member";
                $unit = e($product['unit']);
                ?>
                <form method="post" action="cart.php">
                    <p class="pack-title">Pilih paket. Makin banyak, makin murah dan MOQ cepat terpenuhi</p>
                    <?php foreach($packs as $size => $percent){ ?>
                        <?php
                        if($size > $product['stock']){
                            continue;
                        }
                        $price = unitPrice($product['price'], $size);
                        ?>
                        <label class="pack-option">
                            <input type="radio" name="pack" value="<?= $size ?>" onclick="isiJumlah(<?= $size ?>)"<?php if($size == 1){ echo " checked"; } ?>>
                            <span>
                                <b><?= $size == 1 ? "Satuan" : "Paket " . $size . " " . $unit ?></b> -
                                <?php if($percent > 0){ ?><del><?= rupiah($product['price'] * $size) ?></del><?php } ?>
                                <b class="pack-price"><?= rupiah($price * $size) ?></b>
                                (<?= rupiah($price) ?> /<?= $unit ?>)
                            </span>
                        </label>
                    <?php } ?>
                    <?php if($product['stock'] > 0){ ?>
                        <div class="qty-pick">
                            <label for="amount">Jumlah</label>
                            <button type="button" onclick="isiJumlah(Number(document.getElementById('amount').value) - 1)" title="Kurangi">&minus;</button>
                            <input type="number" id="amount" name="amount" value="1" min="1" max="<?= $product['stock'] ?>" onchange="isiJumlah(Number(this.value))">
                            <button type="button" onclick="isiJumlah(Number(document.getElementById('amount').value) + 1)" title="Tambah">+</button>
                            <span><?= $unit ?></span>
                        </div>
                    <?php } ?>
                    <?php if($canOrder){ ?>
                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                        <input type="hidden" name="category_id" value="<?= $product['category_id'] ?>">
                        <input type="hidden" name="from" value="order.php">
                        <button type="submit" class="btn btn-primary detail-button">Pesan</button>
                    <?php } ?>
                </form>
                <?php if(!isOpenToday($conn, $product['category_id'])){ ?>
                    <?php
                    // cari hari jual berikutnya, mulai dari besok sampai seminggu ke depan
                    $saleDays = categoryDays($conn, $product['category_id']);
                    $nextDate = "";
                    $daysLeft = 0;
                    $i = 0;
                    do{
                        $i++;
                        $time = time() + $i * 24 * 60 * 60;
                        if(strpos($saleDays, dayName(date("l", $time))) !== false){
                            $nextDate = dayName(date("l", $time)) . ", " . date("j", $time) . " " . monthName(date("F", $time));
                            $daysLeft = $i;
                        }
                    } while($nextDate === "" && $i < 7);
                    // hari ini hari jualnya, tetapi sudah lewat batas jam pesan
                    $closedToday = strpos($saleDays, dayName(date("l"))) !== false;
                    ?>
                    <div class="detail-closed">
                        <?php if($nextDate == ""){ ?>
                            <b>Belum ada jadwal jual</b>
                        <?php } else{ ?>
                            <?php if($closedToday){ ?>
                                <b>Pesanan hari ini sudah ditutup</b>
                                <span>Dibuka lagi <?= $nextDate ?></span>
                            <?php } else if($daysLeft == 1){ ?>
                                <b>Tersedia besok</b>
                                <span><?= $nextDate ?></span>
                            <?php } else{ ?>
                                <b>Tersedia <?= $daysLeft ?> hari lagi</b>
                                <span><?= $nextDate ?></span>
                            <?php } ?>
                            <span>Jam pesan 00.00 - <?= $deadlineHour ?>.00 WIB</span>
                        <?php } ?>
                        <a class="link-detail" href="index.php#jadwal">Lihat jadwal minggu ini</a>
                    </div>
                <?php } else if(userRole() == "guest"){ ?>
                    <a class="btn btn-primary detail-button" href="register.php">Daftar untuk Memesan</a>
                <?php } ?>
            </div>
        </div>
        <script>
        // jumlah minimal 1, maksimal sebanyak stok, pilihan paket mengikuti jumlah
        function isiJumlah(jumlah){
            const kotak = document.getElementById("amount");
            if(typeof jumlah != "number" || isNaN(jumlah) || jumlah < 1){
                jumlah = 1;
            }
            if(jumlah > Number(kotak.max)){
                jumlah = Number(kotak.max);
            }
            kotak.value = Math.floor(jumlah);
            const paket = document.getElementsByName("pack");
            for(let i = 0; i < paket.length; i++){
                if(Number(kotak.value) >= Number(paket[i].value)){
                    paket[i].checked = true;
                }
            }
        }
        </script>
<?php include "includes/progress_card.php"; ?>
<?php include "includes/footer.php"; ?>
