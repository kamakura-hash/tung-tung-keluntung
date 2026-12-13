<?php
require_once "includes/init.php";
if(isLoggedIn()){
    header("Location: index.php");
    exit();
}
$title = "Register";
$errors = array();
$name = "";
$email = "";
$phone = "";
$types = array("toko" => "Toko Kelontong", "korporasi" => "Korporasi", "yayasan" => "Yayasan");
$businessType = "toko";
$businessName = "";
$address = "";
if($_SERVER['REQUEST_METHOD'] === "POST"){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $businessType = $_POST['business_type'];
    $businessName = trim($_POST['business_name']);
    $address = trim($_POST['address']);

    if(empty($name)){
        $errors['name'] = "Nama harus diisi";
    }
    if(empty($email)){
        $errors['email'] = "Email harus diisi";
    } else if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors['email'] = "Format email tidak valid";
    } else{
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
            $errors['email'] = "Email sudah terdaftar";
        }
    }
    if(!isOnlyNumbers($phone) || strlen($phone) < 10 || strlen($phone) > 13){
        $errors['phone'] = "Nomor telepon harus angka, 10 - 13 digit";
    }
    if(strlen($password) < MIN_PASSWORD){
        $errors['password'] = "Password minimal " . MIN_PASSWORD . " karakter";
    }
    if($confirm != $password){
        $errors['confirm'] = "Konfirmasi password harus sama";
    }
    if(!isset($types[$businessType])){
        $businessType = "toko";
    }
    if(empty($businessName)){
        $errors['business_name'] = "Nama usaha harus diisi";
    }
    if(empty($address)){
        $errors['address'] = "Alamat harus diisi";
    } else if(!inJabodetabek($address)){
        $errors['address'] = "Alamat harus di wilayah Jabodetabek";
    }
    if(count($errors) == 0){
        $document = saveUpload("document", "doc_" . $phone, true);
        if($document == ""){
            $errors['document'] = "Upload dokumen .jpg, .png, atau .pdf (maksimal 2MB)";
        }
    }
    if(count($errors) == 0){
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, phone, password, role, business_type, business_name, address, document)
            VALUES (?, ?, ?, ?, 'member', ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssssss", $name, $email, $phone, $hashed, $businessType, $businessName, $address, $document);
        mysqli_stmt_execute($stmt);
        header("Location: login.php?register=success");
        exit();
    }
    // ringkasan di atas formulir
    if(count($errors) > 0){
        $error = "Ada " . count($errors);
        $error .= " isian yang perlu diperbaiki";
    }
}
function showError($errors, $key){
    if(isset($errors[$key])){
        echo '<span class="error-text">' . e($errors[$key]) . '</span>';
    }
}
include "includes/header.php";
?>
        <div class="card">
            <form method="post" action="register.php" enctype="multipart/form-data" onsubmit="return cekDaftar()">
                <fieldset class="form-group">
                <legend>Data Penanggung Jawab</legend>
                <label for="name">Nama Penanggung Jawab</label>
                <input type="text" id="name" name="name" value="<?= e($name) ?>" required>
                <?php showError($errors, "name"); ?>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
                <?php showError($errors, "email"); ?>
                <label for="phone">Nomor Telepon</label>
                <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" onfocus="tampilPetunjukTelepon()" onblur="cekTelepon(this)" required>
                <small class="field-hint" id="phoneHint"></small>
                <?php showError($errors, "phone"); ?>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="<?= MIN_PASSWORD ?>" onkeyup="cekPassword(this)" required>
                <small class="field-hint" id="passwordHint"></small>
                <?php showError($errors, "password"); ?>
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <?php showError($errors, "confirm"); ?>
                </fieldset>
                <fieldset class="form-group">
                <legend>Data Usaha</legend>
                <label for="business_type">Tipe Usaha</label>
                <?php dropdownBox("business_type", $types, $businessType); ?>
                <label for="business_name">Nama Usaha</label>
                <input type="text" id="business_name" name="business_name" value="<?= e($businessName) ?>" required>
                <?php showError($errors, "business_name"); ?>
                <label for="address">Alamat</label>
                <textarea id="address" name="address" placeholder="Jl. Melati 1, Tebet, Jakarta" required><?= e($address) ?></textarea>
                <?php showError($errors, "address"); ?>
                <label for="document">Dokumen Verifikasi (NPWP untuk korporasi dan yayasan, NIB/KTP untuk toko)</label>
                <input type="file" id="document" name="document" required>
                <?php showError($errors, "document"); ?>
                </fieldset>
                <button type="submit" class="btn btn-primary btn-sm">Register</button>
            </form>
        </div>
        <script src="assets/js/register.js"></script>
<?php include "includes/footer.php"; ?>
