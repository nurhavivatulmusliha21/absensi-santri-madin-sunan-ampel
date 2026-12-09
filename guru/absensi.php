
<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

include "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../auth/login.php");
    exit;
}


$id_guru = (int) $_SESSION['id_user'];
$nama_guru = $_SESSION['nama'] ?? 'Guru';

$daftar_hari = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];

$hari_aktif = ['Sabtu', 'Minggu', 'Selasa', 'Rabu', 'Kamis'];

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$id_jadwal = (int) ($_GET['id_jadwal'] ?? $_POST['id_jadwal'] ?? 0);

$pesan = "";
$jenis_pesan = "";

$tanggal_valid = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$tanggal_valid || $tanggal_valid->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
    $id_jadwal = 0;
}

$hari_inggris = date('l', strtotime($tanggal));
$hari = $daftar_hari[$hari_inggris];

// Ambil jadwal milik guru sesuai tanggal
$query_jadwal = mysqli_query($koneksi, "
    SELECT j.*, k.nama_kelas, m.nama_mapel
    FROM jadwal j
    LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
    LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
    WHERE j.id_guru = $id_guru
    AND j.hari = '" . mysqli_real_escape_string($koneksi, $hari) . "'
    ORDER BY j.jam_mulai ASC
");

$daftar_jadwal = [];
if ($query_jadwal) {
    while ($row = mysqli_fetch_assoc($query_jadwal)) {
        $daftar_jadwal[] = $row;
    }
}

// Periksa jadwal yang dipilih
$jadwal_terpilih = null;

if ($id_jadwal > 0 && in_array($hari, $hari_aktif, true)) {
    $cek_jadwal = mysqli_query($koneksi, "
        SELECT j.*, k.nama_kelas, m.nama_mapel
        FROM jadwal j
        LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
        LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
        WHERE j.id_jadwal = $id_jadwal
        AND j.id_guru = $id_guru
        AND j.hari = '" . mysqli_real_escape_string($koneksi, $hari) . "'
        LIMIT 1
    ");

    if ($cek_jadwal && mysqli_num_rows($cek_jadwal) > 0) {
        $jadwal_terpilih = mysqli_fetch_assoc($cek_jadwal);
    }
}

$daftar_santri = [];
$status_tersimpan = [];

// Ambil santri sesuai kelas pada jadwal
if ($jadwal_terpilih) {
    $id_kelas = (int) $jadwal_terpilih['id_kelas'];

    $query_santri = mysqli_query($koneksi, "
        SELECT id_santri, nis, nama
        FROM santri
        WHERE id_kelas = $id_kelas
        ORDER BY nama ASC
    ");

    if ($query_santri) {
        while ($santri = mysqli_fetch_assoc($query_santri)) {
            $daftar_santri[] = $santri;
        }
    }

    // Ambil absensi yang sudah pernah disimpan
    $query_status = mysqli_query($koneksi, "
        SELECT id_santri, status
        FROM absensi_santri
        WHERE id_jadwal = $id_jadwal
        AND tanggal = '" . mysqli_real_escape_string($koneksi, $tanggal) . "'
    ");

    if ($query_status) {
        while ($status = mysqli_fetch_assoc($query_status)) {
            $status_tersimpan[$status['id_santri']] = $status['status'];
        }
    }
}

// Simpan absensi
if (isset($_POST['simpan_absensi'])) {

    $tanggal_post = $_POST['tanggal'];
    $id_jadwal_post = (int) $_POST['id_jadwal'];

    $tanggal_cek = DateTime::createFromFormat('Y-m-d', $tanggal_post);

    if (!$tanggal_cek || $tanggal_cek->format('Y-m-d') !== $tanggal_post) {
        $pesan = "Tanggal tidak valid.";
        $jenis_pesan = "error";
    } else {

        $hari_post = $daftar_hari[date('l', strtotime($tanggal_post))];

        // Pastikan jadwal benar-benar milik guru yang login
        $cek = mysqli_query($koneksi, "
            SELECT id_jadwal, id_kelas
            FROM jadwal
            WHERE id_jadwal = $id_jadwal_post
            AND id_guru = $id_guru
            AND hari = '" . mysqli_real_escape_string($koneksi, $hari_post) . "'
            LIMIT 1
        ");

        if (!in_array($hari_post, $hari_aktif, true)) {
            $pesan = "Hari tersebut bukan hari kegiatan Madin.";
            $jenis_pesan = "error";
        } elseif (!$cek || mysqli_num_rows($cek) == 0) {
            $pesan = "Jadwal tidak valid atau bukan milik akun Anda.";
            $jenis_pesan = "error";
        } else {

            $data_jadwal = mysqli_fetch_assoc($cek);
            $id_kelas_valid = (int) $data_jadwal['id_kelas'];

            $santri_kelas = mysqli_query($koneksi, "
                SELECT id_santri
                FROM santri
                WHERE id_kelas = $id_kelas_valid
            ");

            $status_valid = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
            $berhasil = true;

            $stmt = mysqli_prepare($koneksi, "
                INSERT INTO absensi_santri
                    (id_santri, id_jadwal, tanggal, waktu_absen, status)
                VALUES (?, ?, ?, NOW(), ?)
                ON DUPLICATE KEY UPDATE
                    waktu_absen = NOW(),
                    status = VALUES(status)
            ");

            if (!$stmt) {
                $berhasil = false;
            } else {
                while ($santri_kelas && $data_santri = mysqli_fetch_assoc($santri_kelas)) {

                    $id_santri = (int) $data_santri['id_santri'];
                    $status = $_POST['status'][$id_santri] ?? '';

                    if (!in_array($status, $status_valid, true)) {
                        continue;
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        "iiss",
                        $id_santri,
                        $id_jadwal_post,
                        $tanggal_post,
                        $status
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        $berhasil = false;
                    }
                }

                mysqli_stmt_close($stmt);
            }

            if ($berhasil) {
                header("Location: absensi.php?tanggal=" . urlencode($tanggal_post)
                    . "&id_jadwal=" . $id_jadwal_post . "&sukses=1");
                exit;
            } else {
                $pesan = "Ada data absensi yang gagal disimpan.";
                $jenis_pesan = "error";
            }
        }
    }
}

if (isset($_GET['sukses'])) {
    $pesan = "Absensi berhasil disimpan!";
    $jenis_pesan = "success";
}

// Muat ulang status setelah penyimpanan gagal
if ($jadwal_terpilih) {
    $query_status = mysqli_query($koneksi, "
        SELECT id_santri, status
        FROM absensi_santri
        WHERE id_jadwal = $id_jadwal
        AND tanggal = '" . mysqli_real_escape_string($koneksi, $tanggal) . "'
    ");

    $status_tersimpan = [];

    if ($query_status) {
        while ($status = mysqli_fetch_assoc($query_status)) {
            $status_tersimpan[$status['id_santri']] = $status['status'];
        }
    }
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
<title>Absensi Santri Guru | Madin Absensi</title>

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
    margin-bottom: 25px;
    gap: 15px;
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
    color: #31543c;
    font-size: 13px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    margin-bottom: 22px;
    border: 1px solid #edf0e9;
    box-shadow: 0 3px 13px rgba(0,0,0,.035);
}

.card h3 {
    color: #31543c;
    font-size: 17px;
    margin-bottom: 18px;
}

.filter {
    display: grid;
    grid-template-columns: 1fr 1.5fr auto;
    align-items: end;
    gap: 15px;
}

.form-group label {
    display: block;
    color: #526b58;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce5dc;
    border-radius: 9px;
    background: #fcfdfb;
    outline: none;
    font-size: 13px;
}

.btn {
    padding: 12px 19px;
    border: none;
    background: #286044;
    color: white;
    border-radius: 9px;
    cursor: pointer;
    font-size: 13px;
    font-weight: bold;
    text-decoration: none;
    display: inline-block;
}

.btn:hover {
    background: #1d4933;
}

.alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 13px;
}

.success {
    background: #e5f5e9;
    color: #21613a;
}

.error {
    background: #fdeaea;
    color: #a52e2e;
}

.info-jadwal {
    background: #edf4ec;
    padding: 17px;
    border-radius: 10px;
    margin-bottom: 20px;
    color: #31543c;
    font-size: 13px;
    line-height: 1.8;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #edf4ec;
    color: #31543c;
    padding: 13px;
    text-align: left;
    font-size: 12px;
}

td {
    padding: 12px;
    border-bottom: 1px solid #edf0e9;
    font-size: 13px;
    color: #647267;
}

tr:last-child td {
    border-bottom: none;
}

.status-select {
    padding: 9px;
    border: 1px solid #dce5dc;
    border-radius: 8px;
    background: white;
    width: 125px;
    color: #31543c;
}

.empty {
    text-align: center;
    background: #fafcf9;
    padding: 25px;
    border-radius: 10px;
    color: #929b91;
    font-size: 13px;
    line-height: 1.7;
}

.actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
}

@media(max-width: 850px) {
    .filter {
        grid-template-columns: 1fr;
    }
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
        <a href="absensi.php" class="active"><span>📝</span> Absensi Santri</a>
        <a href="jurnal.php"><span>📖</span> Jurnal Pembelajaran</a>
        <a href="riwayat.php"><span>📊</span> Riwayat Pembelajaran</a>

        <div class="logout">
            <a href="../auth/logout.php"><span>🚪</span> Logout</a>
        </div>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Absensi Santri</h1>
            <p>Catat kehadiran santri sesuai jadwal mengajar Anda.</p>
        </div>

        <div class="profile">
            👨‍🏫 <?= aman($nama_guru) ?>
        </div>
    </div>

    <?php if ($pesan != ""): ?>
        <div class="alert <?= $jenis_pesan ?>">
            <?= aman($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h3>📅 Pilih Tanggal dan Jadwal</h3>

        <form method="GET" class="filter">

            <div class="form-group">
                <label>Tanggal Absensi</label>
                <input type="date" name="tanggal"
                       value="<?= aman($tanggal) ?>" required>
            </div>

            <div class="form-group">
                <label>Jadwal Mengajar</label>
                <select name="id_jadwal" required>
                    <option value="">-- Pilih jadwal --</option>

                    <?php foreach ($daftar_jadwal as $j): ?>
                        <option value="<?= (int) $j['id_jadwal'] ?>"
                            <?= $id_jadwal == $j['id_jadwal'] ? 'selected' : '' ?>>
                            <?= aman($j['nama_mapel']) ?>
                            - <?= aman($j['nama_kelas']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit" class="btn">Tampilkan Santri</button>

        </form>
    </section>

    <?php if (!in_array($hari, $hari_aktif, true)): ?>

        <section class="card">
            <div class="empty">
                🌿 Hari <?= aman($hari) ?> bukan hari kegiatan Madin.
                <br>Silakan pilih tanggal Sabtu, Minggu, Selasa, Rabu, atau Kamis.
            </div>
        </section>

    <?php elseif (count($daftar_jadwal) == 0): ?>

        <section class="card">
            <div class="empty">
                Belum ada jadwal mengajar Anda pada hari <?= aman($hari) ?>.
                <br>Silakan hubungi Admin untuk mengatur jadwal.
            </div>
        </section>

    <?php elseif ($jadwal_terpilih): ?>

        <section class="card">

            <div class="info-jadwal">
                <strong>Jadwal Pembelajaran</strong><br>
                Guru: <?= aman($nama_guru) ?><br>
                Mata Pelajaran: <?= aman($jadwal_terpilih['nama_mapel']) ?><br>
                Kelas: <?= aman($jadwal_terpilih['nama_kelas']) ?><br>
                Hari: <?= aman($hari) ?><br>
                Tanggal: <?= date('d-m-Y', strtotime($tanggal)) ?>
            </div>

            <h3>📝 Daftar Kehadiran Santri</h3>

            <?php if (count($daftar_santri) > 0): ?>

                <form method="POST">

                    <input type="hidden" name="tanggal"
                           value="<?= aman($tanggal) ?>">

                    <input type="hidden" name="id_jadwal"
                           value="<?= $id_jadwal ?>">

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>NIS</th>
                                    <th>Nama Santri</th>
                                    <th>Status Kehadiran</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($daftar_santri as $nomor => $santri): ?>
                                    <?php
                                    $id_santri = (int) $santri['id_santri'];
                                    $status = $status_tersimpan[$id_santri] ?? 'Hadir';
                                    ?>

                                    <tr>
                                        <td><?= $nomor + 1 ?></td>
                                        <td><?= aman($santri['nis']) ?></td>
                                        <td><?= aman($santri['nama']) ?></td>
                                        <td>
                                            <select class="status-select"
                                                    name="status[<?= $id_santri ?>]"
                                                    required>
                                                <option value="Hadir"
                                                    <?= $status == 'Hadir' ? 'selected' : '' ?>>
                                                    Hadir
                                                </option>

                                                <option value="Izin"
                                                    <?= $status == 'Izin' ? 'selected' : '' ?>>
                                                    Izin
                                                </option>

                                                <option value="Sakit"
                                                    <?= $status == 'Sakit' ? 'selected' : '' ?>>
                                                    Sakit
                                                </option>

                                                <option value="Alpa"
                                                    <?= $status == 'Alpa' ? 'selected' : '' ?>>
                                                    Alpa
                                                </option>
                                            </select>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="actions">
                        <button type="submit" name="simpan_absensi" class="btn">
                            💾 Simpan Absensi
                        </button>
                    </div>

                </form>

            <?php else: ?>

                <div class="empty">
                    Belum ada data santri pada kelas ini.
                    <br>Silakan minta Admin memasukkan data santri terlebih dahulu.
                </div>

            <?php endif; ?>

        </section>

    <?php elseif ($id_jadwal > 0): ?>

        <section class="card">
            <div class="empty">
                Jadwal tidak ditemukan untuk tanggal tersebut.
                Silakan pilih jadwal yang sesuai dengan hari yang dipilih.
            </div>
        </section>

    <?php else: ?>

        <section class="card">
            <div class="empty">
                Silakan pilih jadwal mengajar untuk menampilkan daftar santri.
            </div>
        </section>

    <?php endif; ?>

</main>

</body>
</html>
