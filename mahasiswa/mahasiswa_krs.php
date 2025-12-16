<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('mahasiswa')) {
    redirectToDashboard();
}

$nim = $_SESSION['nim'];
$nama = $_SESSION['nama'];
$mahasiswa = getMahasiswaByNim($nim);
$tahun_akademik = getTahunAkademik();

$query = "SELECT * FROM krs 
          WHERE mahasiswa_nim = '$nim' 
          AND tahun_akademik = '$tahun_akademik'
          ORDER BY id DESC LIMIT 1";
$krs_result = $conn->query($query);
$krs_ada = $krs_result->num_rows > 0;
$krs = $krs_ada ? $krs_result->fetch_assoc() : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_mk'])) {
    $mk_id = (int)$_POST['mata_kuliah_id'];
    
    if (!$krs_ada || $krs['status'] == 'disetujui' || $krs['status'] == 'ditolak') {
        $query = "INSERT INTO krs (mahasiswa_nim, semester, tahun_akademik, status) 
                  VALUES ('$nim', {$mahasiswa['semester_aktif']}, '$tahun_akademik', 'draft')";
        $conn->query($query);
        $krs_id = $conn->insert_id;
        
        $krs = $conn->query("SELECT * FROM krs WHERE id = $krs_id")->fetch_assoc();
    } else {
        $krs_id = $krs['id'];
    }
    
    $check = $conn->query("SELECT id FROM krs_detail WHERE krs_id = $krs_id AND mata_kuliah_id = $mk_id");
    
    if ($check->num_rows == 0) {
        $query = "INSERT INTO krs_detail (krs_id, mata_kuliah_id) VALUES ($krs_id, $mk_id)";
        if ($conn->query($query)) {
            $query = "UPDATE krs SET total_sks = (
                        SELECT SUM(mk.sks) 
                        FROM krs_detail kd 
                        JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id 
                        WHERE kd.krs_id = $krs_id
                      ) WHERE id = $krs_id";
            $conn->query($query);
            
            setAlert('success', 'Mata kuliah berhasil ditambahkan ke KRS!');
        } else {
            setAlert('danger', 'Gagal menambahkan mata kuliah!');
        }
    } else {
        setAlert('warning', 'Mata kuliah sudah ada di KRS!');
    }
    
    header('Location: mahasiswa_krs.php');
    exit();
}

if (isset($_GET['hapus']) && $krs && $krs['status'] == 'draft') {
    $detail_id = (int)$_GET['hapus'];
    $query = "DELETE FROM krs_detail WHERE id = $detail_id AND krs_id = {$krs['id']}";
    if ($conn->query($query)) {
        $query = "UPDATE krs SET total_sks = (
                    SELECT COALESCE(SUM(mk.sks), 0)
                    FROM krs_detail kd 
                    JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id 
                    WHERE kd.krs_id = {$krs['id']}
                  ) WHERE id = {$krs['id']}";
        $conn->query($query);
        setAlert('success', 'Mata kuliah berhasil dihapus dari KRS!');
    }
    header('Location: mahasiswa_krs.php');
    exit();
}

if (isset($_POST['ajukan_krs']) && $krs && $krs['status'] == 'draft') {
    $query = "UPDATE krs SET status = 'diajukan', tanggal_pengajuan = NOW() WHERE id = {$krs['id']}";
    if ($conn->query($query)) {
        sendNotifikasi($_SESSION['user_id'], 'KRS Diajukan', 'KRS Anda telah diajukan dan menunggu persetujuan', 'info');
        logAktivitas($_SESSION['user_id'], 'Ajukan KRS', "Mengajukan KRS dengan total {$krs['total_sks']} SKS");
        setAlert('success', 'KRS berhasil diajukan! Menunggu persetujuan.');
    }
    header('Location: mahasiswa_krs.php');
    exit();
}

$semester = $mahasiswa['semester_aktif'];
$query = "SELECT DISTINCT mk.* 
          FROM mata_kuliah mk
          LEFT JOIN kurikulum k ON mk.id = k.mata_kuliah_id AND k.prodi_id = {$mahasiswa['prodi_id']} AND k.is_active = 1
          WHERE mk.semester = $semester
          ORDER BY mk.kode_mk";
$mk_tersedia = $conn->query($query);

