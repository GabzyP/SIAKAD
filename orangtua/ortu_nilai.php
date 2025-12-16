<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();

if (!hasRole('orang_tua')) {
    redirectToDashboard();
}

$ortu_id   = $_SESSION['ortu_id'];
$nama_ortu = $_SESSION['nama'];

$tahun_akademik = getTahunAkademik();

$sql_anak = "SELECT * FROM mahasiswa WHERE orang_tua_id = '$ortu_id' LIMIT 1";
$anak_result = $conn->query($sql_anak);
$anak = ($anak_result && $anak_result->num_rows > 0) ? $anak_result->fetch_assoc() : null;

if (!$anak) {
    setAlert('warning', 'Belum ada data mahasiswa (anak) yang terhubung dengan akun orang tua ini.');
}

$nim_anak  = $anak['nim']  ?? null;
$nama_anak = $anak['nama'] ?? '-';

$nilai_semester = null;
$khs_history    = null;

if ($nim_anak) {
    $sql_nilai = "SELECT mk.kode_mk, mk.nama_mk, mk.sks,
                         MAX(CASE WHEN n.jenis_nilai = 'tugas' THEN n.nilai END) as tugas,
                         MAX(CASE WHEN n.jenis_nilai = 'quiz' THEN n.nilai END) as quiz,
                         MAX(CASE WHEN n.jenis_nilai = 'uts' THEN n.nilai END) as uts,
                         MAX(CASE WHEN n.jenis_nilai = 'uas' THEN n.nilai END) as uas,
                         AVG(n.nilai) as rata_nilai
                  FROM krs k
                  JOIN krs_detail kd ON k.id = kd.krs_id
                  JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
                  LEFT JOIN nilai n ON mk.id = n.mata_kuliah_id 
                        AND n.mahasiswa_nim = '$nim_anak'
                  WHERE k.mahasiswa_nim = '$nim_anak'
                  AND k.status = 'disetujui'
                  AND k.tahun_akademik = '$tahun_akademik'
                  GROUP BY mk.id
                  ORDER BY mk.kode_mk";
    $nilai_semester = $conn->query($sql_nilai);

    $sql_khs = "SELECT * FROM khs 
                WHERE mahasiswa_nim = '$nim_anak'
                ORDER BY semester DESC";
    $khs_history = $conn->query($sql_khs);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilai Anak - SIAKAD D3 TI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo usu.png" alt="Logo USU">
                <h3>SIAKAD D3 TI</h3>
                <p>Orang Tua / Wali</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_ortu.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="ortu_nilai.php" class="active"><i class="fas fa-chart-line"></i> Nilai Anak</a></li>
                <li><a href="ortu_kehadiran.php"><i class="fas fa-calendar-check"></i> Kehadiran Anak</a></li>
                <li><a href="ortu_khs.php"><i class="fas fa-file-alt"></i> KHS Anak</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Nilai Anak</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-avatar"><?= strtoupper(substr($nama_ortu, 0, 1)) ?></div>
                        <div>
                            <div class="user-name"><?= $nama_ortu ?></div>
                            <div style="font-size: 12px; color: #6c757d; text-align:right;">Orang Tua / Wali</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php showAlert(); ?>
                
                <div class="card mb-3" style="display:flex; justify-content:space-between; align-items:center; gap:15px;">
                    <div>
                        <h3 style="margin-bottom:4px;">
                            <i class="fas fa-child-reaching"></i> Informasi Anak
                        </h3>
                        <?php if ($anak): ?>
                            <p class="text-muted" style="margin-bottom:4px;">
                                <strong><?= htmlspecialchars($nama_anak) ?></strong> &middot; NIM: <?= htmlspecialchars($nim_anak) ?>
                            </p>
                            <p class="text-muted" style="font-size: 13px;">
                                Prodi ID: <?= $anak['prodi_id'] ?? '-' ?> 
                                &middot; Angkatan <?= $anak['angkatan'] ?? '-' ?> 
                                &middot; Semester <?= $anak['semester_akhir'] ?? '-' ?>
                            </p>
                        <?php else: ?>
                            <p class="text-muted">Belum ada data mahasiswa (anak) yang terhubung dengan akun ini.</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($anak): ?>
                        <div style="text-align:right;">
                            <span class="badge badge-info">
                                Tahun Akademik <?= htmlspecialchars($tahun_akademik) ?>
                            </span>
                            <div style="font-size:12px; color:#6c757d; margin-top:4px;">
                                Status Anak: <strong><?= ucfirst($anak['status'] ?? '-') ?></strong>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($anak && $nilai_semester): ?>
                    <div class="table-container">
                        <h3><i class="fas fa-chart-bar"></i> Nilai Semester Ini (<?= htmlspecialchars($tahun_akademik) ?>)</h3>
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
                                    $total_sks  = 0;
                                    while ($n = $nilai_semester->fetch_assoc()): 
                                        $rata  = $n['rata_nilai'] ?? 0;
                                        $huruf = getNilaiHuruf($rata);
                                        $mutu  = getNilaiMutu($huruf);

                                        $total_mutu += $mutu * $n['sks'];
                                        $total_sks  += $n['sks'];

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
                                <div class="mt-3" style="display:flex; justify-content:space-between; align-items:center; padding: 12px 15px; background: var(--light-color); border-radius: 8px;">
                                    <span style="font-size:13px; color:#6c757d;">
                                        Ringkasan nilai semester berjalan anak Anda.
                                    </span>
                                    <strong>IPS Anak: <?= number_format($total_mutu / $total_sks, 2) ?></strong>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">Belum ada nilai yang diinput untuk semester ini.</p>
                        <?php endif; ?>
                    </div>
                <?php elseif ($anak): ?>
                    <div class="card">
                        <h3><i class="fas fa-chart-bar"></i> Nilai Semester Ini</h3>
                        <p class="text-muted">Belum ada data nilai untuk tahun akademik <?= htmlspecialchars($tahun_akademik) ?>.</p>
                    </div>
                <?php endif; ?>
                
                <?php if ($anak && $khs_history && $khs_history->num_rows > 0): ?>
                    <div class="table-container mt-3">
                        <h3><i class="fas fa-history"></i> Riwayat KHS Anak</h3>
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
                <?php elseif ($anak): ?>
                    <div class="card mt-3">
                        <h3><i class="fas fa-history"></i> Riwayat KHS Anak</h3>
                        <p class="text-muted">Belum ada riwayat KHS anak yang tercatat.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
