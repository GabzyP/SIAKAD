<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'prodi') {
    header("Location: ../index.php");
    exit;
}

$prodi_id = $_SESSION['prodi_id']; 
$nama_prodi = $_SESSION['nama'] ?? 'Admin Prodi';

if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_prestasi = $_GET['id'];
    $aksi = $_GET['aksi'];

    if ($aksi == 'hapus') {
        $stmt = $conn->prepare("DELETE FROM prestasi WHERE id = ?");
        $stmt->bind_param("i", $id_prestasi);
    } else {
        $status_baru = ($aksi == 'terima') ? 'disetujui' : 'ditolak';
        $stmt = $conn->prepare("UPDATE prestasi SET status_validasi = ? WHERE id = ?");
        $stmt->bind_param("si", $status_baru, $id_prestasi);
    }
    
    if ($stmt->execute()) {
        header("Location: prodi_validasi_prestasi.php"); 
        exit;
    }
}

$query = "SELECT p.*, m.nama as nama_mhs, m.nim, m.angkatan 
          FROM prestasi p 
          JOIN mahasiswa m ON p.mahasiswa_nim = m.nim
          WHERE m.prodi_id = '$prodi_id' 
          ORDER BY FIELD(p.status_validasi, 'menunggu', 'disetujui', 'ditolak'), p.created_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Prestasi - SIAKAD</title>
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
                <li><a href="prodi_validasi_prestasi.php" class="active"><i class="fas fa-trophy"></i> Validasi Prestasi</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Validasi Prestasi Mahasiswa</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-name"><?= $nama_prodi ?></div>
                    </div>
                </div>
            </div>

            <div class="content-area">
                <div class="card" style="width: 100%;"> <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                        <i class="fas fa-list-alt"></i> Daftar Pengajuan Prestasi
                    </h3>
                    
                    <div class="table-container">
                        <table class="table" style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f8f9fa; text-align: left;">
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Mahasiswa</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Prestasi</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Detail</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Tingkat</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Status</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <strong><?= $row['nama_mhs'] ?></strong><br>
                                            <small style="color:#888">NIM: <?= $row['nim'] ?></small>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <strong><?= $row['nama_prestasi'] ?></strong><br>
                                            <span style="font-size:12px; color:#555;">Penyelenggara: <?= $row['penyelenggara'] ?></span>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <?= $row['jenis_prestasi'] ?><br>
                                            <small>Peringkat: <?= $row['peringkat'] ?></small>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <?= ucfirst($row['tingkat']) ?>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <?php if($row['status_validasi'] == 'menunggu'): ?>
                                                <span class="badge" style="background: orange; color: white; padding: 3px 8px; border-radius: 10px; font-size: 12px;">Menunggu</span>
                                            <?php elseif($row['status_validasi'] == 'disetujui'): ?>
                                                <span class="badge" style="background: #28a745; color: white; padding: 3px 8px; border-radius: 10px; font-size: 12px;">Disetujui</span>
                                            <?php else: ?>
                                                <span class="badge" style="background: #dc3545; color: white; padding: 3px 8px; border-radius: 10px; font-size: 12px;">Ditolak</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6; text-align:center;">
                                            <?php if($row['status_validasi'] == 'menunggu'): ?>
                                                <a href="?aksi=terima&id=<?= $row['id'] ?>" onclick="return confirm('Setujui prestasi ini?')" style="text-decoration:none; background:#28a745; color:white; padding:5px 8px; border-radius:4px; margin-right:3px;" title="Terima">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <a href="?aksi=tolak&id=<?= $row['id'] ?>" onclick="return confirm('Tolak prestasi ini?')" style="text-decoration:none; background:#dc3545; color:white; padding:5px 10px; border-radius:4px;" title="Tolak">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="?aksi=hapus&id=<?= $row['id'] ?>" 
                                                onclick="return confirm('PERINGATAN: Yakin ingin menghapus data ini selamanya?')" 
                                                style="text-decoration:none; background:#6c757d; color:white; padding:5px 10px; border-radius:4px;" 
                                                title="Hapus Permanen">
                                                    <i class="fas fa-trash-alt"></i> Hapus
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center" style="padding:20px;">Belum ada pengajuan prestasi.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>