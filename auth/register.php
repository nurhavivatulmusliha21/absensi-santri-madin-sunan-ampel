
<?php
include "../config/koneksi.php";

$pesan = "";
$jenis_pesan = "";

if (isset($_POST['daftar'])) {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $konfirmasi = $_POST['konfirmasi'];
    $role = $_POST['role'];

    if ($nama == "" || $username == "" || $password == "") {
        $pesan = "Semua kolom wajib diisi.";
        $jenis_pesan = "error";
    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak sama.";
        $jenis_pesan = "error";
    } elseif (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter.";
        $jenis_pesan = "error";
    } elseif (!in_array($role, ['admin', 'guru'])) {
        $pesan = "Jenis akun tidak valid.";
        $jenis_pesan = "error";
    } else {
        $cek = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $pesan = "Username sudah digunakan.";
            $jenis_pesan = "error";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $simpan = mysqli_prepare(
                $koneksi,
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $simpan,
                "ssss",
                $nama,
                $username,
                $hash,
                $role
            );

            if (mysqli_stmt_execute($simpan)) {
                $pesan = "Pendaftaran berhasil! Silakan login.";
                $jenis_pesan = "success";
            } else {
                $pesan = "Pendaftaran gagal. Silakan coba lagi.";
                $jenis_pesan = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Akun | Madin Absensi</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #e7eee5, #f8f4e9);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
        }

        .register-wrapper {
            width: 100%;
            max-width: 460px;
            background: #fff;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 12px 35px rgba(30, 65, 45, .12);
        }

        .logo {
            text-align: center;
            font-size: 42px;
            margin-bottom: 8px;
        }

        h2 {
            text-align: center;
            color: #24543d;
            margin: 0 0 8px;
        }

        .subtitle {
            text-align: center;
            color: #858b82;
            font-size: 13px;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #365b45;
            font-size: 14px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce5dc;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
            background: #fcfdfb;
        }

        input:focus, select:focus {
            border-color: #43835e;
            box-shadow: 0 0 0 3px rgba(67, 131, 94, .1);
        }

        .btn-daftar {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: #286044;
            color: white;
            font-weight: bold;
            font-size: 15px;
            cursor: pointer;
            margin-top: 8px;
        }

        .btn-daftar:hover {
            background: #1d4933;
        }

        .pesan {
            padding: 12px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .success {
            background: #e5f5e9;
            color: #21613a;
        }

        .error {
            background: #fdeaea;
            color: #a52e2e;
        }

        .login-link {
            text-align: center;
            margin-top: 22px;
            font-size: 13px;
            color: #777;
        }

        .login-link a {
            color: #286044;
            font-weight: bold;
            text-decoration: none;
        }

        .catatan {
            margin-top: 18px;
            padding: 12px;
            border-radius: 9px;
            background: #f5f5ed;
            color: #77745e;
            font-size: 12px;
            line-height: 1.6;
        }
    </style>
</head>

<body>

<div class="register-wrapper">

    <div class="logo">🕌</div>

    <h2>Daftar Akun</h2>
    <p class="subtitle">Sistem Informasi Absensi Madrasah Diniyah</p>

    <?php if ($pesan != ""): ?>
        <div class="pesan <?= $jenis_pesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama"
                   placeholder="Masukkan nama lengkap"
                   value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username"
                   placeholder="Buat username"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Jenis Akun</label>
            <select name="role" required>
                <option value="">-- Pilih jenis akun --</option>
                <option value="admin">Administrator</option>
                <option value="guru">Guru / Ustadz / Ustadzah</option>
            </select>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Minimal 6 karakter" required>
        </div>

        <div class="form-group">
            <label>Konfirmasi Password</label>
            <input type="password" name="konfirmasi"
                   placeholder="Ulangi password" required>
        </div>

        <button type="submit" name="daftar" class="btn-daftar">
            Daftar Sekarang
        </button>

    </form>

    <div class="login-link">
        Sudah punya akun?
        <a href="login.php">Login di sini</a>
    </div>

    <div class="catatan">
        Akun yang dibuat akan digunakan untuk masuk ke sistem
        sesuai jenis akun yang dipilih.
    </div>

</div>

</body>
</html>
