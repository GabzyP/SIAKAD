<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'mahasiswa') {
    header("Location: ../index.php");
    exit;
}

$nim  = $_SESSION['nim'];
$nama = $_SESSION['nama'];

$mhs = $conn->query("SELECT semester_aktif FROM mahasiswa WHERE nim = '$nim'")->fetch_assoc();
$semester_aktif = $mhs['semester_aktif'] ?? 1;
$tahun_akademik = "2024/2025"; 

$query_rekap = "
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) AS jml_hadir,
        SUM(CASE WHEN a.status = 'ijin' THEN 1 ELSE 0 END) AS jml_izin,
        SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) AS jml_sakit,
        SUM(CASE WHEN a.status = 'alpha' THEN 1 ELSE 0 END) AS jml_alpha
    FROM absensi a
    JOIN mata_kuliah mk ON a.mata_kuliah_id = mk.id
    WHERE a.mahasiswa_nim = '$nim'
      AND mk.semester = '$semester_aktif'
";

$rekap_result = $conn->query($query_rekap);
$rekap = $rekap_result->fetch_assoc();

$total      = $rekap['total']      ?? 0;
$jml_hadir  = $rekap['jml_hadir']  ?? 0;
$jml_izin   = $rekap['jml_izin']   ?? 0;
$jml_sakit  = $rekap['jml_sakit']  ?? 0;
$jml_alpha  = $rekap['jml_alpha']  ?? 0;

$persen_hadir = $total > 0 ? round(($jml_hadir / $total) * 100) : 0;
$persen_izin  = $total > 0 ? round(($jml_izin  / $total) * 100) : 0;
$persen_sakit = $total > 0 ? round(($jml_sakit / $total) * 100) : 0;
$persen_alpha = $total > 0 ? round(($jml_alpha / $total) * 100) : 0;


$query_detail = "
    SELECT 
        a.*,
        mk.kode_mk,
        mk.nama_mk
    FROM absensi a
    JOIN mata_kuliah mk ON a.mata_kuliah_id = mk.id
    WHERE a.mahasiswa_nim = '$nim'
      AND mk.semester = '$semester_aktif'
      AND a.status != 'hadir'
    ORDER BY a.tanggal DESC, mk.kode_mk ASC
";

$detail_result = $conn->query($query_detail);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kehadiran - SIAKAD D3 TI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .rekap-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .rekap-item {
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            text-align: center;
            border: 1px solid #eee;
        }
        .rekap-label { font-size: 0.9em; color: #666; margin-bottom: 5px; display: block; font-weight: bold; }
        .rekap-value { font-size: 1.4em; font-weight: bold; }
        .text-success { color: #28a745; }
        .text-info { color: #17a2b8; }
        .text-warning { color: #ffc107; }
        .text-danger { color: #dc3545; }
    </style>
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
                <li><a href="mahasiswa_nilai.php"><i class="fas fa-chart-line"></i><span>Nilai & KHS</span></a></li>
                <li><a href="mahasiswa_absensi.php" class="active"><i class="fas fa-calendar-check"></i><span>Kehadiran</span></a></li>
                <li><a href="mahasiswa_tugas.php"><i class="fas fa-tasks"></i><span>Tugas Kuliah</span></a></li>
                <li><a href="mahasiswa_jadwal.php"><i class="fas fa-calendar-alt"></i><span>Jadwal Kuliah</span></a></li>
                <li><a href="mahasiswa_profil.php"><i class="fas fa-user-circle"></i><span>Profil</span></a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Rekap Kehadiran</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-avatar"><i class="fas fa-user"></i></div>
                        <div>
                            <div class="user-name"><?= $nama ?></div>
                            <div class="user-role"><?= $nim ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                
                <div class="card" style="margin-bottom: 20px;">
                    <h3 style="margin-bottom: 10px;">Semester <?= $semester_aktif ?> (<?= $tahun_akademik ?>)</h3>
                    <p>Total Pertemuan Tercatat: <strong><?= $total ?></strong></p>
                    
                    <div class="rekap-grid">
                        <div class="rekap-item" style="border-top: 3px solid #28a745;">
                            <span class="rekap-label text-success"><i class="fas fa-check"></i> Hadir</span>
                            <div class="rekap-value"><?= $jml_hadir ?> <small style="font-size:0.6em">(<?= $persen_hadir ?>%)</small></div>
                        </div>
                        <div class="rekap-item" style="border-top: 3px solid #17a2b8;">
                            <span class="rekap-label text-info"><i class="fas fa-envelope"></i> Ijin</span>
                            <div class="rekap-value"><?= $jml_izin ?> <small style="font-size:0.6em">(<?= $persen_izin ?>%)</small></div>
                        </div>
                        <div class="rekap-item" style="border-top: 3px solid #ffc107;">
                            <span class="rekap-label text-warning"><i class="fas fa-plus-square"></i> Sakit</span>
                            <div class="rekap-value"><?= $jml_sakit ?> <small style="font-size:0.6em">(<?= $persen_sakit ?>%)</small></div>
                        </div>
                        <div class="rekap-item" style="border-top: 3px solid #dc3545;">
                            <span class="rekap-label text-danger"><i class="fas fa-times"></i> Alpha</span>
                            <div class="rekap-value"><?= $jml_alpha ?> <small style="font-size:0.6em">(<?= $persen_alpha ?>%)</small></div>
                        </div>
                    </div>
                </div>

                <div class="table-container">
                    <h3 style="margin-bottom: 15px; color: #dc3545;">
                        <i class="fas fa-exclamation-circle"></i> Riwayat Ketidakhadiran
                    </h3>
                    <p style="margin-bottom: 15px; font-size: 14px; color: #666;">
                        Tabel ini menampilkan daftar pertemuan di mana status Anda <b>bukan</b> 'Hadir'.
                    </p>

                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Mata Kuliah</th>
                                <th>Pertemuan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($detail_result && $detail_result->num_rows > 0): ?>
                                <?php $no = 1; while($row = $detail_result->fetch_assoc()): 
                                    $status = $row['status'];
                                    $badge = $status == 'alpha' ? 'danger' : ($status == 'sakit' ? 'warning' : 'info');
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                    <td>
                                        <strong><?= $row['nama_mk'] ?></strong><br>
                                        <small><?= $row['kode_mk'] ?></small>
                                    </td>
                                    <td>Ke-<?= $row['pertemuan_ke'] ?></td>
                                    <td><span class="badge badge-<?= $badge ?>"><?= strtoupper($status) ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center" style="padding: 30px; color: #28a745;">
                                        <i class="fas fa-smile" style="font-size: 2em; margin-bottom: 10px; display:block"></i>
                                        Hebat! Anda tidak memiliki catatan ketidakhadiran.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>
</body>
</html>