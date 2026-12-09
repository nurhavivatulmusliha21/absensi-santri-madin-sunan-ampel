
<?php
include "../config/koneksi.php";
include "../includes/admin_layout.php";

if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama_kelas']);
    $id = (int) ($_POST['id_kelas'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare($koneksi, "UPDATE kelas SET nama_kelas=? WHERE id_kelas=?");
        mysqli_stmt_bind_param($stmt, "si", $nama, $id);
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kelas (nama_kelas) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama);
    }

    if (mysqli_stmt_execute($stmt)) {
        header("Location: kelas.php");
        exit;
    }
}

if (isset($_POST['hapus'])) {
    $id = (int) $_POST['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM kelas WHERE id_kelas=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header("Location: kelas.php");
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM kelas WHERE id_kelas=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$data = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");

admin_header("Kelola Data Kelas");
?>

<section class="form-card">
    <h2><?= $edit ? "Edit Kelas" : "Tambah Kelas"; ?></h2>
    <form method="POST">
        <input type="hidden" name="id_kelas" value="<?= $edit['id_kelas'] ?? 0; ?>">
        <label>Nama Kelas</label>
        <input type="text" name="nama_kelas" required
               placeholder="Contoh: Ula 1"
               value="<?= htmlspecialchars($edit['nama_kelas'] ?? ''); ?>">
        <button type="submit" name="simpan">Simpan</button>
        <?php if ($edit): ?><a href="kelas.php">Batal</a><?php endif; ?>
    </form>
</section>

<section class="table-card">
    <h2>Daftar Kelas</h2>
    <table>
        <tr><th>No</th><th>Nama Kelas</th><th>Aksi</th></tr>
        <?php $no=1; while ($k=mysqli_fetch_assoc($data)): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= htmlspecialchars($k['nama_kelas']); ?></td>
            <td>
                <a href="kelas.php?edit=<?= $k['id_kelas']; ?>">Edit</a>
                <form method="POST" style="display:inline"
                      onsubmit="return confirm('Hapus kelas ini?')">
                    <button name="hapus" value="<?= $k['id_kelas']; ?>">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</section>

<?php admin_footer(); ?>
