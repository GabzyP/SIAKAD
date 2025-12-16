<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('mahasiswa')) {
    redirectToDashboard();
}

$nim  = $_SESSION['nim'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_profil'])) {
    if ($_FILES['foto_profil']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['foto_profil']['name'];
        $filetmp = $_FILES['foto_profil']['tmp_name'];
        $filesize = $_FILES['foto_profil']['size'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            if ($filesize <= 2 * 1024 * 1024) { 
                $new_filename = $nim . '_' . time() . '.' . $ext;
                $upload_path = 'uploads/mahasiswa/' . $new_filename;

                if (!file_exists('uploads/mahasiswa/')) {
                    mkdir('uploads/mahasiswa/', 0777, true);
                }

                if (move_uploaded_file($filetmp, $upload_path)) {
                    $old = $conn->query("SELECT foto FROM mahasiswa WHERE nim='$nim'")->fetch_assoc();
                    if (!empty($old['foto']) && file_exists('uploads/mahasiswa/' . $old['foto'])) {
                        unlink('uploads/mahasiswa/' . $old['foto']);
                    }
                    $conn->query("UPDATE mahasiswa SET foto = '$new_filename' WHERE nim = '$nim'");
                    setAlert('success', 'Foto profil berhasil diperbarui!');
                }
            } else {
                setAlert('warning', 'Ukuran foto maksimal 2MB.');
            }
        } else {
            setAlert('danger', 'Format harus JPG atau PNG.');
        }
    }
    header("Location: mahasiswa_profil.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_data'])) {
    $telepon = clean($_POST['telepon']);
    $alamat = clean($_POST['alamat']);
    $tanggal_lahir = clean($_POST['tanggal_lahir']);
    $jenis_kelamin = clean($_POST['jenis_kelamin']);

    $q = "UPDATE mahasiswa SET 
          telepon = '$telepon', 
          alamat = '$alamat', 
          tanggal_lahir = '$tanggal_lahir', 
          jenis_kelamin = '$jenis_kelamin' 
          WHERE nim = '$nim'";
    
    if ($conn->query($q)) {
        setAlert('success', 'Data pribadi berhasil diperbarui.');
        header("Location: mahasiswa_profil.php");
        exit();
    } else {
        setAlert('danger', 'Gagal update: ' . $conn->error);
    }
}

$mahasiswa = getMahasiswaByNim($nim);
if (!$mahasiswa) { setAlert('danger', 'Data tidak ditemukan.'); }

$jenis_kelamin = '-';
if (!empty($mahasiswa['jenis_kelamin'])) {
    if ($mahasiswa['jenis_kelamin'] == 'L' || strtolower($mahasiswa['jenis_kelamin']) == 'laki-laki') {
        $jenis_kelamin = 'Laki-laki';
    } elseif ($mahasiswa['jenis_kelamin'] == 'P' || strtolower($mahasiswa['jenis_kelamin']) == 'perempuan') {
        $jenis_kelamin = 'Perempuan';
    } else {
        $jenis_kelamin = $mahasiswa['jenis_kelamin'];
    }
}

$tanggal_lahir = '-';
if (!empty($mahasiswa['tanggal_lahir']) && $mahasiswa['tanggal_lahir'] != '0000-00-00') {
    $tanggal_lahir = date('d-m-Y', strtotime($mahasiswa['tanggal_lahir']));
}

$status_akademik = !empty($mahasiswa['status']) ? ucfirst($mahasiswa['status']) : '-';

$fotopath = 'uploads/mahasiswa/';
$defaultFoto = 'assets/default-avatar.png'; 
if (!empty($mahasiswa['foto']) && file_exists($fotopath . $mahasiswa['foto'])) {
    $foto_url = $fotopath . $mahasiswa['foto'];
} else {
    $foto_url = "https://ui-avatars.com/api/?name=" . urlencode($mahasiswa['nama']) . "&background=random";
}

$prodi_nama = isset($mahasiswa['prodi_id']) ? 'Prodi ID: ' . $mahasiswa['prodi_id'] : '-';
$orang_tua_text = !empty($mahasiswa['orang_tua_id']) ? 'ID Orang Tua: ' . $mahasiswa['orang_tua_id'] : '-';
$angkatan = $mahasiswa['angkatan'] ?? '-';
$semester_akhir = $mahasiswa['semester_akhir'] ?? '-';

$status_class = 'badge-secondary';
if (isset($mahasiswa['status'])) {
    if ($mahasiswa['status'] == 'aktif') $status_class = 'badge-success';
    elseif ($mahasiswa['status'] == 'cuti') $status_class = 'badge-warning';
    elseif (in_array($mahasiswa['status'], ['nonaktif', 'dropout'])) $status_class = 'badge-danger';
}

if (isset($_POST['tambah_prestasi'])) {
    $uid = $_SESSION['user_id'];
    $q_mhs = $conn->query("SELECT nim FROM mahasiswa WHERE user_id = '$uid'");
    $d_mhs = $q_mhs->fetch_assoc();
    $nim_pelapor = $d_mhs['nim'];

    $nama_pres = $_POST['nama_prestasi'];
    $jenis = $_POST['jenis_prestasi'];
    $tingkat = $_POST['tingkat'];
    $peringkat = $_POST['peringkat'];
    $penyelenggara = $_POST['penyelenggara'];
    $tanggal = $_POST['tanggal'];

    $stmt = $conn->prepare("INSERT INTO prestasi (mahasiswa_nim, nama_prestasi, jenis_prestasi, tingkat, peringkat, penyelenggara, tanggal, status_validasi) VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu')");
    $stmt->bind_param("sssssss", $nim_pelapor, $nama_pres, $jenis, $tingkat, $peringkat, $penyelenggara, $tanggal);
    
    if ($stmt->execute()) {
        echo "<script>alert('Prestasi berhasil diajukan! Menunggu validasi Prodi.'); window.location.href='mahasiswa_profil.php';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan data.');</script>";
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Mahasiswa - SIAKAD D3 TI</title>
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
                <li><a href="mahasiswa_jadwal.php"><i class="fas fa-calendar-alt"></i><span>Jadwal Kuliah</span></a></li>
                <li><a href="mahasiswa_profil.php" class="active"><i class="fas fa-user-circle"></i><span>Profil</span></a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar profil-topbar">
                <div>
                    <h2>Profil Mahasiswa</h2>
                    <p class="topbar-subtitle">
                        Data pribadi dan informasi akademik Anda di Program Studi D3 TI.
                    </p>
                </div>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-avatar"><?= strtoupper(substr($mahasiswa['nama'], 0, 1)) ?></div>
                        <div>
                            <div class="user-name"><?= $mahasiswa['nama'] ?></div>
                            <div style="font-size: 12px; color: #e9ecef; text-align:right;"><?= $nim ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="content-area">
                <?php showAlert(); ?>

                <div class="profil-row">
                    <div class="card profil-card profil-card-main">
                        <div class="profil-header">
                            <div class="profil-photo-wrapper">
                                <div class="profil-photo-ring"></div>
                                
                                <div class="profil-photo" onclick="triggerUpload()" style="cursor: pointer;" title="Klik untuk ganti foto">
                                    <img src="<?= $foto_url ?>" alt="Foto Mahasiswa">
                                    <div class="photo-overlay">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                </div>
                                <form action="" method="POST" enctype="multipart/form-data" id="formUploadFoto" style="display:none;">
                                    <input type="file" name="foto_profil" id="fileInput" accept="image/*" onchange="document.getElementById('formUploadFoto').submit()">
                                </form>

                            </div>
                            <div class="profil-header-text">
                                <h2><?= $mahasiswa['nama'] ?? '-' ?></h2>
                                <p class="profil-nim">NIM: <?= $mahasiswa['nim'] ?? '-' ?></p>
                                <div class="profil-chip-row">
                                    <span class="profil-chip"><i class="fas fa-graduation-cap"></i> <?= $prodi_nama ?></span>
                                    <span class="profil-chip light"><i class="fas fa-id-card"></i> User ID: <?= $mahasiswa['user_id'] ?? '-' ?></span>
                                </div>
                                <div class="profil-status-row">
                                    <span class="badge <?= $status_class ?>">
                                        <i class="fas fa-circle"></i> <?= $status_akademik ?>
                                    </span>
                                    <span class="profil-small-text">
                                        Angkatan <?= $angkatan ?> • Semester <?= $semester_akhir ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="profil-stat-grid">
                        <div class="card profil-stat-card">
                            <div class="stat-icon"><i class="fas fa-calendar"></i></div>
                            <div class="stat-label">Angkatan</div>
                            <div class="stat-value"><?= $angkatan ?></div>
                        </div>
                        <div class="card profil-stat-card">
                            <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
                            <div class="stat-label">Semester Akhir</div>
                            <div class="stat-value"><?= $semester_akhir ?></div>
                        </div>
                        <div class="card profil-stat-card">
                            <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                            <div class="stat-label">Status Akademik</div>
                            <div class="stat-value"><?= $status_akademik ?></div>
                        </div>
                    </div>
                </div>

                <div class="profil-row">
                    <div class="card profil-info-card">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <h3 style="margin:0;"><i class="fas fa-id-card"></i> Data Pribadi</h3>
                            <button onclick="openModal()" style="background:none; border:none; cursor:pointer; color:#6c757d;" title="Edit Data Pribadi">
                                <i class="fas fa-pen"></i> Edit
                            </button>
                        </div>

                        <div class="profil-grid">
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-user"></i> Nama Lengkap</span>
                                <span class="value"><?= $mahasiswa['nama'] ?? '-' ?></span>
                            </div>
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-venus-mars"></i> Jenis Kelamin</span>
                                <span class="value"><?= $jenis_kelamin ?></span>
                            </div>
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-birthday-cake"></i> Tanggal Lahir</span>
                                <span class="value"><?= $tanggal_lahir ?></span>
                            </div>
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-phone"></i> Telepon</span>
                                <span class="value"><?= $mahasiswa['telepon'] ?? '-' ?></span>
                            </div>
                            <div class="profil-item profil-item-full">
                                <span class="label"><i class="fas fa-location-dot"></i> Alamat</span>
                                <span class="value"><?= $mahasiswa['alamat'] ?? '-' ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="card profil-info-card">
                        <h3><i class="fas fa-graduation-cap"></i> Informasi Akademik</h3>
                        <div class="profil-grid">
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-building-columns"></i> Program Studi</span>
                                <span class="value"><?= $prodi_nama ?></span>
                            </div>
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-calendar-day"></i> Angkatan</span>
                                <span class="value"><?= $angkatan ?></span>
                            </div>
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-layer-group"></i> Semester Akhir</span>
                                <span class="value"><?= $semester_akhir ?></span>
                            </div>
                            <div class="profil-item">
                                <span class="label"><i class="fas fa-toggle-on"></i> Status</span>
                                <span class="value">
                                    <span class="badge <?= $status_class ?>">
                                        <?= $status_akademik ?>
                                    </span>
                                </span>
                            </div>
                            <div class="profil-item profil-item-full">
                                <span class="label"><i class="fas fa-user-group"></i> Orang Tua / Wali</span>
                                <span class="value"><?= $orang_tua_text ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card profil-info-card" style="margin-top: 20px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                        <h3><i class="fas fa-trophy" style="color:#ffc107"></i> Riwayat Prestasi</h3>
                    </div>

                   <?php
                    if (isset($_SESSION['user_id'])) {
                        $uid = $_SESSION['user_id'];
                        $q_user = $conn->query("SELECT nim FROM mahasiswa WHERE user_id = '$uid'");
                        if ($q_user && $q_user->num_rows > 0) {
                            $d_user = $q_user->fetch_assoc();
                            $nim_login = $d_user['nim'];
                        } else {
                            $nim_login = ""; 
                        }
                    } else {
                        header("Location: ../index.php");
                        exit;
                    }
                    $q_valid = $conn->query("SELECT * FROM prestasi WHERE mahasiswa_nim = '$nim_login' AND status_validasi = 'disetujui' ORDER BY tanggal DESC");
                    $q_pending = $conn->query("SELECT * FROM prestasi WHERE mahasiswa_nim = '$nim_login' AND status_validasi != 'disetujui' ORDER BY created_at DESC");
                    ?>

                    <div style="padding: 20px;">                       
                        <button onclick="document.getElementById('modalPrestasi').style.display='block'" class="btn" style="background: var(--primary-color); color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; margin-bottom: 20px;">
                            <i class="fas fa-plus-circle"></i> Ajukan Prestasi Baru
                        </button>
                        <h4 style="border-left: 4px solid #28a745; padding-left: 10px; color: #333; margin-bottom: 10px;">
                            <i class="fas fa-medal" style="color: gold;"></i> Prestasi Tercatat
                        </h4>
                        <table class="table" style="width:100%; border-collapse: collapse; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                            <thead>
                                <tr style="background: #e9f7ef; text-align: center;">
                                    <th style="padding: 10px;">Nama Prestasi</th>
                                    <th style="padding: 10px;">Capaian</th>
                                    <th style="padding: 10px;">Peringkat</th>
                                    <th style="padding: 10px;">Tingkat</th>
                                    <th style="padding: 10px;">Tahun</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($q_valid->num_rows > 0): ?>
                                    <?php while($p = $q_valid->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #eee; background: white;">
                                        <td style="padding: 10px;">
                                            <strong><?= $p['nama_prestasi'] ?></strong><br>
                                            <small class="text-muted"><?= $p['penyelenggara'] ?></small>
                                        </td>
                                        <td style="padding: 10px;"><?= $p['jenis_prestasi'] ?></td>
                                        <td style="padding: 10px;"><?= $p['peringkat'] ?></td>
                                        <td style="padding: 10px;"><?= ucfirst($p['tingkat']) ?></td>
                                        <td style="padding: 10px;"><?= date('Y', strtotime($p['tanggal'])) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr style="background: white;"><td colspan="4" style="text-align:center; padding:15px; color:#888;">Belum ada prestasi yang divalidasi.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <h4 style="border-left: 4px solid orange; padding-left: 10px; color: #333; margin-bottom: 10px;">
                            <i class="fas fa-history" style="color: gray;"></i> Status Pengajuan
                        </h4>
                        <table class="table" style="width:100%; border-collapse: collapse; font-size: 0.9em; border: 1px solid #eee;">
                            <thead>
                                <tr style="background: #f8f9fa; text-align: left; color: #666;">
                                    <th style="padding: 8px;">Tanggal Input</th>
                                    <th style="padding: 8px;">Kegiatan</th>
                                    <th style="padding: 8px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($q_pending->num_rows > 0): ?>
                                    <?php while($p = $q_pending->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #eee; background: white;">
                                        <td style="padding: 8px;"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                                        <td style="padding: 8px;"><?= $p['nama_prestasi'] ?></td>
                                        <td style="padding: 8px;">
                                            <?php if($p['status_validasi'] == 'menunggu'): ?>
                                                <span style="background: #ffc107; color: #333; padding: 2px 8px; border-radius: 10px; font-size: 11px;">
                                                    <i class="fas fa-clock"></i> Menunggu Validasi
                                                </span>
                                            <?php else: ?>
                                                <span style="background: #dc3545; color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px;">
                                                    <i class="fas fa-times-circle"></i> Ditolak
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr style="background: white;"><td colspan="3" style="text-align:center; padding:10px; color:#aaa;">Tidak ada pengajuan yang sedang diproses.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </div>

                    <div id="modalPrestasi" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.5);">
                        <div style="background-color:#fff; margin:5% auto; padding:20px; border:1px solid #888; width:50%; border-radius:8px;">
                            <h3 style="margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">Input Prestasi Baru</h3>
                            <form method="POST">
                                <div style="margin-bottom:10px;">
                                    <label style="display:block; margin-bottom:5px;">Nama Kompetisi/Kegiatan</label>
                                    <input type="text" name="nama_prestasi" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                                </div>
                                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:10px;">
                                    <div>
                                        <label style="display:block; margin-bottom:5px;">Jenis Prestasi</label>
                                        <input type="text" name="jenis_prestasi" placeholder="Contoh: Lomba Coding" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                                    </div>
                                    <div>
                                        <label style="display:block; margin-bottom:5px;">Peringkat</label>
                                        <input type="text" name="peringkat" placeholder="Contoh: Juara 1" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                                    </div>
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label style="display:block; margin-bottom:5px;">Tingkat</label>
                                    <select name="tingkat" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                                        <option value="kampus">Kampus</option>
                                        <option value="regional">Regional / Wilayah</option>
                                        <option value="nasional">Nasional</option>
                                        <option value="internasional">Internasional</option>
                                    </select>
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label style="display:block; margin-bottom:5px;">Penyelenggara</label>
                                    <input type="text" name="penyelenggara" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                                </div>
                                <div style="margin-bottom:15px;">
                                    <label style="display:block; margin-bottom:5px;">Tanggal</label>
                                    <input type="date" name="tanggal" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                                </div>
                                <div style="text-align:right;">
                                    <button type="button" onclick="document.getElementById('modalPrestasi').style.display='none'" style="padding:8px 15px; cursor:pointer; background:#ddd; border:none; border-radius:4px; margin-right:5px;">Batal</button>
                                    <button type="submit" name="tambah_prestasi" style="padding:8px 15px; cursor:pointer; background:#28a745; color:white; border:none; border-radius:4px;">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>

    <div id="dataModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Data Pribadi</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="update_data" value="1">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-control">
                            <option value="L" <?= ($mahasiswa['jenis_kelamin'] == 'L') ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= ($mahasiswa['jenis_kelamin'] == 'P') ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control" value="<?= $mahasiswa['tanggal_lahir'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Nomor Telepon</label>
                        <input type="text" name="telepon" class="form-control" value="<?= $mahasiswa['telepon'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3"><?= $mahasiswa['alamat'] ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function triggerUpload() {
            document.getElementById('fileInput').click();
        }

        function openModal() {
            document.getElementById('dataModal').style.display = 'flex';
        }
        function closeModal() {
            document.getElementById('dataModal').style.display = 'none';
        }
        window.onclick = function(event) {
            var modal = document.getElementById('dataModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>

    <style>
        .profil-topbar {
            background: linear-gradient(120deg, #002306ff, #71a05fff);
            color: #fff;
            border-radius: 16px;
            margin-bottom: 20px;
        }
        .profil-topbar h2 { color: #fff; }
        .topbar-subtitle { font-size: 13px; margin-top: 2px; color: #e0e7ff; }
        .profil-topbar .user-avatar { background: #fff; color: #003d07ff; }
        
        .profil-row { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 2fr); gap: 20px; margin-bottom: 20px; }
        @media (max-width: 992px) { .profil-row { grid-template-columns: 1fr; } }
        .profil-card-main { position: relative; overflow: hidden; }
        .profil-card-main::before { content: ""; position: absolute; inset: 0; background: radial-gradient(circle at top left, #0d6efd15, transparent 60%); pointer-events: none; }
        .profil-header { display: flex; gap: 20px; align-items: center; position: relative; z-index: 1; }
        .profil-photo-wrapper { position: relative; width: 120px; height: 120px; }
        .profil-photo-ring { position: absolute; inset: 0; border-radius: 50%; border: 3px dashed #0d6efd55; }
        .profil-photo { 
            position: absolute; inset: 8px; border-radius: 50%; overflow: hidden; background: #f8f9fa; display: flex; align-items: center; justify-content: center; 
            transition: all 0.3s;
        }
        .profil-photo img { width: 100%; height: 100%; object-fit: cover; }
        .photo-overlay {
            position: absolute; top:0; left:0; width:100%; height:100%;
            background: rgba(0,0,0,0.5);
            display: flex; justify-content: center; align-items: center;
            opacity: 0; transition: opacity 0.3s;
        }
        .photo-overlay i { color: white; font-size: 24px; }
        .profil-photo:hover .photo-overlay { opacity: 1; }

        .profil-header-text h2 { margin: 0; }
        .profil-nim { margin: 4px 0 6px; font-size: 13px; color: #6c757d; }
        .profil-chip-row { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 6px; }
        .profil-chip { display: inline-flex; align-items: center; gap: 6px; font-size: 11px; padding: 4px 10px; border-radius: 999px; background: #0d6efd10; color: #013c11ff; border: 1px solid #0d6efd22; }
        .profil-chip.light { background: #f8f9fa; color: #6c757d; border-color: #e0e0e0; }
        .profil-status-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 6px; }
        .profil-status-row .badge i { font-size: 8px; margin-right: 4px; }
        .profil-small-text { font-size: 12px; color: #6c757d; }
        .profil-stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
        .profil-stat-card { text-align: left; padding: 14px 16px; }
        .stat-icon { width: 32px; height: 32px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: #0d6efd10; margin-bottom: 6px; }
        .stat-icon i { font-size: 16px; }
        .stat-label { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #6c757d; }
        .stat-value { font-size: 18px; font-weight: 700; color: #212529; }
        .profil-info-card h3 { margin-top: 0; margin-bottom: 10px; }
        .profil-info-card h3 i { margin-right: 6px; color: #002a0dff; }
        .profil-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; margin-top: 5px; }
        .profil-item { padding: 8px 10px; border-radius: 10px; background: #f8f9fa; border: 1px solid #e5e5e5; }
        .profil-item-full { grid-column: 1 / -1; }
        .profil-item .label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #6c757d; margin-bottom: 3px; }
        .profil-item .label i { margin-right: 4px; color: #adb5bd; }
        .profil-item .value { font-size: 14px; font-weight: 600; color: #343a40; word-break: break-word; }

        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
        .modal-content { background: #fff; width: 90%; max-width: 500px; border-radius: 10px; animation: slideDown 0.3s ease; }
        @keyframes slideDown { from {transform: translateY(-50px); opacity: 0;} to {transform: translateY(0); opacity: 1;} }
        .modal-header { padding: 15px 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; background: #f8f9fa; }
        .close-modal { font-size: 24px; cursor: pointer; color: #aaa; }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 15px 20px; border-top: 1px solid #eee; text-align: right; background: #f8f9fa; }
    </style>
</body>
</html>