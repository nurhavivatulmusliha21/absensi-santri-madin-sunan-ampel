
<?php
include "../config/koneksi.php";
include "../includes/admin_layout.php";

$pesan = "";

// Simpan data
if (isset($_POST['simpan'])) {
    $id = $_POST['id_santri'];
    $nis = trim($_POST['nis']);
    $nama = trim($_POST['nama']);
    $jk = $_POST['jenis_kelamin'];
    $kamar = trim($_POST['kamar']);
    $kelas = $_POST['id_kelas'];

    if ($id == "") {
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO santri (nis,nama,jenis_kelamin,kamar,id_kelas)
             VALUES (?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, "ssssi", $nis, $nama, $jk, $kamar, $kelas);
    } else {
        $stmt = mysqli_prepare($koneksi,
            "UPDATE santri SET nis=?, nama=?, jenis_kelamin=?, kamar=?, id_kelas=?
             WHERE id_santri=?");
        mysqli_stmt_bind_param($stmt, "ssssii", $nis, $nama, $jk, $kamar, $kelas, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        header("Location: santri.php");
        exit;
    } else {
        $pesan = "Gagal menyimpan data. Pastikan NIS belum digunakan.";
    }
}

// Hapus data
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM santri WHERE id_santri=?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: santri.php");
        exit;
    } else {
        $pesan = "Data tidak bisa dihapus karena sudah digunakan pada data absensi.";
    }
}

// Ambil data untuk diedit
$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM santri WHERE id_santri=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$daftar_kelas = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");
$data_santri = mysqli_query($koneksi,
    "SELECT santri.*, kelas.nama_kelas
     FROM santri
     LEFT JOIN kelas ON santri.id_kelas=kelas.id_kelas
     ORDER BY santri.id_santri DESC");

admin_header("Kelola Data Santri");
?>

<?php if ($pesan != ""): ?>
    <p><?= htmlspecialchars($pesan); ?></p>
<?php endif; ?>

<section class="form-card">
    <h2><?= $edit ? "Edit Data Santri" : "Tambah Santri"; ?></h2>

    <form method="POST">
        <input type="hidden" name="id_santri"
               value="<?= $edit['id_santri'] ?? ''; ?>">

        <label>NIS</label>
        <input type="text" name="nis" required
               value="<?= htmlspecialchars($edit['nis'] ?? ''); ?>">

        <label>Nama Santri</label>
        <input type="text" name="nama" required
               value="<?= htmlspecialchars($edit['nama'] ?? ''); ?>">

        <label>Jenis Kelamin</label>
        <select name="jenis_kelamin" required>
            <option value="">Pilih</option>
            <option value="L" <?= (($edit['jenis_kelamin'] ?? '') == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
            <option value="P" <?= (($edit['jenis_kelamin'] ?? '') == 'P') ? 'selected' : ''; ?>>Perempuan</option>
        </select>

        <label>Kamar</label>
        <textarea name="kamar"><?= htmlspecialchars($edit['kamar'] ?? ''); ?></textarea>

        <label>Kelas</label>
        <select name="id_kelas" required>
            <option value="">Pilih Kelas</option>
            <?php while ($k = mysqli_fetch_assoc($daftar_kelas)): ?>
                <option value="<?= $k['id_kelas']; ?>"
                    <?= (($edit['id_kelas'] ?? '') == $k['id_kelas']) ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($k['nama_kelas']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit" name="simpan">Simpan Data</button>
        <?php if ($edit): ?>
            <a href="santri.php">Batal Edit</a>
        <?php endif; ?>
    </form>
</section>

<section class="table-card">
    <h2>Daftar Santri</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIS</th>
                <th>Nama</th>
                <th>Jenis Kelamin</th>
                <th>Kelas</th>
                <th>Kamar</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php $no=1; while ($s = mysqli_fetch_assoc($data_santri)): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($s['nis']); ?></td>
                <td><?= htmlspecialchars($s['nama']); ?></td>
                <td><?= $s['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                <td><?= htmlspecialchars($s['nama_kelas'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($s['kamar'] ?? '-'); ?></td>
                <td>
                    <a href="santri.php?edit=<?= $s['id_santri']; ?>">Edit</a>
                    <form method="POST" style="display:inline"
                          onsubmit="return confirm('Yakin ingin menghapus santri ini?')">
                        <button type="submit" name="hapus"
                                value="<?= $s['id_santri']; ?>">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</section>

<?php admin_footer(); ?>
