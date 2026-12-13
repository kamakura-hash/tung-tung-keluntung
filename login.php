<?php
require_once "includes/init.php";
if(isLoggedIn()){
    header("Location: index.php");
    exit();
}
$title = "Login";
$error = "";
$success = "";
$email = "";
$status = "";
if(isset($_COOKIE['ttk_email'])){
    $email = $_COOKIE['ttk_email'];
}
if(isset($_GET['register'])){
    $success = "Registrasi berhasil. Tunggu verifikasi dari Admin.";
}
if($_SERVER['REQUEST_METHOD'] == "POST"){
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $success = "";
    if($email == "" || $password == ""){
        $error = "Email dan password harus diisi";
    } else{
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if(!$user || !password_verify($password, $user['password'])){
            $error = "Email atau password salah";
        } else if($user['status'] != "verified"){
            $status = $user['status'];
        } else if($user['role'] != "admin" && $user['role'] != "distributor" && $user['role'] != "member"){
            $error = "Akun ini sudah tidak dipakai";
        } else{
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            // pemberitahuan "Terverifikasi" hanya sekali, saat anggota pertama kali login
            $seenCookie = "ttk_verified_" . $user['user_id'];
            if($user['role'] == "member" && !isset($_COOKIE[$seenCookie])){
                $_SESSION['show_verified'] = true;
                setcookie($seenCookie, "1", time() + (365 * 24 * 60 * 60), "/");
            }
            if(isset($_POST['remember'])){
                setcookie("ttk_email", $email, time() + (7 * 24 * 60 * 60), "/");
            }
            if($user['role'] == "admin"){
                header("Location: admin_members.php");
            } else if($user['role'] == "distributor"){
                header("Location: distributor_orders.php");
            } else{
                // anggota yang belum punya membership ditawari paket dulu
                $userId = (int) $user['user_id'];
                $pending = mysqli_num_rows(mysqli_query($conn, "SELECT membership_id FROM memberships WHERE user_id = $userId AND status = 'pending'")) > 0;
                if(!$pending && !hasActiveMembership($conn, $userId)){
                    header("Location: paket.php");
                } else{
                    header("Location: index.php");
                }
            }
            exit();
        }
    }
}
include "includes/header.php";
?>
        <?php if($status != ""){ ?>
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
            <form method="post" action="login.php">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                <div class="checkbox-line">
                    <input type="checkbox" id="remember" name="remember" value="yes">
                    Ingat email saya
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Login</button>
            </form>
        </div>
<?php include "includes/footer.php"; ?>
