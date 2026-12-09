
<?php
session_start();
include "../config/koneksi.php";

$error = "";

if (isset($_POST['login'])) {

    $username = mysqli_real_escape_string(
        $koneksi,
        $_POST['username']
    );

    $password = $_POST['password'];

    $query = mysqli_query(
        $koneksi,
        "SELECT * FROM users WHERE username='$username'"
    );

    $user = mysqli_fetch_assoc($query);

    if ($user && password_verify($password, $user['password'])) {

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] == 'admin') {
            header("Location: ../admin/dashboard.php");
            exit;
        } else {
            header("Location: ../guru/dashboard.php");
            exit;
        }

    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Madrasah Diniyah</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="login-body">

<div class="login-container">

    <div class="login-logo">
        <div class="logo-icon">☪</div>
        <h1>MADIN ABSENSI</h1>
        <p>Sistem Informasi Madrasah Diniyah Sunan Ampel</p>
    </div>

    <div class="login-card">

        <h2>Selamat Datang</h2>
        <p>Silakan login untuk melanjutkan</p>

        <?php if ($error != "") { ?>
            <div class="error-message">
                <?php echo $error; ?>
            </div>
        <?php } ?>

        <form method="POST">

            <label>Username</label>
            <input
                type="text"
                name="username"
                placeholder="Masukkan username"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Masukkan password"
                required
            >

            <button type="submit" name="login">
                Masuk Sekarang
            </button>

        </form>

    </div>

    <footer>
        © 2026 Madrasah Diniyah
    </footer>

</div>

</body>
</html>
