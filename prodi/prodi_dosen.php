<?php
require_once '../config.php';
require_once '../includes.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'prodi') {
    header("Location: ../index.php");
    exit;
}

$prodi_id = $_SESSION['prodi_id'];
$nama_prodi = $_SESSION['nama'] ?? 'Admin Prodi';

if (isset($_POST['tambah_dosen'])) {
    $nidn = trim($_POST['nidn']);
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $cek_user = $conn->query("SELECT id FROM users WHERE username = '$username'");
    $cek_nidn = $conn->query("SELECT nidn FROM dosen WHERE nidn = '$nidn'");
    
    if ($cek_user && $cek_user->num_rows > 0) {
        echo "<script>alert('Gagal! Username sudah digunakan.');</script>";
    } elseif ($cek_nidn && $cek_nidn->num_rows > 0) {
        echo "<script>alert('Gagal! NIDN sudah terdaftar.');</script>";
    } else {
        $conn->begin_transaction();
        try {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $stmt1 = $conn->prepare("INSERT INTO users (username, password, role, email, is_active) VALUES (?, ?, 'dosen', ?, 1)");
            $stmt1->bind_param("sss", $username, $hashed_pass, $email);
            $stmt1->execute();
            $new_user_id = $conn->insert_id; 
            
            $stmt2 = $conn->prepare("INSERT INTO dosen (nidn, user_id, nama, email, prodi_id) VALUES (?, ?, ?, ?, ?)");
            $stmt2->bind_param("sisss", $nidn, $new_user_id, $nama, $email, $prodi_id);
            $stmt2->execute();
            
            $conn->commit();
            echo "<script>alert('Dosen berhasil ditambahkan!'); window.location.href='prodi_dosen.php';</script>";
        } catch (Exception $e) {
            $conn->rollback(); 
            echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
        }
    }
}

if (isset($_POST['edit_dosen'])) {
    $user_id = $_POST['user_id']; 
    $nidn = trim($_POST['nidn']);
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $conn->begin_transaction();
    try {
        if (!empty($password)) {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $stmt1 = $conn->prepare("UPDATE users SET username=?, email=?, password=? WHERE id=?");
            $stmt1->bind_param("sssi", $username, $email, $hashed_pass, $user_id);
        } else {
            $stmt1 = $conn->prepare("UPDATE users SET username=?, email=? WHERE id=?");
            $stmt1->bind_param("ssi", $username, $email, $user_id);
        }
        $stmt1->execute();
        $stmt2 = $conn->prepare("UPDATE dosen SET nidn=?, nama=? email=? WHERE user_id=?");
        $stmt2->bind_param("ssi", $nidn, $nama, $email, $user_id);
        $stmt2->execute();

        $conn->commit();
        echo "<script>alert('Data Dosen berhasil diperbarui!'); window.location.href='prodi_dosen.php';</script>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Gagal update: " . $e->getMessage() . "');</script>";
    }
}

if (isset($_GET['hapus_user'])) {
    $id_user = $_GET['hapus_user'];
    $conn->query("DELETE FROM users WHERE id = '$id_user'");
    header("Location: prodi_dosen.php");
}

