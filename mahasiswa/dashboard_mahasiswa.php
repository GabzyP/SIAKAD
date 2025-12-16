<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('mahasiswa')) {
    redirectToDashboard();
}

$nim = $_SESSION['nim'];
$nama = $_SESSION['nama'];

$mahasiswa = getMahasiswaByNim($nim);

$stats = [];

$tahun_akademik = getTahunAkademik();
$query = "SELECT SUM(mk.sks) as total_sks 
          FROM krs k
          JOIN krs_detail kd ON k.id = kd.krs_id
          JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
          WHERE k.mahasiswa_nim = '$nim' 
          AND k.tahun_akademik = '$tahun_akademik'
          AND k.status = 'disetujui'";
$result = $conn->query($query);
$stats['sks_semester'] = $result->fetch_assoc()['total_sks'] ?? 0;

$query = "SELECT ipk FROM khs WHERE mahasiswa_nim = '$nim' ORDER BY semester DESC LIMIT 1";
$result = $conn->query($query);
$stats['ipk'] = $result->num_rows > 0 ? $result->fetch_assoc()['ipk'] : 0.00;

$query = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir
          FROM absensi 
          WHERE mahasiswa_nim = '$nim'";
$result = $conn->query($query);
$absen_data = $result->fetch_assoc();
$stats['kehadiran'] = $absen_data['total'] > 0 ? round(($absen_data['hadir'] / $absen_data['total']) * 100) : 0;

$query = "SELECT COUNT(*) as total 
          FROM tugas t
          JOIN krs_detail kd ON t.mata_kuliah_id = kd.mata_kuliah_id
          JOIN krs k ON kd.krs_id = k.id
          LEFT JOIN submission_tugas st ON t.id = st.tugas_id AND st.mahasiswa_nim = '$nim'
          WHERE k.mahasiswa_nim = '$nim' 
          AND k.status = 'disetujui'
          AND st.id IS NULL
          AND t.deadline > NOW()";
$result = $conn->query($query);
$stats['tugas_pending'] = $result->fetch_assoc()['total'];

$hari = formatHari(date('l'));
$query = "SELECT jk.*, mk.nama_mk, mk.kode_mk, d.nama as nama_dosen
          FROM jadwal_kuliah jk
          JOIN mata_kuliah mk ON jk.mata_kuliah_id = mk.id
          JOIN krs_detail kd ON mk.id = kd.mata_kuliah_id
          JOIN krs k ON kd.krs_id = k.id
          LEFT JOIN dosen d ON jk.dosen_nidn = d.nidn
          WHERE k.mahasiswa_nim = '$nim'
          AND k.status = 'disetujui'
          AND jk.hari = '$hari'
          AND jk.tahun_akademik = '$tahun_akademik'
          ORDER BY jk.jam_mulai";
$jadwal_hari_ini = $conn->query($query);

$query = "SELECT t.*, mk.nama_mk, mk.kode_mk
          FROM tugas t
          JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id
          JOIN krs_detail kd ON mk.id = kd.mata_kuliah_id
          JOIN krs k ON kd.krs_id = k.id
          LEFT JOIN submission_tugas st ON t.id = st.tugas_id AND st.mahasiswa_nim = '$nim'
          WHERE k.mahasiswa_nim = '$nim'
          AND k.status = 'disetujui'
          AND st.id IS NULL
          AND t.deadline > NOW()
          ORDER BY t.deadline ASC
          LIMIT 5";
$tugas_pending = $conn->query($query);

$query = "SELECT * FROM pengumuman 
          WHERE (target_role = 'all' OR target_role = 'mahasiswa')
          AND is_active = 1
          ORDER BY created_at DESC
          LIMIT 3";
$pengumuman = $conn->query($query);

