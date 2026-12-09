
<?php
include "../config/koneksi.php";

$tanggal_awal = $_GET['awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['akhir'] ?? date('Y-m-d');
$id_kelas = isset($_GET['kelas']) ? (int) $_GET['kelas'] : 0;
$status = $_GET['status'] ?? '';

$status_valid = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
if (!in_array($status, $status_valid)) {
    $status = '';
}

$awal_sql = mysqli_real_escape_string($koneksi, $tanggal_awal);
$akhir_sql = mysqli_real_escape_string($koneksi, $tanggal_akhir);

$where = "WHERE a.tanggal BETWEEN '$awal_sql' AND '$akhir_sql'";

if ($id_kelas > 0) {
    $where .= " AND s.id_kelas = $id_kelas";
}

if ($status != '') {
    $status_sql = mysqli_real_escape_string($koneksi, $status);
    $where .= " AND a.status = '$status_sql'";
}

// Rekap status
function totalLaporan($koneksi, $where, $status) {
    $tambahan = $status != '' ? " AND a.status = '$status'" : "";
    $sql = "
        SELECT COUNT(*) AS jumlah
        FROM absensi_santri a
        JOIN santri s ON a.id_santri = s.id_santri
        $where $tambahan
    ";
    $hasil = mysqli_query($koneksi, $sql);
    if (!$hasil) return 0;
    $data = mysqli_fetch_assoc($hasil);
    return (int) $data['jumlah'];
}

$total_hadir = totalLaporan($koneksi, $where, 'Hadir');
$total_izin = totalLaporan($koneksi, $where, 'Izin');
$total_sakit = totalLaporan($koneksi, $where, 'Sakit');
$total_alpa = totalLaporan($koneksi, $where, 'Alpa');

// Data kelas
$kelas = mysqli_query($koneksi, "
    SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas
");

// Detail laporan
$laporan = mysqli_query($koneksi, "
    SELECT a.tanggal, a.status, a.waktu_absen,
           s.nis, s.nama AS nama_santri,
           k.nama_kelas
    FROM absensi_santri a
    JOIN santri s ON a.id_santri = s.id_santri
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
    $where
    ORDER BY a.tanggal DESC, k.nama_kelas, s.nama
");

function tanggalIndonesia($tanggal) {
    return date('d-m-Y', strtotime($tanggal));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi - Madin Absensi</title>
    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .page-title { color:#174d39; margin-bottom:6px; }
        .page-subtitle { color:#7b887f; margin-bottom:22px; }
        .filter-grid {
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:14px;
            align-items:end;
        }
        .filter-grid label {
            display:block;
            font-weight:600;
            margin-bottom:7px;
        }
        .filter-grid input,
        .filter-grid select {
            width:100%;
            padding:11px;
            border:1px solid #e1e9e1;
            border-radius:8px;
        }
        .report-stats {
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:15px;
            margin-bottom:22px;
        }
        .report-box {
            background:#fff;
            padding:20px;
            border-radius:13px;
            border:1px solid #e8eee8;
            box-shadow:0 3px 13px rgba(0,0,0,.035);
        }
        .report-box p { color:#78847b; margin-bottom:8px; }
        .report-box h2 { color:#174d39; font-size:25px; }
        .table-wrap { overflow-x:auto; }
        .action-buttons { display:flex; gap:9px; flex-wrap:wrap; }
        .print-button {
            background:#c5a45d;
            color:white;
            border:0;
            padding:11px 17px;
            border-radius:8px;
            cursor:pointer;
        }
        @media(max-width:900px) {
            .filter-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .report-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
        }
        @media(max-width:500px) {
            .filter-grid,.report-stats { grid-template-columns:1fr; }
        }
        @media print {
            .sidebar, .no-print, .dashboard-header { display:none !important; }
            .dashboard-content {
                width:100% !important;
                margin:0 !important;
                padding:0 !important;
            }
            body { background:white; }
            .content-card,.report-box {
                box-shadow:none;
                border:1px solid #ddd;
            }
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
            <a href="pengganti.php">🔄 Guru Pengganti</a>

            <p class="menu-title">LAPORAN</p>
            <a href="laporan.php" class="active">📊 Rekap Absensi</a>

            <p class="menu-title">LAINNYA</p>
            <a href="../index.php">🌐 Lihat Website</a>
            <a href="../auth/logout.php">🚪 Logout</a>
        </nav>
    </aside>

    <main class="dashboard-content">

        <h1 class="page-title">Laporan Absensi Santri</h1>
        <p class="page-subtitle">
            Rekapitulasi kehadiran santri berdasarkan periode dan kelas.
        </p>

        <section class="content-card no-print">
            <div class="section-heading">
                <div>
                    <h3>Filter Laporan</h3>
                    <p>Tentukan periode, kelas, dan status absensi.</p>
                </div>
            </div>

            <form method="GET">
                <div class="filter-grid">
                    <div>
                        <label>Tanggal Awal</label>
                        <input type="date" name="awal"
                               value="<?= htmlspecialchars($tanggal_awal) ?>" required>
                    </div>

                    <div>
                        <label>Tanggal Akhir</label>
                        <input type="date" name="akhir"
                               value="<?= htmlspecialchars($tanggal_akhir) ?>" required>
                    </div>

                    <div>
                        <label>Kelas</label>
                        <select name="kelas">
                            <option value="0">Semua Kelas</option>
                            <?php if ($kelas): ?>
                                <?php while ($k = mysqli_fetch_assoc($kelas)): ?>
                                    <option value="<?= $k['id_kelas'] ?>"
                                        <?= $id_kelas == $k['id_kelas'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kelas']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div>
                        <label>Status</label>
                        <select name="status">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_valid as $st): ?>
                                <option value="<?= $st ?>"
                                    <?= $status == $st ? 'selected' : '' ?>>
                                    <?= $st ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="action-buttons">
                        <button type="submit">Tampilkan</button>
                        <a href="laporan.php" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </section>

        <div class="report-stats">
            <div class="report-box">
                <p>Hadir</p>
                <h2><?= $total_hadir ?></h2>
            </div>
            <div class="report-box">
                <p>Izin</p>
                <h2><?= $total_izin ?></h2>
            </div>
            <div class="report-box">
                <p>Sakit</p>
                <h2><?= $total_sakit ?></h2>
            </div>
            <div class="report-box">
                <p>Alpa</p>
                <h2><?= $total_alpa ?></h2>
            </div>
        </div>

        <section class="content-card">
            <div class="section-heading">
                <div>
                    <h3>Detail Rekap Absensi</h3>
                    <p>
                        Periode <?= tanggalIndonesia($tanggal_awal) ?>
                        sampai <?= tanggalIndonesia($tanggal_akhir) ?>
                    </p>
                </div>

                <button class="print-button no-print" onclick="window.print()">
                    🖨 Cetak Laporan
                </button>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>NIS</th>
                            <th>Nama Santri</th>
                            <th>Kelas</th>
                            <th>Waktu</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($laporan && mysqli_num_rows($laporan) > 0): ?>
                        <?php $no = 1; while ($r = mysqli_fetch_assoc($laporan)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= tanggalIndonesia($r['tanggal']) ?></td>
                                <td><?= htmlspecialchars($r['nis']) ?></td>
                                <td><?= htmlspecialchars($r['nama_santri']) ?></td>
                                <td><?= htmlspecialchars($r['nama_kelas'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($r['waktu_absen'] ?? '-') ?></td>
                                <td>
                                    <span class="badge-status badge-<?= strtolower($r['status']) ?>">
                                        <?= htmlspecialchars($r['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center;">
                                Belum ada data absensi pada periode ini.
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
