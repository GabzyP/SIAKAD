<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'prodi') {
    header("Location: ../index.php");
    exit;
}

$nama_prodi = $_SESSION['nama'];
$prodi_id = $_SESSION['prodi_id'];

if (isset($_POST['simpan_mk'])) {
    $kode = $_POST['kode_mk'];
    $nama = $_POST['nama_mk'];
    $sks = $_POST['sks'];
    $smt = $_POST['semester'];
    $jenis = $_POST['jenis'];
    $dosen = !empty($_POST['dosen_nidn']) ? $_POST['dosen_nidn'] : NULL;
    $tahun_sekarang = date('Y'); 

    $cek = $conn->query("SELECT id FROM mata_kuliah WHERE kode_mk = '$kode'");
    if ($cek->num_rows > 0) {
        echo "<script>alert('Gagal! Kode Mata Kuliah sudah ada.');</script>";
    } else {
        $conn->begin_transaction();

        try {
            $stmt1 = $conn->prepare("INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, semester, jenis, prodi_id, dosen_pengampu) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt1->bind_param("ssiisss", $kode, $nama, $sks, $smt, $jenis, $prodi_id, $dosen);
            $stmt1->execute();
            

            $new_mk_id = $conn->insert_id;
            $stmt2 = $conn->prepare("INSERT INTO kurikulum (prodi_id, mata_kuliah_id, semester, tahun_kurikulum, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt2->bind_param("iiis", $prodi_id, $new_mk_id, $smt, $tahun_sekarang);
            $stmt2->execute();

            $conn->commit();
            echo "<script>alert('Mata Kuliah berhasil ditambahkan ke Kurikulum!'); window.location.href='prodi_kurikulum.php';</script>";

        } catch (Exception $e) {
            $conn->rollback(); 
            echo "<script>alert('Error Sistem: " . $e->getMessage() . "');</script>";
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_mk = $_GET['hapus'];
    $conn->query("DELETE FROM mata_kuliah WHERE id = '$id_mk'");
    header("Location: prodi_kurikulum.php");
}

$list_dosen = $conn->query("SELECT nidn, nama FROM dosen ORDER BY nama ASC");

$query_mk = "SELECT mk.*, d.nama as nama_dosen 
             FROM mata_kuliah mk 
             LEFT JOIN dosen d ON mk.dosen_pengampu = d.nidn 
             WHERE mk.prodi_id = '$prodi_id' 
             ORDER BY mk.semester ASC, mk.kode_mk ASC";
$result_mk = $conn->query($query_mk);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Kurikulum - SIAKAD</title>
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
                <li><a href="prodi_kurikulum.php" class="active"><i class="fas fa-book"></i> Kurikulum & MK</a></li>
                <li><a href="prodi_dosen.php"><i class="fas fa-chalkboard-teacher"></i> Data Dosen</a></li>
                <li><a href="prodi_mahasiswa.php"><i class="fas fa-user-graduate"></i> Data Mahasiswa</a></li>
                <li><a href="prodi_relasi.php"><i class="fas fa-users"></i> Relasi Ortu</a></li>
                <li><a href="prodi_validasi_prestasi.php"><i class="fas fa-trophy"></i> Validasi Prestasi</a></li>
                <li><a href="../logout.php" onclick="return confirm('Logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Kurikulum & Mata Kuliah</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-name"><?= $nama_prodi ?></div>
                    </div>
                </div>
            </div>

            <div class="content-area">
                <div class="card" style="margin-bottom: 20px;">
                    <h3 style="margin-bottom: 15px; color: var(--primary-color);">
                        <i class="fas fa-plus-circle"></i> Tambah Mata Kuliah Baru
                    </h3>
                    <form method="POST" action="">
                        <div style="display: grid; grid-template-columns: 1fr 2fr 1fr; gap: 15px;">
                            <div>
                                <label>Kode MK</label>
                                <input type="text" name="kode_mk" class="form-control" placeholder="Contoh: TIF101" required>
                            </div>
                            <div>
                                <label>Nama Mata Kuliah</label>
                                <input type="text" name="nama_mk" class="form-control" placeholder="Nama Mata Kuliah" required>
                            </div>
                            <div>
                                <label>SKS</label>
                                <input type="number" name="sks" class="form-control" min="1" max="6" value="3" required>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 2fr; gap: 15px; margin-top: 15px;">
                            <div>
                                <label>Semester</label>
                                <select name="semester" class="form-control">
                                    <?php for($i=1; $i<=6; $i++) echo "<option value='$i'>Semester $i</option>"; ?>
                                </select>
                            </div>
                            <div>
                                <label>Jenis</label>
                                <select name="jenis" class="form-control">
                                    <option value="wajib">Wajib</option>
                                    <option value="pilihan">Pilihan</option>
                                </select>
                            </div>
                            <div>
                                <label>Dosen Pengampu</label>
                                <select name="dosen_nidn" class="form-control">
                                    <option value="">-- Belum Ditentukan --</option>
                                    <?php while($d = $list_dosen->fetch_assoc()): ?>
                                        <option value="<?= $d['nidn'] ?>"><?= $d['nama'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" name="simpan_mk" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-save"></i> Simpan Mata Kuliah
                        </button>
                    </form>
                </div>

                <div class="table-container">
                    <h3>Daftar Mata Kuliah Aktif</h3>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Smt</th>
                                <th>Kode</th>
                                <th>Mata Kuliah</th>
                                <th>SKS</th>
                                <th>Jenis</th>
                                <th>Dosen Pengampu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_mk->num_rows > 0): ?>
                                <?php while($row = $result_mk->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="badge badge-info"><?= $row['semester'] ?></span></td>
                                        <td><?= $row['kode_mk'] ?></td>
                                        <td><strong><?= $row['nama_mk'] ?></strong></td>
                                        <td><?= $row['sks'] ?></td>
                                        <td><?= ucfirst($row['jenis']) ?></td>
                                        <td>
                                            <?= $row['nama_dosen'] ? $row['nama_dosen'] : '<em class="text-danger">Belum diset</em>' ?>
                                        </td>
                                        <td>
                                            <a href="?hapus=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus MK ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center">Belum ada data mata kuliah.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>