$query = "SELECT d.*, u.username, u.is_active 
          FROM dosen d 
          JOIN users u ON d.user_id = u.id 
          WHERE d.prodi_id = '$prodi_id' 
          ORDER BY d.nama ASC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Dosen - SIAKAD</title>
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
                <li><a href="prodi_dosen.php" class="active"><i class="fas fa-chalkboard-teacher"></i> Data Dosen</a></li>
                <li><a href="prodi_mahasiswa.php"><i class="fas fa-user-graduate"></i> Data Mahasiswa</a></li>
                <li><a href="prodi_relasi.php"><i class="fas fa-users"></i> Relasi Ortu</a></li>
                <li><a href="prodi_validasi_prestasi.php"><i class="fas fa-trophy"></i> Validasi Prestasi</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Kelola Data Dosen</h2>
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
                            <i class="fas fa-user-plus"></i> Tambah Dosen
                        </h3>
                        <form method="POST" action="">
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>NIDN</label>
                                <input type="text" name="nidn" class="form-control" required style="width:100%; padding:8px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>Nama Lengkap & Gelar</label>
                                <input type="text" name="nama" class="form-control" required placeholder="Contoh: Budi, M.Kom" style="width:100%; padding:8px;">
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
                            <button type="submit" name="tambah_dosen" class="btn btn-primary" style="width: 100%; padding: 10px; cursor: pointer; background: #2c3e50; color: white; border: none; border-radius: 4px;">
                                <i class="fas fa-save"></i> Simpan Data
                            </button>
                        </form>
                    </div>

                    <div class="table-container" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                        <h3 style="margin-bottom: 15px;">Daftar Dosen Aktif</h3>
                        <table class="table" style="width:100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f8f9fa; text-align: left;">
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">NIDN</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Nama Dosen</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Username</th>
                                    <th style="padding: 10px; border-bottom: 2px solid #dee2e6;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result && $result->num_rows > 0): ?>
                                    <?php while($d = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?= $d['nidn'] ?></td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <strong><?= $d['nama'] ?></strong><br>
                                            <small style="color:#777"><?= $d['email'] ?></small>
                                        </td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?= $d['username'] ?></td>
                                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                                            <button class="btn btn-sm" 
                                                    style="background: #ffc107; color: #333; margin-right:5px; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;"
                                                    data-userid="<?= $d['user_id'] ?? '' ?>"
                                                    data-nidn="<?= $d['nidn'] ?? '' ?>"
                                                    data-nama="<?= htmlspecialchars($d['nama'] ?? '') ?>"
                                                    data-username="<?= htmlspecialchars($d['username'] ?? '') ?>"
                                                    data-email="<?= htmlspecialchars($d['email'] ?? '') ?>"
                                                    onclick="editDosen(this)">
                                                <i class="fas fa-edit"></i>
                                            </button>

                                            <a href="?hapus_user=<?= $d['user_id'] ?>" 
                                               class="btn btn-danger btn-sm" 
                                               style="color: red;"
                                               onclick="return confirm('Yakin hapus dosen ini? Akun akan ikut terhapus.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center" style="padding: 20px; text-align: center;">Belum ada data dosen.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <div id="modalEditDosen" style="display:none; position:fixed; z-index:999; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.5);">
        <div style="background-color:#fff; margin:5% auto; padding:20px; border:1px solid #888; width:40%; border-radius:8px;">
            <h3 style="margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">Edit Data Dosen</h3>
            <form method="POST">
                <input type="hidden" name="user_id" id="edit_userid">
                
                <div style="margin-bottom:10px;">
                    <label>NIDN</label>
                    <input type="text" name="nidn" id="edit_nidn" required style="width:100%; padding:8px;">
                </div>
                <div style="margin-bottom:10px;">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" id="edit_nama" required style="width:100%; padding:8px;">
                </div>
                <div style="margin-bottom:10px;">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" required style="width:100%; padding:8px;">
                </div>
                <div style="margin-bottom:10px;">
                    <label>Username</label>
                    <input type="text" name="username" id="edit_username" required style="width:100%; padding:8px;">
                </div>
                <div style="margin-bottom:15px;">
                    <label>Password Baru</label>
                    <input type="password" name="password" style="width:100%; padding:8px;" placeholder="***">
                </div>
                
                <div style="text-align:right;">
                    <button type="button" onclick="document.getElementById('modalEditDosen').style.display='none'" style="padding:8px 15px; cursor:pointer;">Batal</button>
                    <button type="submit" name="edit_dosen" style="background:#28a745; color:white; border:none; padding:8px 15px; border-radius:4px; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function editDosen(btn) {
        document.getElementById('edit_userid').value = btn.getAttribute('data-userid');
        document.getElementById('edit_nidn').value = btn.getAttribute('data-nidn');
        document.getElementById('edit_nama').value = btn.getAttribute('data-nama');
        document.getElementById('edit_username').value = btn.getAttribute('data-username');
        document.getElementById('edit_email').value = btn.getAttribute('data-email');
        document.getElementById('modalEditDosen').style.display = 'block';
    }
    </script>
</body>
</html>