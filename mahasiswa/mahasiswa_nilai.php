<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('mahasiswa')) {
    redirectToDashboard();
}

$nim = $_SESSION['nim'];
$nama = $_SESSION['nama'];
$tahun_akademik = getTahunAkademik();

// Get nilai semester ini
$query = "SELECT mk.kode_mk, mk.nama_mk, mk.sks,
                 MAX(CASE WHEN n.jenis_nilai = 'tugas' THEN n.nilai END) as tugas,
                 MAX(CASE WHEN n.jenis_nilai = 'quiz' THEN n.nilai END) as quiz,
                 MAX(CASE WHEN n.jenis_nilai = 'uts' THEN n.nilai END) as uts,
                 MAX(CASE WHEN n.jenis_nilai = 'uas' THEN n.nilai END) as uas,
                 AVG(n.nilai) as rata_nilai
          FROM krs k
          JOIN krs_detail kd ON k.id = kd.krs_id
          JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
          LEFT JOIN nilai n ON mk.id = n.mata_kuliah_id AND n.mahasiswa_nim = '$nim'
          WHERE k.mahasiswa_nim = '$nim'
          AND k.status = 'disetujui'
          AND k.tahun_akademik = '$tahun_akademik'
          GROUP BY mk.id
          ORDER BY mk.kode_mk";
$nilai_semester = $conn->query($query);

// Get KHS history
$query = "SELECT * FROM khs 
          WHERE mahasiswa_nim = '$nim'
          ORDER BY semester DESC";
$khs_history = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilai & KHS - SIAKAD D3 TI</title>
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
                <li><a href="dashboard_mahasiswa.php"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
                <li><a href="mahasiswa_krs.php"><i class="fas fa-clipboard-list"></i><span>Kartu Rencana Studi</span></a></li>
                <li><a href="mahasiswa_nilai.php" class="active"><i class="fas fa-chart-line"></i><span>Nilai & KHS</span></a></li>
                <li><a href="mahasiswa_absensi.php"><i class="fas fa-calendar-check"></i><span>Kehadiran</span></a></li>
                <li><a href="mahasiswa_tugas.php"><i class="fas fa-tasks"></i><span>Tugas Kuliah</span></a></li>
                <li><a href="mahasiswa_jadwal.php"><i class="fas fa-calendar-alt"></i><span>Jadwal Kuliah</span></a></li>
                <li><a href="mahasiswa_profil.php"><i class="fas fa-user-circle"></i><span>Profil</span></a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Nilai & Kartu Hasil Studi</h2>
                <div class="topbar-right">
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
                
                <div class="table-container">
                    <h3><i class="fas fa-chart-bar"></i> Nilai Semester Ini (<?= $tahun_akademik ?>)</h3>
                    <?php if ($nilai_semester->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th>SKS</th>
                                    <th>Tugas</th>
                                    <th>Quiz</th>
                                    <th>UTS</th>
                                    <th>UAS</th>
                                    <th>Rata-rata</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_mutu = 0;
                                $total_sks = 0;
                                while ($n = $nilai_semester->fetch_assoc()): 
                                    $rata = $n['rata_nilai'] ?? 0;
                                    $huruf = getNilaiHuruf($rata);
                                    $mutu = getNilaiMutu($huruf);
                                    $total_mutu += $mutu * $n['sks'];
                                    $total_sks += $n['sks'];
                                    $badge_class = $huruf == 'A' ? 'success' : ($huruf == 'B' ? 'info' : ($huruf == 'C' ? 'warning' : 'danger'));
                                ?>
                                    <tr>
                                        <td><?= $n['kode_mk'] ?></td>
                                        <td><?= $n['nama_mk'] ?></td>
                                        <td><?= $n['sks'] ?></td>
                                        <td><?= $n['tugas'] ? number_format($n['tugas'], 0) : '-' ?></td>
                                        <td><?= $n['quiz'] ? number_format($n['quiz'], 0) : '-' ?></td>
                                        <td><?= $n['uts'] ? number_format($n['uts'], 0) : '-' ?></td>
                                        <td><?= $n['uas'] ? number_format($n['uas'], 0) : '-' ?></td>
                                        <td><strong><?= $rata ? number_format($rata, 2) : '-' ?></strong></td>
                                        <td>
                                            <?php if ($rata > 0): ?>
                                                <span class="badge badge-<?= $badge_class ?>"><?= $huruf ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php if ($total_sks > 0): ?>
                            <div class="mt-3" style="text-align: right; padding: 15px; background: var(--light-color); border-radius: 8px;">
                                <strong>IPS (Indeks Prestasi Semester): <?= number_format($total_mutu / $total_sks, 2) ?></strong>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">Belum ada nilai yang diinput untuk semester ini</p>
                    <?php endif; ?>
                </div>
                
                <?php if ($khs_history->num_rows > 0): ?>
                    <div class="table-container mt-3">
                        <h3><i class="fas fa-history"></i> Riwayat KHS</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Semester</th>
                                    <th>Tahun Akademik</th>
                                    <th>IPS</th>
                                    <th>IPK</th>
                                    <th>Total SKS</th>
                                    <th>SKS Lulus</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($khs = $khs_history->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $khs['semester'] ?></td>
                                        <td><?= $khs['tahun_akademik'] ?></td>
                                        <td><?= number_format($khs['ips'], 2) ?></td>
                                        <td><strong><?= number_format($khs['ipk'], 2) ?></strong></td>
                                        <td><?= $khs['total_sks'] ?></td>
                                        <td><?= $khs['sks_lulus'] ?></td>
                                        <td>
                                            <a href="cetak_khs.php?id=<?= $khs['id'] ?>" class="btn btn-sm btn-primary" target="_blank">
                                                <i class="fas fa-print"></i> Cetak
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>