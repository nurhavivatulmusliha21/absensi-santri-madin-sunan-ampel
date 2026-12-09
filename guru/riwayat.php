
<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../auth/login.php");
    exit;
}

$id_guru = (int) $_SESSION['id_user'];
$nama_guru = $_SESSION['nama'] ?? 'Guru';

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

function validTanggal($tanggal) {
    $cek = DateTime::createFromFormat('Y-m-d', $tanggal);
    return $cek && $cek->format('Y-m-d') === $tanggal;
}

if (!validTanggal($dari)) {
    $dari = date('Y-m-01');
}

if (!validTanggal($sampai) || $sampai < $dari) {
    $sampai = date('Y-m-d');
}

$dari_sql = mysqli_real_escape_string($koneksi, $dari);
$sampai_sql = mysqli_real_escape_string($koneksi, $sampai);

// Riwayat jurnal milik guru
$query_jurnal = mysqli_query($koneksi, "
    SELECT
        jr.id_jurnal,
        jr.tanggal,
        jr.materi,
        jr.keterangan,
        k.nama_kelas,
        m.nama_mapel
    FROM jurnal jr
    INNER JOIN jadwal j ON jr.id_jadwal = j.id_jadwal
    LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
    LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
    WHERE jr.id_guru = $id_guru
    AND jr.tanggal BETWEEN '$dari_sql' AND '$sampai_sql'
    ORDER BY jr.tanggal DESC, jr.id_jurnal DESC
");

// Riwayat absensi yang terkait jadwal milik guru
$query_absensi = mysqli_query($koneksi, "
    SELECT
        a.tanggal,
        j.id_jadwal,
        k.nama_kelas,
        m.nama_mapel,
        COUNT(*) AS total_santri,
        SUM(a.status = 'Hadir') AS hadir,
        SUM(a.status = 'Izin') AS izin,
        SUM(a.status = 'Sakit') AS sakit,
        SUM(a.status = 'Alpa') AS alpa
    FROM absensi_santri a
    INNER JOIN jadwal j ON a.id_jadwal = j.id_jadwal
    LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
    LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
    WHERE j.id_guru = $id_guru
    AND a.tanggal BETWEEN '$dari_sql' AND '$sampai_sql'
    GROUP BY a.tanggal, j.id_jadwal, k.nama_kelas, m.nama_mapel
    ORDER BY a.tanggal DESC
");

$total_jurnal = 0;
if ($query_jurnal) {
    $total_jurnal = mysqli_num_rows($query_jurnal);
}

$total_pertemuan_absensi = 0;
if ($query_absensi) {
    $total_pertemuan_absensi = mysqli_num_rows($query_absensi);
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
<title>Riwayat Pembelajaran Guru</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family:Arial,sans-serif;
    background:#f4f6f1;
    color:#34483a;
}

.sidebar {
    width:255px;
    height:100vh;
    background:#214c38;
    color:white;
    position:fixed;
    left:0;
    top:0;
    padding:25px 17px;
    overflow-y:auto;
}

.logo {
    text-align:center;
    padding:10px 5px 28px;
    border-bottom:1px solid rgba(255,255,255,.15);
}

.logo div { font-size:38px; margin-bottom:8px; }
.logo h2 { font-size:19px; }
.logo p { font-size:11px; color:#d0dfd2; margin-top:6px; }

.menu-title {
    font-size:10px;
    color:#b9cbbd;
    margin:27px 10px 12px;
    letter-spacing:1.5px;
    font-weight:bold;
}

.menu a {
    display:flex;
    align-items:center;
    gap:12px;
    padding:13px 14px;
    color:#e9f0e9;
    text-decoration:none;
    border-radius:9px;
    margin-bottom:6px;
    font-size:13px;
}

.menu a:hover,.menu a.active { background:#37684d; color:white; }
.menu a span { font-size:17px; width:22px; text-align:center; }
.logout { margin-top:35px; border-top:1px solid rgba(255,255,255,.15); padding-top:15px; }
.logout a { color:#ffd6c9; }

.main { margin-left:255px; padding:30px; min-height:100vh; }

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:25px;
}

.topbar h1 { font-size:25px; color:#244d37; margin-bottom:7px; }
.topbar p { color:#89938a; font-size:13px; }

.profile {
    background:white;
    padding:11px 17px;
    border-radius:12px;
    color:#31543c;
    font-size:13px;
}

.card {
    background:white;
    padding:23px;
    border-radius:15px;
    margin-bottom:22px;
    border:1px solid #edf0e9;
    box-shadow:0 3px 13px rgba(0,0,0,.035);
}

.card h3 { color:#31543c; font-size:17px; margin-bottom:18px; }

.filter {
    display:grid;
    grid-template-columns:1fr 1fr auto;
    align-items:end;
    gap:15px;
}

.form-group label {
    display:block;
    font-size:13px;
    color:#526b58;
    font-weight:bold;
    margin-bottom:8px;
}

.form-group input {
    width:100%;
    padding:12px;
    border:1px solid #dce5dc;
    border-radius:9px;
    background:#fcfdfb;
}

.btn {
    padding:12px 19px;
    border:none;
    background:#286044;
    color:white;
    border-radius:9px;
    cursor:pointer;
    font-size:13px;
    font-weight:bold;
}

.table-wrap { overflow-x:auto; }

table {
    width:100%;
    border-collapse:collapse;
    min-width:650px;
}

th {
    background:#edf4ec;
    color:#31543c;
    text-align:left;
    padding:13px;
    font-size:12px;
}

td {
    padding:13px;
    border-bottom:1px solid #edf0e9;
    font-size:13px;
    color:#647267;
    vertical-align:top;
}

tr:last-child td { border-bottom:none; }

.stats {
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:16px;
    margin-bottom:22px;
}

.stat {
    background:white;
    border:1px solid #edf0e9;
    padding:19px;
    border-radius:13px;
}

.stat h2 { color:#28563d; font-size:25px; margin-bottom:5px; }
.stat p { color:#89938a; font-size:12px; }

.empty {
    text-align:center;
    padding:25px;
    background:#fafcf9;
    border-radius:10px;
    color:#929b91;
    font-size:13px;
}

.status-hadir { color:#24834b; font-weight:bold; }
.status-izin { color:#b17a20; font-weight:bold; }
.status-sakit { color:#3978a2; font-weight:bold; }
.status-alpa { color:#c14c4c; font-weight:bold; }

@media(max-width:850px) {
    .filter { grid-template-columns:1fr; }
}

@media(max-width:750px) {
    .sidebar { position:relative; width:100%; height:auto; }
    .main { margin-left:0; padding:20px; }
    .topbar { align-items:flex-start; flex-direction:column; }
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
        <a href="dashboard.php"><span>🏠</span> Dashboard</a>
        <a href="jadwal.php"><span>📅</span> Jadwal Mengajar</a>
        <a href="absensi.php"><span>📝</span> Absensi Santri</a>
        <a href="jurnal.php"><span>📖</span> Jurnal Pembelajaran</a>
        <a href="riwayat.php" class="active"><span>📊</span> Riwayat Pembelajaran</a>

        <div class="logout">
            <a href="../auth/logout.php"><span>🚪</span> Logout</a>
        </div>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Riwayat Pembelajaran</h1>
            <p>Rekap jurnal dan absensi yang pernah Anda buat.</p>
        </div>
        <div class="profile">👨‍🏫 <?= aman($nama_guru) ?></div>
    </div>

    <section class="card">
        <h3>🔎 Filter Riwayat</h3>

        <form method="GET" class="filter">
            <div class="form-group">
                <label>Dari Tanggal</label>
                <input type="date" name="dari" value="<?= aman($dari) ?>" required>
            </div>

            <div class="form-group">
                <label>Sampai Tanggal</label>
                <input type="date" name="sampai" value="<?= aman($sampai) ?>" required>
            </div>

            <button type="submit" class="btn">Tampilkan</button>
        </form>
    </section>

    <section class="stats">
        <div class="stat">
            <h2><?= $total_jurnal ?></h2>
            <p>Jurnal Pembelajaran</p>
        </div>

        <div class="stat">
            <h2><?= $total_pertemuan_absensi ?></h2>
            <p>Pertemuan dengan Data Absensi</p>
        </div>
    </section>

    <section class="card">
        <h3>📖 Riwayat Jurnal Pembelajaran</h3>

        <?php if ($query_jurnal && mysqli_num_rows($query_jurnal) > 0): ?>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th>Materi</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;
                    while ($j = mysqli_fetch_assoc($query_jurnal)):
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= date('d-m-Y', strtotime($j['tanggal'])) ?></td>
                            <td><?= aman($j['nama_kelas']) ?></td>
                            <td><?= aman($j['nama_mapel']) ?></td>
                            <td><?= aman($j['materi']) ?></td>
                            <td><?= aman($j['keterangan']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">Belum ada jurnal pembelajaran pada rentang tanggal ini.</div>

        <?php endif; ?>
    </section>

    <section class="card">
        <h3>📝 Riwayat Absensi Santri</h3>

        <?php if ($query_absensi && mysqli_num_rows($query_absensi) > 0): ?>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th>Hadir</th>
                            <th>Izin</th>
                            <th>Sakit</th>
                            <th>Alpa</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;
                    while ($a = mysqli_fetch_assoc($query_absensi)):
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= date('d-m-Y', strtotime($a['tanggal'])) ?></td>
                            <td><?= aman($a['nama_kelas']) ?></td>
                            <td><?= aman($a['nama_mapel']) ?></td>
                            <td class="status-hadir"><?= (int)$a['hadir'] ?></td>
                            <td class="status-izin"><?= (int)$a['izin'] ?></td>
                            <td class="status-sakit"><?= (int)$a['sakit'] ?></td>
                            <td class="status-alpa"><?= (int)$a['alpa'] ?></td>
                            <td><?= (int)$a['total_santri'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">Belum ada riwayat absensi pada rentang tanggal ini.</div>

        <?php endif; ?>
    </section>

</main>
</body>
</html>
