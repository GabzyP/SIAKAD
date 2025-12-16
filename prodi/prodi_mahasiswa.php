<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'prodi') {
    header("Location: ../index.php");
    exit;
}

$prodi_id = $_SESSION['prodi_id'];
$nama_prodi = $_SESSION['nama'];

if (isset($_POST['tambah_mhs'])) {
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $angkatan = trim($_POST['angkatan']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $cek_user = $conn->query("SELECT id FROM users WHERE username = '$username'");
    $cek_nim = $conn->query("SELECT nim FROM mahasiswa WHERE nim = '$nim'");

    if ($cek_user->num_rows > 0) {
        echo "<script>alert('Gagal! Username sudah dipakai.');</script>";
    } elseif ($cek_nim->num_rows > 0) {
        echo "<script>alert('Gagal! NIM sudah terdaftar.');</script>";
    } else {
        $conn->begin_transaction();
        try {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $stmt1 = $conn->prepare("INSERT INTO users (username, password, role, email, is_active) VALUES (?, ?, 'mahasiswa', ?, 1)");
            $stmt1->bind_param("sss", $username, $hashed_pass, $email);
            $stmt1->execute();
            $user_id = $conn->insert_id;

            $stmt2 = $conn->prepare("INSERT INTO mahasiswa (nim, user_id, nama, angkatan, prodi_id, status, semester_aktif) VALUES (?, ?, ?, ?, ?, 'aktif', 1)");
            $stmt2->bind_param("sisii", $nim, $user_id, $nama, $angkatan, $prodi_id);
            $stmt2->execute();

            $conn->commit();
            echo "<script>alert('Mahasiswa berhasil ditambahkan!'); window.location.href='prodi_mahasiswa.php';</script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
        }
    }
}

if (isset($_GET['hapus_user'])) {
    $id_user = $_GET['hapus_user'];
    $conn->query("DELETE FROM users WHERE id = '$id_user'");
    header("Location: prodi_mahasiswa.php");
}

$query = "SELECT m.*, u.username, u.email 
          FROM mahasiswa m 
          LEFT JOIN users u ON m.user_id = u.id 
          WHERE m.prodi_id = '$prodi_id' 
          ORDER BY m.angkatan DESC, m.nim ASC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Mahasiswa - SIAKAD</title>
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
                <li><a href="prodi_mahasiswa.php" class="active"><i class="fas fa-user-graduate"></i> Data Mahasiswa</a></li>
                <li><a href="prodi_relasi.php"><i class="fas fa-users"></i> Relasi Ortu</a></li>
                <li><a href="prodi_validasi_prestasi.php"><i class="fas fa-trophy"></i> Validasi Prestasi</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Kelola Data Mahasiswa</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-name"><?= $nama_prodi ?></div>
                    </div>
                </div>
            </div>

            <div class="content-area">
                <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
                    
                    <div class="card">
                        <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                            <i class="fas fa-user-plus"></i> Tambah Mahasiswa
                        </h3>
                        <form method="POST" action="">
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>NIM</label>
                                <input type="text" name="nim" class="form-control" required placeholder="Nomor Induk Mahasiswa" style="width:100%; padding:8px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" required placeholder="Nama Mahasiswa" style="width:100%; padding:8px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>Angkatan</label>
                                <input type="number" name="angkatan" class="form-control" required value="<?= date('Y') ?>" style="width:100%; padding:8px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" required style="width:100%; padding:8px;">
                            </div>
                            
                            <hr style="margin: 15px 0; border: 0; border-top: 1px dashed #ccc;">
                            
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>Username</label>
                                <input type="text" name="username" class="form-control" required style="width:100%; padding:8px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" required style="width:100%; padding:8px;">
                            </div>
                            
                            <button type="submit" name="tambah_mhs" class="btn btn-primary" style="width: 100%; padding: 10px; cursor: pointer; background: var(--primary-color); color: white; border: none; border-radius: 4px;">
                                <i class="fas fa-save"></i> Simpan Data
                            </button>
                        </form>
                    </div>

                    <div class="table-container" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                        <h3 style="margin-bottom: 15px;">Daftar Mahasiswa</h3>
                        <table class="table" style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f8f9fa; text-align: left;">
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">NIM</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Nama</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Angkatan</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Status</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while($m = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?= $m['nim'] ?></td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <strong><?= $m['nama'] ?></strong><br>
                                            <small style="color:#888"><?= $m['email'] ?></small>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?= $m['angkatan'] ?></td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <span class="badge badge-success" style="background: #28a745; color: white; padding: 3px 8px; border-radius: 10px; font-size: 12px;">
                                                <?= ucfirst($m['status']) ?>
                                            </span>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <a href="?hapus_user=<?= $m['user_id'] ?>" 
                                               class="btn btn-danger btn-sm" 
                                               style="color: red;"
                                               onclick="return confirm('Hapus data mahasiswa ini? Data KRS dan Nilai akan ikut terhapus!')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center" style="padding:20px;">Belum ada data mahasiswa.</td></tr>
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