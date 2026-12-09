
<?php
include "../config/koneksi.php";
$pesan = "";

if (isset($_POST['simpan'])) {
    $id_jadwal = (int) $_POST['id_jadwal'];
    $tanggal = $_POST['tanggal'];
    $materi = trim($_POST['materi']);
    $keterangan = trim($_POST['keterangan']);
    $ttd = $_POST['tanda_tangan'];

    $cek = mysqli_prepare($koneksi,
        "SELECT id_guru FROM jadwal WHERE id_jadwal=?");
    mysqli_stmt_bind_param($cek, "i", $id_jadwal);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);
    $jadwal = mysqli_fetch_assoc($hasil);

    if (!$jadwal) {
        $pesan = "Jadwal tidak ditemukan.";
    } elseif ($materi === "") {
        $pesan = "Materi pembelajaran harus diisi.";
    } elseif (!preg_match('/^data:image\/png;base64,/', $ttd)) {
        $pesan = "Tanda tangan harus dibuat terlebih dahulu.";
    } else {
        $id_guru = (int) $jadwal['id_guru'];

        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO jurnal
            (id_jadwal, id_guru, tanggal, materi, keterangan, tanda_tangan)
            VALUES (?, ?, ?, ?, ?, ?)");

        mysqli_stmt_bind_param(
            $stmt, "iissss",
            $id_jadwal, $id_guru, $tanggal, $materi, $keterangan, $ttd
        );

        $pesan = mysqli_stmt_execute($stmt)
            ? "Jurnal pembelajaran berhasil disimpan."
            : "Gagal menyimpan jurnal.";
    }
}

$jadwal = mysqli_query($koneksi,
    "SELECT j.id_jadwal, j.hari, j.jam_mulai,
    k.nama_kelas, m.nama_mapel, u.nama AS nama_guru
    FROM jadwal j
    JOIN kelas k ON j.id_kelas=k.id_kelas
    JOIN mapel m ON j.id_mapel=m.id_mapel
    JOIN users u ON j.id_guru=u.id_user
    ORDER BY j.hari, j.jam_mulai");

$data = mysqli_query($koneksi,
    "SELECT j.*, u.nama AS nama_guru,
    k.nama_kelas, m.nama_mapel
    FROM jurnal j
    JOIN users u ON j.id_guru=u.id_user
    JOIN jadwal d ON j.id_jadwal=d.id_jadwal
    JOIN kelas k ON d.id_kelas=k.id_kelas
    JOIN mapel m ON d.id_mapel=m.id_mapel
    ORDER BY j.tanggal DESC, j.id_jurnal DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Jurnal Pembelajaran</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
#areaTtd {
    border: 2px solid #aaa;
    background: white;
    width: 100%;
    max-width: 500px;
    height: 180px;
    touch-action: none;
}
</style>
</head>
<body>
<div class="main-content">
    <div class="topbar">
        <h2>Jurnal Pembelajaran</h2>
        <a href="dashboard.php">Dashboard</a>
    </div>

    <?php if ($pesan): ?>
        <p><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <div class="card">
        <h3>Isi Jurnal Pembelajaran</h3>

        <form method="POST" onsubmit="return siapkanTtd()">
            <label>Jadwal Pelajaran</label>
            <select name="id_jadwal" required>
                <option value="">Pilih jadwal</option>
                <?php while($j=mysqli_fetch_assoc($jadwal)): ?>
                    <option value="<?= $j['id_jadwal'] ?>">
                        <?= htmlspecialchars($j['hari'].' - '.$j['nama_kelas'].' - '.$j['nama_mapel'].' - '.$j['nama_guru']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Tanggal</label>
            <input type="date" name="tanggal"
                value="<?= date('Y-m-d') ?>" required>

            <label>Materi Pembelajaran</label>
            <textarea name="materi" required></textarea>

            <label>Keterangan</label>
            <textarea name="keterangan"></textarea>

            <label>Tanda Tangan Guru</label>
            <canvas id="areaTtd" width="500" height="180"></canvas>
            <input type="hidden" name="tanda_tangan" id="tanda_tangan">

            <br>
            <button type="button" onclick="hapusTtd()">Hapus Tanda Tangan</button>
            <button type="submit" name="simpan">Simpan Jurnal</button>
        </form>
    </div>

    <div class="card">
        <h3>Riwayat Jurnal</h3>
        <table>
            <tr>
                <th>No</th><th>Tanggal</th><th>Kelas</th>
                <th>Pelajaran</th><th>Guru</th><th>Materi</th><th>Tanda Tangan</th>
            </tr>
            <?php $no=1; while($r=mysqli_fetch_assoc($data)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($r['tanggal']) ?></td>
                <td><?= htmlspecialchars($r['nama_kelas']) ?></td>
                <td><?= htmlspecialchars($r['nama_mapel']) ?></td>
                <td><?= htmlspecialchars($r['nama_guru']) ?></td>
                <td><?= nl2br(htmlspecialchars($r['materi'])) ?></td>
                <td>
                    <?php if ($r['tanda_tangan']): ?>
                        <img src="<?= htmlspecialchars($r['tanda_tangan']) ?>"
                            alt="Tanda tangan" width="100">
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<script>
const canvas = document.getElementById("areaTtd");
const ctx = canvas.getContext("2d");
let menggambar = false;
let terisi = false;

function posisi(e) {
    const rect = canvas.getBoundingClientRect();
    return {
        x: (e.clientX - rect.left) * canvas.width / rect.width,
        y: (e.clientY - rect.top) * canvas.height / rect.height
    };
}

canvas.addEventListener("pointerdown", e => {
    menggambar = true;
    terisi = true;
    const p = posisi(e);
    ctx.beginPath();
    ctx.moveTo(p.x, p.y);
    canvas.setPointerCapture(e.pointerId);
});

canvas.addEventListener("pointermove", e => {
    if (!menggambar) return;
    const p = posisi(e);
    ctx.lineWidth = 2;
    ctx.lineCap = "round";
    ctx.strokeStyle = "#111";
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
});

canvas.addEventListener("pointerup", () => menggambar = false);
canvas.addEventListener("pointercancel", () => menggambar = false);

function hapusTtd() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    terisi = false;
}

function siapkanTtd() {
    if (!terisi) {
        alert("Silakan buat tanda tangan terlebih dahulu.");
        return false;
    }
    document.getElementById("tanda_tangan").value =
        canvas.toDataURL("image/png");
    return true;
}
</script>
</body>
</html>
