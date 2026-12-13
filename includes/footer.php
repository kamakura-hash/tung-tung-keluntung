    </div>
    <div class="footer">
        <?php if(isset($landing)){ ?>
            <div class="layout lp-footer-top">
                <a class="lp-footer-logo" href="index.php"><img src="assets/img/logo.png" alt="Tung Tung Keluntung"></a>
                <p>Grosir untuk toko kecil, pesanan digabung sampai memenuhi MOQ distributor.</p>
            </div>
        <?php } ?>
        <?php if(!$isStaff){ ?>
            <div class="layout footer-grid">
                <div>
                    <h3>Bantuan</h3>
                    <a href="<?= isset($landing) ? '#cara-belanja' : 'bantuan.php#cara-belanja' ?>">Cara Belanja</a>
                    <a href="<?= isset($landing) ? '#keunggulan' : 'bantuan.php#ketentuan' ?>">Syarat &amp; Ketentuan</a>
                    <a href="<?= isset($landing) ? '#membership' : 'paket.php' ?>">Membership</a>

                    <h3 class="footer-gap">Metode Pembayaran</h3>
                    <div class="footer-badges">
                        <span>COD</span>
                        <span>Transfer Bank</span>
                        <span>DP 30%</span>
                    </div>
                </div>
                <div>
                    <h3>Info TTK</h3>
                    <a href="<?= isset($landing) ? '#kenapa-ttk' : 'bantuan.php#tentang' ?>">Tentang TTK</a>
                    <a href="<?= isset($landing) ? '#jadwal' : 'bantuan.php#jadwal' ?>">Jadwal Jual</a>
                    <?php if(isLoggedIn()){ ?>
                        <a href="katalog.php">Katalog Produk</a>
                    <?php } else{ ?>
                        <a href="register.php">Daftar Anggota</a>
                    <?php } ?>

                    <h3 class="footer-gap">Metode Pengiriman</h3>
                    <div class="footer-badges">
                        <span>Kurir Ekspedisi</span>
                        <span>Lewat Depo TTK</span>
                    </div>
                </div>
                <div>
                    <h3>Hubungi Kami</h3>
                    <p>Kantor Tung Tung Keluntung</p>
                    <p>Jl. Contoh No. 1, Jakarta</p>
                    <p>Email: cs@ttk.test</p>

                    <h3 class="footer-gap">Butuh Bantuan?</h3>
                    <p class="footer-phone">0800-0000-0000</p>
                    <p>Setiap hari 08.00 - 17.00 WIB</p>
                </div>
            </div>
        <?php } ?>
        <?php if(userRole() == "distributor"){ ?>
            <?php
            // hari jual mi instan dan kontak Admin diambil dari database
            $noodleDay = mysqli_fetch_assoc(mysqli_query($conn, "SELECT day_name FROM schedules WHERE category_id = 2"));
            $adminContact = mysqli_fetch_assoc(mysqli_query($conn, "SELECT email, phone FROM users WHERE role = 'admin' LIMIT 1"));
            ?>
            <div class="layout footer-grid">
                <div>
                    <h3>Menu Distributor</h3>
                    <a href="distributor_orders.php">Pesanan Masuk</a>
                    <a href="distributor_stock.php">Stok Produk</a>
                    <a href="distributor_reports.php">Laporan dari Toko</a>

                    <h3 class="footer-gap">Alur Pengiriman</h3>
                    <div class="footer-badges">
                        <span>Siapkan</span>
                        <span>Kirim ke Depo</span>
                        <span>Kurir Ekspedisi</span>
                        <span>Toko</span>
                    </div>
                </div>
                <div>
                    <h3>Jadwal Pesanan</h3>
                    <?php if($noodleDay){ ?>
                        <p>Mi instan dijual hari <?= e(dayName($noodleDay['day_name'])) ?></p>
                    <?php } ?>
                    <p>Toko memesan sampai jam <?= $deadlineHour ?>.00 WIB</p>
                    <p>Pesanan masuk setelah diteruskan Admin</p>

                    <h3 class="footer-gap">Depo TTK</h3>
                    <p><?= e($depot) ?></p>
                </div>
                <div>
                    <h3>Hubungi Admin TTK</h3>
                    <?php if($adminContact){ ?>
                        <p>Email: <?= e($adminContact['email']) ?></p>
                        <p class="footer-phone"><?= e($adminContact['phone']) ?></p>
                    <?php } ?>
                    <p>Setiap hari 08.00 - 17.00 WIB</p>
                </div>
            </div>
        <?php } ?>
        <?php if(userRole() == "admin"){ ?>
            <?php
            // jadwal jual dan kontak distributor diambil dari database
            $weekPlan = mysqli_query($conn, "SELECT schedules.day_name, categories.category_name FROM schedules
                JOIN categories ON schedules.category_id = categories.category_id
                ORDER BY FIELD(schedules.day_name, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')");
            $supplier = mysqli_fetch_assoc(mysqli_query($conn, "SELECT business_name, email, phone FROM users WHERE role = 'distributor' LIMIT 1"));
            ?>
            <div class="layout footer-grid">
                <div>
                    <h3>Menu Admin</h3>
                    <a href="admin_members.php">Anggota &amp; Membership</a>
                    <a href="admin_products.php">Produk</a>
                    <a href="admin_orders.php">Pesanan</a>
                    <a href="delivery.php">Pengiriman</a>
                    <a href="admin_payments.php">Pembayaran</a>
                    <a href="admin_report.php">Rekap</a>
                </div>
                <div>
                    <h3>Jadwal Jual</h3>
                    <?php while($day = mysqli_fetch_assoc($weekPlan)){ ?>
                        <p><?= e(dayName($day['day_name'])) ?>: <?= e($day['category_name']) ?></p>
                    <?php } ?>
                    <p>Batas pesan jam <?= $deadlineHour ?>.00 WIB</p>
                </div>
                <div>
                    <h3>Distributor</h3>
                    <?php if($supplier){ ?>
                        <p><?= e($supplier['business_name']) ?></p>
                        <p>Email: <?= e($supplier['email']) ?></p>
                        <p>Telepon: <?= e($supplier['phone']) ?></p>
                    <?php } ?>

                    <h3 class="footer-gap">Depo TTK</h3>
                    <p><?= e($depot) ?></p>
                </div>
            </div>
        <?php } ?>
        <div class="footer-bottom">
            <div class="layout">
                Copyright &copy; <?= date("Y") ?> Tung Tung Keluntung
            </div>
        </div>
    </div>
    <script src="assets/js/dropdown.js"></script>
</body>
</html>
