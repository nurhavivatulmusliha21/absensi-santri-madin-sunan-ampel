
<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../auth/login.php");
    exit;
}

$id_guru = (int) $_SESSION['id_user'];
$nama_guru = $_SESSION['nama'] ?? 'Guru';

$hari_aktif = ['Sabtu', 'Minggu', 'Selasa', 'Rabu', 'Kamis'];

$urutan_hari = [
    'Sabtu' => 1,
    'Minggu' => 2,
    'Selasa' => 3,
    'Rabu' => 4,
    'Kamis' => 5
];

$hari_ini = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu'
][(int) date('N')];

$query = mysqli_query($koneksi, "
    SELECT
        j.id_jadwal,
        j.hari,
        j.jam_mulai,
        j.jam_selesai,
        k.nama_kelas,
        m.nama_mapel
    FROM jadwal j
    LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
    LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
    WHERE j.id_guru = $id_guru
    ORDER BY
        FIELD(j.hari, 'Sabtu', 'Minggu', 'Selasa', 'Rabu', 'Kamis'),
        j.jam_mulai ASC
");

$jadwal_per_hari = [];

foreach ($hari_aktif as $hari) {
    $jadwal_per_hari[$hari] = [];
}

if ($query) {
    while ($data = mysqli_fetch_assoc($query)) {
        if (isset($jadwal_per_hari[$data['hari']])) {
            $jadwal_per_hari[$data['hari']][] = $data;
        }
    }
}

$total_jadwal = 0;
foreach ($jadwal_per_hari as $daftar) {
    $total_jadwal += count($daftar);
}

function aman($teks) {
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Jadwal Mengajar Guru</title>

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

.logo div {
    font-size: 38px;
    margin-bottom: 8px;
}

.logo h2 {
    font-size: 19px;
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
    margin-bottom: 25px;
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
    padding: 11px 17px;
    border-radius: 12px;
    font-size: 13px;
    color: #31543c;
}

.summary {
    background: linear-gradient(120deg, #28573e, #467653);
    color: white;
    padding: 24px 27px;
    border-radius: 15px;
    margin-bottom: 23px;
}

.summary h2 {
    font-size: 20px;
    margin-bottom: 8px;
}

.summary p {
    color: #e1eee2;
    font-size: 13px;
    line-height: 1.6;
}

.total {
    margin-top: 17px;
    font-size: 13px;
    background: rgba(255,255,255,.14);
    padding: 10px 13px;
    display: inline-block;
    border-radius: 8px;
}

.day-card {
    background: white;
    padding: 22px;
    border-radius: 14px;
    margin-bottom: 18px;
    border: 1px solid #edf0e9;
    box-shadow: 0 3px 13px rgba(0,0,0,.035);
}

.day-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
    gap: 10px;
}

.day-header h3 {
    color: #31543c;
    font-size: 17px;
}

.day-header span {
    background: #eaf2e9;
    color: #376849;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
}

.today {
    border: 2px solid #8eb69a;
}

.schedule-table {
    width: 100%;
    border-collapse: collapse;
}

.schedule-table th {
    background: #edf4ec;
    color: #31543c;
    text-align: left;
    padding: 12px;
    font-size: 12px;
}

.schedule-table td {
    padding: 13px 12px;
    border-bottom: 1px solid #edf0e9;
    font-size: 13px;
    color: #647267;
}

.schedule-table tr:last-child td {
    border-bottom: none;
}

.empty {
    text-align: center;
    padding: 22px 10px;
    color: #929b91;
    font-size: 13px;
    background: #fafcf9;
    border-radius: 10px;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    text-decoration: none;
    color: #376849;
    font-size: 13px;
    font-weight: bold;
}

@media(max-width: 750px) {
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

    .day-card {
        overflow-x: auto;
    }

    .schedule-table {
        min-width: 500px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <div>🕌</div>
        <h2>MADIN ABSENSI</h2>
        <p>Sistem Informasi Madrasah Diniyah</p>
    </div>

    <div class="menu">
        <div class="menu-title">MENU GURU</div>

        <a href="dashboard.php">
            <span>🏠</span> Dashboard
        </a>

        <a href="jadwal.php" class="active">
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
            <h1>Jadwal Mengajar</h1>
            <p>Daftar jadwal mengajar pribadi guru</p>
        </div>

        <div class="profile">
            👨‍🏫 <?= aman($nama_guru) ?>
        </div>
    </div>

    <a href="dashboard.php" class="back">← Kembali ke Dashboard</a>

    <section class="summary">
        <h2>📚 Jadwal Mengajar Saya</h2>
        <p>
            Berikut adalah jadwal pembelajaran yang telah ditetapkan
            oleh Admin untuk akun guru Anda.
        </p>

        <div class="total">
            Total <?= $total_jadwal ?> jadwal mengajar
        </div>
    </section>

    <?php foreach ($hari_aktif as $hari): ?>

        <section class="day-card <?= $hari == $hari_ini ? 'today' : '' ?>">

            <div class="day-header">
                <h3>📅 <?= aman($hari) ?></h3>

                <?php if ($hari == $hari_ini): ?>
                    <span>Hari Ini</span>
                <?php else: ?>
                    <span><?= count($jadwal_per_hari[$hari]) ?> Jadwal</span>
                <?php endif; ?>
            </div>

            <?php if (count($jadwal_per_hari[$hari]) > 0): ?>

                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Mata Pelajaran</th>
                            <th>Kelas</th>
                            <th>Jam Mulai</th>
                            <th>Jam Selesai</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($jadwal_per_hari[$hari] as $nomor => $jadwal): ?>
                            <tr>
                                <td><?= $nomor + 1 ?></td>
                                <td><?= aman($jadwal['nama_mapel']) ?></td>
                                <td><?= aman($jadwal['nama_kelas']) ?></td>
                                <td><?= aman(substr($jadwal['jam_mulai'], 0, 5)) ?></td>
                                <td><?= aman(substr($jadwal['jam_selesai'], 0, 5)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php else: ?>

                <div class="empty">
                    Belum ada jadwal mengajar untuk hari <?= aman($hari) ?>.
                </div>

            <?php endif; ?>

        </section>

    <?php endforeach; ?>

</main>

</body>
</html>
