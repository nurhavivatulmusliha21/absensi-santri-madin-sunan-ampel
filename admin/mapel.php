
<?php
include "../config/koneksi.php";
include "../includes/admin_layout.php";

if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama_mapel']);
    $id = (int) ($_POST['id_mapel'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare($koneksi, "UPDATE mapel SET nama_mapel=? WHERE id_mapel=?");
        mysqli_stmt_bind_param($stmt, "si", $nama, $id);
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO mapel (nama_mapel) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama);
    }

    if (mysqli_stmt_execute($stmt)) {
        header("Location: mapel.php");
        exit;
    }
}

if (isset($_POST['hapus'])) {
    $id = (int) $_POST['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM mapel WHERE id_mapel=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header("Location: mapel.php");
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM mapel WHERE id_mapel=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$data = mysqli_query($koneksi, "SELECT * FROM mapel ORDER BY nama_mapel");

admin_header("Mata Pelajaran");
?>

<section class="form-card">
    <h2><?= $edit ? "Edit Mata Pelajaran" : "Tambah Mata Pelajaran"; ?></h2>
    <form method="POST">
        <input type="hidden" name="id_mapel" value="<?= $edit['id_mapel'] ?? 0; ?>">
        <label>Nama Mata Pelajaran</label>
        <input type="text" name="nama_mapel" required
               placeholder="Contoh: Fiqih"
               value="<?= htmlspecialchars($edit['nama_mapel'] ?? ''); ?>">
        <button type="submit" name="simpan">Simpan</button>
        <?php if ($edit): ?><a href="mapel.php">Batal</a><?php endif; ?>
    </form>
</section>

<section class="table-card">
    <h2>Daftar Mata Pelajaran</h2>
    <table>
        <tr><th>No</th><th>Nama Mata Pelajaran</th><th>Aksi</th></tr>
        <?php $no=1; while ($m=mysqli_fetch_assoc($data)): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= htmlspecialchars($m['nama_mapel']); ?></td>
            <td>
                <a href="mapel.php?edit=<?= $m['id_mapel']; ?>">Edit</a>
                <form method="POST" style="display:inline"
                      onsubmit="return confirm('Hapus mata pelajaran ini?')">
                    <button name="hapus" value="<?= $m['id_mapel']; ?>">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</section>

<?php admin_footer(); ?>
