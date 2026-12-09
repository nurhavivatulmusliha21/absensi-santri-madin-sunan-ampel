
<?php
include "../config/koneksi.php";

$pesan = "";
$jenis_pesan = "success";

// HARI AKTIF MADIN
$hari_aktif = ['Sabtu', 'Minggu', 'Selasa', 'Rabu', 'Kamis'];

// TANGGAL DAN KELAS TERPILIH
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$id_kelas = (int) ($_GET['id_kelas'] ?? 0);

// VALIDASI HARI
$nama_hari = date('l', strtotime($tanggal));

$terjemahan_hari = [
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat'
];

$hari_tanggal = $terjemahan_hari[$nama_hari] ?? '';

if (!in_array($hari_tanggal, $hari_aktif, true)) {
    $pesan = "Tanggal yang dipilih merupakan hari libur Madin.";
    $jenis_pesan = "error";
}

// SIMPAN ABSENSI
if (isset($_POST['simpan_absensi'])) {

    $tanggal_simpan = $_POST['tanggal'];
    $id_kelas_simpan = (int) $_POST['id_kelas'];
    $absensi = $_POST['status'] ?? [];

    $hari_simpan = $terjemahan_hari[
        date('l', strtotime($tanggal_simpan))
    ] ?? '';

    if (!in_array($hari_simpan, $hari_aktif, true)) {

        $pesan = "Tidak dapat mengisi absensi pada hari libur.";
        $jenis_pesan = "error";

    } else {

        mysqli_begin_transaction($koneksi);

        try {

            foreach ($absensi as $id_santri => $status) {

                $id_santri = (int) $id_santri;

                $status_valid = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

                if (!in_array($status, $status_valid, true)) {
                    throw new Exception("Status absensi tidak valid.");
                }

                // Pastikan santri berasal dari kelas yang dipilih
                $cek = mysqli_prepare(
                    $koneksi,
                    "SELECT id_santri FROM santri
                     WHERE id_santri=? AND id_kelas=?"
                );

                mysqli_stmt_bind_param(
                    $cek,
                    "ii",
                    $id_santri,
                    $id_kelas_simpan
                );

                mysqli_stmt_execute($cek);

                $hasil_cek = mysqli_stmt_get_result($cek);

                if (mysqli_num_rows($hasil_cek) == 0) {
                    throw new Exception("Data santri tidak ditemukan.");
                }

                // Simpan absensi tanpa menghubungkan jadwal tertentu
                $cek_absen = mysqli_prepare(
                    $koneksi,
                    "SELECT id_absensi FROM absensi_santri
                     WHERE id_santri=?
                     AND id_jadwal IS NULL
                     AND tanggal=?"
                );

                mysqli_stmt_bind_param(
                    $cek_absen,
                    "is",
                    $id_santri,
                    $tanggal_simpan
                );

                mysqli_stmt_execute($cek_absen);

                $hasil_absen = mysqli_stmt_get_result($cek_absen);
                $data_absen = mysqli_fetch_assoc($hasil_absen);

                if ($data_absen) {

                    $stmt = mysqli_prepare(
                        $koneksi,
                        "UPDATE absensi_santri
                         SET status=?, waktu_absen=CURTIME()
                         WHERE id_absensi=?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "si",
                        $status,
                        $data_absen['id_absensi']
                    );

                } else {

                    $stmt = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO absensi_santri
                         (id_santri, id_jadwal, tanggal, waktu_absen, status)
                         VALUES (?, NULL, ?, CURTIME(), ?)"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "iss",
                        $id_santri,
                        $tanggal_simpan,
                        $status
                    );
                }

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Gagal menyimpan absensi santri.");
                }
            }

            mysqli_commit($koneksi);

            header(
                "Location: absensi.php?id_kelas=" .
                $id_kelas_simpan .
                "&tanggal=" .
                urlencode($tanggal_simpan) .
                "&status=berhasil"
            );

            exit;

        } catch (Exception $e) {

            mysqli_rollback($koneksi);

            $pesan = $e->getMessage();
            $jenis_pesan = "error";
        }
    }
}

// PESAN SETELAH SIMPAN
if (isset($_GET['status']) && $_GET['status'] == 'berhasil') {
    $pesan = "Absensi santri berhasil disimpan.";
    $jenis_pesan = "success";
}

// DATA KELAS
$data_kelas = mysqli_query(
    $koneksi,
    "SELECT * FROM kelas ORDER BY nama_kelas"
);

// DATA SANTRI DAN STATUS ABSENSI
$data_santri = false;

if ($id_kelas > 0) {

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT
            s.id_santri,
            s.nis,
            s.nama,
            a.status
         FROM santri s
         LEFT JOIN absensi_santri a
            ON s.id_santri = a.id_santri
            AND a.tanggal = ?
            AND a.id_jadwal IS NULL
         WHERE s.id_kelas = ?
         ORDER BY s.nama ASC"
    );

    mysqli_stmt_bind_param($stmt, "si", $tanggal, $id_kelas);
    mysqli_stmt_execute($stmt);

    $data_santri = mysqli_stmt_get_result($stmt);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Absensi Santri</title>

