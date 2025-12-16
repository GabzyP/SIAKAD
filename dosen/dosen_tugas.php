<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('dosen')) {
    redirectToDashboard();
}

$nidn = $_SESSION['nidn'];
$nama = $_SESSION['nama'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_tugas'])) {
    $mk_id = (int)$_POST['mata_kuliah_id'];
    $judul = clean($_POST['judul']);
    $deskripsi = clean($_POST['deskripsi']);
    $deadline = clean($_POST['deadline']);
    $max_score = (int)$_POST['max_score'];
    
    $query = "INSERT INTO tugas (mata_kuliah_id, dosen_nidn, judul, deskripsi, deadline, max_score) 
              VALUES ($mk_id, '$nidn', '$judul', '$deskripsi', '$deadline', $max_score)";
    
    if ($conn->query($query)) {
        logAktivitas($_SESSION['user_id'], 'Buat Tugas', "Membuat tugas: $judul");
        setAlert('success', 'Tugas berhasil ditambahkan!');
    } else {
        setAlert('danger', 'Gagal menambahkan tugas!');
    }
    
    header('Location: dosen_tugas.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nilai_submission'])) {
    $submission_id = (int)$_POST['submission_id'];
    $nilai = floatval($_POST['nilai']);
    $feedback = clean($_POST['feedback']);
    
    $query = "UPDATE submission_tugas 
              SET nilai = $nilai, feedback = '$feedback', status = 'graded' 
              WHERE id = $submission_id";
    
    if ($conn->query($query)) {
        $sub_data = $conn->query("SELECT st.mahasiswa_nim, m.user_id
                                   FROM submission_tugas st
                                   JOIN mahasiswa m ON st.mahasiswa_nim = m.nim
                                   WHERE st.id = $submission_id")->fetch_assoc();
        
        sendNotifikasi($sub_data['user_id'], 'Tugas Dinilai', "Tugas Anda telah dinilai dengan nilai: $nilai", 'success');
        setAlert('success', 'Submission berhasil dinilai!');
    } else {
        setAlert('danger', 'Gagal menilai submission!');
    }
    
    header('Location: dosen_tugas.php');
    exit();
}

if (isset($_GET['hapus'])) {
    $tugas_id = (int)$_GET['hapus'];
    if ($conn->query("DELETE FROM tugas WHERE id = $tugas_id AND dosen_nidn = '$nidn'")) {
        setAlert('success', 'Tugas berhasil dihapus!');
    }
    header('Location: dosen_tugas.php');
    exit();
}

$query = "SELECT t.*, mk.kode_mk, mk.nama_mk,
                 (SELECT COUNT(*) FROM submission_tugas WHERE tugas_id = t.id) as total_submit,
                 (SELECT COUNT(*) FROM submission_tugas WHERE tugas_id = t.id AND nilai IS NULL) as belum_dinilai
          FROM tugas t
          JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id
          WHERE t.dosen_nidn = '$nidn'
          ORDER BY t.deadline DESC";
$tugas_list = $conn->query($query);

$query = "SELECT * FROM mata_kuliah WHERE dosen_pengampu = '$nidn' ORDER BY kode_mk";
$mata_kuliah_list = $conn->query($query);

$detail_tugas = null;
$submissions = null;
if (isset($_GET['detail'])) {
    $tugas_id = (int)$_GET['detail'];
    
    $query = "SELECT t.*, mk.kode_mk, mk.nama_mk
              FROM tugas t
              JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id
              WHERE t.id = $tugas_id AND t.dosen_nidn = '$nidn'";
    $detail_tugas = $conn->query($query)->fetch_assoc();
    
    if ($detail_tugas) {
        $query = "SELECT st.*, m.nama, m.nim
                  FROM submission_tugas st
                  JOIN mahasiswa m ON st.mahasiswa_nim = m.nim
                  WHERE st.tugas_id = $tugas_id
                  ORDER BY st.submitted_at DESC";
        $submissions = $conn->query($query);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tugas - SIAKAD D3 TI</title>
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
                <li><a href="dosen_tugas.php" class="active"><i class="fas fa-tasks"></i> Kelola Tugas</a></li>
                <li><a href="dosen_mahasiswa.php"><i class="fas fa-users"></i> Data Mahasiswa</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Kelola Tugas Kuliah</h2>
                <div class="topbar-right">
                    <div class="user-info">
                        <div class="user-avatar"><?= strtoupper(substr($nama, 0, 1)) ?></div>
                        <div>
                            <div class="user-name"><?= $nama ?></div>
                            <div style="font-size: 12px; color: #6c757d;"><?= $nidn ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php showAlert(); ?>
                
                <?php if (!isset($_GET['detail'])): ?>
                    <div class="mb-3">
                        <button onclick="showTugasModal()" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Tugas Baru
                        </button>
                    </div>
                    
                    <div class="card">
                        <h3><i class="fas fa-clipboard-list"></i> Daftar Tugas</h3>
                        <?php if ($tugas_list->num_rows > 0): ?>
                            <div style="overflow-x: auto;">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Mata Kuliah</th>
                                            <th>Judul Tugas</th>
                                            <th>Deadline</th>
                                            <th>Max Score</th>
                                            <th>Submit</th>
                                            <th>Belum Dinilai</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($t = $tugas_list->fetch_assoc()): 
                                            $is_expired = isLate($t['deadline']);
                                        ?>
                                            <tr>
                                                <td>
                                                    <strong><?= $t['kode_mk'] ?></strong><br>
                                                    <small><?= $t['nama_mk'] ?></small>
                                                </td>
                                                <td><?= $t['judul'] ?></td>
                                                <td>
                                                    <span style="color: <?= $is_expired ? 'var(--danger-color)' : 'var(--success-color)' ?>;">
                                                        <?= formatTanggal(date('Y-m-d', strtotime($t['deadline']))) ?>
                                                        <br><small><?= date('H:i', strtotime($t['deadline'])) ?> WIB</small>
                                                    </span>
                                                </td>
                                                <td><?= $t['max_score'] ?></td>
                                                <td><?= $t['total_submit'] ?></td>
                                                <td>
                                                    <?php if ($t['belum_dinilai'] > 0): ?>
                                                        <span class="badge badge-warning"><?= $t['belum_dinilai'] ?></span>
                                                    <?php else: ?>
                                                        <span class="badge badge-success">0</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="?detail=<?= $t['id'] ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i> Detail
                                                    </a>
                                                    <a href="?hapus=<?= $t['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus tugas ini?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center" style="padding: 40px;">
                                Belum ada tugas yang dibuat
                            </p>
                        <?php endif; ?>
                    </div>
                    
                <?php else: ?>
                    <div class="mb-3">
                        <a href="dosen_tugas.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                    
                    <?php if ($detail_tugas): ?>
                        <div class="card mb-3">
                            <h3><?= $detail_tugas['judul'] ?></h3>
                            <p><strong>Mata Kuliah:</strong> <?= $detail_tugas['kode_mk'] ?> - <?= $detail_tugas['nama_mk'] ?></p>
                            <p><strong>Deskripsi:</strong> <?= nl2br($detail_tugas['deskripsi']) ?></p>
                            <p><strong>Deadline:</strong> <?= formatTanggal(date('Y-m-d', strtotime($detail_tugas['deadline']))) ?>, <?= date('H:i', strtotime($detail_tugas['deadline'])) ?> WIB</p>
                            <p><strong>Max Score:</strong> <?= $detail_tugas['max_score'] ?></p>
                        </div>
                        
                        <div class="card">
                            <h3><i class="fas fa-upload"></i> Daftar Submission</h3>
                            <?php if ($submissions && $submissions->num_rows > 0): ?>
                                <table>
                                    <thead>
                                        <tr>
                                            <th>NIM</th>
                                            <th>Nama</th>
                                            <th>Waktu Submit</th>
                                            <th>File</th>
                                            <th>Nilai</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($sub = $submissions->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $sub['nim'] ?></td>
                                                <td><?= $sub['nama'] ?></td>
                                                <td><?= formatTanggal(date('Y-m-d', strtotime($sub['submitted_at']))) ?><br>
                                                    <small><?= date('H:i', strtotime($sub['submitted_at'])) ?></small>
                                                </td>
                                                <td>
                                                    <a href="<?= UPLOAD_URL ?>tugas/<?= $sub['file_path'] ?>" class="btn btn-sm btn-info" target="_blank">
                                                        <i class="fas fa-download"></i> Download
                                                    </a>
                                                </td>
                                                <td>
                                                    <?php if ($sub['nilai']): ?>
                                                        <span class="badge badge-success"><?= number_format($sub['nilai'], 0) ?></span>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($sub['status'] == 'graded'): ?>
                                                        <span class="badge badge-success">Sudah Dinilai</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">Belum Dinilai</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button onclick="showNilaiModal(<?= $sub['id'] ?>, '<?= addslashes($sub['nama']) ?>', '<?= $sub['nim'] ?>', <?= $sub['nilai'] ?? 0 ?>, '<?= addslashes($sub['feedback'] ?? '') ?>')" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-star"></i> Nilai
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="text-muted text-center" style="padding: 40px;">
                                    Belum ada submission
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal Tambah Tugas -->
    <div id="tugasModal" class="modal">
        <div class="modal-content">
            <h3>Tambah Tugas Baru</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Mata Kuliah <span style="color: red;">*</span></label>
                    <select name="mata_kuliah_id" class="form-control" required>
                        <option value="">-- Pilih Mata Kuliah --</option>
                        <?php 
                        $mata_kuliah_list->data_seek(0);
                        while ($mk = $mata_kuliah_list->fetch_assoc()): 
                        ?>
                            <option value="<?= $mk['id'] ?>"><?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Judul Tugas <span style="color: red;">*</span></label>
                    <input type="text" name="judul" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Deadline <span style="color: red;">*</span></label>
                    <input type="datetime-local" name="deadline" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Max Score</label>
                    <input type="number" name="max_score" class="form-control" value="100" min="0" max="100">
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="closeTugasModal()">Batal</button>
                    <button type="submit" name="tambah_tugas" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Nilai Submission -->
    <div id="nilaiModal" class="modal">
        <div class="modal-content">
            <h3>Nilai Submission</h3>
            <p id="nilaiMhsInfo" class="text-muted"></p>
            
            <form method="POST">
                <input type="hidden" name="submission_id" id="nilaiSubId">
                
                <div class="form-group">
                    <label>Nilai (0-100) <span style="color: red;">*</span></label>
                    <input type="number" name="nilai" id="nilaiInput" class="form-control" min="0" max="100" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label>Feedback</label>
                    <textarea name="feedback" id="feedbackInput" class="form-control" rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="closeNilaiModal()">Batal</button>
                    <button type="submit" name="nilai_submission" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Nilai
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function showTugasModal() {
            document.getElementById('tugasModal').classList.add('show');
        }
        
        function closeTugasModal() {
            document.getElementById('tugasModal').classList.remove('show');
        }
        
        function showNilaiModal(subId, nama, nim, nilai, feedback) {
            document.getElementById('nilaiSubId').value = subId;
            document.getElementById('nilaiMhsInfo').textContent = nim + ' - ' + nama;
            document.getElementById('nilaiInput').value = nilai;
            document.getElementById('feedbackInput').value = feedback;
            document.getElementById('nilaiModal').classList.add('show');
        }
        
        function closeNilaiModal() {
            document.getElementById('nilaiModal').classList.remove('show');
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>