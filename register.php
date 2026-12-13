<?php
//Panggil session, koneksi database, dan fungsi-fungsi
require_once "includes/init.php";
//Sudah login tidak perlu daftar lagi
if(isLoggedIn()){
    header("Location: index.php");
    exit();
}
$title = "Register";
//Semua error dikumpulkan di satu array, key-nya nama input. Nilai lama disimpan supaya form tidak kosong lagi
$errors = array();
$name = "";
$email = "";
$phone = "";
//Pilihan tipe usaha: key disimpan ke database, value yang ditampilkan
$types = array("toko" => "Toko Kelontong", "korporasi" => "Korporasi", "yayasan" => "Yayasan");
$businessType = "toko";
$businessName = "";
$address = "";
//Proses pendaftaran, jalan setelah button Register ditekan. Cara ini diajarkan di PPT sesi 8 tentang kirim data form pakai GET dan POST
if($_SERVER['REQUEST_METHOD'] === "POST"){
    //Ambil semua input, spasi di ujungnya dibuang
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    //Ambil password dan konfirmasinya
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $businessType = $_POST['business_type'];
    $businessName = trim($_POST['business_name']);
    $address = trim($_POST['address']);
    //Nama wajib diisi. Referensinya PPT sesi 8 bagian validasi form di PHP
    if(empty($name)){
        $errors['name'] = "Nama harus diisi";
    }
    //Email dicek 3 kali: kosong atau tidak, formatnya benar atau tidak, sudah dipakai atau belum. Code ini sama kayak materi PPT sesi 8 tentang cek format email
    if(empty($email)){
        $errors['email'] = "Email harus diisi";
    } else if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors['email'] = "Format email tidak valid";
    } else{
        //Cek ke database apakah email ini sudah terdaftar
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
        //Jalankan query cek email
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        //Kalau ada barisnya, berarti email sudah dipakai
        if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
            $errors['email'] = "Email sudah terdaftar";
        }
    }
    //Telepon harus angka semua, panjangnya 10 sampai 13 digit
    if(!isOnlyNumbers($phone) || strlen($phone) < 10 || strlen($phone) > 13){
        $errors['phone'] = "Nomor telepon harus angka, 10 - 13 digit";
    }
    //Password minimal 8 karakter dan konfirmasinya harus sama persis. Materinya ada di PPT sesi 8, pas bahas validasi password
    if(strlen($password) < MIN_PASSWORD){
        $errors['password'] = "Password minimal " . MIN_PASSWORD . " karakter";
    }
    if($confirm != $password){
        $errors['confirm'] = "Konfirmasi password harus sama";
    }
    //Kalau tipe usahanya diubah-ubah dari luar, dikembalikan ke "toko"
    if(!isset($types[$businessType])){
        $businessType = "toko";
    }
    if(empty($businessName)){
        $errors['business_name'] = "Nama usaha harus diisi";
    }
    //Alamat wajib diisi dan harus di Jabodetabek
    if(empty($address)){
        $errors['address'] = "Alamat harus diisi";
    } else if(!inJabodetabek($address)){
        $errors['address'] = "Alamat harus di wilayah Jabodetabek";
    }
    //File baru di-upload kalau semua isian sudah benar, supaya folder uploads tidak penuh file sia-sia
    if(count($errors) == 0){
        //Nama filenya diawali doc_ dan nomor telepon. true artinya boleh PDF
        $document = saveUpload("document", "doc_" . $phone, true);
        if($document == ""){
            $errors['document'] = "Upload dokumen .jpg, .png, atau .pdf (maksimal 2MB)";
        }
    }
    //Tidak ada error sama sekali, akun disimpan
    if(count($errors) == 0){
        //Password diacak dulu (hash), jadi yang tersimpan di database bukan password aslinya
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        //Status akun otomatis pending dari database, menunggu verifikasi Admin. Ini pakai ilmu dari PPT sesi 9 soal menambah data pakai INSERT
        $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, phone, password, role, business_type, business_name, address, document) VALUES (?, ?, ?, ?, 'member', ?, ?, ?, ?)");
        //8 data dikirim, jadi ada 8 huruf s
        mysqli_stmt_bind_param($stmt, "ssssssss", $name, $email, $phone, $hashed, $businessType, $businessName, $address, $document);
        mysqli_stmt_execute($stmt);
        //Pindah ke login sambil membawa tanda berhasil di URL
        header("Location: login.php?register=success");
        exit();
    }
    //Kalau ada yang salah, tampilkan jumlahnya. Operator .= menyambung teks. Konsepnya sama dengan PPT sesi 7, yaitu operator assignment
    if(count($errors) > 0){
        $error = "Ada " . count($errors);
        $error .= " isian yang perlu diperbaiki";
    }
}
//Fungsi kecil untuk menampilkan error tepat di bawah input yang salah
function showError($errors, $key){
    //Hanya tampil kalau input itu punya error
    if(isset($errors[$key])){
        echo '<span class="error-text">' . e($errors[$key]) . '</span>';
    }
}
include "includes/header.php";
?>
        <div class="card">
            <!--enctype multipart wajib ada supaya file bisa terkirim. onsubmit mengecek dulu lewat JavaScript. Dasarnya dari PPT sesi 2: macam-macam tipe input form-->
            <form method="post" action="register.php" enctype="multipart/form-data" onsubmit="return cekDaftar()">
                <!--fieldset dan legend mengelompokkan isian penanggung jawab-->
                <fieldset class="form-group">
                <legend>Data Penanggung Jawab</legend>
                <label for="name">Nama Penanggung Jawab</label>
                <input type="text" id="name" name="name" value="<?= e($name) ?>" required>
                <?php showError($errors, "name"); ?>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
                <?php showError($errors, "email"); ?>
                <label for="phone">Nomor Telepon</label>
                <!--onfocus dan onblur: hint muncul waktu diklik, dicek waktu ditinggal. Bisa dilihat lagi di PPT sesi 6, materi event di JavaScript-->
                <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" onfocus="tampilPetunjukTelepon()" onblur="cekTelepon(this)" required>
                <small class="field-hint" id="phoneHint"></small>
                <?php showError($errors, "phone"); ?>
                <label for="password">Password</label>
                <!--onkeyup: dicek setiap kali satu button keyboard dilepas-->
                <input type="password" id="password" name="password" minlength="<?= MIN_PASSWORD ?>" onkeyup="cekPassword(this)" required>
                <small class="field-hint" id="passwordHint"></small>
                <?php showError($errors, "password"); ?>
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <?php showError($errors, "confirm"); ?>
                </fieldset>
                <!--Kelompok kedua: data usaha-->
                <fieldset class="form-group">
                <legend>Data Usaha</legend>
                <label for="business_type">Tipe Usaha</label>
                <?php dropdownBox("business_type", $types, $businessType); ?>
                <label for="business_name">Nama Usaha</label>
                <input type="text" id="business_name" name="business_name" value="<?= e($businessName) ?>" required>
                <?php showError($errors, "business_name"); ?>
                <label for="address">Alamat</label>
                <!--Alamat pakai textarea karena biasanya panjang. Masih ingat kotak isian panjang (textarea) di PPT sesi 2? Nah, itu dipakai di sini-->
                <textarea id="address" name="address" placeholder="Jl. Melati 1, Tebet, Jakarta" required><?= e($address) ?></textarea>
                <?php showError($errors, "address"); ?>
                <label for="document">Dokumen Verifikasi (NPWP untuk korporasi dan yayasan, NIB/KTP untuk toko)</label>
                <input type="file" id="document" name="document" required>
                <?php showError($errors, "document"); ?>
                </fieldset>
                <button type="submit" class="btn btn-primary btn-sm">Register</button>
            </form>
        </div>
        <!--JavaScript khusus page ini dipanggil setelah form-nya ada. Cara ini diajarkan di PPT sesi 5 tentang JavaScript external (file terpisah)-->
        <script src="assets/js/register.js"></script>
<?php include "includes/footer.php"; ?>