<link rel="stylesheet" href="../assets/css/admin.css">

<style>
.absensi-filter {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: end;
}

.absensi-filter .form-group {
    flex: 1;
    min-width: 180px;
}

.absensi-filter label,
.form-absensi label {
    display: block;
    margin-bottom: 7px;
    font-weight: 600;
}

.absensi-filter input,
.absensi-filter select,
.form-absensi select {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-sizing: border-box;
}

.tabel-absensi {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.tabel-absensi th,
.tabel-absensi td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

.tabel-absensi th {
    background: #edf5ef;
    color: #245c3c;
}

.tabel-absensi select {
    min-width: 110px;
}

.pesan-absensi {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.pesan-absensi.success {
    background: #e5f5e9;
    color: #24633a;
}

.pesan-absensi.error {
    background: #fde9e9;
    color: #a52c2c;
}

.tombol-simpan {
    background: #246b45;
    color: white;
    border: none;
    padding: 12px 22px;
    border-radius: 8px;
    cursor: pointer;
    margin-top: 15px;
}

.status-keterangan {
    font-size: 13px;
    color: #777;
    margin-top: 10px;
}

@media(max-width:700px) {
    .tabel-absensi {
        min-width: 650px;
    }

    .tabel-wrapper {
        overflow-x: auto;
    }
}
</style>
</head>

<body>

<div class="main-content">

    <div class="topbar">
        <h2>Absensi Santri</h2>
        <a href="dashboard.php">Dashboard</a>
    </div>

    <?php if ($pesan): ?>
        <div class="pesan-absensi <?= $jenis_pesan; ?>">
            <?= htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <!-- PILIH KELAS DAN TANGGAL -->
    <div class="card">

        <h3>Pilih Kelas dan Tanggal</h3>

        <form method="GET" class="absensi-filter">

            <div class="form-group">
                <label>Kelas</label>

                <select name="id_kelas" required>
                    <option value="">Pilih Kelas</option>

                    <?php while ($k = mysqli_fetch_assoc($data_kelas)): ?>

                        <option value="<?= $k['id_kelas']; ?>"
                            <?= $id_kelas == $k['id_kelas'] ? 'selected' : ''; ?>>

                            <?= htmlspecialchars($k['nama_kelas']); ?>

                        </option>

                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Tanggal Absensi</label>

                <input
                    type="date"
                    name="tanggal"
                    value="<?= htmlspecialchars($tanggal); ?>"
                    required
                >
            </div>

            <button type="submit" class="tombol-simpan">
                Tampilkan Santri
            </button>

        </form>

        <p class="status-keterangan">
            Hari aktif: Sabtu, Minggu, Selasa, Rabu, dan Kamis.
            Senin dan Jumat libur.
        </p>

    </div>

    <!-- DAFTAR ABSENSI -->
    <?php if ($id_kelas > 0 && in_array($hari_tanggal, $hari_aktif, true)): ?>

        <div class="card">

            <h3>Daftar Kehadiran Santri</h3>

            <form method="POST" class="form-absensi">

                <input type="hidden" name="id_kelas"
                       value="<?= $id_kelas; ?>">

                <input type="hidden" name="tanggal"
                       value="<?= htmlspecialchars($tanggal); ?>">

                <div class="tabel-wrapper">

                    <table class="tabel-absensi">

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIS</th>
                                <th>Nama Santri</th>
                                <th>Status Kehadiran</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($data_santri && mysqli_num_rows($data_santri) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($s = mysqli_fetch_assoc($data_santri)): ?>

                                <tr>

                                    <td><?= $no++; ?></td>

                                    <td><?= htmlspecialchars($s['nis']); ?></td>

                                    <td><?= htmlspecialchars($s['nama']); ?></td>

                                    <td>

                                        <select name="status[<?= $s['id_santri']; ?>]"
                                                required>

                                            <?php
                                            $status_sekarang = $s['status'] ?? 'Hadir';

                                            $pilihan_status = [
                                                'Hadir',
                                                'Izin',
                                                'Sakit',
                                                'Alpa'
                                            ];
                                            ?>

                                            <?php foreach ($pilihan_status as $status): ?>

                                                <option value="<?= $status; ?>"
                                                    <?= $status_sekarang == $status ? 'selected' : ''; ?>>

                                                    <?= $status; ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4">
                                    Belum ada santri di kelas ini.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <?php if ($data_santri && mysqli_num_rows($data_santri) > 0): ?>

                    <button type="submit"
                            name="simpan_absensi"
                            class="tombol-simpan">

                        Simpan Absensi

                    </button>

                <?php endif; ?>

            </form>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
