<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('mahasiswa')) {
    redirectToDashboard();
}

$nim = $_SESSION['nim'];
$nama = $_SESSION['nama'];
$tahun_akademik = getTahunAkademik();

// Submit tugas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tugas'])) {
    $tugas_id = (int)$_POST['tugas_id'];
    $keterangan = clean($_POST['keterangan']);
    
    // Upload file
    if (isset($_FILES['file_tugas']) && $_FILES['file_tugas']['error'] == 0) {
        $upload = uploadFile($_FILES['file_tugas'], 'tugas/');
        
        if ($upload['success']) {
            $file_path = $upload['filename'];
            
            // Cek apakah sudah pernah submit
            $check = $conn->query("SELECT id FROM submission_tugas WHERE tugas_id = $tugas_id AND mahasiswa_nim = '$nim'");
            
            if ($check->num_rows > 0) {
                // Update submission
                $query = "UPDATE submission_tugas 
                          SET file_path = '$file_path', keterangan = '$keterangan', submitted_at = NOW(), status = 'submitted'
                          WHERE tugas_id = $tugas_id AND mahasiswa_nim = '$nim'";
            } else {
                // Insert submission baru
                $query = "INSERT INTO submission_tugas (tugas_id, mahasiswa_nim, file_path, keterangan, status) 
                          VALUES ($tugas_id, '$nim', '$file_path', '$keterangan', 'submitted')";
            }
            
            if ($conn->query($query)) {
                sendNotifikasi($_SESSION['user_id'], 'Tugas Tersubmit', 'Tugas Anda berhasil dikumpulkan', 'success');
                logAktivitas($_SESSION['user_id'], 'Submit Tugas', "Submit tugas ID: $tugas_id");
                setAlert('success', 'Tugas berhasil dikumpulkan!');
            } else {
                setAlert('danger', 'Gagal submit tugas!');
            }
        } else {
            setAlert('danger', $upload['message']);
        }
    } else {
        setAlert('danger', 'File tugas harus diupload!');
    }
    
    header('Location: mahasiswa_tugas.php');
    exit();
}

// Get tugas yang aktif
$query = "SELECT t.*, mk.nama_mk, mk.kode_mk, d.nama as nama_dosen,
                 st.id as submission_id, st.file_path as submitted_file, st.nilai as nilai_tugas, st.feedback, st.submitted_at
          FROM tugas t
          JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id
          JOIN krs_detail kd ON mk.id = kd.mata_kuliah_id
          JOIN krs k ON kd.krs_id = k.id
          LEFT JOIN dosen d ON t.dosen_nidn = d.nidn
          LEFT JOIN submission_tugas st ON t.id = st.tugas_id AND st.mahasiswa_nim = '$nim'
          WHERE k.mahasiswa_nim = '$nim'
          AND k.status = 'disetujui'
          AND k.tahun_akademik = '$tahun_akademik'
          ORDER BY t.deadline ASC";
