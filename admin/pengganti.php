
<?php
include "../config/koneksi.php";

$pesan = "";
$jenis_pesan = "";

// Menyimpan guru pengganti
if (isset($_POST['simpan'])) {
    $id_jadwal = (int) $_POST['id_jadwal'];
    $id_guru_pengganti = (int) $_POST['id_guru_pengganti'];
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $keterangan = mysqli_real_escape_string($koneksi, trim($_POST['keterangan']));

    $cek = mysqli_query($koneksi, "
        SELECT id_guru FROM jadwal
        WHERE id_jadwal = $id_jadwal
    ");

    if (!$cek || mysqli_num_rows($cek) == 0) {
        $pesan = "Jadwal tidak ditemukan.";
        $jenis_pesan = "danger";
    } else {
        $jadwal = mysqli_fetch_assoc($cek);
        $id_guru_lama = (int) $jadwal['id_guru'];

        if ($id_guru_lama == $id_guru_pengganti) {
            $pesan = "Guru pengganti harus berbeda dari guru yang digantikan.";
            $jenis_pesan = "danger";
        } else {
            $simpan = mysqli_query($koneksi, "
                INSERT INTO jadwal_pengganti
                (id_jadwal, id_guru_lama, id_guru_pengganti, tanggal, keterangan)
                VALUES
                ($id_jadwal, $id_guru_lama, $id_guru_pengganti, '$tanggal', '$keterangan')
            ");

            if ($simpan) {
                $pesan = "Jadwal guru pengganti berhasil disimpan.";
                $jenis_pesan = "success";
            } else {
                $pesan = "Gagal menyimpan: " . mysqli_error($koneksi);
                $jenis_pesan = "danger";
            }
        }
    }
}

// Menghapus data guru pengganti
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    mysqli_query($koneksi, "
        DELETE FROM jadwal_pengganti
        WHERE id_pengganti = $id
    ");

    header("Location: pengganti.php");
    exit;
}

// Mengambil jadwal
$data_jadwal = mysqli_query($koneksi, "
    SELECT j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai,
           k.nama_kelas, m.nama_mapel, u.nama AS nama_guru
    FROM jadwal j
    JOIN kelas k ON j.id_kelas = k.id_kelas
    JOIN mapel m ON j.id_mapel = m.id_mapel
    JOIN users u ON j.id_guru = u.id_user
    ORDER BY FIELD(j.hari,'Sabtu','Minggu','Selasa','Rabu','Kamis'),
             j.jam_mulai
");

// Mengambil daftar guru
$data_guru = mysqli_query($koneksi, "
    SELECT id_user, nama
    FROM users
    WHERE role = 'guru'
    ORDER BY nama ASC
");

// Mengambil riwayat penggantian
$riwayat = mysqli_query($koneksi, "
    SELECT pg.*, j.hari, k.nama_kelas, m.nama_mapel,
           gl.nama AS guru_lama,
           gp.nama AS guru_pengganti
    FROM jadwal_pengganti pg
    JOIN jadwal j ON pg.id_jadwal = j.id_jadwal
    JOIN kelas k ON j.id_kelas = k.id_kelas
    JOIN mapel m ON j.id_mapel = m.id_mapel
    JOIN users gl ON pg.id_guru_lama = gl.id_user
    JOIN users gp ON pg.id_guru_pengganti = gp.id_user
    ORDER BY pg.tanggal DESC, pg.id_pengganti DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guru Pengganti - Madin Absensi</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .page-content { width:100%; }
        .form-grid {
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:15px;
        }
        .form-grid .full { grid-column:1/-1; }
        .table-wrap { width:100%; overflow-x:auto; }
        .page-title { color:#174d39; margin-bottom:6px; }
        .page-subtitle { color:#7b887f; margin-bottom:22px; }
        .alert { padding:13px 16px; border-radius:9px; margin-bottom:18px; }
        .alert.success { background:#e5f5e9; color:#24633a; }
        .alert.danger { background:#fce8e7; color:#a52c2c; }
        .btn-delete {
            display:inline-block; padding:7px 11px;
            background:#d9534f; color:white; border-radius:7px;
        }
        @media(max-width:750px) {
            .form-grid { grid-template-columns:1fr; }
            .form-grid .full { grid-column:auto; }
        }
    </style>
</head>
<body>

<div class="admin-wrapper">

    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo-icon">🕌</div>
            <h2>MADIN ABSENSI</h2>
            <p>Sistem Informasi Madrasah Diniyah</p>
        </div>

        <nav class="sidebar-menu">
            <p class="menu-title">MENU UTAMA</p>
            <a href="dashboard.php">🏠 Dashboard</a>

            <p class="menu-title">MASTER DATA</p>
            <a href="santri.php">👨‍🎓 Data Santri</a>
            <a href="guru.php">👩‍🏫 Data Guru</a>
            <a href="kelas.php">🏫 Data Kelas</a>
            <a href="mapel.php">📚 Mata Pelajaran</a>
            <a href="jadwal.php">📅 Jadwal Madrasah</a>
            <a href="jadwal_madin.php">📖 Jadwal KBM dan Piket</a>

            <p class="menu-title">KEGIATAN MADRASAH</p>
            <a href="absensi.php">📋 Absensi Santri</a>
            <a href="jurnal.php">📝 Jurnal Pembelajaran</a>
            <a href="absensi_guru.php">👨‍🏫 Absensi Guru</a>
            <a href="pengganti.php" class="active">🔄 Guru Pengganti</a>

            <p class="menu-title">LAPORAN</p>
            <a href="laporan.php">📊 Rekap Absensi</a>

            <p class="menu-title">LAINNYA</p>
            <a href="../index.php">🌐 Lihat Website</a>
            <a href="../auth/logout.php" class="logout-link">🚪 Logout</a>
        </nav>
    </aside>

    <main class="dashboard-content page-content">

        <h1 class="page-title">Jadwal Guru Pengganti</h1>
        <p class="page-subtitle">Kelola penggantian guru pada kegiatan pembelajaran Madin.</p>

        <?php if ($pesan != ""): ?>
            <div class="alert <?= $jenis_pesan ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <section class="content-card">
            <div class="section-heading">
                <div>
                    <h3>Tambah Guru Pengganti</h3>
                    <p>Isi informasi jadwal dan guru yang menggantikan.</p>
                </div>
            </div>

            <form method="POST">
                <div class="form-grid">

                    <div class="full">
                        <label>Jadwal Pembelajaran</label>
                        <select name="id_jadwal" required>
                            <option value="">-- Pilih jadwal --</option>
                            <?php if ($data_jadwal): ?>
                                <?php while ($j = mysqli_fetch_assoc($data_jadwal)): ?>
                                    <option value="<?= $j['id_jadwal'] ?>">
                                        <?= htmlspecialchars(
                                            $j['hari'] . " - " .
                                            $j['nama_kelas'] . " - " .
                                            $j['nama_mapel'] . " - " .
                                            $j['nama_guru'] . " (" .
                                            $j['jam_mulai'] . "-" .
                                            $j['jam_selesai'] . ")"
                                        ) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div>
                        <label>Guru Pengganti</label>
                        <select name="id_guru_pengganti" required>
                            <option value="">-- Pilih guru pengganti --</option>
                            <?php if ($data_guru): ?>
                                <?php while ($g = mysqli_fetch_assoc($data_guru)): ?>
                                    <option value="<?= $g['id_user'] ?>">
                                        <?= htmlspecialchars($g['nama']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div>
                        <label>Tanggal Penggantian</label>
                        <input type="date" name="tanggal" required>
                    </div>

                    <div class="full">
                        <label>Keterangan</label>
                        <textarea name="keterangan" placeholder="Contoh: Guru berhalangan hadir." rows="3"></textarea>
                    </div>

                </div>

                <button type="submit" name="simpan">Simpan Jadwal Pengganti</button>
            </form>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <div>
                    <h3>Riwayat Guru Pengganti</h3>
                    <p>Daftar guru yang pernah menggantikan jadwal pembelajaran.</p>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Hari</th>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th>Guru Lama</th>
                            <th>Guru Pengganti</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($riwayat && mysqli_num_rows($riwayat) > 0): ?>
                        <?php $no = 1; while ($r = mysqli_fetch_assoc($riwayat)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= date('d-m-Y', strtotime($r['tanggal'])) ?></td>
                                <td><?= htmlspecialchars($r['hari']) ?></td>
                                <td><?= htmlspecialchars($r['nama_kelas']) ?></td>
                                <td><?= htmlspecialchars($r['nama_mapel']) ?></td>
                                <td><?= htmlspecialchars($r['guru_lama']) ?></td>
                                <td><?= htmlspecialchars($r['guru_pengganti']) ?></td>
                                <td><?= htmlspecialchars($r['keterangan']) ?></td>
                                <td>
                                    <a class="btn-delete"
                                       href="pengganti.php?hapus=<?= $r['id_pengganti'] ?>"
                                       onclick="return confirm('Hapus data penggantian ini?')">
                                       Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align:center;">
                                Belum ada data guru pengganti.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="dashboard-footer">
            © <?= date('Y') ?> Madin Absensi
        </footer>

    </main>
</div>
</body>
</html>
