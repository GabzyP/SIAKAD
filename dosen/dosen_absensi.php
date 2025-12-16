<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php"); exit;
}
if (!isset($_GET['id_mk'])) {
    header("Location: dosen_matakuliah.php"); exit;
}

$id_mk = $_GET['id_mk'];
$nidn = $_SESSION['nidn'];

$q_mk = "SELECT * FROM mata_kuliah WHERE id = '$id_mk' AND dosen_pengampu = '$nidn'";
$mk = $conn->query($q_mk)->fetch_assoc();
if (!$mk) die("Mata kuliah tidak valid.");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $pertemuan = $_POST['pertemuan'];
    $tanggal = $_POST['tanggal'];
    $status_mhs = $_POST['status']; 

    $cek = $conn->query("SELECT id FROM absensi WHERE mata_kuliah_id = '$id_mk' AND pertemuan_ke = '$pertemuan'");
    
    if ($cek->num_rows > 0) {
        echo "<script>alert('Gagal! Data absensi pertemuan ke-$pertemuan sudah ada.');</script>";
    } else {
        foreach ($status_mhs as $nim => $status) {
            $conn->query("INSERT INTO absensi (mahasiswa_nim, mata_kuliah_id, pertemuan_ke, tanggal, status) 
                          VALUES ('$nim', '$id_mk', '$pertemuan', '$tanggal', '$status')");
        }
        echo "<script>alert('Absensi berhasil disimpan!'); window.location.href='dosen_absensi.php?id_mk=$id_mk';</script>";
    }
}

$query_mhs = "SELECT m.nim, m.nama 
              FROM krs_detail kd
              JOIN krs k ON kd.krs_id = k.id
              JOIN mahasiswa m ON k.mahasiswa_nim = m.nim
              WHERE kd.mata_kuliah_id = '$id_mk' AND k.status = 'disetujui'
              ORDER BY m.nama ASC";
$res_mhs = $conn->query($query_mhs);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Absensi - <?= $mk['nama_mk'] ?></title>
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
                <li><a href="dosen_absensi.php" class="active"><i class="fas fa-calendar-check"></i> Kelola Absensi</a></li>
                <li><a href="dosen_tugas.php"><i class="fas fa-tasks"></i> Kelola Tugas</a></li>
                <li><a href="dosen_mahasiswa.php"><i class="fas fa-users"></i> Data Mahasiswa</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Kelola Absensi</h2>
                <a href="dosen_matakuliah.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <div class="content-area">
                <div class="card">
                    <h3 style="color:var(--primary-color)"><?= $mk['nama_mk'] ?> (<?= $mk['kode_mk'] ?>)</h3>
                    <p>Silakan isi data pertemuan dan status kehadiran mahasiswa.</p>
                    
                    <form method="POST" action="">
                        <div style="display:flex; gap:20px; margin: 20px 0;">
                            <div>
                                <label>Pertemuan Ke-</label>
                                <input type="number" name="pertemuan" class="form-control" required min="1" max="16" placeholder="1-16">
                            </div>
                            <div>
                                <label>Tanggal</label>
                                <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>

                        <table class="table">
                            <thead>
                                <tr>
                                    <th>NIM</th>
                                    <th>Nama Mahasiswa</th>
                                    <th>Status Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($res_mhs->num_rows > 0): ?>
                                    <?php while($m = $res_mhs->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $m['nim'] ?></td>
                                            <td><?= $m['nama'] ?></td>
                                            <td>
                                                <select name="status[<?= $m['nim'] ?>]" class="form-control" style="width:auto;">
                                                    <option value="hadir">Hadir</option>
                                                    <option value="ijin">Ijin</option>
                                                    <option value="sakit">Sakit</option>
                                                    <option value="alpha">Alpha</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center text-danger">Tidak ada mahasiswa. (Mungkin KRS belum divalidasi Prodi)</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <?php if ($res_mhs->num_rows > 0): ?>
                            <button type="submit" name="simpan" class="btn btn-primary" style="margin-top:15px">
                                <i class="fas fa-save"></i> Simpan Absensi
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>