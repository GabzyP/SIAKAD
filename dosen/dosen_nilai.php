<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();
if (!hasRole('dosen')) {
    redirectToDashboard();
}

$nidn = $_SESSION['nidn'];
$nama = $_SESSION['nama'];
$tahun_akademik = getTahunAkademik();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['input_nilai'])) {
    $mahasiswa_nim = clean($_POST['mahasiswa_nim']);
    $mata_kuliah_id = (int)$_POST['mata_kuliah_id'];
    $jenis_nilai = clean($_POST['jenis_nilai']);
    $nilai = floatval($_POST['nilai']);
    $deskripsi = clean($_POST['deskripsi'] ?? '');
    
    $check = $conn->query("SELECT id FROM nilai 
                           WHERE mahasiswa_nim = '$mahasiswa_nim' 
                           AND mata_kuliah_id = $mata_kuliah_id 
                           AND jenis_nilai = '$jenis_nilai'");
    
    if ($check->num_rows > 0) {
        $query = "UPDATE nilai SET nilai = $nilai, deskripsi = '$deskripsi' 
                  WHERE mahasiswa_nim = '$mahasiswa_nim' 
                  AND mata_kuliah_id = $mata_kuliah_id 
                  AND jenis_nilai = '$jenis_nilai'";
    } else {
        $query = "INSERT INTO nilai (mahasiswa_nim, mata_kuliah_id, jenis_nilai, nilai, deskripsi) 
                  VALUES ('$mahasiswa_nim', $mata_kuliah_id, '$jenis_nilai', $nilai, '$deskripsi')";
    }
    
    if ($conn->query($query)) {
        logAktivitas($_SESSION['user_id'], 'Input Nilai', "Input nilai $jenis_nilai untuk NIM $mahasiswa_nim");
        setAlert('success', 'Nilai berhasil disimpan!');
    } else {
        setAlert('danger', 'Gagal menyimpan nilai!');
    }
    
    header('Location: dosen_nilai.php?mk=' . $mata_kuliah_id);
    exit();
}

$query = "SELECT * FROM mata_kuliah WHERE dosen_pengampu = '$nidn' ORDER BY kode_mk";
$mata_kuliah_list = $conn->query($query);

$selected_mk = isset($_GET['mk']) ? (int)$_GET['mk'] : null;
$mahasiswa_list = null;

if ($selected_mk) {
    $query = "SELECT DISTINCT m.nim, m.nama, m.semester_aktif
              FROM mahasiswa m
              JOIN krs k ON m.nim = k.mahasiswa_nim
              JOIN krs_detail kd ON k.id = kd.krs_id
              WHERE kd.mata_kuliah_id = $selected_mk
              AND k.status = 'disetujui'
              AND k.tahun_akademik = '$tahun_akademik'
              ORDER BY m.nim";
    $mahasiswa_list = $conn->query($query);
    
    $mk_info = $conn->query("SELECT * FROM mata_kuliah WHERE id = $selected_mk")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Nilai - SIAKAD D3 TI</title>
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
                <li><a href="dosen_nilai.php" class="active"><i class="fas fa-chart-line"></i> Input Nilai</a></li>
                <li><a href="dosen_absensi.php"><i class="fas fa-calendar-check"></i> Kelola Absensi</a></li>
                <li><a href="dosen_tugas.php"><i class="fas fa-tasks"></i> Kelola Tugas</a></li>
                <li><a href="dosen_mahasiswa.php"><i class="fas fa-users"></i> Data Mahasiswa</a></li>
                <li><a href="../logout.php" onclick="return confirm('Yakin ingin logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        
        <main class="main-content">
            <div class="topbar">
                <h2>Input Nilai Mahasiswa</h2>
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
                
                <div class="card mb-3">
                    <h3><i class="fas fa-book"></i> Pilih Mata Kuliah</h3>
                    <form method="GET" style="display: flex; gap: 10px; align-items: end;">
                        <div class="form-group" style="flex: 1; margin: 0;">
                            <select name="mk" class="form-control" required>
                                <option value="">-- Pilih Mata Kuliah --</option>
                                <?php while ($mk = $mata_kuliah_list->fetch_assoc()): ?>
                                    <option value="<?= $mk['id'] ?>" <?= $selected_mk == $mk['id'] ? 'selected' : '' ?>>
                                        <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Tampilkan
                        </button>
                    </form>
                </div>
                
                <?php if ($selected_mk && $mahasiswa_list): ?>
                    <div class="card">
                        <h3><?= $mk_info['kode_mk'] ?> - <?= $mk_info['nama_mk'] ?></h3>
                        <p class="text-muted">SKS: <?= $mk_info['sks'] ?> | Semester: <?= $mk_info['semester'] ?></p>
                        
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="min-width: 100px;">NIM</th>
                                        <th style="min-width: 200px;">Nama Mahasiswa</th>
                                        <th>Tugas</th>
                                        <th>Quiz</th>
                                        <th>UTS</th>
                                        <th>UAS</th>
                                        <th>Rata-rata</th>
                                        <th>Grade</th>
                                        <th style="min-width: 150px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($mhs = $mahasiswa_list->fetch_assoc()): 
                                        // Get nilai mahasiswa ini
                                        $nilai_query = "SELECT jenis_nilai, nilai FROM nilai 
                                                       WHERE mahasiswa_nim = '{$mhs['nim']}' 
                                                       AND mata_kuliah_id = $selected_mk";
                                        $nilai_result = $conn->query($nilai_query);
                                        
                                        $nilai_data = [];
                                        $total_nilai = 0;
                                        $count = 0;
                                        
                                        while ($n = $nilai_result->fetch_assoc()) {
                                            $nilai_data[$n['jenis_nilai']] = $n['nilai'];
                                            $total_nilai += $n['nilai'];
                                            $count++;
                                        }
                                        
                                        $rata = $count > 0 ? $total_nilai / $count : 0;
                                        $huruf = getNilaiHuruf($rata);
                                    ?>
                                        <tr>
                                            <td><?= $mhs['nim'] ?></td>
                                            <td><?= $mhs['nama'] ?></td>
                                            <td><?= isset($nilai_data['tugas']) ? number_format($nilai_data['tugas'], 0) : '-' ?></td>
                                            <td><?= isset($nilai_data['quiz']) ? number_format($nilai_data['quiz'], 0) : '-' ?></td>
                                            <td><?= isset($nilai_data['uts']) ? number_format($nilai_data['uts'], 0) : '-' ?></td>
                                            <td><?= isset($nilai_data['uas']) ? number_format($nilai_data['uas'], 0) : '-' ?></td>
                                            <td><strong><?= $rata > 0 ? number_format($rata, 2) : '-' ?></strong></td>
                                            <td>
                                                <?php if ($rata > 0): ?>
                                                    <span class="badge badge-<?= $huruf == 'A' ? 'success' : ($huruf == 'B' ? 'info' : ($huruf == 'C' ? 'warning' : 'danger')) ?>">
                                                        <?= $huruf ?>
                                                    </span>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button onclick="openNilaiModal('<?= $mhs['nim'] ?>', '<?= addslashes($mhs['nama']) ?>', <?= $selected_mk ?>)" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit"></i> Input
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal Input Nilai -->
    <div id="nilaiModal" class="modal">
        <div class="modal-content">
            <h3>Input Nilai</h3>
            <p id="modalMhsInfo" class="text-muted"></p>
            
            <form method="POST">
                <input type="hidden" name="mahasiswa_nim" id="modalNim">
                <input type="hidden" name="mata_kuliah_id" id="modalMkId">
                
                <div class="form-group">
                    <label>Jenis Nilai <span style="color: red;">*</span></label>
                    <select name="jenis_nilai" class="form-control" required>
                        <option value="tugas">Tugas</option>
                        <option value="quiz">Quiz</option>
                        <option value="uts">UTS</option>
                        <option value="uas">UAS</option>
                        <option value="proyek">Proyek</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Nilai (0-100) <span style="color: red;">*</span></label>
                    <input type="number" name="nilai" class="form-control" min="0" max="100" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi/Catatan</label>
                    <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="closeNilaiModal()">Batal</button>
                    <button type="submit" name="input_nilai" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openNilaiModal(nim, nama, mkId) {
            document.getElementById('modalNim').value = nim;
            document.getElementById('modalMkId').value = mkId;
            document.getElementById('modalMhsInfo').textContent = nim + ' - ' + nama;
            document.getElementById('nilaiModal').classList.add('show');
        }
        
        function closeNilaiModal() {
            document.getElementById('nilaiModal').classList.remove('show');
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('nilaiModal');
            if (event.target == modal) {
                closeNilaiModal();
            }
        }
    </script>
</body>
</html>