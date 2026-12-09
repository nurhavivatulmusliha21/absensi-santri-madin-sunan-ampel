
<?php
include "../config/koneksi.php";

$daftar_hari = ['Sabtu', 'Minggu', 'Selasa', 'Rabu', 'Kamis'];

$hari = $_GET['hari'] ?? 'Sabtu';

if (!in_array($hari, $daftar_hari, true)) {
    $hari = 'Sabtu';
}

// Mengambil jadwal piket
$stmt_piket = mysqli_prepare(
    $koneksi,
    "SELECT kategori, petugas
     FROM jadwal_piket
     WHERE hari = ?
     ORDER BY kategori"
);
mysqli_stmt_bind_param($stmt_piket, "s", $hari);
mysqli_stmt_execute($stmt_piket);
$result_piket = mysqli_stmt_get_result($stmt_piket);

$piket = [
    'Putra' => '-',
    'Putri' => '-'
];

while ($row = mysqli_fetch_assoc($result_piket)) {
    $piket[$row['kategori']] = $row['petugas'];
}

// Mengambil jadwal KBM
$stmt_kbm = mysqli_prepare(
    $koneksi,
    "SELECT kelas, kategori, nama_guru, mata_pelajaran
     FROM jadwal_kbm
     WHERE hari = ?
     ORDER BY kelas ASC, kategori ASC"
);
mysqli_stmt_bind_param($stmt_kbm, "s", $hari);
mysqli_stmt_execute($stmt_kbm);
$result_kbm = mysqli_stmt_get_result($stmt_kbm);

$kbm = [];

