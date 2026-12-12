<?php include "includes/koneksi.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - TTK</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <h1>Login TTK</h1>

    <?php if (isset($_GET['error'])): ?>
        <p style="color:red;"><?= htmlspecialchars($_GET['error']) ?></p>
    <?php endif; ?>
    <?php if (isset($_GET['pesan'])): ?>
        <p style="color:green;"><?= htmlspecialchars($_GET['pesan']) ?></p>
    <?php endif; ?>

    <form action="login_aksi.php" method="post">
        <label>Email</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password</label><br>
        <input type="password" name="password" required><br><br>

        <label><input type="checkbox" name="ingat_saya"> Ingat saya</label><br><br>

        <button type="submit">Masuk</button>
    </form>

    <p>Belum punya akun? <a href="register.php">Daftar</a></p>
</body>
</html>