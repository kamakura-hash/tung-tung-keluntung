<?php
//Panggil session, koneksi database, dan fungsi-fungsi
require_once "includes/init.php";
//Yang sudah login tidak perlu lihat form login lagi. Dasarnya dari PPT sesi 7: session
if(isLoggedIn()){
    header("Location: index.php");
    exit();
}

//Variabel disiapkan dulu dengan nilai kosong supaya tidak error waktu ditampilkan
$title = "Login";
$error = "";
$success = "";
$email = "";
$status = "";

//Kalau dulu pernah centang "Ingat email saya", emailnya diisikan otomatis dari cookie. Bisa dilihat lagi di PPT sesi 7, materi cookies
if(isset($_COOKIE['ttk_email'])){
    $email = $_COOKIE['ttk_email'];
}
//Datang dari page register: tampilkan success message
if(isset($_GET['register'])){
    $success = "Registrasi berhasil. Tunggu verifikasi dari Admin";
}
//Bagian ini baru jalan setelah button Login ditekan. Masih ingat kirim data form pakai GET dan POST di PPT sesi 8? Nah, itu dipakai di sini
if($_SERVER['REQUEST_METHOD'] == "POST"){
    //trim membuang spasi yang tidak sengaja terketik di awal atau akhir
    $email = trim($_POST['email']);
    //Password tidak di-trim, supaya sama persis dengan yang diketik
    $password = $_POST['password'];
    $success = "";
    //Validasi paling awal: dua-duanya wajib diisi. Cara ini diajarkan di PPT sesi 8 tentang validasi form di PHP
    if($email == "" || $password == ""){
        $error = "Email dan password harus diisi";
    } else{
        //Cari akunnya berdasarkan email. Pakai prepare dan bind supaya input user tidak bisa merusak query
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        //"s" artinya datanya berupa string
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        //Ambil satu baris hasil. Kalau email tidak ada, hasilnya kosong
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        //password_verify mencocokkan password yang diketik dengan versi acak di database
        if(!$user || !password_verify($password, $user['password'])){
            //Pesannya sengaja tidak bilang mana yang salah, supaya akun susah ditebak
            $error = "Email atau password salah";
        //Password benar tapi akun belum diverifikasi Admin: statusnya disimpan untuk ditampilkan
        } else if($user['status'] != "verified"){
            $status = $user['status'];
        } else if($user['role'] != "admin" && $user['role'] != "distributor" && $user['role'] != "member"){
            $error = "Akun ini sudah tidak dipakai";
        } else{
            //Semua lolos, data user disimpan di session. Inilah yang menandakan sudah login. Referensinya PPT sesi 7 bagian session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            //Pop up "Akun aktif" cuma untuk login pertama. Penandanya cookie yang berlaku 1 tahun. Code ini sama kayak materi PPT sesi 7 tentang cookies
            $seenCookie = "ttk_verified_" . $user['user_id'];
            //Cuma untuk toko yang cookie penandanya belum ada
            if($user['role'] == "member" && !isset($_COOKIE[$seenCookie])){
                $_SESSION['show_verified'] = true;
                setcookie($seenCookie, "1", time() + (365 * 24 * 60 * 60), "/");
            }
            //Kalau checkbox dicentang, email diingat selama 7 hari
            if(isset($_POST['remember'])){
                //setcookie(nama, isi, waktu habis, lokasi berlaku)
                setcookie("ttk_email", $email, time() + (7 * 24 * 60 * 60), "/");
            }
            //Tiap role diarahkan ke page yang berbeda. Materinya ada di PPT sesi 7, pas bahas percabangan if dan switch
            if($user['role'] == "admin"){
                header("Location: admin_members.php");
            } else if($user['role'] == "distributor"){
                header("Location: distributor_orders.php");
            //Khusus toko: kalau belum punya membership dan tidak ada yang menunggu, ditawari paket dulu
            } else{
                $userId = (int) $user['user_id'];
                //Cek apakah ada pembayaran membership yang masih menunggu
                $pending = mysqli_num_rows(mysqli_query($conn, "SELECT membership_id FROM memberships WHERE user_id = $userId AND status = 'pending'")) > 0;
                if(!$pending && !hasActiveMembership($conn, $userId)){
                    header("Location: paket.php");
                } else{
                    header("Location: index.php");
                }
            }
            //exit supaya berhenti setelah dialihkan
            exit();
        }
    }
}
include "includes/header.php";
?>
        <?php if($status != ""){ ?>
            <!--Kotak status ini muncul kalau akunnya ditolak atau masih menunggu-->
            <div class="card status-card">
                <?php if($status == "rejected"){ ?>
                    <p>Status verifikasi: <b class="status-reject">Ditolak</b></p>
                    <p>Pendaftaran Anda ditolak Admin. Silakan hubungi Admin</p>
                <?php } else{ ?>
                    <p>Status verifikasi: <b class="status-wait">Menunggu</b></p>
                    <p>Akun Anda belum diverifikasi Admin. Tunggu 3-5 menit untuk verifikasi</p>
                <?php } ?>
            </div>
        <?php } ?>
        <div class="card">
            <!--Form login pakai method post supaya password tidak kelihatan di URL. Ini pakai ilmu dari PPT sesi 8 soal bedanya GET dan POST-->
            <form method="post" action="login.php">
                <label for="email">Email</label>
                <!--value diisi lagi, jadi email tidak hilang kalau login gagal-->
                <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                <!--Checkbox untuk mengingat email. Konsepnya sama dengan PPT sesi 2, yaitu checkbox dan radio button-->
                <div class="checkbox-line">
                    <input type="checkbox" id="remember" name="remember" value="yes">
                    Ingat email saya
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Login</button>
            </form>
        </div>
<?php include "includes/footer.php"; ?>
