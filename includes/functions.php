<?php
// panjang password paling sedikit, dipakai saat daftar
define("MIN_PASSWORD", 8);
// pemesanan dibuka jam 00.00 dan ditutup (close order) jam 15.00 setiap hari
$deadlineHour = 15;
// depo TTK: barang distributor singgah di sini sebelum diantar kurir. Ganti dengan alamat depo yang sebenarnya
$depot = "Kawasan Industri Pulogadung, Jakarta Timur";
// MODE UJI: true = membership langsung aktif tanpa konfirmasi Admin. Ubah ke false untuk alur asli
$autoConfirmMembership = true;

function e($value){
    return htmlspecialchars("" . $value);
}
function isOnlyNumbers($text){
    if(strlen($text) == 0){
        return false;
    }
    for($i = 0; $i < strlen($text); $i++){
        $char = $text[$i];
        if(!($char >= "0" && $char <= "9")){
            return false;
        }
    }
    return true;
}
function isDecimalNumber($text){
    if(strlen($text) == 0){
        return false;
    }
    $dotCount = 0;
    for($i = 0; $i < strlen($text); $i++){
        $char = $text[$i];
        if($char == "."){
            $dotCount = $dotCount + 1;
        } else if(!($char >= "0" && $char <= "9")){
            return false;
        }
    }
    return $dotCount <= 1 && $dotCount < strlen($text);
}
function getExtension($filename){
    $dot = -1;
    for($i = 0; $i < strlen($filename); $i++){
        if($filename[$i] == "."){
            $dot = $i;
        }
    }
    if($dot == -1){
        return "";
    }
    $extension = "";
    for($i = $dot + 1; $i < strlen($filename); $i++){
        $extension = $extension . $filename[$i];
    }
    return $extension;
}
// memeriksa dan menyimpan file upload. Hasil: nama file baru, atau "" jika ditolak
function saveUpload($field, $prefix, $allowPdf = false){
    if(!isset($_FILES[$field]) || $_FILES[$field]['name'] == "" || $_FILES[$field]['error'] != 0){
        return "";
    }
    $extension = getExtension($_FILES[$field]['name']);
    $valid = $extension == "jpg" || $extension == "JPG" || $extension == "png" || $extension == "PNG";
    if($allowPdf && ($extension == "pdf" || $extension == "PDF")){
        $valid = true;
    }
    if(!$valid || $_FILES[$field]['size'] > 2 * 1024 * 1024){
        return "";
    }
    $newName = $prefix . "_" . time() . "." . $extension;
    if(!move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . "/../uploads/" . $newName)){
        return "";
    }
    return $newName;
}
function rupiah($number){
    $text = "" . $number;
    $end = strlen($text);
    for($i = 0; $i < strlen($text); $i++){
        if($text[$i] == "."){
            $end = $i;
        }
    }
    $result = "";
    $count = 0;
    for($i = $end - 1; $i >= 0; $i--){
        // titik pemisah setiap tiga angka
        if($count > 0 && $count % 3 === 0){
            $result = "." . $result;
        }
        $result = $text[$i] . $result;
        $count = $count + 1;
    }
    return "Rp " . $result;
}
function dayName($day){
    $names = array("Monday" => "Senin", "Tuesday" => "Selasa", "Wednesday" => "Rabu", "Thursday" => "Kamis",
        "Friday" => "Jumat", "Saturday" => "Sabtu", "Sunday" => "Minggu");
    return $names[$day];
}
function monthName($month){
    $names = array("January" => "Januari", "February" => "Februari", "March" => "Maret", "April" => "April",
        "May" => "Mei", "June" => "Juni", "July" => "Juli", "August" => "Agustus", "September" => "September",
        "October" => "Oktober", "November" => "November", "December" => "Desember");
    return $names[$month];
}
// daftar hari jual sebuah kategori, contoh: "Selasa, Jumat"
function categoryDays($conn, $categoryId){
    $categoryId = (int) $categoryId;
    $result = mysqli_query($conn, "SELECT day_name FROM schedules WHERE category_id = $categoryId ORDER BY schedule_id ASC");
    $text = "";
    while($row = mysqli_fetch_assoc($result)){
        if($text != ""){
            $text = $text . ", ";
        }
        $text = $text . dayName($row['day_name']);
    }
    return $text;
}
function isOpenToday($conn, $categoryId){
    global $deadlineHour;
    $categoryId = (int) $categoryId;
    $today = date("l");
    $result = mysqli_query($conn, "SELECT schedule_id FROM schedules WHERE category_id = $categoryId AND day_name = '$today'");
    return mysqli_num_rows($result) > 0 && date("H") < $deadlineHour;
}
// dropdown buatan sendiri supaya tampilannya sama di semua halaman.
// $options berbentuk array("nilai" => "tulisan"); nilai terpilih dikirim lewat input hidden bernama $name
function dropdownBox($name, $options, $selected = ""){
    global $dropdownCount;
    $dropdownCount = $dropdownCount + 1;
    $box = "pilih" . $dropdownCount;
    $found = false;
    foreach($options as $value => $label){
        if("" . $value == "" . $selected){
            $found = true;
        }
    }
    if(!$found){
        foreach($options as $value => $label){
            $selected = $value;
            break;
        }
    }
    echo '<div class="select-box">';
    echo '<input type="hidden" id="' . $box . 'Value" name="' . $name . '" value="' . e($selected) . '">';
    echo '<button type="button" class="select-button" id="' . $name . '" onclick="toggleDropdown(\'' . $box . '\')">';
    echo '<span id="' . $box . 'Text">' . (isset($options[$selected]) ? e($options[$selected]) : "") . '</span><span>&#9662;</span></button>';
    echo '<div class="select-menu" id="' . $box . 'Menu">';
    foreach($options as $value => $label){
        $class = "" . $value == "" . $selected ? ' class="select-active"' : '';
        echo '<button type="button"' . $class . ' value="' . e($value) . '" onclick="chooseDropdown(\'' . $box . '\', this)">' . e($label) . '</button>';
    }
    echo '</div></div>';
}
// dropdown kategori: tampilannya sama dengan dropdown lain, isinya select dengan optgroup
function categorySelect($rows, $selected, $allLabel = ""){
    $categories = array();
    while($row = mysqli_fetch_assoc($rows)){
        $categories[$row['category_id']] = $row['category_name'];
    }
    // harus selalu ada yang terpilih, supaya nilainya ikut terkirim
    if(!isset($categories[$selected])){
        $selected = "";
        if($allLabel == ""){
            foreach($categories as $value => $label){
                $selected = $value;
                break;
            }
        }
    }
    $text = isset($categories[$selected]) ? $categories[$selected] : $allLabel;
    $size = count($categories) + 1;
    echo '<div class="select-box">';
    echo '<button type="button" class="select-button" id="category_id" onclick="toggleDropdown(\'kategori\')">';
    echo '<span id="kategoriText">' . e($text) . '</span><span>&#9662;</span></button>';
    echo '<div class="select-menu" id="kategoriMenu">';
    if($allLabel != ""){
        $size = $size + 1;
    }
    echo '<select class="select-list" name="category_id" size="' . $size . '" aria-label="Kategori" onchange="chooseCategory(this)">';
    if($allLabel != ""){
        echo '<option value=""' . ($selected == "" ? " selected" : "") . '>' . e($allLabel) . '</option>';
    }
    echo '<optgroup label="Kategori Produk">';
    foreach($categories as $value => $label){
        echo '<option value="' . $value . '"' . ($value == $selected ? " selected" : "") . '>' . e($label) . '</option>';
    }
    echo '</optgroup></select></div></div>';
}
// progres gabungan hari ini, dihitung sama seperti saat Admin memproses pesanan
function groupProgress($conn, $productId){
    $orderDate = date("Y-m-d");
    $stmt = mysqli_prepare($conn, "SELECT orders.user_id, orders.status AS order_status, orders.payment_method, orders.payment_status,
        order_items.qty, order_items.status AS item_status FROM order_items
        JOIN orders ON order_items.order_id = orders.order_id
        WHERE order_items.product_id = ? AND orders.order_date = ?");
    mysqli_stmt_bind_param($stmt, "is", $productId, $orderDate);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_stmt_get_result($stmt);
    $collected = 0;
    $unpaid = 0;
    $shops = array();
    $processed = false;
    while($row = mysqli_fetch_assoc($rows)){
        if($row['order_status'] == "Menunggu"){
            // COD boleh langsung, Transfer/DP harus sudah dibayar
            if($row['payment_method'] == "COD" || $row['payment_status'] != "belum bayar"){
                $collected = $collected + $row['qty'];
                $shops[$row['user_id']] = true;
            } else{
                $unpaid = $unpaid + $row['qty'];
            }
        } else if($row['item_status'] == "diteruskan"){
            $collected = $collected + $row['qty'];
            $shops[$row['user_id']] = true;
            $processed = true;
        }
    }
    return array("collected" => $collected, "unpaid" => $unpaid, "shops" => $shops, "processed" => $processed);
}
// layanan hanya untuk Jabodetabek. Nama kota dicari setelah koma pertama,
// supaya nama jalan seperti "Jl. Bogor 5, Semarang" tidak ikut lolos
function inJabodetabek($address){
    $cities = array("Jakarta", "Bogor", "Depok", "Tangerang", "Bekasi");
    $parts = explode(",", $address);
    $start = count($parts) > 1 ? 1 : 0;
    for($i = $start; $i < count($parts); $i++){
        foreach($cities as $city){
            if(stripos($parts[$i], $city) !== false){
                return true;
            }
        }
    }
    return false;
}
// harga paketan: isi paket => diskon persen. Berlaku juga kalau jumlah di keranjang mencapai isi paket
$packs = array(1 => 0, 5 => 3, 10 => 5);
// harga per satuan sesuai jumlah yang dibeli, dibulatkan ke bawah per Rp 100
function unitPrice($price, $qty){
    global $packs;
    $off = 0;
    foreach($packs as $size => $percent){
        if($qty >= $size){
            $off = $percent;
        }
    }
    if($off == 0){
        return (int) $price;
    }
    return (int) ($price * (100 - $off) / 10000) * 100;
}
function membershipPackages(){
    return array(
        array("name" => "3 Bulan", "months" => 3, "price" => 99900),
        array("name" => "6 Bulan", "months" => 6, "price" => 149900)
    );
}
function hasActiveMembership($conn, $userId){
    $userId = (int) $userId;
    $today = date("Y-m-d");
    $result = mysqli_query($conn, "SELECT membership_id FROM memberships WHERE user_id = $userId AND status = 'active' AND end_date >= '$today'");
    return mysqli_num_rows($result) > 0;
}
// nama file halaman yang sedang dibuka, contoh: admin_members.php
function currentPage(){
    $path = $_SERVER['PHP_SELF'];
    $name = "";
    for($i = 0; $i < strlen($path); $i++){
        if($path[$i] == "/"){
            $name = "";
        } else{
            $name = $name . $path[$i];
        }
    }
    return $name;
}
function isLoggedIn(){
    return isset($_SESSION['user_id']);
}
function userRole(){
    if(isset($_SESSION['role'])){
        return $_SESSION['role'];
    }
    return "guest";
}
// akun distributor adalah PT Indomarco: yang dipasok hanya mi instan Indofood (Mie Sedaap buatan Wings, jadi tidak ikut)
$supplierFilter = "brand IN ('Indomie', 'Pop Mie')";

function requireRole($role){
    if(userRole() != $role){
        header("Location: login.php");
        exit();
    }
}
?>
