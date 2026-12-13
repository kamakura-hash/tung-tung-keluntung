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
        $error = "Email dan password harus diisi.";
    } else{
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if(!$user || !password_verify($password, $user['password'])){
            $error = "Email atau password salah.";
        } else if($user['status'] != "verified"){
            $error = $user['status'] == "rejected" ? "Pendaftaran Anda ditolak Admin." : "Akun Anda belum diverifikasi Admin.";
        } else{
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            if(isset($_POST['remember'])){
                setcookie("ttk_email", $email, time() + (7 * 24 * 60 * 60), "/");
            }
            if($user['role'] == "admin"){
                header("Location: admin_members.php");
            } else if($user['role'] == "distributor"){
                header("Location: distributor_orders.php");
            } else if($user['role'] == "3pl"){
                header("Location: delivery.php");
            } else{
                header("Location: index.php");
            }
            exit();
        }
    }
}
include "includes/header.php";
?>
        <div class="card">
            <form method="post" action="login.php">
                <label for="email">Email</label>
                <input type="text" id="email" name="email" value="<?= e($email) ?>">
                <label for="password">Password</label>
                <input type="password" id="password" name="password">
                <div class="checkbox-line">
                    <input type="checkbox" id="remember" name="remember" value="yes">
                    Ingat email saya
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Login</button>
            </form>
        </div>
<?php include "includes/footer.php"; ?>
