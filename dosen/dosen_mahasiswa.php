<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php"); exit;
}

$nidn = $_SESSION['nidn'];

if (!isset($_GET['id_mk'])) {
    echo "<script>
        alert('Silakan pilih Mata Kuliah terlebih dahulu untuk melihat Data Mahasiswa.');
        window.location.href = 'dosen_matakuliah.php';
    </script>";
    exit;
}

$id_mk = $_GET['id_mk'];

$mk = $conn->query("SELECT * FROM mata_kuliah WHERE id = '$id_mk' AND dosen_pengampu = '$nidn'")->fetch_assoc();

if (!$mk) {
    echo "<script>
        alert('Data Mata Kuliah tidak ditemukan atau Anda tidak memiliki akses.');
        window.location.href = 'dosen_matakuliah.php';
    </script>";
    exit;
}

$query = "SELECT m.*, p.nama_prodi, u.email 
          FROM krs_detail kd
          JOIN krs k ON kd.krs_id = k.id
          JOIN mahasiswa m ON k.mahasiswa_nim = m.nim
          JOIN prodi p ON m.prodi_id = p.id
          JOIN users u ON m.user_id = u.id 
          WHERE kd.mata_kuliah_id = '$id_mk' AND k.status = 'disetujui'
          ORDER BY m.nama ASC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Mahasiswa - <?= $mk['nama_mk'] ?></title>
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
                <li><a href="dashboard_dosen.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="dosen_matakuliah.php"><i class="fas fa-book"></i> Mata Kuliah</a></li>
                <li><a href="dosen_nilai.php"><i class="fas fa-chart-line"></i> Input Nilai</a></li>
                <li><a href="dosen_absensi.php"><i class="fas fa-calendar-check"></i> Kelola Absensi</a></li>
                <li><a href="dosen_tugas.php"><i class="fas fa-tasks"></i> Kelola Tugas</a></li>
                <li><a href="dosen_mahasiswa.php" class="active"><i class="fas fa-users"></i> Data Mahasiswa</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Data Mahasiswa Peserta</h2>
                <a href="dosen_matakuliah.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <div class="content-area">
                <div class="card">
                    <div style="border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:15px;">
                        <h3 style="color:var(--primary-color); margin:0;">Kelas: <?= $mk['nama_mk'] ?></h3>
                        <small class="text-muted">Kode: <?= $mk['kode_mk'] ?> | Semester: <?= $mk['semester'] ?></small>
                    </div>

                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>NIM</th>
                                    <th>Nama Lengkap</th>
                                    <th>Email</th>
                                    <th>Angkatan</th>
                                    <th>Prodi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while($m = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $m['nim'] ?></td>
                                            <td><strong><?= $m['nama'] ?></strong></td>
                                            <td><?= $m['email'] ?></td>
                                            <td><?= $m['angkatan'] ?></td>
                                            <td><?= $m['nama_prodi'] ?></td>
                                            <td><span class="badge badge-success">Aktif</span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center">Belum ada mahasiswa di kelas ini.</td></tr>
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