$tugas_list = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Kuliah - SIAKAD D3 TI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal.show {
            display: flex;
        }
    </style>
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
                <li><a href="mahasiswa_tugas.php" class="active"><i class="fas fa-tasks"></i><span>Tugas Kuliah</span></a></li>
                <li><a href="mahasiswa_jadwal.php"><i class="fas fa-calendar-alt"></i><span>Jadwal Kuliah</span></a></li>
                <li><a href="mahasiswa_profil.php"><i class="fas fa-user-circle"></i><span>Profil</span></a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Tugas Kuliah</h2>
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
                
                <div class="card">
                    <h3><i class="fas fa-clipboard-list"></i> Daftar Tugas</h3>
                    
                    <?php if ($tugas_list->num_rows > 0): ?>
                        <?php while ($t = $tugas_list->fetch_assoc()): 
                            $is_late = isLate($t['deadline']);
                            $sudah_submit = $t['submission_id'] !== null;
                            $sudah_dinilai = $t['nilai_tugas'] !== null;
                        ?>
                            <div style="padding: 20px; background: var(--light-color); border-radius: 8px; margin-bottom: 15px; border-left: 4px solid <?= $is_late && !$sudah_submit ? 'var(--danger-color)' : 'var(--primary-color)' ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                    <div style="flex: 1;">
                                        <h4 style="color: var(--dark-color); margin-bottom: 5px;"><?= $t['judul'] ?></h4>
                                        <p style="font-size: 13px; color: #6c757d; margin-bottom: 5px;">
                                            <i class="fas fa-book"></i> <?= $t['kode_mk'] ?> - <?= $t['nama_mk'] ?>
                                        </p>
                                        <p style="font-size: 13px; color: #6c757d; margin-bottom: 10px;">
                                            <i class="fas fa-user"></i> <?= $t['nama_dosen'] ?>
                                        </p>
                                        <p style="font-size: 14px; margin-bottom: 10px;"><?= nl2br($t['deskripsi']) ?></p>
                                    </div>
                                    <div style="text-align: right;">
                                        <?php if ($is_late && !$sudah_submit): ?>
                                            <span class="badge badge-danger">Terlambat</span>
                                        <?php elseif ($sudah_dinilai): ?>
                                            <span class="badge badge-success">Dinilai</span>
                                        <?php elseif ($sudah_submit): ?>
                                            <span class="badge badge-info">Sudah Submit</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Belum Submit</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div style="padding: 10px; background: white; border-radius: 6px; margin-bottom: 10px;">
                                    <p style="font-size: 13px; margin-bottom: 5px;">
                                        <i class="fas fa-clock"></i> <strong>Deadline:</strong> 
                                        <span style="color: <?= $is_late ? 'var(--danger-color)' : 'var(--success-color)' ?>;">
                                            <?= formatTanggal(date('Y-m-d', strtotime($t['deadline']))) ?>, <?= date('H:i', strtotime($t['deadline'])) ?> WIB
                                        </span>
                                    </p>
                                    <?php if ($sudah_submit): ?>
                                        <p style="font-size: 13px; margin-bottom: 5px;">
                                            <i class="fas fa-check-circle"></i> <strong>Submit:</strong> 
                                            <?= formatTanggal(date('Y-m-d', strtotime($t['submitted_at']))) ?>, <?= date('H:i', strtotime($t['submitted_at'])) ?>
                                        </p>
                                        <?php if ($sudah_dinilai): ?>
                                            <p style="font-size: 13px; margin-bottom: 5px;">
                                                <i class="fas fa-star"></i> <strong>Nilai:</strong> 
                                                <span class="badge badge-success"><?= number_format($t['nilai_tugas'], 0) ?></span>
                                            </p>
                                            <?php if ($t['feedback']): ?>
                                                <p style="font-size: 13px;">
                                                    <i class="fas fa-comment"></i> <strong>Feedback:</strong> <?= $t['feedback'] ?>
                                                </p>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                
                                <div style="display: flex; gap: 10px;">
                                    <?php if (!$is_late || $sudah_submit): ?>
                                        <button onclick="showSubmitModal(<?= $t['id'] ?>, '<?= addslashes($t['judul']) ?>', <?= $sudah_submit ? 'true' : 'false' ?>)" class="btn btn-sm btn-primary">
                                            <i class="fas fa-upload"></i> <?= $sudah_submit ? 'Submit Ulang' : 'Submit Tugas' ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($sudah_submit && $t['submitted_file']): ?>
                                        <a href="<?= UPLOAD_URL ?>tugas/<?= $t['submitted_file'] ?>" class="btn btn-sm btn-info" target="_blank">
                                            <i class="fas fa-download"></i> Lihat File Saya
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted text-center" style="padding: 40px;">
                            <i class="fas fa-inbox" style="font-size: 48px; opacity: 0.3;"></i><br><br>
                            Tidak ada tugas untuk semester ini
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <div id="submitModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Submit Tugas</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="tugas_id" id="modalTugasId">
                
                <div class="form-group">
                    <label>Upload File Tugas <span style="color: red;">*</span></label>
                    <input type="file" name="file_tugas" class="form-control" required accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar">
                    <small class="text-muted">Format: PDF, DOC, DOCX, PPT, PPTX, ZIP, RAR (Max 10MB)</small>
                </div>
                
                <div class="form-group">
                    <label>Keterangan (Opsional)</label>
                    <textarea name="keterangan" class="form-control" rows="3" placeholder="Catatan tambahan..."></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="closeSubmitModal()">Batal</button>
                    <button type="submit" name="submit_tugas" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function showSubmitModal(tugasId, judul, isResubmit) {
            document.getElementById('modalTugasId').value = tugasId;
            document.getElementById('modalTitle').textContent = (isResubmit ? 'Submit Ulang: ' : 'Submit Tugas: ') + judul;
            document.getElementById('submitModal').classList.add('show');
        }
        
        function closeSubmitModal() {
            document.getElementById('submitModal').classList.remove('show');
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('submitModal');
            if (event.target == modal) {
                closeSubmitModal();
            }
        }
    </script>
</body>
</html>