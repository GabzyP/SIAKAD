<?php

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '../index.php');
        exit();
    }
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function redirectToDashboard() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
    
    switch ($_SESSION['role']) {
        case 'mahasiswa':
            header('Location: ' . BASE_URL . 'mahasiswa/dashboard_mahasiswa.php');
            break;
        case 'dosen':
            header('Location: ' . BASE_URL . 'dosen/dashboard_dosen.php');
            break;
        case 'prodi':
            header('Location: ' . BASE_URL . 'prodi/dashboard_prodi.php');
            break;
        case 'orang_tua':
            header('Location: ' . BASE_URL . 'orangtua/dashboard_ortu.php');
            break;
        default:
            header('Location: ' . BASE_URL . '../index.php');
    }
    exit();
}

function clean($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

function formatTanggal($date) {
    if (empty($date)) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $split = explode('-', $date);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

function formatHari($day) {
    $hari = [
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
        'Sunday' => 'Minggu'
    ];
    return $hari[$day] ?? $day;
}

function getNilaiHuruf($nilai) {
    if ($nilai >= 80) return 'A';
    if ($nilai >= 70) return 'B';
    if ($nilai >= 60) return 'C';
    if ($nilai >= 50) return 'D';
    return 'E';
}

function getNilaiMutu($huruf) {
    $mutu = [
        'A' => 4.00,
        'B' => 3.00,
        'C' => 2.00,
        'D' => 1.00,
        'E' => 0.00
    ];
    return $mutu[$huruf] ?? 0.00;
}

function hitungIP($mahasiswa_nim, $semester = null) {
    global $conn;
    
    $where = "WHERE n.mahasiswa_nim = '$mahasiswa_nim'";
    if ($semester) {
        $where .= " AND k.semester = $semester";
    }
    
    $query = "SELECT 
                SUM(mk.sks * n.nilai_mutu) as total_mutu,
                SUM(mk.sks) as total_sks
              FROM khs_detail n
              JOIN khs k ON n.khs_id = k.id
              JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id
              $where";
    
    $result = $conn->query($query);
    $data = $result->fetch_assoc();
    
    if ($data['total_sks'] > 0) {
        return round($data['total_mutu'] / $data['total_sks'], 2);
    }
    return 0.00;
}

function uploadFile($file, $dir = 'tugas/') {
    $target_dir = UPLOAD_DIR . $dir;
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png'];
    
    if (!in_array($file_extension, $allowed)) {
        return ['success' => false, 'message' => 'Format file tidak diizinkan!'];
    }
    
    if ($file['size'] > 10 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Ukuran file maksimal 10MB!'];
    }
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $new_filename];
    }
    
    return ['success' => false, 'message' => 'Gagal upload file!'];
}

function sendNotifikasi($user_id, $judul, $pesan, $tipe = 'info', $link = null) {
    global $conn;
    
    $judul = clean($judul);
    $pesan = clean($pesan);
    $link = $link ? clean($link) : null;
    
    $query = "INSERT INTO notifikasi (user_id, judul, pesan, tipe, link) 
              VALUES ($user_id, '$judul', '$pesan', '$tipe', " . ($link ? "'$link'" : "NULL") . ")";
    
    return $conn->query($query);
}

function getUnreadNotifikasi($user_id) {
    global $conn;
    
    $query = "SELECT COUNT(*) as total FROM notifikasi 
              WHERE user_id = $user_id AND is_read = 0";
    $result = $conn->query($query);
    $data = $result->fetch_assoc();
    
    return $data['total'];
}

function logAktivitas($user_id, $aktivitas, $detail = null) {
    global $conn;
    
    $ip = $_SERVER['REMOTE_ADDR'];
    $aktivitas = clean($aktivitas);
    $detail = $detail ? clean($detail) : null;
    
    $query = "INSERT INTO log_aktivitas (user_id, aktivitas, detail, ip_address) 
              VALUES ($user_id, '$aktivitas', " . ($detail ? "'$detail'" : "NULL") . ", '$ip')";
    
    return $conn->query($query);
}

function getTahunAkademik() {
    $year = date('Y');
    $month = date('m');
    
    if ($month >= 8) {
        return $year . '/' . ($year + 1);
    } else {
        return ($year - 1) . '/' . $year;
    }
}

function getSemesterAktif() {
    $month = date('m');
    
    if ($month >= 8 || $month <= 1) {
        return 'ganjil';
    } else {
        return 'genap';
    }
}

function isLate($deadline) {
    return strtotime($deadline) < time();
}

function formatSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

function setAlert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type,
        'message' => $message
    ];
}

function showAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        echo "<div class='alert alert-{$alert['type']} alert-dismissible fade show' role='alert'>
                {$alert['message']}
                <button type='button' class='btn-close' onclick='this.parentElement.style.display=\"none\"'></button>
              </div>";
        unset($_SESSION['alert']);
    }
}

function isPeriodeKRS() {
    $month = date('m');
    $day = date('d');
    
    if (($month == 8 || $month == 2) && $day <= 14) {
        return true;
    }
    return false;
}

function getMahasiswaByNim($nim) {
    global $conn;
    
    $query = "SELECT m.*, o.nama as nama_ortu, o.telepon as telepon_ortu, 
                     p.nama_prodi, u.email
              FROM mahasiswa m
              LEFT JOIN orang_tua o ON m.orang_tua_id = o.id
              LEFT JOIN prodi p ON m.prodi_id = p.id
              LEFT JOIN users u ON m.user_id = u.id
              WHERE m.nim = '$nim'";
    
    $result = $conn->query($query);
    return $result->fetch_assoc();
}

function getDosenByNidn($nidn) {
    global $conn;
    
    $query = "SELECT d.*, p.nama_prodi, u.email
              FROM dosen d
              LEFT JOIN prodi p ON d.prodi_id = p.id
              LEFT JOIN users u ON d.user_id = u.id
              WHERE d.nidn = '$nidn'";
    
    $result = $conn->query($query);
    return $result->fetch_assoc();
}
?>