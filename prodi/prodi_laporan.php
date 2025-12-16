<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'prodi') {
    header("Location: ../index.php"); exit;
}

$nama_prodi = $_SESSION['nama'];
$prodi_id = $_SESSION['prodi_id'];

$list_mk = $conn->query("SELECT id, kode_mk, nama_mk FROM mata_kuliah WHERE prodi_id = '$prodi_id' ORDER BY semester ASC");
$list_angkatan = $conn->query("SELECT DISTINCT angkatan FROM mahasiswa WHERE prodi_id = '$prodi_id' ORDER BY angkatan DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pusat Laporan - SIAKAD</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo usu.png" alt="Logo USU">
                <h3>SIAKAD D3 TI</h3>
                <p>Program Studi</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_prodi.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="prodi_krs.php"><i class="fas fa-check-double"></i> Validasi KRS</a></li>
                <li><a href="prodi_kurikulum.php"><i class="fas fa-book"></i> Kurikulum & MK</a></li>
                <li><a href="prodi_dosen.php"><i class="fas fa-chalkboard-teacher"></i> Data Dosen</a></li>
                <li><a href="prodi_mahasiswa.php"><i class="fas fa-user-graduate"></i> Data Mahasiswa</a></li>
                <li><a href="prodi_relasi.php"><i class="fas fa-users"></i> Relasi Ortu</a></li>
                <li><a href="prodi_laporan.php" class="active"><i class="fas fa-print"></i> Laporan</a></li>
                <li><a href="prodi_validasi_prestasi.php"><i class="fas fa-trophy"></i> Validasi Prestasi</a></li>
                <li><a href="../logout.php" onclick="return confirm('Logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Pusat Laporan Akademik</h2>
                <div class="topbar-right">
                    <div class="user-info"><div class="user-name"><?= $nama_prodi ?></div></div>
                </div>
            </div>

            <div class="content-area">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    
                    <div class="card">
                        <h3><i class="fas fa-calendar-check"></i> Laporan Kehadiran</h3>
                        <p class="text-muted">Cetak rekap absensi per Mata Kuliah.</p>
                        <form action="cetak_absensi.php" method="GET" target="_blank">
                            <div class="form-group">
                                <label>Pilih Mata Kuliah:</label>
                                <select name="id_mk" class="form-control" required>
                                    <option value="">-- Pilih MK --</option>
                                    <?php 
                                    $list_mk->data_seek(0);
                                    while($mk = $list_mk->fetch_assoc()): 
                                    ?>
                                        <option value="<?= $mk['id'] ?>"><?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-print"></i> Cetak Laporan</button>
                        </form>
                    </div>

                    <div class="card">
                        <h3><i class="fas fa-exclamation-triangle"></i> Early Warning System</h3>
                        <p class="text-muted">Deteksi mahasiswa berisiko (IPK Rendah / Jarang Hadir).</p>
                        <form action="cetak_ews.php" method="GET" target="_blank">
                            <div class="form-group">
                                <label>Filter Angkatan:</label>
                                <select name="angkatan" class="form-control">
                                    <option value="all">Semua Angkatan</option>
                                    <?php 
                                    $list_angkatan->data_seek(0);
                                    while($a = $list_angkatan->fetch_assoc()): 
                                    ?>
                                        <option value="<?= $a['angkatan'] ?>"><?= $a['angkatan'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-danger"><i class="fas fa-search"></i> Analisis Risiko</button>
                        </form>
                    </div>

                </div>
            </div>
        </main>
    </div>
</body>
</html>