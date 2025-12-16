<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('mahasiswa')) {
    redirectToDashboard();
}

$nim = $_SESSION['nim'];
$nama = $_SESSION['nama'];

$semester = 1;
$tahun_akademik = '2024/2025';

$query = "SELECT 
            jk.*, 
            mk.kode_mk,
            mk.nama_mk,
            mk.sks
          FROM jadwal_kuliah jk
          JOIN mata_kuliah mk ON jk.mata_kuliah_id = mk.id
          WHERE jk.semester = $semester
          AND jk.tahun_akademik = '$tahun_akademik'
          ORDER BY 
            FIELD(jk.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'),
            jk.jam_mulai";

$jadwal_result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Kuliah - SIAKAD D3 TI</title>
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
                <li><a href="mahasiswa_nilai.php"><i class="fas fa-chart-line"></i><span>Nilai & KHS</span></a></li>
                <li><a href="mahasiswa_absensi.php"><i class="fas fa-calendar-check"></i><span>Kehadiran</span></a></li>
                <li><a href="mahasiswa_tugas.php"><i class="fas fa-tasks"></i><span>Tugas Kuliah</span></a></li>
                <li><a href="mahasiswa_jadwal.php" class="active"><i class="fas fa-calendar-alt"></i><span>Jadwal Kuliah</span></a></li>
                <li><a href="mahasiswa_profil.php"><i class="fas fa-user-circle"></i><span>Profil</span></a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Jadwal Kuliah</h2>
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

                <div class="card mb-3">
                    <div class="d-flex justify-between align-center">
                        <div>
                            <h3>Informasi Jadwal Kuliah</h3>
                            <p class="text-muted">
                                Tahun Akademik: <?= $tahun_akademik ?> | Semester: <?= $semester ?>
                            </p>
                        </div>
                        <div>
                            <span class="badge badge-info">
                                TOTAL MK:
                                <?php
                                $total_mk = ($jadwal_result) ? $jadwal_result->num_rows : 0;
                                echo $total_mk;
                                ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="table-container">
                    <h3><i class="fas fa-calendar-alt"></i> Jadwal Kuliah Semester <?= $semester ?></h3>

                    <?php if ($jadwal_result && $jadwal_result->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th>SKS</th>
                                    <th>Ruangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                while ($row = $jadwal_result->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= $row['hari'] ?></td>
                                        <td><?= substr($row['jam_mulai'], 0, 5) . ' - ' . substr($row['jam_selesai'], 0, 5) ?></td>
                                        <td><?= $row['kode_mk'] ?></td>
                                        <td><?= $row['nama_mk'] ?></td>
                                        <td><?= $row['sks'] ?></td>
                                        <td><?= $row['ruangan'] ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-muted text-center">
                            Belum ada jadwal kuliah untuk Semester <?= $semester ?> Tahun Akademik <?= $tahun_akademik ?>.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>

</html>