<?php
//Panggil session, koneksi database, dan fungsi-fungsi
require_once "includes/init.php";
$productId = 0;
//ID produk diambil dari URL, dipaksa jadi angka. Code ini sama kayak materi PPT sesi 8 tentang kirim data form pakai GET dan POST
if(isset($_GET['product_id'])){
    $productId = (int) $_GET['product_id'];
}
//Ambil detail produk beserta aturan kategorinya. Materinya ada di PPT sesi 9, pas bahas JOIN antar table
$stmt = mysqli_prepare($conn, "SELECT products.*, categories.category_name, categories.requires_prepay, categories.allow_dp FROM products JOIN categories ON products.category_id = categories.category_id WHERE products.product_id = ?");
//"i" artinya ID dikirim sebagai integer
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
//ID yang tidak ada dikembalikan ke katalog
if(mysqli_num_rows($result) == 0){
    header("Location: katalog.php");
    exit();
}
//Ambil data produknya
$product = mysqli_fetch_assoc($result);
$title = $product['brand'] . " - " . $product['product_name'];
$hideTitle = true;
include "includes/header.php";
?>
        <div class="card detail-card">
            <!--Foto di kiri, rincian di kanan-->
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
                <!--Kalimat cara bayar tergantung dua aturan: wajib bayar di muka dan boleh DP. Ini pakai ilmu dari PPT sesi 7 soal percabangan if dan switch-->
                <?php
                if($product['requires_prepay'] == 1){
                    //Ternary: pilih kalimat sesuai boleh DP atau tidak
                    $payText = $product['allow_dp'] == 1 ? "Wajib Transfer atau DP 30%" : "Wajib Transfer";
                } else{
                    $payText = $product['allow_dp'] == 1 ? "COD, Transfer, atau DP 30%" : "COD atau Transfer";
                }
                ?>
                <div class="detail-row"><span>Pembayaran</span><b><?= $payText ?></b></div>
                </div>
                <?php
                //Button Pesan hanya untuk toko dan hanya kalau kategorinya sedang buka
                $canOrder = isOpenToday($conn, $product['category_id']) && userRole() == "member";
                $unit = e($product['unit']);
                ?>
                <!--Form dikirim ke cart.php-->
                <form method="post" action="cart.php">
                    <p class="pack-title">Pilih paket. Makin banyak, makin murah dan MOQ cepat terpenuhi</p>
                    <!--Pilihan paket hemat pakai radio button. Konsepnya sama dengan PPT sesi 2, yaitu checkbox dan radio button-->
                    <?php foreach($packs as $size => $percent){ ?>
                        <?php
                        //Paket yang melebihi stok tidak ditampilkan. continue artinya lompat ke putaran berikutnya
                        if($size > $product['stock']){
                            continue;
                        }
                        //Hitung harga per unit untuk ukuran paket ini
                        $price = unitPrice($product['price'], $size);
                        ?>
                        <label class="pack-option">
                            <input type="radio" name="pack" value="<?= $size ?>" onclick="isiJumlah(<?= $size ?>)"<?php if($size == 1){ echo " checked"; } ?>>
                            <span>
                                <b><?= $size == 1 ? "Satuan" : "Paket " . $size . " " . $unit ?></b> -
                                <!--Harga normal dicoret kalau ada diskonnya-->
                                <?php if($percent > 0){ ?><del><?= rupiah($product['price'] * $size) ?></del><?php } ?>
                                <b class="pack-price"><?= rupiah($price * $size) ?></b>
                                (<?= rupiah($price) ?> /<?= $unit ?>)
                            </span>
                        </label>
                    <?php } ?>
                    <?php if($product['stock'] > 0){ ?>
                        <!--Pengatur jumlah dengan button kurang dan tambah-->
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
                <!--Kalau tidak dijual hari ini, cari kapan bisa dipesan lagi-->
                <?php if(!isOpenToday($conn, $product['category_id'])){ ?>
                    <?php
                    $saleDays = categoryDays($conn, $product['category_id']);
                    $nextDate = "";
                    $daysLeft = 0;
                    $i = 0;
                    //do while: cek besok dulu, lalu lusa, sampai ketemu hari jualnya (maksimal 7 hari). Dasarnya dari PPT sesi 7: perulangan (looping)
                    do{
                        $i++;
                        $time = time() + $i * 24 * 60 * 60;
                        if(strpos($saleDays, dayName(date("l", $time))) !== false){
                            $nextDate = dayName(date("l", $time)) . ", " . date("j", $time) . " " . monthName(date("F", $time));
                            $daysLeft = $i;
                        }
                    } while($nextDate === "" && $i < 7);
                    //Cek apakah sebenarnya hari ini hari jualnya, tapi sudah lewat jam
                    $closedToday = strpos($saleDays, dayName(date("l"))) !== false;
                    ?>
                    <div class="detail-closed">
                        <!--Keterangannya menyesuaikan: ditutup hari ini, tersedia besok, atau beberapa hari lagi-->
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
                <!--Tamu diajak daftar dulu-->
                <?php } else if(userRole() == "guest"){ ?>
                    <a class="btn btn-primary detail-button" href="register.php">Daftar untuk Memesan</a>
                <?php } ?>
            </div>
        </div>
        <script>
        //Menjaga isi input jumlah supaya masuk akal, lalu menyesuaikan pilihan paketnya. Bisa dilihat lagi di PPT sesi 6, materi getElementById
        function isiJumlah(jumlah){
            //Ambil input jumlah
            const kotak = document.getElementById("amount");
            //Kalau bukan angka atau kurang dari 1, jadikan 1
            if(typeof jumlah != "number" || isNaN(jumlah) || jumlah < 1){
                jumlah = 1;
            }
            //Tidak boleh lebih dari stok
            if(jumlah > Number(kotak.max)){
                jumlah = Number(kotak.max);
            }
            //Math.floor membuang desimal
            kotak.value = Math.floor(jumlah);
            //Ambil semua radio button paket
            const paket = document.getElementsByName("pack");
            //Radio paket dipilih otomatis sesuai jumlah. Yang syaratnya terpenuhi paling besar yang menang. Masih ingat perulangan (looping) di PPT sesi 7? Nah, itu dipakai di sini
            for(let i = 0; i < paket.length; i++){
                //Kalau jumlahnya cukup untuk paket ini, radio-nya dipilih
                if(Number(kotak.value) >= Number(paket[i].value)){
                    paket[i].checked = true;
                }
            }
        }
        </script>
<!--Card progress MOQ ditaruh di bawah detail produk-->
<?php include "includes/progress_card.php"; ?>
<?php include "includes/footer.php"; ?>
