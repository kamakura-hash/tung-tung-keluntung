<?php
//Harga paket diambil dari fungsi yang sama dengan page membership, jadi selalu cocok
$introPackages = membershipPackages();
?>
        <!--Pop up sambutan saat masuk beranda, terdiri dari 2 halaman yang bisa digeser-->
        <div class="popup" id="intro">
            <div class="intro-card">
                <!--Logo, button panah untuk pindah halaman, dan button tutup. Referensinya PPT sesi 6 bagian event di JavaScript-->
                <div class="intro-top">
                    <img src="assets/img/logo.png" alt="Tung Tung Keluntung">
                    <div>
                        <button type="button" class="intro-round" onclick="showIntro(1)" aria-label="Sebelumnya">&#8592;</button>
                        <button type="button" class="intro-round intro-round-next" onclick="showIntro(2)" aria-label="Berikutnya">&#8594;</button>
                        <button type="button" class="intro-round intro-round-close" onclick="closeIntro()" aria-label="Tutup">&times;</button>
                    </div>
                </div>
                <!--Halaman 1: alasan belanja lewat TTK-->
                <div id="introPage1">
                    <h2>Mengapa belanja grosir lewat Tung Tung Keluntung?</h2>
                    <div class="intro-grid">
                        <div class="intro-item">
                            <div class="intro-art intro-art-photo intro-art-warung">
                                <p class="intro-art-title">Belanja grosir tanpa harus beli partai besar</p>
                            </div>
                            <h3>Gabung Pesanan Penuhi MOQ</h3>
                            <p>Pesanan anggota digabung sesuai jadwal kategori harian untuk memenuhi MOQ distributor</p>
                        </div>
                        <div class="intro-item">
                            <div class="intro-art intro-art-photo">
                                <p class="intro-art-title">Harga grosir &amp; jadwal kategori teratur</p>
                            </div>
                            <h3>Khusus Anggota Usaha</h3>
                            <p>Daftar akun usaha, verifikasi Admin, lalu aktifkan membership untuk mengakses katalog dan pemesanan grosir</p>
                        </div>
                        <div class="intro-item">
                            <div class="intro-art intro-art-photo intro-art-hp">
                                <p class="intro-art-title">Pembayaran fleksibel &amp; kirim terlacak</p>
                            </div>
                            <h3>COD, Transfer &amp; Kurir</h3>
                            <p>Bayar COD, transfer, atau DP 30%. Diantar kurir ekspedisi dari depo TTK</p>
                        </div>
                    </div>
                </div>
                <!--Halaman 2: tiga langkah mulai belanja. Awalnya disembunyikan lewat class intro-hidden. Code ini sama kayak materi PPT sesi 4 tentang menyusun layout pakai grid-->
                <div id="introPage2" class="intro-hidden">
                    <h2>Cara mulai belanja di TTK</h2>
                    <div class="intro-grid">
                        <div class="intro-step">
                            <span>1</span>
                            <h3>Daftar dan verifikasi</h3>
                            <p>Isi data usaha, unggah dokumen, lalu tunggu verifikasi Admin</p>
                        </div>
                        <div class="intro-step">
                            <span>2</span>
                            <h3>Aktifkan membership</h3>
                            <p>Pilih paket 3 atau 6 bulan, lalu unggah bukti transfer</p>
                        </div>
                        <div class="intro-step">
                            <span>3</span>
                            <h3>Pesan sebelum jam <?= $deadlineHour ?>.00</h3>
                            <p>Pilih produk yang dibuka hari itu dan cara bayarnya</p>
                        </div>
                    </div>
                </div>
                <div class="intro-bottom">
                    <p>Membership mulai <b><?= rupiah($introPackages[0]['price']) ?></b> / <?= $introPackages[0]['months'] ?> bulan</p>
                    <!--Titik penanda halaman, bisa diklik juga-->
                    <div class="intro-dots">
                        <span class="intro-dot intro-dot-active" id="introDot1" onclick="showIntro(1)"></span>
                        <span class="intro-dot" id="introDot2" onclick="showIntro(2)"></span>
                    </div>
                    <button type="button" class="intro-enter" onclick="closeIntro()">Masuk ke Beranda TTK</button>
                </div>
            </div>
        </div>
        <script src="assets/js/intro.js"></script>
