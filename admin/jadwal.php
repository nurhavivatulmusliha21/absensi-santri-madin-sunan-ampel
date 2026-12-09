
<?php
include "../config/koneksi.php";

$pesan = "";

// DAFTAR HARI AKTIF MADIN
$hari_list = [
    'Sabtu',
    'Minggu',
    'Selasa',
    'Rabu',
    'Kamis'
];

// FUNGSI PESAN
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'berhasil') {
        $pesan = "Jadwal berhasil disimpan.";
    } elseif ($_GET['status'] == 'terhapus') {
        $pesan = "Jadwal berhasil dihapus.";
    }
}

// TAMBAH DAN EDIT JADWAL
if (isset($_POST['simpan'])) {

    $id = (int) ($_POST['id_jadwal'] ?? 0);
    $id_kelas = (int) $_POST['id_kelas'];
    $id_mapel = (int) $_POST['id_mapel'];
    $id_guru = (int) $_POST['id_guru'];
    $hari = $_POST['hari'];
    $mulai = $_POST['jam_mulai'];
    $selesai = $_POST['jam_selesai'];

    if (!in_array($hari, $hari_list, true)) {
        $pesan = "Hari yang dipilih tidak termasuk hari aktif madin.";

    } elseif ($selesai <= $mulai) {
        $pesan = "Jam selesai harus lebih besar dari jam mulai.";

    } else {

        if ($id > 0) {

            $stmt = mysqli_prepare($koneksi,
                "UPDATE jadwal SET
                id_kelas=?,
                id_mapel=?,
                id_guru=?,
                hari=?,
                jam_mulai=?,
                jam_selesai=?
                WHERE id_jadwal=?");

            mysqli_stmt_bind_param(
                $stmt,
                "iiisssi",
                $id_kelas,
                $id_mapel,
                $id_guru,
                $hari,
                $mulai,
                $selesai,
                $id
            );

        } else {

            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO jadwal
                (id_kelas,id_mapel,id_guru,hari,jam_mulai,jam_selesai)
                VALUES (?,?,?,?,?,?)");

            mysqli_stmt_bind_param(
                $stmt,
                "iiisss",
                $id_kelas,
                $id_mapel,
                $id_guru,
                $hari,
                $mulai,
                $selesai
            );
        }

        if (mysqli_stmt_execute($stmt)) {
            header("Location: jadwal.php?status=berhasil");
            exit;
        } else {
            $pesan = "Gagal menyimpan jadwal. Periksa kembali data.";
        }
    }
}

// HAPUS JADWAL
if (isset($_POST['hapus'])) {

    $id = (int) $_POST['id_jadwal'];

    $stmt = mysqli_prepare($koneksi,
        "DELETE FROM jadwal WHERE id_jadwal=?");

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: jadwal.php?status=terhapus");
        exit;
    } else {
        $pesan = "Jadwal tidak bisa dihapus karena sudah digunakan.";
    }
}

// AMBIL DATA JADWAL UNTUK EDIT
$edit = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM jadwal WHERE id_jadwal=?");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $edit = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );
}

// DATA KELAS
$kelas = mysqli_query($koneksi,
    "SELECT * FROM kelas ORDER BY nama_kelas");

// DATA MATA PELAJARAN
$mapel = mysqli_query($koneksi,
    "SELECT * FROM mapel ORDER BY nama_mapel");

