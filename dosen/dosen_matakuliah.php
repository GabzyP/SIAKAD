<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit;
}

$nidn = $_SESSION['nidn'];
$nama_dosen = $_SESSION['nama'];

$query = "SELECT * FROM mata_kuliah WHERE dosen_pengampu = '$nidn' ORDER BY semester ASC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Mata Kuliah Diampu - SIAKAD</title>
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
                <li><a href="dosen_matakuliah.php"  class="active"><i class="fas fa-book"></i> Mata Kuliah</a></li>
                <li><a href="dosen_nilai.php"><i class="fas fa-chart-line"></i> Input Nilai</a></li>
                <li><a href="dosen_absensi.php"><i class="fas fa-calendar-check"></i> Kelola Absensi</a></li>
                <li><a href="dosen_tugas.php"><i class="fas fa-tasks"></i> Kelola Tugas</a></li>
                <li><a href="dosen_mahasiswa.php"><i class="fas fa-users"></i> Data Mahasiswa</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Mata Kuliah Anda</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-name"><?= $nama_dosen ?></div>
                    </div>
                </div>
            </div>

            <div class="content-area">
                <div class="table-container">
                    <h3>Daftar Kelas Semester Ini</h3>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode MK</th>
                                <th>Mata Kuliah</th>
                                <th>SKS</th>
                                <th>Semester</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $row['kode_mk'] ?></td>
                                        <td><strong><?= $row['nama_mk'] ?></strong></td>
                                        <td><?= $row['sks'] ?></td>
                                        <td><?= $row['semester'] ?></td>
                                        <td>
                                            <a href="dosen_absensi.php?id_mk=<?= $row['id'] ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-calendar-check"></i> Absensi
                                            </a>
                                            <a href="dosen_mahasiswa.php?id_mk=<?= $row['id'] ?>" class="btn btn-info btn-sm">
                                                <i class="fas fa-users"></i> Data Mhs
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center">Anda belum memiliki jadwal mengajar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>