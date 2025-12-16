<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('dosen')) {
    redirectToDashboard();
}

$nidn = $_SESSION['nidn'];
$nama = $_SESSION['nama'];
$dosen = getDosenByNidn($nidn);

$tahun_akademik = getTahunAkademik();

$query = "SELECT COUNT(*) as total FROM mata_kuliah WHERE dosen_pengampu = '$nidn'";
$stats['total_mk'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(DISTINCT k.mahasiswa_nim) as total 
          FROM krs k
          JOIN krs_detail kd ON k.id = kd.krs_id
          JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
          WHERE mk.dosen_pengampu = '$nidn'
          AND k.status = 'disetujui'
          AND k.tahun_akademik = '$tahun_akademik'";
$stats['total_mhs'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM tugas WHERE dosen_nidn = '$nidn' AND deadline > NOW()";
$stats['tugas_aktif'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM submission_tugas st
          JOIN tugas t ON st.tugas_id = t.id
          WHERE t.dosen_nidn = '$nidn' AND st.nilai IS NULL";
$stats['submission_pending'] = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT mk.*, 
          (SELECT COUNT(DISTINCT k.mahasiswa_nim) 
           FROM krs k
           JOIN krs_detail kd ON k.id = kd.krs_id
           WHERE kd.mata_kuliah_id = mk.id 
           AND k.status = 'disetujui'
           AND k.tahun_akademik = '$tahun_akademik') as jumlah_mhs
          FROM mata_kuliah mk
          WHERE mk.dosen_pengampu = '$nidn'
          ORDER BY mk.semester";
$mata_kuliah_list = $conn->query($query);

$hari = formatHari(date('l'));
$query = "SELECT jk.*, mk.nama_mk, mk.kode_mk
          FROM jadwal_kuliah jk
          JOIN mata_kuliah mk ON jk.mata_kuliah_id = mk.id
          WHERE jk.dosen_nidn = '$nidn'
          AND jk.hari = '$hari'
          AND jk.tahun_akademik = '$tahun_akademik'
          ORDER BY jk.jam_mulai";
$jadwal_hari_ini = $conn->query($query);

$unread_notif = getUnreadNotifikasi($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen - SIAKAD D3 TI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo usu.png" alt="Logo USU">
                <h3>SIAKAD D3 TI</h3>
                <p>Dosen</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_dosen.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="dosen_matakuliah.php"><i class="fas fa-book"></i> Mata Kuliah</a></li>
                <li><a href="dosen_nilai.php"><i class="fas fa-chart-line"></i> Input Nilai</a></li>
                <li><a href="dosen_absensi.php"><i class="fas fa-calendar-check"></i> Kelola Absensi</a></li>
                <li><a href="dosen_tugas.php"><i class="fas fa-tasks"></i> Kelola Tugas</a></li>
                <li><a href="dosen_mahasiswa.php"><i class="fas fa-users"></i> Data Mahasiswa</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Dashboard Dosen</h2>
                <div class="topbar-right">
                    <a href="../notifikasi.php" class="notification-icon" style="text-decoration:none; color:inherit;">
                        <i class="fas fa-bell"></i>
                    <?php if ($unread_notif > 0): ?>
                        <span class="notification-badge"><?= $unread_notif ?></span>
                    <?php endif; ?>
                        </a>
                    <div class="user-info">
                        <div class="user-avatar"><?= strtoupper(substr($nama, 0, 1)) ?></div>
                        <div>
                            <div class="user-name"><?= $nama ?></div>
                            <div style="font-size: 12px; color: #6c757d;"><?= $nidn ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php showAlert(); ?>
                
                <div style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 30px; border-radius: 12px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 10px;">Selamat Datang, <?= $nama ?>!</h3>
                    <p style="opacity: 0.9;">NIDN: <?= $nidn ?> | Bidang Keahlian: <?= $dosen['bidang_keahlian'] ?></p>
                </div>
                
                <div class="card-grid">
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon primary">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['total_mk'] ?></h3>
                                <p>Mata Kuliah Diampu</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon success">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['total_mhs'] ?></h3>
                                <p>Total Mahasiswa</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon info">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['tugas_aktif'] ?></h3>
                                <p>Tugas Aktif</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon warning">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['submission_pending'] ?></h3>
                                <p>Perlu Penilaian</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="table-container">
                        <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                            <i class="fas fa-chalkboard-teacher"></i> Jadwal Mengajar Hari Ini (<?= $hari ?>)
                        </h3>
                        <?php if ($jadwal_hari_ini->num_rows > 0): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Mata Kuliah</th>
                                        <th>Waktu</th>
                                        <th>Ruangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($j = $jadwal_hari_ini->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <strong><?= $j['kode_mk'] ?></strong><br>
                                                <small><?= $j['nama_mk'] ?></small>
                                            </td>
                                            <td><?= substr($j['jam_mulai'], 0, 5) ?> - <?= substr($j['jam_selesai'], 0, 5) ?></td>
                                            <td><?= $j['ruangan'] ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted text-center">Tidak ada jadwal mengajar hari ini</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="table-container">
                        <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                            <i class="fas fa-book-open"></i> Mata Kuliah yang Diampu
                        </h3>
                        <?php if ($mata_kuliah_list->num_rows > 0): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Kode MK</th>
                                        <th>Nama Mata Kuliah</th>
                                        <th>SKS</th>
                                        <th>Mahasiswa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($mk = $mata_kuliah_list->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $mk['kode_mk'] ?></td>
                                            <td><?= $mk['nama_mk'] ?></td>
                                            <td><?= $mk['sks'] ?></td>
                                            <td><?= $mk['jumlah_mhs'] ?> orang</td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted text-center">Belum ada mata kuliah yang diampu</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>