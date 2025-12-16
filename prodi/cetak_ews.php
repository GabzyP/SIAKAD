<?php
require_once '../config.php';
require_once '../includes.php';

if (!isLoggedIn()) die("Akses ditolak.");

$angkatan = $_GET['angkatan'] ?? 'all';
$filter_angkatan = ($angkatan != 'all') ? "AND m.angkatan = '$angkatan'" : "";

$query = "
    SELECT m.nim, m.nama, m.angkatan, m.telepon,
           COALESCE(k.ipk, 0) as ipk_terakhir,
           (SELECT COUNT(*) FROM absensi WHERE mahasiswa_nim = m.nim AND status = 'alpha') as total_alpha,
           (SELECT COUNT(*) FROM absensi WHERE mahasiswa_nim = m.nim) as total_pertemuan
    FROM mahasiswa m
    LEFT JOIN khs k ON m.nim = k.mahasiswa_nim
    WHERE m.status = 'aktif' $filter_angkatan
    ORDER BY k.ipk ASC
";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Early Warning System Report</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px double red; padding-bottom: 10px; color: #b71c1c; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 8px; text-align: center; font-size: 12px; }
        th { background-color: #ffebee; color: #b71c1c; }
        .risk-high { background-color: #ffcdd2; font-weight: bold; color: red; }
        .risk-med { background-color: #fff9c4; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <button class="no-print" onclick="window.close()">Tutup</button>

    <div class="header">
        <h2>EARLY WARNING SYSTEM (MAHASISWA BERISIKO)</h2>
        <h3>D3 TEKNIK INFORMATIKA</h3>
    </div>

    <p>Laporan ini berisi daftar mahasiswa yang memerlukan perhatian khusus akademik berdasarkan IPK (< 2.00) atau Tingkat Kehadiran Rendah (< 75%).</p>

    <table>
        <thead>
            <tr>
                <th width="30">No</th>
                <th>NIM</th>
                <th>Nama Mahasiswa</th>
                <th>Angkatan</th>
                <th>IPK Terakhir</th>
                <th>Kehadiran</th>
                <th>Status Risiko</th>
                <th>Kontak</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no=1; 
            $found = false;
            while($row = $result->fetch_assoc()): 
                $total_p = $row['total_pertemuan'];
                $hadir_p = $total_p > 0 ? (($total_p - $row['total_alpha']) / $total_p) * 100 : 100;
                
                $risk = false;
                $risk_type = [];
                $css_class = "";

                if ($row['ipk_terakhir'] < 2.00) {
                    $risk = true;
                    $risk_type[] = "IPK RENDAH";
                    $css_class = "risk-high";
                }
                if ($hadir_p < 75) {
                    $risk = true;
                    $risk_type[] = "JARANG HADIR";
                    if ($css_class == "") $css_class = "risk-med";
                }

                if ($risk): 
                    $found = true;
            ?>
            <tr class="<?= $css_class ?>">
                <td><?= $no++ ?></td>
                <td><?= $row['nim'] ?></td>
                <td style="text-align:left"><?= $row['nama'] ?></td>
                <td><?= $row['angkatan'] ?></td>
                <td><?= number_format($row['ipk_terakhir'], 2) ?></td>
                <td><?= round($hadir_p) ?>%</td>
                <td><?= implode(" & ", $risk_type) ?></td>
                <td><?= $row['telepon'] ?></td>
            </tr>
            <?php endif; endwhile; ?>

            <?php if (!$found): ?>
            <tr>
                <td colspan="8" style="padding: 20px;">Tidak ditemukan mahasiswa berisiko. Semuanya aman!</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>