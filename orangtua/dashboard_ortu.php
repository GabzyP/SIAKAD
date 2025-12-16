<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('orang_tua')) {
    redirectToDashboard();
}

$ortu_id = $_SESSION['ortu_id'];
$nama = $_SESSION['nama'];

$query = "SELECT m.*, p.nama_prodi 
          FROM mahasiswa m
          JOIN prodi p ON m.prodi_id = p.id
          WHERE m.orang_tua_id = $ortu_id";
$anak = $conn->query($query)->fetch_assoc();

if ($anak) {
    $nim = $anak['nim'];
    $tahun_akademik = getTahunAkademik();
    
    $query = "SELECT ipk, ips FROM khs WHERE mahasiswa_nim = '$nim' ORDER BY semester DESC LIMIT 1";
    $result = $conn->query($query);
    if ($result->num_rows > 0) {
        $khs_data = $result->fetch_assoc();
        $ipk = $khs_data['ipk'];
        $ips = $khs_data['ips'];
    } else {
        $ipk = 0.00;
        $ips = 0.00;
    }
    
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as alpha
              FROM absensi 
              WHERE mahasiswa_nim = '$nim'";
    $result = $conn->query($query);
    $absen_data = $result->fetch_assoc();
    $persentase_hadir = $absen_data['total'] > 0 ? round(($absen_data['hadir'] / $absen_data['total']) * 100) : 0;
    
    $query = "SELECT SUM(mk.sks) as total_sks 
              FROM krs k
              JOIN krs_detail kd ON k.id = kd.krs_id
              JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
              WHERE k.mahasiswa_nim = '$nim' 
              AND k.tahun_akademik = '$tahun_akademik'
              AND k.status = 'disetujui'";
    $result = $conn->query($query);
    $sks_semester = $result->fetch_assoc()['total_sks'] ?? 0;
    
    $query = "SELECT mk.kode_mk, mk.nama_mk, mk.sks,
                     AVG(n.nilai) as rata_nilai
              FROM krs k
              JOIN krs_detail kd ON k.id = kd.krs_id
              JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
              LEFT JOIN nilai n ON mk.id = n.mata_kuliah_id AND n.mahasiswa_nim = '$nim'
              WHERE k.mahasiswa_nim = '$nim'
              AND k.tahun_akademik = '$tahun_akademik'
              AND k.status = 'disetujui'
              GROUP BY mk.id
              ORDER BY mk.kode_mk";
    $nilai_mk = $conn->query($query);
    
    $query = "SELECT mk.kode_mk, mk.nama_mk,
                     COUNT(a.id) as total_pertemuan,
                     SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                     SUM(CASE WHEN a.status = 'alpha' THEN 1 ELSE 0 END) as alpha
              FROM krs k
              JOIN krs_detail kd ON k.id = kd.krs_id
              JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
              LEFT JOIN absensi a ON mk.id = a.mata_kuliah_id AND a.mahasiswa_nim = '$nim'
              WHERE k.mahasiswa_nim = '$nim'
              AND k.tahun_akademik = '$tahun_akademik'
              AND k.status = 'disetujui'
              GROUP BY mk.id
              HAVING total_pertemuan > 0
              ORDER BY mk.kode_mk";
    $kehadiran_mk = $conn->query($query);
}

