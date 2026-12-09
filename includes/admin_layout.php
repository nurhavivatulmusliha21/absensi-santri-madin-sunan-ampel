
<?php
function admin_header($judul) {
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul); ?> - Madin Absensi</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
    <aside class="sidebar">
        <h2>Madin Absensi</h2>
        <p>Panel Administrator</p>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="santri.php">Data Santri</a>
            <a href="guru.php">Data Guru</a>
            <a href="kelas.php">Data Kelas</a>
            <a href="mapel.php">Mata Pelajaran</a>
            <a href="jadwal.php">Jadwal Madrasah</a>
            <a href="absensi.php">Absensi Santri</a>
            <a href="jurnal.php">Jurnal Pembelajaran</a>
            <a href="absensi_guru.php">Absensi Guru</a>
            <a href="pengganti.php">Guru Pengganti</a>
            <a href="laporan.php">Laporan</a>
            <a href="../index.php">Lihat Website</a>
            <a href="../auth/logout.php">Keluar</a>
        </nav>
    </aside>

    <main class="main-content">
        <h1><?= htmlspecialchars($judul); ?></h1>
<?php
}

function admin_footer() {
?>
    </main>
</div>
</body>
</html>
<?php
}
?>
