
<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../auth/login.php");
    exit;
}

$id_guru = (int) $_SESSION['id_user'];
$nama_guru = $_SESSION['nama'] ?? 'Guru';

$nama_hari = [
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
$pesan = "";
$jenis_pesan = "";

$cek_tanggal = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$cek_tanggal || $cek_tanggal->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
}

$hari = $nama_hari[date('l', strtotime($tanggal))];

// Ambil jadwal guru pada tanggal yang dipilih
$hari_sql = mysqli_real_escape_string($koneksi, $hari);

$query_jadwal = mysqli_query($koneksi, "
    SELECT j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai,
           k.nama_kelas, m.nama_mapel
    FROM jadwal j
    LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
    LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
    WHERE j.id_guru = $id_guru
    AND j.hari = '$hari_sql'
    ORDER BY j.jam_mulai ASC
");

$daftar_jadwal = [];
if ($query_jadwal) {
    while ($data = mysqli_fetch_assoc($query_jadwal)) {
        $daftar_jadwal[] = $data;
    }
}

// Simpan jurnal
if (isset($_POST['simpan_jurnal'])) {
    $tanggal_post = $_POST['tanggal'] ?? '';
    $id_jadwal = (int) ($_POST['id_jadwal'] ?? 0);
    $materi = trim($_POST['materi'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $validasi_tanggal = DateTime::createFromFormat('Y-m-d', $tanggal_post);

    if (!$validasi_tanggal || $validasi_tanggal->format('Y-m-d') !== $tanggal_post) {
        $pesan = "Tanggal tidak valid.";
        $jenis_pesan = "error";
    } elseif ($materi === '') {
        $pesan = "Materi pembelajaran wajib diisi.";
        $jenis_pesan = "error";
    } elseif (!in_array($nama_hari[date('l', strtotime($tanggal_post))], $hari_aktif, true)) {
        $pesan = "Tanggal tersebut bukan hari kegiatan Madin.";
        $jenis_pesan = "error";
    } else {
        $hari_post = $nama_hari[date('l', strtotime($tanggal_post))];
        $hari_post_sql = mysqli_real_escape_string($koneksi, $hari_post);

        // Memastikan jadwal milik guru yang sedang login
        $cek_jadwal = mysqli_query($koneksi, "
            SELECT id_jadwal
            FROM jadwal
            WHERE id_jadwal = $id_jadwal
            AND id_guru = $id_guru
            AND hari = '$hari_post_sql'
            LIMIT 1
        ");

        if (!$cek_jadwal || mysqli_num_rows($cek_jadwal) === 0) {
            $pesan = "Jadwal tidak valid atau bukan milik akun Anda.";
            $jenis_pesan = "error";
        } else {
            $stmt = mysqli_prepare($koneksi, "
                INSERT INTO jurnal
                    (id_jadwal, id_guru, tanggal, materi, keterangan)
                VALUES (?, ?, ?, ?, ?)
            ");

            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "iisss",
                    $id_jadwal,
                    $id_guru,
                    $tanggal_post,
                    $materi,
                    $keterangan
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: jurnal.php?tanggal=" . urlencode($tanggal_post) . "&sukses=1");
                    exit;
                } else {
                    $pesan = "Jurnal gagal disimpan: " . mysqli_stmt_error($stmt);
                    $jenis_pesan = "error";
                }

                mysqli_stmt_close($stmt);
            } else {
                $pesan = "Terjadi kesalahan saat menyiapkan penyimpanan jurnal.";
                $jenis_pesan = "error";
            }
        }
    }
}

if (isset($_GET['sukses'])) {
    $pesan = "Jurnal pembelajaran berhasil disimpan!";
    $jenis_pesan = "success";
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
<title>Jurnal Pembelajaran Guru</title>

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
    padding:24px;
    border-radius:15px;
    margin-bottom:22px;
    border:1px solid #edf0e9;
    box-shadow:0 3px 13px rgba(0,0,0,.035);
}

.card h3 { color:#31543c; font-size:17px; margin-bottom:20px; }

.form-group { margin-bottom:17px; }

.form-group label {
    display:block;
    color:#526b58;
    font-size:13px;
    font-weight:bold;
    margin-bottom:8px;
}

.form-group input,.form-group select,.form-group textarea {
    width:100%;
    padding:13px;
    border:1px solid #dce5dc;
    border-radius:9px;
    background:#fcfdfb;
    outline:none;
    font-family:Arial,sans-serif;
    font-size:13px;
}

.form-group textarea { min-height:120px; resize:vertical; }

.form-group input:focus,.form-group select:focus,.form-group textarea:focus {
    border-color:#43835e;
}

.btn {
    padding:13px 20px;
    border:none;
    background:#286044;
    color:white;
    border-radius:9px;
    cursor:pointer;
    font-size:13px;
    font-weight:bold;
}

.btn:hover { background:#1d4933; }

.alert {
    padding:13px 16px;
    border-radius:9px;
    margin-bottom:18px;
    font-size:13px;
}

.success { background:#e5f5e9; color:#21613a; }
.error { background:#fdeaea; color:#a52e2e; }

.info {
    background:#edf4ec;
    color:#31543c;
    padding:15px;
    border-radius:10px;
    margin-bottom:20px;
    font-size:13px;
    line-height:1.8;
}

.empty {
    padding:25px;
    text-align:center;
    background:#fafcf9;
    border-radius:10px;
    color:#929b91;
    font-size:13px;
    line-height:1.7;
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
        <a href="jurnal.php" class="active"><span>📖</span> Jurnal Pembelajaran</a>
        <a href="riwayat.php"><span>📊</span> Riwayat Pembelajaran</a>

        <div class="logout">
            <a href="../auth/logout.php"><span>🚪</span> Logout</a>
        </div>
    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Jurnal Pembelajaran</h1>
            <p>Catat materi pembelajaran setiap pertemuan.</p>
        </div>
        <div class="profile">👨‍🏫 <?= aman($nama_guru) ?></div>
    </div>

    <?php if ($pesan): ?>
        <div class="alert <?= $jenis_pesan ?>"><?= aman($pesan) ?></div>
    <?php endif; ?>

    <section class="card">
        <h3>📝 Isi Jurnal Pembelajaran</h3>

        <form method="GET">
            <div class="form-group">
                <label>Pilih Tanggal Pembelajaran</label>
                <input type="date" name="tanggal" value="<?= aman($tanggal) ?>" required>
            </div>
            <button type="submit" class="btn">Tampilkan Jadwal</button>
        </form>
    </section>

    <?php if (!in_array($hari, $hari_aktif, true)): ?>

        <section class="card">
            <div class="empty">
                Hari <?= aman($hari) ?> bukan hari kegiatan Madin.
                Silakan pilih Sabtu, Minggu, Selasa, Rabu, atau Kamis.
            </div>
        </section>

    <?php elseif (count($daftar_jadwal) === 0): ?>

        <section class="card">
            <div class="empty">
                Belum ada jadwal mengajar Anda pada hari <?= aman($hari) ?>.
                Hubungi Admin untuk mengatur jadwal.
            </div>
        </section>

    <?php else: ?>

        <section class="card">
            <div class="info">
                <strong>Tanggal:</strong> <?= date('d-m-Y', strtotime($tanggal)) ?><br>
                <strong>Hari:</strong> <?= aman($hari) ?><br>
                <strong>Guru:</strong> <?= aman($nama_guru) ?>
            </div>

            <form method="POST">
                <input type="hidden" name="tanggal" value="<?= aman($tanggal) ?>">

                <div class="form-group">
                    <label>Jadwal / Mata Pelajaran</label>
                    <select name="id_jadwal" required>
                        <option value="">-- Pilih jadwal mengajar --</option>
                        <?php foreach ($daftar_jadwal as $j): ?>
                            <option value="<?= (int)$j['id_jadwal'] ?>">
                                <?= aman($j['nama_mapel']) ?> -
                                <?= aman($j['nama_kelas']) ?>
                                (<?= aman(substr($j['jam_mulai'],0,5)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Materi Pembelajaran</label>
                    <input type="text" name="materi"
                           placeholder="Contoh: Bab Thaharah dan macam-macam najis"
                           required>
                </div>

                <div class="form-group">
                    <label>Keterangan Pembelajaran</label>
                    <textarea name="keterangan"
                              placeholder="Tuliskan kegiatan pembelajaran, halaman yang dipelajari, tugas, atau kendala..."></textarea>
                </div>

                <button type="submit" name="simpan_jurnal" class="btn">
                    💾 Simpan Jurnal
                </button>
            </form>
        </section>

    <?php endif; ?>

</main>
</body>
</html>
