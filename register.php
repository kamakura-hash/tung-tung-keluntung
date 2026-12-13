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
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $businessType = $_POST['business_type'];
    $businessName = trim($_POST['business_name']);
    $address = trim($_POST['address']);

    if($name == ""){
        $errors['name'] = "Nama harus diisi.";
    }
    if($email == ""){
        $errors['email'] = "Email harus diisi.";
    } else if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors['email'] = "Format email tidak valid.";
    } else{
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
            $errors['email'] = "Email sudah terdaftar.";
        }
    }
    if(!isOnlyNumbers($phone) || strlen($phone) < 10 || strlen($phone) > 13){
        $errors['phone'] = "Nomor telepon harus angka, 10 - 13 digit.";
    }
    if(strlen($password) < 8){
        $errors['password'] = "Password minimal 8 karakter.";
    }
    if($confirm != $password){
        $errors['confirm'] = "Konfirmasi password harus sama.";
    }
    if(!isset($types[$businessType])){
        $businessType = "toko";
    }
    if($businessName == ""){
        $errors['business_name'] = "Nama usaha harus diisi.";
    }
    if($address == ""){
        $errors['address'] = "Alamat harus diisi.";
    }
    if(count($errors) == 0){
        $document = saveUpload("document", "doc_" . $phone, true);
        if($document == ""){
            $errors['document'] = "Upload dokumen .jpg, .png, atau .pdf (maksimal 2MB).";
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
}
function showError($errors, $key){
    if(isset($errors[$key])){
        echo '<span class="error-text">' . e($errors[$key]) . '</span>';
    }
}
include "includes/header.php";
?>
        <div class="card">
            <form method="post" action="register.php" enctype="multipart/form-data">
                <label for="name">Nama Penanggung Jawab</label>
                <input type="text" id="name" name="name" value="<?= e($name) ?>">
                <?php showError($errors, "name"); ?>
                <label for="email">Email</label>
                <input type="text" id="email" name="email" value="<?= e($email) ?>">
                <?php showError($errors, "email"); ?>
                <label for="phone">Nomor Telepon</label>
                <input type="text" id="phone" name="phone" value="<?= e($phone) ?>">
                <?php showError($errors, "phone"); ?>
                <label for="password">Password</label>
                <input type="password" id="password" name="password">
                <?php showError($errors, "password"); ?>
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password">
                <?php showError($errors, "confirm"); ?>
                <label for="business_type">Tipe Usaha</label>
                <input type="hidden" id="business_type" name="business_type" value="<?= e($businessType) ?>">
                <div class="dropdown">
                    <button type="button" class="dropdown-button" onclick="toggleDropdown()">
                        <span id="dropdownText"><?= $types[$businessType] ?></span>
                        <span>&#9662;</span>
                    </button>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <?php foreach($types as $value => $label){ ?>
                            <button type="button" onclick="chooseType('<?= $value ?>', '<?= $label ?>')"><?= $label ?></button>
                        <?php } ?>
                    </div>
                </div>
                <script src="assets/js/dropdown.js"></script>
                <label for="business_name">Nama Usaha</label>
                <input type="text" id="business_name" name="business_name" value="<?= e($businessName) ?>">
                <?php showError($errors, "business_name"); ?>
                <label for="address">Alamat</label>
                <textarea id="address" name="address"><?= e($address) ?></textarea>
                <?php showError($errors, "address"); ?>
                <label for="document">Dokumen Verifikasi (NPWP untuk korporasi dan yayasan, NIB/KTP untuk toko)</label>
                <input type="file" id="document" name="document">
                <?php showError($errors, "document"); ?>
                <button type="submit" class="btn btn-primary btn-sm">Register</button>
            </form>
        </div>
<?php include "includes/footer.php"; ?>
