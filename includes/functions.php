<?php
// pemesanan dibuka jam 00.00 dan ditutup (close order) jam 15.00 setiap hari
$deadlineHour = 15;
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
        if($count == 3){
            $result = "." . $result;
            $count = 0;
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
function requireRole($role){
    if(userRole() != $role){
        header("Location: login.php");
        exit();
    }
}
?>
