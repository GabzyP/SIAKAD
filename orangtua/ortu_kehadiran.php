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


$total_hadir  = 0;
$total_izin   = 0;
$total_sakit  = 0;
$total_alpha  = 0;
$total_record = 0;
$detail_ketidakhadiran = null;

if ($nim_anak) {
    
    $sql_rekap = "
        SELECT status, COUNT(*) AS jumlah
        FROM absensi
        WHERE mahasiswa_nim = '$nim_anak'
        GROUP BY status
    ";
    $rekap_result = $conn->query($sql_rekap);
    if ($rekap_result) {
        while ($r = $rekap_result->fetch_assoc()) {
            $status = $r['status'];
            $jml    = (int)$r['jumlah'];
            $total_record += $jml;
            if ($status == 'hadir')  $total_hadir  = $jml;
            if ($status == 'izin')   $total_izin   = $jml;
            if ($status == 'sakit')  $total_sakit  = $jml;
            if ($status == 'alpha')  $total_alpha  = $jml;
        }
    }

    $sql_detail = "
        SELECT a.*, mk.kode_mk, mk.nama_mk
        FROM absensi a
        JOIN mata_kuliah mk ON a.mata_kuliah_id = mk.id
        WHERE a.mahasiswa_nim = '$nim_anak'
        AND a.status IN ('izin', 'sakit', 'alpha')
        ORDER BY a.tanggal DESC, a.pertemuan_ke DESC
    ";
    $detail_ketidakhadiran = $conn->query($sql_detail);
}

$persen_hadir = $total_record > 0 ? round(($total_hadir / $total_record) * 100) : 0;
$persen_izin  = $total_record > 0 ? round(($total_izin  / $total_record) * 100) : 0;
$persen_sakit = $total_record > 0 ? round(($total_sakit / $total_record) * 100) : 0;
$persen_alpha = $total_record > 0 ? round(($total_alpha / $total_record) * 100) : 0;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kehadiran Anak - SIAKAD D3 TI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .progress-bar-wrapper {
            width: 100%;
            background: #e9ecef;
            border-radius: 999px;
            overflow: hidden;
            height: 10px;
            margin-top: 6px;
        }
        .progress-bar-inner {
            height: 100%;
            width: 0;
        }
        .bg-hadir { background: #28a745; }
        .bg-izin  { background: #17a2b8; }
        .bg-sakit { background: #ffc107; }
        .bg-alpha { background: #dc3545; }

        .stat-card-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
        }
        @media(max-width: 900px) {
            .stat-card-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media(max-width: 600px) {
            .stat-card-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                <li><a href="ortu_nilai.php"><i class="fas fa-chart-line"></i> Nilai Anak</a></li>
                <li><a href="ortu_kehadiran.php" class="active"><i class="fas fa-calendar-check"></i> Kehadiran Anak</a></li>
                <li><a href="ortu_khs.php"><i class="fas fa-file-alt"></i> KHS Anak</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Kehadiran Anak</h2>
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
                                Ringkasan kehadiran perkuliahan anak.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($anak): ?>
                    <div class="card mb-3">
                        <h3 style="margin-bottom:10px;">
                            <i class="fas fa-percentage"></i> Rekap Persentase Kehadiran
                        </h3>
                        <?php if ($total_record > 0): ?>
                            <div class="stat-card-grid">
                                <div class="small-card">
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <span>Hadir</span>
                                        <strong><?= $persen_hadir ?>%</strong>
                                    </div>
                                    <div class="progress-bar-wrapper">
                                        <div class="progress-bar-inner bg-hadir" style="width: <?= $persen_hadir ?>%;"></div>
                                    </div>
                                    <div style="font-size: 11px; color:#6c757d; margin-top:4px;">
                                        <?= $total_hadir ?> dari <?= $total_record ?> pertemuan
                                    </div>
                                </div>

                                <div class="small-card">
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <span>Izin</span>
                                        <strong><?= $persen_izin ?>%</strong>
                                    </div>
                                    <div class="progress-bar-wrapper">
                                        <div class="progress-bar-inner bg-izin" style="width: <?= $persen_izin ?>%;"></div>
                                    </div>
                                    <div style="font-size: 11px; color:#6c757d; margin-top:4px;">
                                        <?= $total_izin ?> dari <?= $total_record ?> pertemuan
                                    </div>
                                </div>

                                <div class="small-card">
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <span>Sakit</span>
                                        <strong><?= $persen_sakit ?>%</strong>
                                    </div>
                                    <div class="progress-bar-wrapper">
                                        <div class="progress-bar-inner bg-sakit" style="width: <?= $persen_sakit ?>%;"></div>
                                    </div>
                                    <div style="font-size: 11px; color:#6c757d; margin-top:4px;">
                                        <?= $total_sakit ?> dari <?= $total_record ?> pertemuan
                                    </div>
                                </div>

                                <div class="small-card">
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <span>Alpha</span>
                                        <strong><?= $persen_alpha ?>%</strong>
                                    </div>
                                    <div class="progress-bar-wrapper">
                                        <div class="progress-bar-inner bg-alpha" style="width: <?= $persen_alpha ?>%;"></div>
                                    </div>
                                    <div style="font-size: 11px; color:#6c757d; margin-top:4px;">
                                        <?= $total_alpha ?> dari <?= $total_record ?> pertemuan
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Belum ada data absensi yang tercatat untuk tahun akademik ini.</p>
                        <?php endif; ?>
                    </div>

                    <div class="table-container">
                        <h3><i class="fas fa-list"></i> Detail Ketidakhadiran Anak</h3>
                        <?php if ($detail_ketidakhadiran && $detail_ketidakhadiran->num_rows > 0): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Pertemuan</th>
                                        <th>Kode MK</th>
                                        <th>Nama Mata Kuliah</th>
                                        <th>Status</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($d = $detail_ketidakhadiran->fetch_assoc()): 
                                        $badge_class = $d['status'] == 'izin' ? 'info' 
                                            : ($d['status'] == 'sakit' ? 'warning' 
                                            : ($d['status'] == 'alpha' ? 'danger' : 'success'));
                                    ?>
                                        <tr>
                                            <td><?= date('d-m-Y', strtotime($d['tanggal'])) ?></td>
                                            <td><?= $d['pertemuan_ke'] ?></td>
                                            <td><?= $d['kode_mk'] ?></td>
                                            <td><?= $d['nama_mk'] ?></td>
                                            <td>
                                                <span class="badge badge-<?= $badge_class ?>">
                                                    <?= ucfirst($d['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= $d['keterangan'] ?: '-' ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted text-center">
                                Tidak ada data ketidakhadiran (izin/sakit/alpha) untuk tahun akademik ini.
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
