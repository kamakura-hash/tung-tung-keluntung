    </div>
    <div class="footer">
        <?php if(!$isStaff){ ?>
            <div class="layout footer-grid">
                <div>
                    <h3>Bantuan</h3>
                    <a href="bantuan.php#cara-belanja">Cara Belanja</a>
                    <a href="bantuan.php#ketentuan">Syarat &amp; Ketentuan</a>
                    <a href="paket.php">Membership</a>

                    <h3 class="footer-gap">Metode Pembayaran</h3>
                    <div class="footer-badges">
                        <span>COD</span>
                        <span>Transfer Bank</span>
                        <span>DP 30%</span>
                    </div>
                </div>
                <div>
                    <h3>Info TTK</h3>
                    <a href="bantuan.php#tentang">Tentang TTK</a>
                    <a href="bantuan.php#jadwal">Jadwal Jual</a>
                    <a href="katalog.php">Katalog Produk</a>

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
        <div class="footer-bottom">
            <div class="layout">
                Copyright &copy; <?= date("Y") ?> Tung Tung Keluntung
            </div>
        </div>
    </div>
    <script src="assets/js/dropdown.js"></script>
</body>
</html>
