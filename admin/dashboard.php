
<?php
include "../config/koneksi.php";

// Menghitung jumlah data
function hitung($koneksi, $sql) {
    $hasil = mysqli_query($koneksi, $sql);
    if (!$hasil) return 0;

    $data = mysqli_fetch_assoc($hasil);
    return (int) array_values($data)[0];
}

$total_santri = hitung($koneksi,
    "SELECT COUNT(*) FROM santri");

$total_guru = hitung($koneksi,
    "SELECT COUNT(*) FROM users WHERE role='guru'");

$total_kelas = hitung($koneksi,
    "SELECT COUNT(*) FROM kelas");

$hadir_hari_ini = hitung($koneksi,
    "SELECT COUNT(*) FROM absensi_santri
     WHERE tanggal=CURDATE() AND status='Hadir'");

$izin_hari_ini = hitung($koneksi,
    "SELECT COUNT(*) FROM absensi_santri
     WHERE tanggal=CURDATE() AND status='Izin'");

$sakit_hari_ini = hitung($koneksi,
    "SELECT COUNT(*) FROM absensi_santri
     WHERE tanggal=CURDATE() AND status='Sakit'");

$alpa_hari_ini = hitung($koneksi,
    "SELECT COUNT(*) FROM absensi_santri
     WHERE tanggal=CURDATE() AND status='Alpa'");

$guru_hadir = hitung($koneksi,
    "SELECT COUNT(*) FROM absensi_guru
     WHERE tanggal=CURDATE() AND status='Hadir'");

// Grafik 5 hari aktif Madin
$hari_aktif = [2, 3, 4, 6, 7]; 
// 2=Selasa, 3=Rabu, 4=Kamis, 6=Sabtu, 7=Minggu

$tanggal_grafik = [];
$grafik = [];

$mundur = 0;

while (count($tanggal_grafik) < 5) {
    $tanggal = date('Y-m-d', strtotime("-$mundur days"));
    $nomor_hari = (int) date('N', strtotime($tanggal));

    if (in_array($nomor_hari, $hari_aktif)) {
        $tanggal_grafik[] = $tanggal;
        $grafik[$tanggal] = 0;
    }

    $mundur++;
}

$tanggal_grafik = array_reverse($tanggal_grafik);

foreach ($tanggal_grafik as $tanggal) {
    $hasil = mysqli_query($koneksi, "
        SELECT COUNT(*) AS jumlah
        FROM absensi_santri
        WHERE tanggal = '$tanggal'
        AND status = 'Hadir'
    ");

    if ($hasil) {
        $data = mysqli_fetch_assoc($hasil);
        $grafik[$tanggal] = (int) $data['jumlah'];
    }
}

$nilai_maksimal = max(1, max($grafik));

$nilai_maksimal = max(1, max($grafik));

// Tanggal Indonesia
$nama_hari = [
    'Sunday'=>'Minggu', 'Monday'=>'Senin',
    'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu',
    'Thursday'=>'Kamis', 'Friday'=>'Jumat',
    'Saturday'=>'Sabtu'
];

$nama_bulan = [
    'January'=>'Januari', 'February'=>'Februari',
    'March'=>'Maret', 'April'=>'April',
    'May'=>'Mei', 'June'=>'Juni',
    'July'=>'Juli', 'August'=>'Agustus',
    'September'=>'September', 'October'=>'Oktober',
    'November'=>'November', 'December'=>'Desember'
];

$hari_ini = $nama_hari[date('l')];
$tanggal_ini = date('d') . ' ' .
    $nama_bulan[date('F')] . ' ' . date('Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Madin Absensi</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-header">
            <div class="logo-icon">🕌</div>
            <h2>MADIN ABSENSI</h2>
            <p>Sistem Informasi Madrasah Diniyah Sunan Ampel</p>
        </div>

        <nav class="sidebar-menu">

            <p class="menu-title">MENU UTAMA</p>
            <a href="dashboard.php" class="active">
                <span></span> Dashboard
            </a>

            <p class="menu-title">KELOLA DATA</p>
            <a href="santri.php"><span></span> Data Santri</a>
            <a href="guru.php"><span></span> Data Guru</a>
            <a href="kelas.php"><span></span> Data Kelas</a>
            <a href="mapel.php"><span></span> Mata Pelajaran</a>
            <a href="jadwal.php"><span></span> Jadwal Madrasah</a>
<a href="jadwal_madin.php">
    <span></span> Jadwal KBM dan Piket
</a>
            <p class="menu-title">KEGIATAN MADRASAH</p>
            <a href="absensi.php"><span></span> Absensi Santri</a>
            <a href="jurnal.php"><span></span> Jurnal Pembelajaran</a>
            <a href="absensi_guru.php"><span></span> Absensi Guru</a>
            <a href="pengganti.php"><span></span> Guru Pengganti</a>

            <p class="menu-title">LAPORAN</p>
            <a href="laporan.php"><span></span> Rekap Absensi</a>

            <p class="menu-title">LAINNYA</p>
            <a href="../index.php"><span></span> Lihat Website</a>
            <a href="../auth/logout.php" class="logout-link">
                <span></span> Logout
            </a>

        </nav>
    </aside>

    <!-- KONTEN UTAMA -->
    <main class="dashboard-content">

        <header class="dashboard-header">
            <div>
                <h1>Dashboard Admin</h1>
                <p>Selamat datang di Sistem Informasi Madrasah Diniyah Sunan Ampel</p>
            </div>

            <div class="date-info">
                <strong><?= $hari_ini ?></strong>
                <span><?= $tanggal_ini ?></span>
            </div>
        </header>

        <!-- SAMBUTAN -->
        <section class="welcome-card">
            <div>
                <h2>Assalamu'alaikum Warahmatullahi Wabarakatuh</h2>
                <p>
                    Selamat datang di halaman administrasi Madrasah Diniyah.
                    Kelola data santri, guru, pembelajaran, dan absensi
                    dengan lebih mudah melalui sistem ini.
                </p>
            </div>
            <div class="welcome-icon">🕌</div>
        </section>

        <!-- STATISTIK UTAMA -->
        <section class="stat-grid">

            <div class="stat-card">
                <div class="stat-icon green">👨‍🎓</div>
                <div>
                    <p>Total Santri</p>
                    <h2><?= $total_santri ?></h2>
                    <span>Santri terdaftar</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue">👩‍🏫</div>
                <div>
                    <p>Total Guru</p>
                    <h2><?= $total_guru ?></h2>
                    <span>Ustadz dan ustadzah</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon gold">🏫</div>
                <div>
                    <p>Total Kelas</p>
                    <h2><?= $total_kelas ?></h2>
                    <span>Kelas aktif terdaftar</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">✅</div>
                <div>
                    <p>Santri Hadir</p>
                    <h2><?= $hadir_hari_ini ?></h2>
                    <span>Kehadiran hari ini</span>
                </div>
            </div>

        </section>

        <!-- GRAFIK -->
        <section class="dashboard-grid">

            <div class="content-card chart-card">
                <div class="section-heading">
                    <div>
                        <h3>Grafik Kehadiran Santri</h3>
                        <p>Jumlah santri hadir selama 5 hari belajar terakhir</p>
                    </div>
                    <span class="chart-label">Mingguan</span>
                </div>

                <div class="chart-area">
                    <?php foreach ($grafik as $tanggal => $jumlah): ?>
                        <?php
                        $tinggi = $jumlah > 0
                            ? max(5, ($jumlah / $nilai_maksimal) * 100)
                            : 3;
                        ?>
                        <div class="chart-column">
                            <strong><?= $jumlah ?></strong>
                            <div class="chart-bar"
                                 style="height: <?= $tinggi ?>%">
                            </div>
                            <span><?= date('d/m', strtotime($tanggal)) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- RINGKASAN ABSENSI -->
            <div class="content-card">
                <div class="section-heading">
                    <div>
                        <h3>Absensi Hari Ini</h3>
                        <p>Ringkasan kehadiran santri</p>
                    </div>
                </div>

                <div class="attendance-list">
                    <div>
                        <span class="status-dot hadir"></span>
                        <span>Hadir</span>
                        <strong><?= $hadir_hari_ini ?></strong>
                    </div>

                    <div>
                        <span class="status-dot izin"></span>
                        <span>Izin</span>
                        <strong><?= $izin_hari_ini ?></strong>
                    </div>

                    <div>
                        <span class="status-dot sakit"></span>
                        <span>Sakit</span>
                        <strong><?= $sakit_hari_ini ?></strong>
                    </div>

                    <div>
                        <span class="status-dot alpa"></span>
                        <span>Alpa</span>
                        <strong><?= $alpa_hari_ini ?></strong>
                    </div>
                </div>

                <div class="teacher-summary">
                    <span>Guru hadir hari ini</span>
                    <strong><?= $guru_hadir ?> orang</strong>
                </div>
            </div>

        </section>

        <!-- AKSES CEPAT -->
        <section class="content-card">
            <div class="section-heading">
                <div>
                    <h3>Akses Cepat</h3>
                    <p>Pilih menu untuk mengelola kegiatan madrasah</p>
                </div>
            </div>

            <div class="quick-grid">
                <a href="santri.php">👨‍🎓<span>Tambah Santri</span></a>
                <a href="guru.php">👩‍🏫<span>Tambah Guru</span></a>
                <a href="absensi.php">📋<span>Isi Absensi</span></a>
                <a href="jurnal.php">📝<span>Isi Jurnal</span></a>
                <a href="jadwal.php">📅<span>Atur Jadwal</span></a>
                <a href="laporan.php">📊<span>Lihat Laporan</span></a>
            </div>
        </section>

        <footer class="dashboard-footer">
            <p>© <?= date('Y') ?> Madin Absensi | Sistem Informasi Madrasah Diniyah</p>
        </footer>

    </main>
</div>

</body>
</html>