while ($row = mysqli_fetch_assoc($result_kbm)) {
    $kbm[$row['kelas']][$row['kategori']] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Madin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .schedule-page {
            padding: 28px;
        }

        .schedule-title {
            color: #174d39;
            margin-bottom: 7px;
            font-size: 26px;
        }

        .schedule-description {
            color: #849087;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .day-navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }

        .day-navigation a {
            padding: 10px 19px;
            background: white;
            color: #176044;
            border: 1px solid #dce8dc;
            border-radius: 9px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .day-navigation a.active,
        .day-navigation a:hover {
            background: #176044;
            color: white;
        }

        .schedule-section {
            background: white;
            border-radius: 15px;
            padding: 22px;
            margin-bottom: 24px;
            border: 1px solid #e7eee5;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .schedule-section h2 {
            color: #174d39;
            font-size: 19px;
            margin-bottom: 18px;
        }

        .schedule-section h3 {
            font-size: 15px;
            margin: 18px 0 12px;
            color: #246449;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 520px;
        }

        .schedule-table th {
            background: #176044;
            color: white;
            padding: 13px;
            text-align: left;
            font-size: 12px;
        }

        .schedule-table td {
            padding: 13px;
            border-bottom: 1px solid #edf0eb;
            color: #526257;
            font-size: 13px;
        }

        .schedule-table tr:hover td {
            background: #f6faf5;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .piket-card {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .piket-item {
            background: #f3f8f2;
            border: 1px solid #e2ecdf;
            border-radius: 12px;
            padding: 20px;
        }

        .piket-item.putri {
            background: #fff8ed;
            border-color: #f0e5ce;
        }

        .piket-item span {
            display: block;
            font-size: 12px;
            color: #829087;
            margin-bottom: 9px;
        }

        .piket-item strong {
            color: #17583e;
            font-size: 17px;
        }

        .empty-schedule {
            padding: 25px;
            background: #f7f8f4;
            text-align: center;
            border-radius: 10px;
            color: #849087;
            font-size: 13px;
        }

        .class-number {
            font-weight: bold;
            color: #176044;
        }

        @media(max-width: 600px) {
            .schedule-page {
                padding: 15px;
            }

            .piket-card {
                grid-template-columns: 1fr;
            }

            .schedule-section {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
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
            <a href="jadwal_madin.php" class="active">📖 Jadwal KBM dan Piket</a>

            <p class="menu-title">KEGIATAN MADRASAH</p>
            <a href="absensi.php">📋 Absensi Santri</a>
            <a href="jurnal.php">📝 Jurnal Pembelajaran</a>
            <a href="absensi_guru.php">👨‍🏫 Absensi Guru</a>
            <a href="pengganti.php">🔄 Guru Pengganti</a>

            <p class="menu-title">LAPORAN</p>
            <a href="laporan.php">📊 Rekap Absensi</a>

            <p class="menu-title">LAINNYA</p>
            <a href="../index.php">🌐 Lihat Website</a>
            <a href="../auth/logout.php" class="logout-link">🚪 Logout</a>

        </nav>
    </aside>

    <!-- KONTEN -->
    <main class="dashboard-content schedule-page">

        <h1 class="schedule-title">Jadwal Kegiatan Madin</h1>

        <p class="schedule-description">
            Jadwal kegiatan belajar mengajar dan piket pengganti Madrasah Diniyah.
        </p>

        <!-- PILIH HARI -->
        <div class="day-navigation">
            <?php foreach ($daftar_hari as $nama_hari): ?>
                <a
                    href="?hari=<?= urlencode($nama_hari) ?>"
                    class="<?= $hari === $nama_hari ? 'active' : '' ?>"
                >
                    <?= htmlspecialchars($nama_hari) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- JADWAL PIKET -->
        <section class="schedule-section">

            <h2>🔄 Jadwal Piket Pengganti</h2>

            <div class="piket-card">

                <div class="piket-item">
                    <span>Petugas Piket Madin Putra</span>
                    <strong>
                        <?= htmlspecialchars($piket['Putra']) ?>
                    </strong>
                </div>

                <div class="piket-item putri">
                    <span>Petugas Piket Madin Putri</span>
                    <strong>
                        <?= htmlspecialchars($piket['Putri']) ?>
                    </strong>
                </div>

            </div>
        </section>

        <!-- JADWAL KBM -->
        <section class="schedule-section">

            <h2>📚 Jadwal Kegiatan Belajar Mengajar</h2>

            <h3>👳 Madin Putra</h3>

            <div class="table-responsive">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Ustadz / Pengajar</th>
                            <th>Mata Pelajaran</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $ada_putra = false;
                    for ($kelas = 1; $kelas <= 6; $kelas++):
                        if (isset($kbm[$kelas]['Putra'])):
                            $ada_putra = true;
                            $data = $kbm[$kelas]['Putra'];
                    ?>
                        <tr>
                            <td class="class-number">
                                Kelas <?= $kelas ?>
                            </td>
                            <td><?= htmlspecialchars($data['nama_guru']) ?></td>
                            <td><?= htmlspecialchars($data['mata_pelajaran']) ?></td>
                        </tr>
                    <?php
                        endif;
                    endfor;

                    if (!$ada_putra):
                    ?>
                        <tr>
                            <td colspan="3">Belum ada jadwal putra.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <h3>🧕 Madin Putri</h3>

            <div class="table-responsive">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Ustadzah / Pengajar</th>
                            <th>Mata Pelajaran</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $ada_putri = false;
                    for ($kelas = 1; $kelas <= 6; $kelas++):
                        if (isset($kbm[$kelas]['Putri'])):
                            $ada_putri = true;
                            $data = $kbm[$kelas]['Putri'];
                    ?>
                        <tr>
                            <td class="class-number">
                                Kelas <?= $kelas ?>
                            </td>
                            <td><?= htmlspecialchars($data['nama_guru']) ?></td>
                            <td><?= htmlspecialchars($data['mata_pelajaran']) ?></td>
                        </tr>
                    <?php
                        endif;
                    endfor;

                    if (!$ada_putri):
                    ?>
                        <tr>
                            <td colspan="3">Belum ada jadwal putri.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </section>

        <footer class="dashboard-footer">
            © <?= date('Y') ?> Madin Absensi | Sistem Informasi Madrasah Diniyah
        </footer>

    </main>
</div>

</body>
</html>
