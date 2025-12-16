<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'prodi') {
    header("Location: ../index.php"); exit;
}

$nama_prodi = $_SESSION['nama'];

if (isset($_POST['hubungkan'])) {
    $nim_mhs = $_POST['nim'];
    $id_ortu = $_POST['id_ortu'];
    
    $query = "UPDATE mahasiswa SET orang_tua_id = '$id_ortu' WHERE nim = '$nim_mhs'";
    
    if ($conn->query($query)) {
        echo "<script>alert('Berhasil menghubungkan Orang Tua dan Mahasiswa!'); window.location.href='prodi_relasi.php';</script>";
    } else {
        echo "<script>alert('Gagal: " . $conn->error . "');</script>";
    }
}

if (isset($_GET['reset_nim'])) {
    $nim_reset = $_GET['reset_nim'];
    $conn->query("UPDATE mahasiswa SET orang_tua_id = NULL WHERE nim = '$nim_reset'");
    echo "<script>alert('Hubungan data dilepas.'); window.location.href='prodi_relasi.php';</script>";
}

$list_mhs = $conn->query("SELECT nim, nama FROM mahasiswa ORDER BY nama ASC");

$list_ortu = $conn->query("SELECT id, nama FROM orang_tua ORDER BY nama ASC");

$query_relasi = "SELECT m.nim, m.nama as nama_mhs, m.angkatan, ot.nama as nama_ortu 
                 FROM mahasiswa m
                 JOIN orang_tua ot ON m.orang_tua_id = ot.id
                 ORDER BY m.nama ASC";
$data_relasi = $conn->query($query_relasi);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Relasi Orang Tua & Anak - SIAKAD</title>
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
                <li><a href="prodi_relasi.php" class="active"><i class="fas fa-users"></i> Relasi Ortu</a></li>
                <li><a href="prodi_validasi_prestasi.php"><i class="fas fa-trophy"></i> Validasi Prestasi</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Hubungkan Data Orang Tua</h2>
            </div>

            <div class="content-area">
                <div class="card" style="margin-bottom:20px;">
                    <h3><i class="fas fa-link"></i> Hubungkan Akun</h3>
                    <p class="text-muted">Pilih Mahasiswa dan Orang Tua untuk menghubungkan data mereka.</p>
                    
                    <form method="POST" style="display:grid; grid-template-columns: 1fr 1fr auto; gap:15px; align-items:end;">
                        <div>
                            <label>Pilih Mahasiswa</label>
                            <select name="nim" class="form-control" required>
                                <option value="">-- Cari Mahasiswa --</option>
                                <?php 
                                $list_mhs->data_seek(0); 
                                while($m = $list_mhs->fetch_assoc()): 
                                ?>
                                    <option value="<?= $m['nim'] ?>"><?= $m['nim'] ?> - <?= $m['nama'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label>Pilih Orang Tua</label>
                            <select name="id_ortu" class="form-control" required>
                                <option value="">-- Cari Orang Tua --</option>
                                <?php 
                                $list_ortu->data_seek(0);
                                while($o = $list_ortu->fetch_assoc()): 
                                ?>
                                    <option value="<?= $o['id'] ?>"><?= $o['nama'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <button type="submit" name="hubungkan" class="btn btn-primary" style="height:40px;">
                            <i class="fas fa-save"></i> Simpan Relasi
                        </button>
                    </form>
                </div>

                <div class="table-container">
                    <h3>Data Terhubung</h3>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>NIM</th>
                                <th>Nama Mahasiswa</th>
                                <th>Angkatan</th>
                                <th>Nama Orang Tua</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($data_relasi->num_rows > 0): ?>
                                <?php while($d = $data_relasi->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $d['nim'] ?></td>
                                        <td><strong><?= $d['nama_mhs'] ?></strong></td>
                                        <td><?= $d['angkatan'] ?></td>
                                        <td><?= $d['nama_ortu'] ?></td>
                                        <td>
                                            <a href="?reset_nim=<?= $d['nim'] ?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Lepas hubungan akun ini?')">
                                                <i class="fas fa-unlink"></i> Lepas
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center">Belum ada data mahasiswa yang dihubungkan dengan orang tua.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>