$unread_notif = getUnreadNotifikasi($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Orang Tua - SIAKAD D3 TI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo usu.png" alt="Logo USU">
                <h3>SIAKAD D3 TI</h3>
                <p>Orang Tua</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_ortu.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="ortu_nilai.php"><i class="fas fa-chart-line"></i> Nilai Anak</a></li>
                <li><a href="ortu_kehadiran.php"><i class="fas fa-calendar-check"></i> Kehadiran Anak</a></li>
                <li><a href="ortu_khs.php"><i class="fas fa-file-alt"></i> KHS Anak</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Dashboard Orang Tua</h2>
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
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php showAlert(); ?>
                
                <?php if ($anak): ?>
                    <div style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 30px; border-radius: 12px; margin-bottom: 30px;">
                        <h3 style="margin-bottom: 15px;">Monitoring Perkembangan Akademik</h3>
                        <div style="background: rgba(255,255,255,0.2); padding: 20px; border-radius: 8px;">
                            <h4 style="margin-bottom: 10px;"><?= $anak['nama'] ?></h4>
                            <p style="opacity: 0.9; margin-bottom: 5px;">NIM: <?= $anak['nim'] ?></p>
                            <p style="opacity: 0.9; margin-bottom: 5px;">Program Studi: <?= $anak['nama_prodi'] ?></p>
                            <p style="opacity: 0.9;">Semester: <?= $anak['semester_aktif'] ?> | Angkatan: <?= $anak['angkatan'] ?></p>
                        </div>
                    </div>
                    
                    <div class="card-grid">
                        <div class="card">
                            <div class="stat-card">
                                <div class="stat-icon success">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?= number_format($ipk, 2) ?></h3>
                                    <p>IPK (Indeks Prestasi Kumulatif)</p>
                                </div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="stat-card">
                                <div class="stat-icon info">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?= number_format($ips, 2) ?></h3>
                                    <p>IPS Semester Ini</p>
                                </div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="stat-card">
                                <div class="stat-icon <?= $persentase_hadir >= 75 ? 'success' : 'danger' ?>">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?= $persentase_hadir ?>%</h3>
                                    <p>Tingkat Kehadiran</p>
                                </div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="stat-card">
                                <div class="stat-icon primary">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?= $sks_semester ?></h3>
                                    <p>SKS Semester Ini</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($persentase_hadir < 75): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Peringatan:</strong> Tingkat kehadiran anak Anda di bawah 75%. Silakan hubungi dosen wali untuk informasi lebih lanjut.
                        </div>
                    <?php endif; ?>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="table-container">
                            <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                                <i class="fas fa-chart-bar"></i> Nilai Per Mata Kuliah
                            </h3>
                            <?php if ($nilai_mk->num_rows > 0): ?>
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Kode MK</th>
                                            <th>Mata Kuliah</th>
                                            <th>SKS</th>
                                            <th>Nilai Rata-rata</th>
                                            <th>Grade</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($n = $nilai_mk->fetch_assoc()): 
                                            $rata = $n['rata_nilai'] ?? 0;
                                            $huruf = getNilaiHuruf($rata);
                                            $badge_class = $huruf == 'A' ? 'success' : ($huruf == 'B' ? 'info' : ($huruf == 'C' ? 'warning' : 'danger'));
                                        ?>
                                            <tr>
                                                <td><?= $n['kode_mk'] ?></td>
                                                <td><?= $n['nama_mk'] ?></td>
                                                <td><?= $n['sks'] ?></td>
                                                <td><?= number_format($rata, 2) ?></td>
                                                <td><span class="badge badge-<?= $badge_class ?>"><?= $huruf ?></span></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="text-muted text-center">Belum ada nilai yang diinput</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="table-container">
                            <h3 style="margin-bottom: 20px; color: var(--info-color);">
                                <i class="fas fa-calendar-check"></i> Kehadiran Per Mata Kuliah
                            </h3>
                            <?php if ($kehadiran_mk->num_rows > 0): ?>
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Kode MK</th>
                                            <th>Mata Kuliah</th>
                                            <th>Hadir</th>
                                            <th>Alpha</th>
                                            <th>%</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($k = $kehadiran_mk->fetch_assoc()): 
                                            $persen = round(($k['hadir'] / $k['total_pertemuan']) * 100);
                                            $badge_class = $persen >= 75 ? 'success' : 'danger';
                                        ?>
                                            <tr>
                                                <td><?= $k['kode_mk'] ?></td>
                                                <td><?= $k['nama_mk'] ?></td>
                                                <td><?= $k['hadir'] ?>/<?= $k['total_pertemuan'] ?></td>
                                                <td><?= $k['alpha'] ?></td>
                                                <td><span class="badge badge-<?= $badge_class ?>"><?= $persen ?>%</span></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="text-muted text-center">Belum ada data kehadiran</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Belum ada data mahasiswa yang terhubung dengan akun Anda. Silakan hubungi admin untuk menghubungkan data.
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>