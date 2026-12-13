<!--File ini isinya fungsi-fungsi yang dipakai berulang di banyak page, jadi cukup ditulis sekali di sini-->
<?php
//Panjang password paling sedikit. Dibuat constant karena nilainya tidak boleh berubah. Bisa dilihat lagi di PPT sesi 7, materi constant
define("MIN_PASSWORD", 8);
//Jam tutup pesanan (format 24 jam). Lewat jam ini, toko sudah tidak bisa pesan atau membatalkan
$deadlineHour = 15;
//Alamat depo, tempat barang dari distributor dikumpulkan sebelum diantar kurir. Masih ingat variabel PHP di PPT sesi 7? Nah, itu dipakai di sini
$depot = "Kawasan Industri Pulogadung, Jakarta Timur";
//Saklar mode testing: kalau true, membership langsung aktif tanpa menunggu konfirmasi Admin
$autoConfirmMembership = true;
//e() dipakai setiap kali menampilkan data dari user. htmlspecialchars mengubah tanda seperti < dan >
//jadi teks biasa, supaya kalau ada yang iseng mengetik tag HTML tidak ikut dijalankan browser
function e($value){
    //"" . $value memastikan yang diproses berbentuk teks
    return htmlspecialchars("" . $value);
}
//Cek apakah teks isinya angka semua, dipakai untuk validasi jumlah, harga, stok, dan nomor telepon
function isOnlyNumbers($text){
    //Teks kosong langsung dianggap bukan angka
    if(strlen($text) == 0){
        return false;
    }
    //Teksnya dicek satu karakter demi satu karakter. Begitu ketemu yang bukan 0 sampai 9, langsung false. Cara ini diajarkan di PPT sesi 7 tentang perulangan (looping)
    for($i = 0; $i < strlen($text); $i++){
        //Ambil karakter di posisi ke-i
        $char = $text[$i];
        if(!($char >= "0" && $char <= "9")){
            return false;
        }
    }
    //Sampai sini berarti semua karakter lolos
    return true;
}
//Mirip fungsi di atas, tapi untuk angka desimal seperti berat produk, misalnya 1.5
function isDecimalNumber($text){
    if(strlen($text) == 0){
        return false;
    }
    //Mulai dari nol titik
    $dotCount = 0;
    //Selain angka, yang boleh cuma titik. Jumlah titiknya dihitung pakai $dotCount
    for($i = 0; $i < strlen($text); $i++){
        $char = $text[$i];
        if($char == "."){
            //Ketemu titik, hitungannya ditambah 1
            $dotCount = $dotCount + 1;
        } else if(!($char >= "0" && $char <= "9")){
            return false;
        }
    }
    //Hasilnya true kalau titiknya paling banyak satu, dan isinya bukan cuma titik
    return $dotCount <= 1 && $dotCount < strlen($text);
}
//Ambil extension file (jpg, png, pdf) dari nama filenya
function getExtension($filename){
    //-1 artinya belum ketemu titik
    $dot = -1;
    //Cari posisi titik paling belakang, karena nama file bisa punya lebih dari satu titik. Referensinya PPT sesi 7 bagian perulangan (looping)
    for($i = 0; $i < strlen($filename); $i++){
        if($filename[$i] == "."){
            //Posisi titik disimpan. Kalau ada titik lagi, nilainya tertimpa yang lebih belakang
            $dot = $i;
        }
    }
    //Kalau tidak ada titik sama sekali, berarti filenya tidak punya extension
    if($dot == -1){
        return "";
    }
    //Teks kosong untuk menampung extension
    $extension = "";
    //Semua huruf sesudah titik disambung jadi satu, itulah extension-nya
    for($i = $dot + 1; $i < strlen($filename); $i++){
        $extension = $extension . $filename[$i];
    }
    return $extension;
}
//Urus file upload (bukti transfer, foto laporan, dokumen usaha)
//Hasilnya nama file baru kalau berhasil, atau teks kosong kalau ditolak
function saveUpload($field, $prefix, $allowPdf = false){
    //Ditolak kalau user tidak memilih file atau upload-nya error
    if(!isset($_FILES[$field]) || $_FILES[$field]['name'] == "" || $_FILES[$field]['error'] != 0){
        return "";
    }
    //Ambil extension-nya pakai fungsi di atas
    $extension = getExtension($_FILES[$field]['name']);
    //Yang diterima cuma JPG dan PNG
    $valid = $extension == "jpg" || $extension == "JPG" || $extension == "png" || $extension == "PNG";
    //PDF hanya boleh kalau pemanggil fungsi mengizinkan, contohnya untuk dokumen verifikasi
    if($allowPdf && ($extension == "pdf" || $extension == "PDF")){
        $valid = true;
    }
    //Ditolak juga kalau formatnya salah atau ukurannya lebih dari 2 MB (2 x 1024 x 1024 byte)
    if(!$valid || $_FILES[$field]['size'] > 2 * 1024 * 1024){
        return "";
    }
    //Nama file diganti pakai time() supaya tidak menimpa file lain yang namanya sama
    $newName = $prefix . "_" . time() . "." . $extension;
    //Pindahkan file dari folder sementara ke folder uploads
    if(!move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . "/../uploads/" . $newName)){
        return "";
    }
    //Kembalikan nama file baru, nanti disimpan di database
    return $newName;
}
//Ubah angka jadi format Rupiah, contoh 99900 jadi Rp 99.900
function rupiah($number){
    //Angka diubah dulu jadi teks supaya bisa dibaca per karakter
    $text = "" . $number;
    //$end = batas akhir angka yang mau diproses
    $end = strlen($text);
    //Kalau angkanya punya desimal (99900.00), bagian sesudah titik tidak ikut ditampilkan
    for($i = 0; $i < strlen($text); $i++){
        if($text[$i] == "."){
            $end = $i;
        }
    }
    //$result menampung hasil, $count menghitung angka yang sudah diambil
    $result = "";
    $count = 0;
    //Dibaca dari angka paling belakang. Setiap sudah dapat 3 angka, diselipkan satu titik. Code ini sama kayak materi PPT sesi 7 tentang operator hitung-hitungan
    for($i = $end - 1; $i >= 0; $i--){
        if($count > 0 && $count % 3 === 0){
            $result = "." . $result;
        }
        //Angkanya ditempel di depan hasil
        $result = $text[$i] . $result;
        $count = $count + 1;
    }
    //Tambahkan tulisan Rp di depan
    return "Rp " . $result;
}
//date() menghasilkan nama hari bahasa Inggris, jadi dicocokkan dengan array untuk dapat nama Indonesianya. Materinya ada di PPT sesi 7, pas bahas array
function dayName($day){
    $names = array("Monday" => "Senin", "Tuesday" => "Selasa", "Wednesday" => "Rabu", "Thursday" => "Kamis",
        "Friday" => "Jumat", "Saturday" => "Sabtu", "Sunday" => "Minggu");
    //Ambil nama Indonesia sesuai key bahasa Inggrisnya
    return $names[$day];
}
//Sama seperti fungsi di atas, tapi untuk nama bulan
function monthName($month){
    $names = array("January" => "Januari", "February" => "Februari", "March" => "Maret", "April" => "April",
        "May" => "Mei", "June" => "Juni", "July" => "Juli", "August" => "Agustus", "September" => "September",
        "October" => "Oktober", "November" => "November", "December" => "Desember");
    return $names[$month];
}
//Susun daftar hari jual sebuah kategori, hasilnya misalnya "Senin, Kamis"
function categoryDays($conn, $categoryId){
    //(int) memastikan ID-nya angka sebelum dimasukkan ke query
    $categoryId = (int) $categoryId;
    //Ambil hari jual kategori ini, urut sesuai urutan jadwal
    $result = mysqli_query($conn, "SELECT day_name FROM schedules WHERE category_id = $categoryId ORDER BY schedule_id ASC");
    $text = "";
    //Tiap hari yang ketemu disambung dan dipisah koma. Ini pakai ilmu dari PPT sesi 7 soal perulangan (looping)
    while($row = mysqli_fetch_assoc($result)){
        //Koma hanya dipasang kalau sebelumnya sudah ada nama hari
        if($text != ""){
            $text = $text . ", ";
        }
        $text = $text . dayName($row['day_name']);
    }
    return $text;
}
//Cek apakah kategori ini masih bisa dipesan sekarang
function isOpenToday($conn, $categoryId){
    //global dipakai supaya $deadlineHour yang dibuat di luar fungsi bisa dibaca di sini
    global $deadlineHour;
    $categoryId = (int) $categoryId;
    //date("l") = nama hari ini dalam bahasa Inggris, sama dengan isi kolom day_name
    $today = date("l");
    //Cari apakah ada jadwal kategori ini untuk hari ini
    $result = mysqli_query($conn, "SELECT schedule_id FROM schedules WHERE category_id = $categoryId AND day_name = '$today'");
    //Syaratnya dua: hari ini ada di jadwal DAN jamnya belum lewat batas. Konsepnya sama dengan PPT sesi 7, yaitu operator logika
    return mysqli_num_rows($result) > 0 && date("H") < $deadlineHour;
}
//Dropdown buatan sendiri (bukan select bawaan browser) supaya tampilannya sama di semua page
function dropdownBox($name, $options, $selected = ""){
    //Tiap dropdown diberi nomor urut, supaya id-nya tidak bentrok kalau ada lebih dari satu di satu page
    global $dropdownCount;
    //Nomor urutnya naik tiap fungsi dipanggil
    $dropdownCount = $dropdownCount + 1;
    $box = "pilih" . $dropdownCount;
    $found = false;
    //Cek dulu apakah nilai yang mau dipilih memang ada di daftar pilihan
    foreach($options as $value => $label){
        if("" . $value == "" . $selected){
            //Ketemu yang cocok
            $found = true;
        }
    }
    //Kalau tidak ada, pakai pilihan pertama sebagai default
    if(!$found){
        foreach($options as $value => $label){
            //Ambil pilihan pertama, lalu break supaya looping berhenti
            $selected = $value;
            break;
        }
    }
    //Mulai mencetak HTML dropdown
    echo '<div class="select-box">';
    //Nilai yang dipilih disimpan di input hidden, inilah yang ikut terkirim waktu form di-submit
    echo '<input type="hidden" id="' . $box . 'Value" name="' . $name . '" value="' . e($selected) . '">';
    //Button yang kelihatan di layar. Waktu diklik, daftar pilihannya dibuka lewat JavaScript
    echo '<button type="button" class="select-button" id="' . $name . '" onclick="toggleDropdown(\'' . $box . '\')">';
    //Tulisan pilihan yang sedang aktif, plus tanda panah ke bawah
    echo '<span id="' . $box . 'Text">' . (isset($options[$selected]) ? e($options[$selected]) : "") . '</span><span>&#9662;</span></button>';
    //Daftar pilihan, disembunyikan dulu lewat CSS
    echo '<div class="select-menu" id="' . $box . 'Menu">';
    //Semua pilihan dicetak jadi button. Yang sedang dipilih diberi class select-active
    foreach($options as $value => $label){
        //Class select-active hanya untuk pilihan yang sedang dipakai
        $class = "" . $value == "" . $selected ? ' class="select-active"' : '';
        echo '<button type="button"' . $class . ' value="' . e($value) . '" onclick="chooseDropdown(\'' . $box . '\', this)">' . e($label) . '</button>';
    }
    echo '</div></div>';
}
//Dropdown khusus kategori produk. Di dalamnya pakai select dan optgroup. Dasarnya dari PPT sesi 2: pilihan dropdown (select)
function categorySelect($rows, $selected, $allLabel = ""){
    //Array kosong untuk menampung kategori
    $categories = array();
    //Hasil query kategori dipindahkan dulu ke array, ID jadi key dan nama jadi value
    while($row = mysqli_fetch_assoc($rows)){
        $categories[$row['category_id']] = $row['category_name'];
    }
    //Kalau kategori yang diminta tidak ada: di kotak cari dikosongkan ("Semua Kategori"),
    //sedangkan di form produk langsung memilih kategori pertama
    if(!isset($categories[$selected])){
        $selected = "";
        if($allLabel == ""){
            foreach($categories as $value => $label){
                $selected = $value;
                break;
            }
        }
    }
    //Menentukan tulisan di button dan jumlah baris select supaya semua pilihan kelihatan tanpa di-scroll
    $text = isset($categories[$selected]) ? $categories[$selected] : $allLabel;
    //Tinggi select = jumlah kategori + 1 untuk judul optgroup
    $size = count($categories) + 1;
    echo '<div class="select-box">';
    echo '<button type="button" class="select-button" id="category_id" onclick="toggleDropdown(\'kategori\')">';
    echo '<span id="kategoriText">' . e($text) . '</span><span>&#9662;</span></button>';
    echo '<div class="select-menu" id="kategoriMenu">';
    if($allLabel != ""){
        $size = $size + 1;
    }
    //onchange: begitu pilihan diganti, langsung memanggil JavaScript
    echo '<select class="select-list" name="category_id" size="' . $size . '" aria-label="Kategori" onchange="chooseCategory(this)">';
    //Pilihan "Semua Kategori" hanya muncul kalau dipakai untuk search
    if($allLabel != ""){
        echo '<option value=""' . ($selected == "" ? " selected" : "") . '>' . e($allLabel) . '</option>';
    }
    echo '<optgroup label="Kategori Produk">';
    //Satu option untuk setiap kategori, yang sedang aktif diberi selected
    foreach($categories as $value => $label){
        echo '<option value="' . $value . '"' . ($value == $selected ? " selected" : "") . '>' . e($label) . '</option>';
    }
    echo '</optgroup></select></div></div>';
}
//Menghitung progress pesanan gabungan hari ini untuk satu produk
//Inti web TTK ada di sini: pesanan banyak toko dijumlah sampai tembus MOQ
function groupProgress($conn, $productId){
    //Hanya pesanan hari ini yang digabung
    $orderDate = date("Y-m-d");
    //Ambil jumlah pesanan produk ini dari semua toko, gabungan tabel order_items dan orders. Bisa dilihat lagi di PPT sesi 9, materi JOIN antar table
    $stmt = mysqli_prepare($conn, "SELECT orders.user_id, orders.status AS order_status, orders.payment_method, orders.payment_status, order_items.qty, order_items.status AS item_status FROM order_items JOIN orders ON order_items.order_id = orders.order_id WHERE order_items.product_id = ? AND orders.order_date = ?");
    //Tanda tanya di query diisi lewat bind_param ("is" artinya integer lalu string), supaya query aman
    mysqli_stmt_bind_param($stmt, "is", $productId, $orderDate);
    //Jalankan query-nya
    mysqli_stmt_execute($stmt);
    $rows = mysqli_stmt_get_result($stmt);
    //collected = jumlah yang sudah dihitung, unpaid = yang belum bayar, shops = toko mana saja yang ikut
    $collected = 0;
    $unpaid = 0;
    $shops = array();
    $processed = false;
    //Baca pesanan satu per satu
    while($row = mysqli_fetch_assoc($rows)){
        //Pesanan yang masih menunggu: hanya dihitung kalau COD atau sudah bayar. Masih ingat percabangan if dan switch di PPT sesi 7? Nah, itu dipakai di sini
        if($row['order_status'] == "Menunggu"){
            if($row['payment_method'] == "COD" || $row['payment_status'] != "belum bayar"){
                //Tambahkan jumlahnya, dan catat tokonya (ID jadi key, jadi tidak dobel)
                $collected = $collected + $row['qty'];
                $shops[$row['user_id']] = true;
            //Yang belum bayar dicatat terpisah, belum menambah progress
            } else{
                $unpaid = $unpaid + $row['qty'];
            }
        //Kalau sudah diteruskan Admin ke distributor, tetap dihitung dan ditandai sudah diproses
        } else if($row['item_status'] == "diteruskan"){
            $collected = $collected + $row['qty'];
            $shops[$row['user_id']] = true;
            $processed = true;
        }
    }
    //Semua hasil hitungan dikembalikan sekaligus dalam bentuk array
    return array("collected" => $collected, "unpaid" => $unpaid, "shops" => $shops, "processed" => $processed);
}
//TTK cuma melayani Jabodetabek, jadi alamatnya harus menyebut salah satu kota ini
function inJabodetabek($address){
    //Daftar kota yang dilayani
    $cities = array("Jakarta", "Bogor", "Depok", "Tangerang", "Bekasi");
    //Alamat dipecah berdasarkan koma
    $parts = explode(",", $address);
    //Bagian pertama dilewati karena biasanya nama jalan, misalnya "Jalan Bogor Raya" padahal di kota lain
    $start = count($parts) > 1 ? 1 : 0;
    //stripos mencari nama kota tanpa peduli huruf besar atau kecil
    for($i = $start; $i < count($parts); $i++){
        foreach($cities as $city){
            if(stripos($parts[$i], $city) !== false){
                //Ketemu salah satu kota, langsung true
                return true;
            }
        }
    }
    return false;
}
//Paket hemat: beli 1 harga normal, beli 5 diskon 3 persen, beli 10 diskon 5 persen
$packs = array(1 => 0, 5 => 3, 10 => 5);
//Menghitung harga per unit sesuai jumlah yang dibeli
function unitPrice($price, $qty){
    //global supaya daftar paket di luar fungsi bisa dipakai
    global $packs;
    $off = 0;
    //Diambil diskon terbesar yang syarat jumlahnya sudah terpenuhi
    foreach($packs as $size => $percent){
        if($qty >= $size){
            //Syarat jumlahnya terpenuhi, diskonnya dipakai
            $off = $percent;
        }
    }
    if($off == 0){
        //Tidak dapat diskon, harga tetap
        return (int) $price;
    }
    //Harga diskon dibulatkan ke ratusan supaya tidak ada angka receh
    return (int) ($price * (100 - $off) / 10000) * 100;
}
//Data paket membership ditaruh di satu fungsi, jadi kalau harga berubah cukup ganti di sini. Cara ini diajarkan di PPT sesi 7 tentang array
function membershipPackages(){
    return array(
        array("name" => "3 Bulan", "months" => 3, "price" => 99900),
        array("name" => "6 Bulan", "months" => 6, "price" => 149900)
    );
}
//Cek toko masih punya membership aktif: statusnya active dan belum lewat tanggal berakhir
function hasActiveMembership($conn, $userId){
    $userId = (int) $userId;
    $today = date("Y-m-d");
    $result = mysqli_query($conn, "SELECT membership_id FROM memberships WHERE user_id = $userId AND status = 'active' AND end_date >= '$today'");
    return mysqli_num_rows($result) > 0;
}
//Ambil nama file yang sedang dibuka, contohnya order.php. Dipakai untuk menandai menu aktif
function currentPage(){
    //PHP_SELF berisi lokasi file, misalnya /ttk/order.php
    $path = $_SERVER['PHP_SELF'];
    $name = "";
    //Setiap ketemu tanda / teks yang terkumpul dibuang, jadi yang tersisa cuma nama file paling ujung
    for($i = 0; $i < strlen($path); $i++){
        if($path[$i] == "/"){
            $name = "";
        } else{
            //Selain tanda /, hurufnya dikumpulkan
            $name = $name . $path[$i];
        }
    }
    return $name;
}
//Kalau session user_id ada, berarti sudah login. Referensinya PPT sesi 7 bagian session
function isLoggedIn(){
    //Nama ikut dicek karena session di localhost bisa terisi project lain yang tidak menyimpan nama
    return isset($_SESSION['user_id']) && isset($_SESSION['name']);
}
//Ambil role user (admin, distributor, atau member). Yang belum login dianggap guest
function userRole(){
    if(isLoggedIn() && isset($_SESSION['role'])){
        return $_SESSION['role'];
    }
    return "guest";
}
//Potongan query untuk menyaring produk milik distributor, yaitu brand Indomie dan Pop Mie
$supplierFilter = "brand IN ('Indomie', 'Pop Mie')";
//Penjaga page. Kalau role-nya tidak cocok, dilempar ke page login lalu script dihentikan pakai exit
function requireRole($role){
    if(userRole() != $role){
        header("Location: login.php");
        //exit supaya kode di bawahnya tidak ikut dijalankan
        exit();
    }
}
?>
