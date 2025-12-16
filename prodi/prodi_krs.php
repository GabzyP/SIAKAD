<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'prodi') {
    header("Location: ../index.php");
    exit;
}

$prodi_id = $_SESSION['prodi_id'];
$nama_prodi = $_SESSION['nama'];
$unread_notif = 0; 

if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_krs = intval($_GET['id']);
    $aksi = $_GET['aksi'];
    
    if ($aksi == 'approve') {
        $status_baru = 'disetujui';
        $pesan = "KRS berhasil disetujui.";
    } elseif ($aksi == 'reject') {
        $status_baru = 'ditolak';
        $pesan = "KRS telah ditolak.";
    }
    
    if (isset($status_baru)) {
        $stmt = $conn->prepare("UPDATE krs SET status = ?, tanggal_persetujuan = NOW() WHERE id = ?");
        $stmt->bind_param("si", $status_baru, $id_krs);
        
        if ($stmt->execute()) {
            echo "<script>alert('$pesan'); window.location.href='prodi_krs.php';</script>";
        }
    }
}

$query = "SELECT k.*, m.nama as nama_mhs, m.angkatan 
          FROM krs k
          JOIN mahasiswa m ON k.mahasiswa_nim = m.nim
          WHERE k.status = 'diajukan'
          ORDER BY k.tanggal_pengajuan ASC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi KRS - Prodi SIAKAD</title>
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
                <li><a href="prodi_krs.php" class="active"><i class="fas fa-check-double"></i> Validasi KRS</a></li>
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
                <h2>Validasi Kartu Rencana Studi</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-avatar"><i class="fas fa-building"></i></div>
                        <div>
                            <div class="user-name"><?= $nama_prodi ?></div>
                            <div class="user-role">Administrator</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="content-area">
                <div class="alert alert-info" style="margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i> 
                    Berikut adalah daftar mahasiswa yang telah mengajukan KRS dan menunggu persetujuan Kaprodi.
                </div>

                <div class="table-container">
                    <div class="header-flex" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                        <h3>Daftar Pengajuan KRS</h3>
                        <span class="badge badge-warning">Menunggu: <?= $result->num_rows ?></span>
                    </div>

                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal Pengajuan</th>
                                <th>NIM</th>
                                <th>Nama Mahasiswa</th>
                                <th>Semester</th>
                                <th>Total SKS</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($row['tanggal_pengajuan'])) ?></td>
                                        <td><?= $row['mahasiswa_nim'] ?></td>
                                        <td>
                                            <strong><?= $row['nama_mhs'] ?></strong><br>
                                            <small class="text-muted">Angkatan <?= $row['angkatan'] ?></small>
                                        </td>
                                        <td><?= $row['semester'] ?></td>
                                        <td>
                                            <span class="badge badge-info"><?= $row['total_sks'] ?> SKS</span>
                                        </td>
                                        <td>
                                            <a href="?aksi=approve&id=<?= $row['id'] ?>" 
                                               class="btn btn-success btn-sm" 
                                               onclick="return confirm('Setujui KRS mahasiswa ini?')"
                                               title="Setujui">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            
                                            <a href="?aksi=reject&id=<?= $row['id'] ?>" 
                                               class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Tolak KRS mahasiswa ini?')"
                                               title="Tolak">
                                                <i class="fas fa-times"></i>
                                            </a>
                                            
                                            </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center" style="padding: 40px;">
                                        <i class="fas fa-clipboard-check" style="font-size: 3em; color: #ccc; margin-bottom: 10px;"></i>
                                        <p>Tidak ada pengajuan KRS yang pending.</p>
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