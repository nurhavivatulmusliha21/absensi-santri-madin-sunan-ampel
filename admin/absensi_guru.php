
<?php
include "../config/koneksi.php";
$pesan = "";

if (isset($_POST['simpan'])) {
    $id_guru = (int) $_POST['id_guru'];
    $tanggal = $_POST['tanggal'];
    $status = $_POST['status'];
    $keterangan = trim($_POST['keterangan']);

    if (!in_array($status, ['Hadir','Izin','Sakit','Alpa'])) {
        $pesan = "Status tidak valid.";
    } else {
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO absensi_guru
            (id_guru, tanggal, status, keterangan)
            VALUES (?, ?, ?, ?)");

        mysqli_stmt_bind_param(
            $stmt, "isss",
            $id_guru, $tanggal, $status, $keterangan
        );

        $pesan = mysqli_stmt_execute($stmt)
            ? "Absensi guru berhasil disimpan."
            : "Gagal menyimpan absensi guru.";
    }
}

if (isset($_POST['hapus'])) {
    $id = (int) $_POST['id_absensi_guru'];

    $stmt = mysqli_prepare($koneksi,
        "DELETE FROM absensi_guru WHERE id_absensi_guru=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $pesan = "Data absensi berhasil dihapus.";
}

$guru = mysqli_query($koneksi,
    "SELECT id_user, nama FROM users
     WHERE role='guru' ORDER BY nama");

$data = mysqli_query($koneksi,
    "SELECT a.*, u.nama
     FROM absensi_guru a
     JOIN users u ON a.id_guru=u.id_user
     ORDER BY a.tanggal DESC, u.nama");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Absensi Guru</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="main-content">
    <div class="topbar">
        <h2>Absensi Guru</h2>
        <a href="dashboard.php">Dashboard</a>
    </div>

    <?php if ($pesan): ?><p><?= htmlspecialchars($pesan) ?></p><?php endif; ?>

    <div class="card">
        <h3>Catat Kehadiran Guru</h3>
        <form method="POST">
            <label>Nama Guru</label>
            <select name="id_guru" required>
                <option value="">Pilih guru</option>
                <?php while($g=mysqli_fetch_assoc($guru)): ?>
                    <option value="<?= $g['id_user'] ?>">
                        <?= htmlspecialchars($g['nama']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required>

            <label>Status Kehadiran</label>
            <select name="status" required>
                <option value="Hadir">Hadir</option>
                <option value="Izin">Izin</option>
                <option value="Sakit">Sakit</option>
                <option value="Alpa">Alpa</option>
            </select>

            <label>Keterangan</label>
            <textarea name="keterangan"></textarea>

            <button name="simpan">Simpan Absensi</button>
        </form>
    </div>

    <div class="card">
        <h3>Riwayat Absensi Guru</h3>
        <table>
            <tr>
                <th>No</th><th>Tanggal</th><th>Nama Guru</th>
                <th>Status</th><th>Keterangan</th><th>Aksi</th>
            </tr>
            <?php $no=1; while($a=mysqli_fetch_assoc($data)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($a['tanggal']) ?></td>
                <td><?= htmlspecialchars($a['nama']) ?></td>
                <td><?= htmlspecialchars($a['status']) ?></td>
                <td><?= htmlspecialchars($a['keterangan'] ?? '') ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Hapus absensi ini?')">
                        <input type="hidden" name="id_absensi_guru"
                            value="<?= $a['id_absensi_guru'] ?>">
                        <button name="hapus">Hapus</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>
