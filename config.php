<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); 
define('DB_NAME', 'siakad_d3ti');

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Error database: " . $e->getMessage());
}

date_default_timezone_set('Asia/Jakarta');

define('BASE_URL', 'http://localhost/siakad_d3ti/');

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

$upload_dirs = [
    UPLOAD_DIR . 'tugas/',
    UPLOAD_DIR . 'sertifikat/',
    UPLOAD_DIR . 'foto/',
    UPLOAD_DIR . 'materi/'
];

foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}
?>