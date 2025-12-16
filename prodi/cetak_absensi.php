<?php
require_once '../config.php';
require_once '../includes.php';

if (!isLoggedIn()) die("Akses ditolak.");

$id_mk = $_GET['id_mk'] ?? 0;

$mk = $conn->query("SELECT * FROM mata_kuliah WHERE id = '$id_mk'")->fetch_assoc();
if (!$mk) die("Mata kuliah tidak ditemukan.");

$query = "SELECT m.nim, m.nama, 
            COUNT(a.id) as total_pertemuan,
            SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as hadir,
            SUM(CASE WHEN a.status = 'ijin' THEN 1 ELSE 0 END) as ijin,
            SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) as sakit,
            SUM(CASE WHEN a.status = 'alpha' THEN 1 ELSE 0 END) as alpha
          FROM krs_detail kd
          JOIN krs k ON kd.krs_id = k.id
          JOIN mahasiswa m ON k.mahasiswa_nim = m.nim
          LEFT JOIN absensi a ON a.mata_kuliah_id = kd.mata_kuliah_id AND a.mahasiswa_nim = m.nim
          WHERE kd.mata_kuliah_id = '$id_mk' AND k.status = 'disetujui'
          GROUP BY m.nim
          ORDER BY m.nama ASC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Kehadiran - <?= $mk['nama_mk'] ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 8px; text-align: center; font-size: 12px; }
        th { background-color: #f0f0f0; }
        .text-left { text-align: left; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <button class="no-print" onclick="window.close()">Tutup</button>

    <div class="header">
        <h3>LAPORAN KEHADIRAN MAHASISWA</h3>
        <h2>D3 TEKNIK INFORMATIKA - VOKASI USU</h2>
    </div>

    <table style="border:none; width:100%; margin-bottom:20px;">
        <tr>
            <td style="border:none; text-align:left; width:150px;">Mata Kuliah</td>
            <td style="border:none; text-align:left;">: <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?></td>
        </tr>
        <tr>
            <td style="border:none; text-align:left;">Semester / SKS</td>
            <td style="border:none; text-align:left;">: <?= $mk['semester'] ?> / <?= $mk['sks'] ?> SKS</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th rowspan="2" width="30">No</th>
                <th rowspan="2" width="100">NIM</th>
                <th rowspan="2">Nama Mahasiswa</th>
                <th colspan="4">Rekapitulasi</th>
                <th rowspan="2" width="60">% Hadir</th>
            </tr>
            <tr>
                <th width="40">H</th>
                <th width="40">I</th>
                <th width="40">S</th>
                <th width="40">A</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no=1; 
            while($row = $result->fetch_assoc()): 
                $total = $row['total_pertemuan'];
                $persen = $total > 0 ? round(($row['hadir'] / $total) * 100) : 0;
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $row['nim'] ?></td>
                <td class="text-left"><?= $row['nama'] ?></td>
                <td><?= $row['hadir'] ?></td>
                <td><?= $row['ijin'] ?></td>
                <td><?= $row['sakit'] ?></td>
                <td><?= $row['alpha'] ?></td>
                <td><strong><?= $persen ?>%</strong></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <div style="float: right; margin-top: 40px; text-align: center; width: 200px;">
        <p>Medan, <?= date('d F Y') ?></p>
        <p>Ketua Program Studi,</p>
        <br><br><br>
        <p>_______________________</p>
    </div>
</body>
</html>