// DATA GURU
$guru = mysqli_query($koneksi,
    "SELECT * FROM users
     WHERE role='guru'
     ORDER BY nama");

// PENCARIAN JADWAL
$cari = trim($_GET['cari'] ?? '');

$sql = "SELECT
            j.*,
            k.nama_kelas,
            m.nama_mapel,
            u.nama AS nama_guru
        FROM jadwal j
        JOIN kelas k ON j.id_kelas=k.id_kelas
        JOIN mapel m ON j.id_mapel=m.id_mapel
        JOIN users u ON j.id_guru=u.id_user";

if ($cari != '') {
    $sql .= " WHERE
        j.hari LIKE ?
        OR k.nama_kelas LIKE ?
        OR m.nama_mapel LIKE ?
        OR u.nama LIKE ?";
}

$sql .= " ORDER BY
    FIELD(j.hari,'Sabtu','Minggu','Selasa','Rabu','Kamis'),
    j.jam_mulai ASC";

if ($cari != '') {

    $stmt = mysqli_prepare($koneksi, $sql);
    $kata = "%" . $cari . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $kata,
        $kata,
        $kata,
        $kata
    );

    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);

} else {
    $data = mysqli_query($koneksi, $sql);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Jadwal Madrasah</title>

<link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

<div class="main-content">

    <!-- HEADER -->
    <div class="topbar">
        <h2>Jadwal Madrasah</h2>
        <a href="dashboard.php">Dashboard</a>
    </div>

    <!-- PESAN -->
    <?php if ($pesan): ?>
        <div class="card">
            <p><?= htmlspecialchars($pesan); ?></p>
        </div>
    <?php endif; ?>

    <!-- INFORMASI HARI AKTIF -->
    <div class="card">
        <h3>Hari Aktif Madrasah Diniyah</h3>
        <p>
            Sabtu, Minggu, Selasa, Rabu, dan Kamis.
        </p>
        <p>
            Senin dan Jumat merupakan hari libur.
        </p>
    </div>

    <!-- FORM JADWAL -->
    <div class="card">

        <h3>
            <?= $edit ? 'Edit Jadwal' : 'Tambah Jadwal Baru'; ?>
        </h3>

        <form method="POST">

            <input type="hidden"
                   name="id_jadwal"
                   value="<?= $edit['id_jadwal'] ?? 0; ?>">

            <label>Kelas</label>
            <select name="id_kelas" required>
                <option value="">Pilih Kelas</option>

                <?php while ($k = mysqli_fetch_assoc($kelas)): ?>

                    <option value="<?= $k['id_kelas']; ?>"
                        <?= (($edit['id_kelas'] ?? '') == $k['id_kelas']) ? 'selected' : ''; ?>>

                        <?= htmlspecialchars($k['nama_kelas']); ?>

                    </option>

                <?php endwhile; ?>
            </select>

            <label>Mata Pelajaran</label>
            <select name="id_mapel" required>
                <option value="">Pilih Mata Pelajaran</option>

                <?php while ($m = mysqli_fetch_assoc($mapel)): ?>

                    <option value="<?= $m['id_mapel']; ?>"
                        <?= (($edit['id_mapel'] ?? '') == $m['id_mapel']) ? 'selected' : ''; ?>>

                        <?= htmlspecialchars($m['nama_mapel']); ?>

                    </option>

                <?php endwhile; ?>
            </select>

            <label>Ustadz/Ustadzah</label>
            <select name="id_guru" required>
                <option value="">Pilih Guru</option>

                <?php while ($g = mysqli_fetch_assoc($guru)): ?>

                    <option value="<?= $g['id_user']; ?>"
                        <?= (($edit['id_guru'] ?? '') == $g['id_user']) ? 'selected' : ''; ?>>

                        <?= htmlspecialchars($g['nama']); ?>

                    </option>

                <?php endwhile; ?>
            </select>

            <label>Hari</label>
            <select name="hari" required>
                <option value="">Pilih Hari</option>

                <?php foreach ($hari_list as $h): ?>

                    <option value="<?= $h; ?>"
                        <?= (($edit['hari'] ?? '') == $h) ? 'selected' : ''; ?>>

                        <?= $h; ?>

                    </option>

                <?php endforeach; ?>
            </select>

            <label>Jam Mulai</label>
            <input
                type="time"
                name="jam_mulai"
                required
                value="<?= htmlspecialchars($edit['jam_mulai'] ?? ''); ?>"
            >

            <label>Jam Selesai</label>
            <input
                type="time"
                name="jam_selesai"
                required
                value="<?= htmlspecialchars($edit['jam_selesai'] ?? ''); ?>"
            >

            <button type="submit" name="simpan">
                <?= $edit ? 'Perbarui Jadwal' : 'Simpan Jadwal'; ?>
            </button>

            <?php if ($edit): ?>
                <a href="jadwal.php">Batal Edit</a>
            <?php endif; ?>

        </form>

    </div>

    <!-- DAFTAR JADWAL -->
    <div class="card">

        <h3>Daftar Jadwal Madrasah</h3>

        <form method="GET">

            <input
                type="text"
                name="cari"
                placeholder="Cari hari, kelas, pelajaran, atau guru..."
                value="<?= htmlspecialchars($cari); ?>"
            >

            <button type="submit">Cari Jadwal</button>

            <a href="jadwal.php">Reset</a>

        </form>

        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>Hari</th>
                    <th>Jam</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($data && mysqli_num_rows($data) > 0): ?>

                <?php $no = 1; ?>

                <?php while ($j = mysqli_fetch_assoc($data)): ?>

                    <tr>

                        <td><?= $no++; ?></td>

                        <td><?= htmlspecialchars($j['hari']); ?></td>

                        <td>
                            <?= htmlspecialchars(substr($j['jam_mulai'], 0, 5)); ?>
                            -
                            <?= htmlspecialchars(substr($j['jam_selesai'], 0, 5)); ?>
                        </td>

                        <td><?= htmlspecialchars($j['nama_kelas']); ?></td>

                        <td><?= htmlspecialchars($j['nama_mapel']); ?></td>

                        <td><?= htmlspecialchars($j['nama_guru']); ?></td>

                        <td>

                            <a href="jadwal.php?edit=<?= $j['id_jadwal']; ?>">
                                Edit
                            </a>

                            <form
                                method="POST"
                                style="display:inline"
                                onsubmit="return confirm('Yakin ingin menghapus jadwal ini?')"
                            >

                                <input
                                    type="hidden"
                                    name="id_jadwal"
                                    value="<?= $j['id_jadwal']; ?>"
                                >

                                <button type="submit" name="hapus">
                                    Hapus
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7">
                        Belum ada jadwal yang tersedia.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
