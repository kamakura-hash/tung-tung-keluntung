        <!--Banner geser di home. Waktu disorot mouse berhenti dulu, supaya sempat dibaca. Cara ini diajarkan di PPT sesi 6 tentang event di JavaScript-->
        <div class="slideshow" onmouseover="jedaSlide(true)" onmouseout="jedaSlide(false)">
            <!--Ada 3 jenis slide: ajakan membership, promo, dan info biasa. Masing-masing tampilannya beda-->
            <?php foreach($slides as $number => $slide){ ?>
                <?php if($slide['link'] == "paket.php"){ ?>
                    <!--Slide pertama diberi class slide-first supaya langsung kelihatan sebelum JavaScript jalan-->
                    <a class="slide slide-member<?php if($number == 0){ echo " slide-first"; } ?>" id="slide<?= $number ?>" href="paket.php">
                        <div>
                            <p class="slide-title"><?= e($slide['title']) ?></p>
                            <p class="slide-text"><?= e($slide['text']) ?></p>
                            <span class="btn slide-button"><?= $slide['button'] ?></span>
                        </div>
                    </a>
                <?php } else if($slide['link'] == "promo"){ ?>
                    <!--Slide promo: seluruh banner bisa diklik-->
                    <a class="slide slide-promo<?php if($number == 0){ echo " slide-first"; } ?>" id="slide<?= $number ?>" href="<?= $slide['url'] ?>">
                        <div class="promo-info">
                            <p class="promo-label"><?= e($slide['label']) ?></p>
                            <p class="promo-title">Diskon hingga <span><?= e($slide['discount']) ?></span></p>
                            <p class="promo-date"><?= e($slide['date']) ?></p>
                            <p class="promo-note"><?= e($slide['note']) ?> &middot; *S&amp;K berlaku</p>
                            <span class="btn slide-button">Lihat Katalog</span>
                        </div>
                        <img src="assets/img/promo/<?= $slide['image'] ?>" alt="<?= e($slide['label']) ?>, diskon hingga <?= e($slide['discount']) ?>, <?= e($slide['date']) ?>, <?= e($slide['note']) ?>">
                    </a>
                <?php } else{ ?>
                    <!--Slide biasa: tulisan dengan button, gambarnya di samping-->
                    <div class="slide<?php if($number == 0){ echo " slide-first"; } ?>" id="slide<?= $number ?>">
                        <div>
                            <p class="slide-title"><?= e($slide['title']) ?></p>
                            <p class="slide-text"><?= e($slide['text']) ?></p>
                            <a class="btn slide-button" href="<?= $slide['link'] ?>"><?= $slide['button'] ?></a>
                        </div>
                        <img src="<?= e($slide['image']) ?>" alt="">
                    </div>
                <?php } ?>
            <?php } ?>
        </div>
        <!--Script yang mengatur pergantian slide-->
        <script src="assets/js/slideshow.js?v=2"></script>
