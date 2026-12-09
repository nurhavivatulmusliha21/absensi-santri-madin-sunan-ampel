
<?php
session_start();
include "../config/koneksi.php";

// Pastikan pengguna sudah login sebagai guru
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../auth/login.php");
    exit;
}

$id_guru = (int) $_SESSION['id_user'];
$nama_guru = $_SESSION['nama'] ?? 'Guru';

// Mengubah nama hari ke bahasa Indonesia
$daftar_hari = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu'
];

$hari_ini = $daftar_hari[(int) date('N')];
$tanggal_ini = date('Y-m-d');
$bulan_ini = date('Y-m');

// Mengambil angka dari database
function ambilAngka($koneksi, $sql) {
    $hasil = mysqli_query($koneksi, $sql);

    if (!$hasil) {
        return 0;
    }

    $data = mysqli_fetch_assoc($hasil);
    return (int) ($data['total'] ?? 0);
}

// Statistik dashboard
$total_jadwal = ambilAngka($koneksi, "
    SELECT COUNT(*) AS total
    FROM jadwal
    WHERE id_guru = $id_guru
");

$total_santri = ambilAngka($koneksi, "
    SELECT COUNT(DISTINCT s.id_santri) AS total
    FROM santri s
    INNER JOIN jadwal j ON s.id_kelas = j.id_kelas
    WHERE j.id_guru = $id_guru
");

$total_jurnal = ambilAngka($koneksi, "
    SELECT COUNT(*) AS total
    FROM jurnal
    WHERE id_guru = $id_guru
    AND DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'
");

$total_hadir = ambilAngka($koneksi, "
    SELECT COUNT(*) AS total
    FROM absensi_santri a
    INNER JOIN jadwal j ON a.id_jadwal = j.id_jadwal
    WHERE j.id_guru = $id_guru
    AND a.tanggal = '$tanggal_ini'
    AND a.status = 'Hadir'
");

// Jadwal mengajar hari ini
$query_jadwal = mysqli_query($koneksi, "
    SELECT j.*, k.nama_kelas, m.nama_mapel
    FROM jadwal j
    LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
    LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
    WHERE j.id_guru = $id_guru
    AND j.hari = '$hari_ini'
    ORDER BY j.jam_mulai ASC
");

// Jurnal pembelajaran terbaru
$query_jurnal = mysqli_query($koneksi, "
    SELECT tanggal, materi, keterangan
    FROM jurnal
    WHERE id_guru = $id_guru
    ORDER BY tanggal DESC, id_jurnal DESC
    LIMIT 5
");

function aman($teks) {
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru | Madin Absensi</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f1;
            color: #34483a;
        }

        .sidebar {
            width: 255px;
            height: 100vh;
            background: #214c38;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            padding: 25px 17px;
            overflow-y: auto;
        }

        .logo {
            text-align: center;
            padding: 10px 5px 28px;
            border-bottom: 1px solid rgba(255,255,255,.15);
        }

        .logo .icon {
            font-size: 38px;
            margin-bottom: 8px;
        }

        .logo h2 {
            font-size: 19px;
            letter-spacing: .5px;
        }

        .logo p {
            font-size: 11px;
            color: #d0dfd2;
            margin-top: 6px;
        }

        .menu-title {
            font-size: 10px;
            color: #b9cbbd;
            margin: 27px 10px 12px;
            letter-spacing: 1.5px;
            font-weight: bold;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 14px;
            color: #e9f0e9;
            text-decoration: none;
            border-radius: 9px;
            margin-bottom: 6px;
            font-size: 13px;
            transition: .2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #37684d;
            color: white;
        }

        .menu a span {
            font-size: 17px;
            width: 22px;
            text-align: center;
        }

        .logout {
            margin-top: 35px;
            border-top: 1px solid rgba(255,255,255,.15);
            padding-top: 15px;
        }

        .logout a {
            color: #ffd6c9;
        }

        .main {
            margin-left: 255px;
            padding: 30px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 27px;
        }

        .topbar h1 {
            font-size: 25px;
            color: #244d37;
            margin-bottom: 7px;
        }

        .topbar p {
            color: #89938a;
            font-size: 13px;
        }

        .profile {
            background: white;
            padding: 10px 17px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .profile-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #e5efe5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .profile strong {
            font-size: 13px;
            color: #31543c;
        }

        .profile small {
            display: block;
            color: #929a91;
            margin-top: 4px;
            font-size: 11px;
        }

        .welcome {
            background: linear-gradient(120deg, #28573e, #467653);
            color: white;
            padding: 27px 30px;
            border-radius: 17px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .welcome h2 {
            font-size: 22px;
            margin-bottom: 9px;
        }

        .welcome p {
            font-size: 13px;
            color: #e1eee2;
            line-height: 1.6;
        }

        .welcome-icon {
            font-size: 55px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 21px;
            border-radius: 14px;
            box-shadow: 0 3px 13px rgba(0,0,0,.035);
            border: 1px solid #edf0e9;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #eaf2e9;
            font-size: 21px;
            margin-bottom: 15px;
        }

        .stat-card h3 {
            font-size: 25px;
            color: #28563d;
            margin-bottom: 5px;
        }

        .stat-card p {
            font-size: 12px;
            color: #89938a;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 22px;
            margin-bottom: 20px;
            border: 1px solid #edf0e9;
            box-shadow: 0 3px 13px rgba(0,0,0,.035);
            min-width: 0;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 10px;
        }

        .card-header h3 {
            font-size: 16px;
            color: #31543c;
        }

        .card-header span {
            font-size: 12px;
            color: #929b91;
        }

        .schedule-item {
            padding: 15px;
            border: 1px solid #e9eee7;
            border-radius: 11px;
            margin-bottom: 12px;
            background: #fcfdfb;
        }

        .schedule-item:last-child {
            margin-bottom: 0;
        }

        .schedule-item h4 {
            font-size: 14px;
            color: #31543c;
            margin-bottom: 7px;
        }

        .schedule-item p {
            font-size: 12px;
            color: #7e897f;
            line-height: 1.7;
        }

        .schedule-time {
            display: inline-block;
            background: #eaf2e9;
            color: #376849;
            border-radius: 6px;
            padding: 5px 9px;
            font-size: 11px;
            margin-top: 7px;
        }

        .empty {
            padding: 25px 10px;
            text-align: center;
            color: #929b91;
            font-size: 13px;
            line-height: 1.7;
        }

        .journal-item {
            padding: 13px 0;
            border-bottom: 1px solid #edf0e9;
        }

        .journal-item:last-child {
            border-bottom: none;
        }

        .journal-item h4 {
            color: #31543c;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .journal-item p {
            color: #89938a;
            font-size: 12px;
            line-height: 1.6;
        }

        .journal-date {
            color: #62806a;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 11px;
        }

        .quick-links a {
            padding: 15px 10px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #31543c;
            background: #edf4ec;
            font-size: 12px;
            font-weight: bold;
            transition: .2s;
        }

        .quick-links a:hover {
            background: #dcebdc;
        }

        .quick-links span {
            display: block;
            font-size: 22px;
            margin-bottom: 8px;
        }

        @media (max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 750px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .welcome {
                padding: 22px;
            }

            .welcome-icon {
                font-size: 38px;
            }
        }

        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card h3 {
                font-size: 21px;
            }

            .quick-links {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <div class="icon">🕌</div>
        <h2>MADIN ABSENSI</h2>
        <p>Sistem Informasi Madrasah Diniyah</p>
    </div>

    <div class="menu">
        <div class="menu-title">MENU GURU</div>

        <a href="dashboard.php" class="active">
            <span>🏠</span> Dashboard
        </a>

        <a href="jadwal.php">
            <span>📅</span> Jadwal Mengajar
        </a>

        <a href="absensi.php">
            <span>📝</span> Absensi Santri
        </a>

        <a href="jurnal.php">
            <span>📖</span> Jurnal Pembelajaran
        </a>

        <a href="riwayat.php">
            <span>📊</span> Riwayat Pembelajaran
        </a>

        <div class="logout">
            <a href="../auth/logout.php">
                <span>🚪</span> Logout
            </a>
        </div>
    </div>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Dashboard Guru</h1>
            <p>
                <?= aman($hari_ini) ?>,
                <?= date('d-m-Y') ?>
            </p>
        </div>

        <div class="profile">
            <div class="profile-icon">👨‍🏫</div>
            <div>
                <strong><?= aman($nama_guru) ?></strong>
                <small>Guru Madrasah Diniyah</small>
            </div>
        </div>
    </div>

    <section class="welcome">
        <div>
            <h2>Assalamu'alaikum, <?= aman($nama_guru) ?> 👋</h2>
            <p>
                Selamat datang di halaman guru Madrasah Diniyah.
                Semoga kegiatan mengajar hari ini berjalan lancar.
            </p>
        </div>
        <div class="welcome-icon">📚</div>
    </section>

    <section class="stats">

        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <h3><?= $total_jadwal ?></h3>
            <p>Total Jadwal Mengajar</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">👨‍🎓</div>
            <h3><?= $total_santri ?></h3>
            <p>Santri di Kelas Binaan</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📖</div>
            <h3><?= $total_jurnal ?></h3>
            <p>Jurnal Bulan Ini</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <h3><?= $total_hadir ?></h3>
            <p>Santri Hadir Hari Ini</p>
        </div>

    </section>

    <section class="content-grid">

        <div>

            <div class="card">
                <div class="card-header">
                    <h3>📅 Jadwal Mengajar Hari Ini</h3>
                    <span><?= aman($hari_ini) ?></span>
                </div>

                <?php if ($hari_ini == 'Senin' || $hari_ini == 'Jumat'): ?>

                    <div class="empty">
                        🌿 Hari ini tidak ada kegiatan belajar Madin.
                        <br>Selamat beristirahat!
                    </div>

                <?php elseif ($query_jadwal && mysqli_num_rows($query_jadwal) > 0): ?>

                    <?php while ($jadwal = mysqli_fetch_assoc($query_jadwal)): ?>
                        <div class="schedule-item">
                            <h4><?= aman($jadwal['nama_mapel']) ?></h4>
                            <p>
                                Kelas: <?= aman($jadwal['nama_kelas']) ?>
                                <br>
                                Hari: <?= aman($jadwal['hari']) ?>
                            </p>

                            <span class="schedule-time">
                                <?= aman(substr($jadwal['jam_mulai'], 0, 5)) ?>
                                -
                                <?= aman(substr($jadwal['jam_selesai'], 0, 5)) ?>
                            </span>
                        </div>
                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty">
                        📚 Belum ada jadwal mengajar untuk hari ini.
                    </div>

                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>📖 Jurnal Pembelajaran Terbaru</h3>
                </div>

                <?php if ($query_jurnal && mysqli_num_rows($query_jurnal) > 0): ?>

                    <?php while ($jurnal = mysqli_fetch_assoc($query_jurnal)): ?>
                        <div class="journal-item">
                            <div class="journal-date">
                                <?= date('d-m-Y', strtotime($jurnal['tanggal'])) ?>
                            </div>

                            <h4><?= aman($jurnal['materi']) ?></h4>

                            <p>
                                <?= aman($jurnal['keterangan']) ?>
                            </p>
                        </div>
                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty">
                        Belum ada jurnal pembelajaran.
                    </div>

                <?php endif; ?>
            </div>

        </div>

        <div>

            <div class="card">
                <div class="card-header">
                    <h3>⚡ Menu Cepat</h3>
                </div>

                <div class="quick-links">
                    <a href="absensi.php">
                        <span>📝</span>
                        Isi Absensi
                    </a>

                    <a href="jurnal.php">
                        <span>📖</span>
                        Isi Jurnal
                    </a>

                    <a href="jadwal.php">
                        <span>📅</span>
                        Lihat Jadwal
                    </a>

                    <a href="riwayat.php">
                        <span>📊</span>
                        Riwayat
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>🌿 Informasi</h3>
                </div>

                <p style="font-size:13px; color:#7e897f; line-height:1.8;">
                    Gunakan dashboard ini untuk memantau jadwal
                    mengajar, mengisi absensi santri, dan mencatat
                    materi pembelajaran setiap pertemuan.
                </p>
            </div>

        </div>

    </section>

</main>

</body>
</html>
