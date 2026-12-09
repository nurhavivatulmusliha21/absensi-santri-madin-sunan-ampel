
<?php
include "../config/koneksi.php";
include "../includes/admin_layout.php";

$pesan = "";

// Tambah atau edit guru
if (isset($_POST['simpan'])) {
    $id = (int) ($_POST['id_user'] ?? 0);
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($id > 0) {
        if ($password != "") {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi,
                "UPDATE users SET nama=?, username=?, password=? WHERE id_user=? AND role='guru'");
            mysqli_stmt_bind_param($stmt, "sssi", $nama, $username, $hash, $id);
        } else {
            $stmt = mysqli_prepare($koneksi,
                "UPDATE users SET nama=?, username=? WHERE id_user=? AND role='guru'");
            mysqli_stmt_bind_param($stmt, "ssi", $nama, $username, $id);
        }
    } else {
        if ($password == "") {
            $pesan = "Password wajib diisi untuk guru baru.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = "guru";

            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO users (nama,username,password,role) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($stmt, "ssss", $nama, $username, $hash, $role);
        }
    }

    if (isset($stmt)) {
        if (mysqli_stmt_execute($stmt)) {
            header("Location: guru.php");
            exit;
        } else {
            $pesan = "Gagal menyimpan. Pastikan username belum digunakan.";
        }
    }
}

// Hapus guru
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['hapus'];
    $stmt = mysqli_prepare($koneksi,
        "DELETE FROM users WHERE id_user=? AND role='guru'");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: guru.php");
        exit;
    } else {
        $pesan = "Guru tidak bisa dihapus karena masih digunakan pada jadwal atau data lain.";
    }
}

// Data guru yang diedit
$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM users WHERE id_user=? AND role='guru'");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$data = mysqli_query($koneksi,
    "SELECT * FROM users WHERE role='guru' ORDER BY nama");

admin_header("Kelola Data Guru");
?>

<?php if ($pesan != ""): ?>
    <p><?= htmlspecialchars($pesan); ?></p>
<?php endif; ?>

<section class="form-card">
    <h2><?= $edit ? "Edit Data Guru" : "Tambah Guru"; ?></h2>

    <form method="POST">
        <input type="hidden" name="id_user"
               value="<?= $edit['id_user'] ?? 0; ?>">

        <label>Nama Guru</label>
        <input type="text" name="nama" required
               value="<?= htmlspecialchars($edit['nama'] ?? ''); ?>">

        <label>Username</label>
        <input type="text" name="username" required
               value="<?= htmlspecialchars($edit['username'] ?? ''); ?>">

        <label>Password</label>
        <input type="password" name="password"
               placeholder="<?= $edit ? 'Kosongkan jika tidak diubah' : 'Masukkan password'; ?>"
               <?= $edit ? '' : 'required'; ?>>

        <button type="submit" name="simpan">Simpan Data</button>

        <?php if ($edit): ?>
            <a href="guru.php">Batal Edit</a>
        <?php endif; ?>
    </form>
</section>

<section class="table-card">
    <h2>Daftar Guru</h2>

    <table>
        <tr>
            <th>No</th>
            <th>Nama Guru</th>
            <th>Username</th>
            <th>Aksi</th>
        </tr>

        <?php $no=1; while ($g=mysqli_fetch_assoc($data)): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= htmlspecialchars($g['nama']); ?></td>
            <td><?= htmlspecialchars($g['username']); ?></td>
            <td>
                <a href="guru.php?edit=<?= $g['id_user']; ?>">Edit</a>

                <form method="POST" style="display:inline"
                      onsubmit="return confirm('Yakin ingin menghapus guru ini?')">
                    <button type="submit" name="hapus"
                            value="<?= $g['id_user']; ?>">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</section>

<?php admin_footer(); ?>
