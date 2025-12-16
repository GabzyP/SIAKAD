<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'orang_tua') {
    header("Location: ../index.php");
    exit;
}

$ortu_id = $_SESSION['ortu_id'];
$nama_ortu = $_SESSION['nama'];
$unread_notif = 0; 

$query_anak = "SELECT m.*, p.nama_prodi 
               FROM mahasiswa m
               JOIN prodi p ON m.prodi_id = p.id
               WHERE m.orang_tua_id = '$ortu_id'";
$res_anak = $conn->query($query_anak);
$anak = $res_anak->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KHS Anak - SIAKAD D3 TI</title>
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
                <li><a href="dashboard_ortu.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="ortu_nilai.php"><i class="fas fa-chart-line"></i> Nilai Anak</a></li>
                <li><a href="ortu_kehadiran.php"><i class="fas fa-calendar-check"></i> Kehadiran Anak</a></li>
                <li><a href="ortu_khs.php" class="active"><i class="fas fa-file-alt"></i> KHS Anak</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Kartu Hasil Studi (KHS)</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-avatar"><?= strtoupper(substr($nama_ortu, 0, 1)) ?></div>
                        <div>
                            <div class="user-name"><?= $nama_ortu ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                
                <?php if ($anak): ?>
                    <div style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 30px; border-radius: 12px; margin-bottom: 30px;">
                        <h3 style="margin-bottom: 15px;">Data Akademik Mahasiswa</h3>
                        <div style="background: rgba(255,255,255,0.2); padding: 20px; border-radius: 8px;">
                            <h4 style="margin-bottom: 10px;"><?= $anak['nama'] ?></h4>
                            <p style="opacity: 0.9; margin-bottom: 5px;">NIM: <?= $anak['nim'] ?></p>
                            <p style="opacity: 0.9; margin-bottom: 5px;">Program Studi: <?= $anak['nama_prodi'] ?></p>
                        </div>
                    </div>

                    <div class="table-container">
                        <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                            <i class="fas fa-history"></i> Riwayat Hasil Studi
                        </h3>

                        <table>
                            <thead>
                                <tr>
                                    <th>Semester</th>
                                    <th>Tahun Akademik</th>
                                    <th>SKS Diambil</th>
                                    <th>SKS Lulus</th>
                                    <th>IPS</th>
                                    <th>IPK</th>
                                    <th>Aksi</th> </tr>
                            </thead>
                            <tbody>
                                <?php
                                $nim_anak = $anak['nim'];
                                $q_khs = "SELECT * FROM khs WHERE mahasiswa_nim = '$nim_anak' ORDER BY semester DESC";
                                $res_khs = $conn->query($q_khs);

                                if ($res_khs->num_rows > 0):
                                    while ($khs = $res_khs->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><span class="badge badge-info">Semester <?= $khs['semester'] ?></span></td>
                                        <td><?= $khs['tahun_akademik'] ?></td>
                                        <td><?= $khs['total_sks'] ?></td>
                                        <td><?= $khs['sks_lulus'] ?></td>
                                        <td style="font-weight:bold; color: var(--primary-color);"><?= $khs['ips'] ?></td>
                                        <td style="font-weight:bold;"><?= $khs['ipk'] ?></td>
                                        <td>
                                            <a href="cetak_khs.php?id=<?= $khs['id'] ?>" target="_blank" class="btn btn-sm btn-primary" style="padding: 5px 10px; text-decoration: none; color: white; background: #007bff; border-radius: 4px;">
                                                <i class="fas fa-print"></i> Cetak
                                            </a>
                                        </td>
                                    </tr>
                                <?php 
                                    endwhile;
                                else: 
                                ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Belum ada data KHS.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        Data anak tidak ditemukan. Hubungi administrator.
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</body>
</html>