if ($krs) {
    $query = "SELECT kd.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama as nama_dosen
              FROM krs_detail kd
              JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
              LEFT JOIN dosen d ON mk.dosen_pengampu = d.nidn
              WHERE kd.krs_id = {$krs['id']}
              ORDER BY mk.kode_mk";
    $krs_detail = $conn->query($query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Rencana Studi - SIAKAD D3 TI</title>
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
                <li><a href="mahasiswa_krs.php" class="active"><i class="fas fa-clipboard-list"></i><span>Kartu Rencana Studi</span></a></li>
                <li><a href="mahasiswa_nilai.php"><i class="fas fa-chart-line"></i><span>Nilai & KHS</span></a></li>
                <li><a href="mahasiswa_absensi.php"><i class="fas fa-calendar-check"></i><span>Kehadiran</span></a></li>
                <li><a href="mahasiswa_tugas.php"><i class="fas fa-tasks"></i><span>Tugas Kuliah</span></a></li>
                <li><a href="mahasiswa_jadwal.php"><i class="fas fa-calendar-alt"></i><span>Jadwal Kuliah</span></a></li>
                <li><a href="mahasiswa_profil.php"><i class="fas fa-user-circle"></i><span>Profil</span></a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Kartu Rencana Studi (KRS)</h2>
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
                            <h3>Informasi KRS</h3>
                            <p class="text-muted">Tahun Akademik: <?= $tahun_akademik ?> | Semester: <?= $semester ?></p>
                        </div>
                        <?php if ($krs): ?>
                            <div>
                                <span class="badge badge-<?= 
                                    $krs['status'] == 'disetujui' ? 'success' : 
                                    ($krs['status'] == 'diajukan' ? 'info' : 
                                    ($krs['status'] == 'ditolak' ? 'danger' : 'warning')) 
                                ?>">
                                    <?= strtoupper($krs['status']) ?>
                                </span>
                                <strong style="margin-left: 15px;">Total SKS: <?= $krs['total_sks'] ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($krs && $krs['status'] == 'ditolak' && $krs['catatan']): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle"></i>
                        <strong>KRS Ditolak:</strong> <?= $krs['catatan'] ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!isPeriodeKRS() && (!$krs || $krs['status'] == 'draft')): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        Bukan periode pengisian KRS. Periode KRS: 1-14 Agustus (Ganjil) / 1-14 Februari (Genap)
                    </div>
                <?php endif; ?>
                
                <?php if ($krs && $krs_detail->num_rows > 0): ?>
                    <div class="table-container">
                        <h3><i class="fas fa-list"></i> Daftar Mata Kuliah KRS</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th>SKS</th>
                                    <th>Dosen Pengampu</th>
                                    <?php if ($krs['status'] == 'draft'): ?>
                                        <th>Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($d = $krs_detail->fetch_assoc()): 
                                ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= $d['kode_mk'] ?></td>
                                        <td><?= $d['nama_mk'] ?></td>
                                        <td><?= $d['sks'] ?></td>
                                        <td><?= $d['nama_dosen'] ?? '-' ?></td>
                                        <?php if ($krs['status'] == 'draft'): ?>
                                            <td>
                                                <a href="?hapus=<?= $d['id'] ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Hapus mata kuliah ini dari KRS?')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        
                        <?php if ($krs['status'] == 'draft'): ?>
                            <div class="mt-3 text-center">
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="ajukan_krs" class="btn btn-success" onclick="return confirm('Ajukan KRS ini? Setelah diajukan tidak bisa diubah.')">
                                        <i class="fas fa-paper-plane"></i> Ajukan KRS
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$krs || $krs['status'] == 'draft' || $krs['status'] == 'ditolak'): ?>
                    <div class="table-container mt-3">
                        <h3><i class="fas fa-plus-circle"></i> Tambah Mata Kuliah ke KRS</h3>
                        <p class="text-muted mb-3">Pilih mata kuliah untuk semester <?= $semester ?></p>
                        
                        <?php if ($mk_tersedia->num_rows > 0): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Kode MK</th>
                                        <th>Nama Mata Kuliah</th>
                                        <th>SKS</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($mk = $mk_tersedia->fetch_assoc()): 
                                        $sudah_ada = false;
                                        if ($krs) {
                                            $check = $conn->query("SELECT id FROM krs_detail WHERE krs_id = {$krs['id']} AND mata_kuliah_id = {$mk['id']}");
                                            $sudah_ada = $check->num_rows > 0;
                                        }
                                    ?>
                                        <tr>
                                            <td><?= $mk['kode_mk'] ?></td>
                                            <td><?= $mk['nama_mk'] ?></td>
                                            <td><?= $mk['sks'] ?></td>
                                            <td>
                                                <?php if ($sudah_ada): ?>
                                                    <span class="badge badge-success">Sudah ditambahkan</span>
                                                <?php else: ?>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="mata_kuliah_id" value="<?= $mk['id'] ?>">
                                                        <button type="submit" name="tambah_mk" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-plus"></i> Tambah
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted text-center">Tidak ada mata kuliah tersedia untuk semester ini</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>