$unread_notif = getUnreadNotifikasi($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa - SIAKAD D3 TI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo usu.png" alt="Logo USU">
                <h3>SIAKAD D3 TI</h3>
                <p>Mahasiswa</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard_mahasiswa.php" class="active"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
                <li><a href="mahasiswa_krs.php"><i class="fas fa-clipboard-list"></i><span>Kartu Rencana Studi</span></a></li>
                <li><a href="mahasiswa_nilai.php"><i class="fas fa-chart-line"></i><span>Nilai & KHS</span></a></li>
                <li><a href="mahasiswa_absensi.php"><i class="fas fa-calendar-check"></i><span>Kehadiran</span></a></li>
                <li><a href="mahasiswa_tugas.php"><i class="fas fa-tasks"></i><span>Tugas Kuliah</span></a></li>
                <li><a href="mahasiswa_jadwal.php"><i class="fas fa-calendar-alt"></i><span>Jadwal Kuliah</span></a></li>
                <li><a href="mahasiswa_profil.php"><i class="fas fa-user-circle"></i><span>Profil</span></a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Dashboard Mahasiswa</h2>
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
                            <div style="font-size: 12px; color: #6c757d;"><?= $nim ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php showAlert(); ?>
                
                <div style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 30px; border-radius: 12px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 10px;">Selamat Datang, <?= $nama ?>!</h3>
                    <p style="opacity: 0.9;">NIM: <?= $nim ?> | Program Studi: <?= $mahasiswa['nama_prodi'] ?></p>
                    <p style="opacity: 0.9;">Semester: <?= $mahasiswa['semester_aktif'] ?> | Angkatan: <?= $mahasiswa['angkatan'] ?></p>
                </div>
                
                <div class="card-grid">
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon primary">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['sks_semester'] ?></h3>
                                <p>SKS Semester Ini</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon success">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= number_format($stats['ipk'], 2) ?></h3>
                                <p>Indeks Prestasi Kumulatif</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon info">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['kehadiran'] ?>%</h3>
                                <p>Tingkat Kehadiran</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="stat-card">
                            <div class="stat-icon warning">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $stats['tugas_pending'] ?></h3>
                                <p>Tugas Pending</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="card">
                        <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                            <i class="fas fa-calendar-day"></i> Jadwal Hari Ini (<?= $hari ?>)
                        </h3>
                        <?php if ($jadwal_hari_ini->num_rows > 0): ?>
                            <div style="max-height: 400px; overflow-y: auto;">
                                <?php while ($j = $jadwal_hari_ini->fetch_assoc()): ?>
                                    <div style="padding: 15px; background: var(--light-color); border-radius: 8px; margin-bottom: 10px;">
                                        <div style="display: flex; justify-content: space-between; align-items: start;">
                                            <div style="flex: 1;">
                                                <h4 style="color: var(--primary-color); margin-bottom: 5px;">
                                                    <?= $j['nama_mk'] ?>
                                                </h4>
                                                <p style="font-size: 12px; color: #6c757d; margin-bottom: 5px;">
                                                    <i class="fas fa-code"></i> <?= $j['kode_mk'] ?>
                                                </p>
                                                <p style="font-size: 12px; color: #6c757d; margin-bottom: 5px;">
                                                    <i class="fas fa-user"></i> <?= $j['nama_dosen'] ?>
                                                </p>
                                                <p style="font-size: 12px; color: #6c757d;">
                                                    <i class="fas fa-door-open"></i> <?= $j['ruangan'] ?>
                                                </p>
                                            </div>
                                            <div style="text-align: right;">
                                                <span class="badge badge-primary">
                                                    <?= substr($j['jam_mulai'], 0, 5) ?> - <?= substr($j['jam_selesai'], 0, 5) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted" style="text-align: center; padding: 20px;">
                                <i class="fas fa-calendar-times"></i><br>
                                Tidak ada jadwal kuliah hari ini
                            </p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card">
                        <h3 style="margin-bottom: 20px; color: var(--warning-color);">
                            <i class="fas fa-clipboard-list"></i> Tugas Yang Harus Dikerjakan
                        </h3>
                        <?php if ($tugas_pending->num_rows > 0): ?>
                            <div style="max-height: 400px; overflow-y: auto;">
                                <?php while ($t = $tugas_pending->fetch_assoc()): 
                                    $deadline_date = new DateTime($t['deadline']);
                                    $now = new DateTime();
                                    $diff = $now->diff($deadline_date);
                                    $sisa_hari = $diff->days;
                                ?>
                                    <div style="padding: 15px; background: var(--light-color); border-radius: 8px; margin-bottom: 10px; border-left: 4px solid var(--warning-color);">
                                        <h4 style="color: var(--dark-color); margin-bottom: 5px;">
                                            <?= $t['judul'] ?>
                                        </h4>
                                        <p style="font-size: 12px; color: #6c757d; margin-bottom: 5px;">
                                            <i class="fas fa-book"></i> <?= $t['kode_mk'] ?> - <?= $t['nama_mk'] ?>
                                        </p>
                                        <p style="font-size: 12px; color: <?= $sisa_hari <= 2 ? 'var(--danger-color)' : '#6c757d' ?>;">
                                            <i class="fas fa-clock"></i> Deadline: <?= formatTanggal(date('Y-m-d', strtotime($t['deadline']))) ?>
                                            <?php if ($sisa_hari == 0): ?>
                                                <span class="badge badge-danger">Hari Ini!</span>
                                            <?php elseif ($sisa_hari <= 2): ?>
                                                <span class="badge badge-warning"><?= $sisa_hari ?> hari lagi</span>
                                            <?php endif; ?>
                                        </p>
                                        <a href="mahasiswa_tugas.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-primary" style="margin-top: 10px;">
                                            <i class="fas fa-upload"></i> Submit Tugas
                                        </a>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted" style="text-align: center; padding: 20px;">
                                <i class="fas fa-check-circle"></i><br>
                                Tidak ada tugas pending. Mantap!
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($pengumuman->num_rows > 0): ?>
                    <div class="card mt-3">
                        <h3 style="margin-bottom: 20px; color: var(--info-color);">
                            <i class="fas fa-bullhorn"></i> Pengumuman Terbaru
                        </h3>
                        <?php while ($p = $pengumuman->fetch_assoc()): ?>
                            <div style="padding: 15px; border-bottom: 1px solid var(--border-color);">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                    <h4 style="color: var(--dark-color);"><?= $p['judul'] ?></h4>
                                    <span class="badge badge-<?= $p['kategori'] == 'akademik' ? 'primary' : 'info' ?>">
                                        <?= ucfirst($p['kategori']) ?>
                                    </span>
                                </div>
                                <p style="color: #6c757d; font-size: 14px;"><?= nl2br($p['konten']) ?></p>
                                <p style="font-size: 12px; color: #adb5bd; margin-top: 10px;">
                                    <i class="fas fa-clock"></i> <?= formatTanggal(date('Y-m-d', strtotime($p['created_at']))) ?>
                                </p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>