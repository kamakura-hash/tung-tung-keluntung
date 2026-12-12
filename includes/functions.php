<?php
// batas jam pemesanan setiap hari
$deadlineHour = 23;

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
function membershipPackages(){
    return array(
        array("name" => "Bulanan", "months" => 1, "price" => 50000),
        array("name" => "Tahunan", "months" => 12, "price" => 500000)
    );
}
function hasActiveMembership($conn, $userId){
    $userId = (int) $userId;
    $today = date("Y-m-d");
    $result = mysqli_query($conn, "SELECT membership_id FROM memberships WHERE user_id = $userId AND status = 'active' AND end_date >= '$today'");
    return mysqli_num_rows($result) > 0;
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
