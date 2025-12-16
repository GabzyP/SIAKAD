<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('prodi')) {
    redirectToDashboard();
}

$prodi_id = 1;
$tahun_akademik = getTahunAkademik();

$query = "SELECT COUNT(*) as total FROM mahasiswa WHERE prodi_id = $prodi_id AND status = 'aktif'";
$stats['total_mhs'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM dosen WHERE prodi_id = $prodi_id";
$stats['total_dosen'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM mata_kuliah WHERE prodi_id = $prodi_id";
$stats['total_mk'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM krs WHERE status = 'diajukan'";
$stats['krs_pending'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT k.*, m.nama, m.nim, m.semester_aktif
          FROM krs k
          JOIN mahasiswa m ON k.mahasiswa_nim = m.nim
          WHERE k.status = 'diajukan'
          ORDER BY k.tanggal_pengajuan DESC
          LIMIT 10";
$krs_pending = $conn->query($query);

$query = "SELECT semester_aktif, COUNT(*) as jumlah
          FROM mahasiswa 
          WHERE prodi_id = $prodi_id AND status = 'aktif'
          GROUP BY semester_aktif
          ORDER BY semester_aktif";
$mhs_per_semester = $conn->query($query);

$unread_notif = getUnreadNotifikasi($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Program Studi - SIAKAD D3 TI</title>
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
                <li><a href="dashboard_prodi.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="prodi_krs.php"><i class="fas fa-check-double"></i> Validasi KRS</a></li>
                <li><a href="prodi_kurikulum.php"><i class="fas fa-book"></i> Kurikulum & MK</a></li>
                <li><a href="prodi_dosen.php"><i class="fas fa-chalkboard-teacher"></i> Data Dosen</a></li>
                <li><a href="prodi_mahasiswa.php"><i class="fas fa-user-graduate"></i> Data Mahasiswa</a></li>
                <li><a href="prodi_relasi.php"><i class="fas fa-users"></i> Relasi Ortu</a></li>
                <li><a href="prodi_validasi_prestasi.php"><i class="fas fa-trophy"></i> Validasi Prestasi</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Dashboard Program Studi</h2>
                <div class="topbar-right">
                    <a href="../notifikasi.php" class="notification-icon" style="text-decoration:none; color:inherit;">
                        <i class="fas fa-bell"></i>
                        <?php if ($unread_notif > 0): ?>
                            <span class="notification-badge"><?= $unread_notif ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="user-info">
                        <div class="user-avatar">PS</div>
                        <div>
                            <div class="user-name">Program Studi</div>
                            <div style="font-size: 12px; color: #6c757d;">D3 Teknik Informatika</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php showAlert(); ?>
                
                <div style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 30px; border-radius: 12px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 10px;">Dashboard Program Studi</h3>
                    <p style="opacity: 0.9;">D3 Teknik Informatika - Vokasi USU</p>
                    <p style="opacity: 0.9;">Tahun Akademik: <?= $tahun_akademik ?></p>
                </div>
                
                <div class="card-grid">
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon primary">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['total_mhs'] ?></h3>
                                <p>Total Mahasiswa Aktif</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon success">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['total_dosen'] ?></h3>
                                <p>Total Dosen</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon info">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['total_mk'] ?></h3>
                                <p>Mata Kuliah</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon warning">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['krs_pending'] ?></h3>
                                <p>KRS Menunggu Persetujuan</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="table-container">
                        <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                            <i class="fas fa-clipboard-check"></i> KRS Menunggu Persetujuan
                        </h3>
                        <?php if ($krs_pending->num_rows > 0): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>NIM</th>
                                        <th>Nama</th>
                                        <th>Semester</th>
                                        <th>SKS</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($k = $krs_pending->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $k['nim'] ?></td>
                                            <td><?= $k['nama'] ?></td>
                                            <td><?= $k['semester_aktif'] ?></td>
                                            <td><?= $k['total_sks'] ?> SKS</td>
                                            <td>
                                                <a href="modules/krs/prodi_krs.php?id=<?= $k['id'] ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i> Review
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted text-center">Tidak ada KRS yang menunggu persetujuan</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="table-container">
                        <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                            <i class="fas fa-chart-bar"></i> Mahasiswa Per Semester
                        </h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Semester</th>
                                    <th>Jumlah Mahasiswa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total = 0;
                                while ($s = $mhs_per_semester->fetch_assoc()): 
                                    $total += $s['jumlah'];
                                ?>
                                    <tr>
                                        <td>Semester <?= $s['semester_aktif'] ?></td>
                                        <td><?= $s['jumlah'] ?> orang</td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr style="font-weight: bold; background: var(--light-color);">
                                    <td>Total</td>
                                    <td><?= $total ?> orang</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>