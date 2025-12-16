<?php
require_once '../config.php';
require_once '../includes.php';

requireLogin();

if (!isset($_GET['id'])) die("ID KHS tidak ditemukan");
$khs_id = (int)$_GET['id'];

$query = "SELECT khs.*, m.nama, m.nim, m.semester_aktif, p.nama_prodi, p.kaprodi
          FROM khs 
          JOIN mahasiswa m ON khs.mahasiswa_nim = m.nim
          JOIN prodi p ON m.prodi_id = p.id
          WHERE khs.id = $khs_id";
$khs = $conn->query($query)->fetch_assoc();

if ($_SESSION['role'] == 'mahasiswa' && $khs['nim'] != $_SESSION['nim']) {
    die("Akses ditolak.");
}

$semester = $khs['semester'];
$nim = $khs['nim'];
$tahun = $khs['tahun_akademik'];

$query_nilai = "SELECT mk.kode_mk, mk.nama_mk, mk.sks, 
                n.nilai, n.jenis_nilai
                FROM krs k
                JOIN krs_detail kd ON k.id = kd.krs_id
                JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
                LEFT JOIN nilai n ON mk.id = n.mata_kuliah_id AND n.mahasiswa_nim = '$nim'
                WHERE k.mahasiswa_nim = '$nim' 
                AND k.semester = '$semester'
                AND k.tahun_akademik = '$tahun'
                AND k.status = 'disetujui'
                ORDER BY mk.kode_mk";

$q_rekap = "SELECT mk.kode_mk, mk.nama_mk, mk.sks,
            AVG(n.nilai) as nilai_akhir
            FROM krs k
            JOIN krs_detail kd ON k.id = kd.krs_id
            JOIN mata_kuliah mk ON kd.mata_kuliah_id = mk.id
            LEFT JOIN nilai n ON mk.id = n.mata_kuliah_id AND n.mahasiswa_nim = '$nim'
            WHERE k.mahasiswa_nim = '$nim'
            AND k.tahun_akademik = '$tahun'
            GROUP BY mk.id
            ORDER BY mk.kode_mk";

$result_nilai = $conn->query($q_rekap);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cetak KHS - <?= $khs['nim'] ?></title>
    <style>
        body { font-family: 'Times New Roman', serif; padding: 40px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px double #000; padding-bottom: 10px; }
        .logo { width: 80px; position: absolute; left: 40px; top: 40px; }
        h1, h2, h3 { margin: 0; }
        h2 { font-size: 18px; margin-bottom: 5px; }
        h3 { font-size: 14px; font-weight: normal; }
        
        .info-mhs { margin-bottom: 20px; width: 100%; }
        .info-mhs td { padding: 3px 0; vertical-align: top; }
        
        .table-nilai { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table-nilai th, .table-nilai td { border: 1px solid #000; padding: 8px; text-align: center; }
        .table-nilai th { background-color: #f0f0f0; }
        .text-left { text-align: left !important; }
        
        .ttd-area { float: right; text-align: center; margin-top: 40px; width: 200px; }
        
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.history.back()">Kembali</button>
    </div>

    <div class="header">
        <img src="https://upload.wikimedia.org/wikipedia/commons/1/1d/Lambang_USU.png" class="logo">
        <h2>KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI</h2>
        <h2>UNIVERSITAS SUMATERA UTARA</h2>
        <h2>FAKULTAS VOKASI</h2>
        <h3>Jalan Universitas No. 1 Kampus USU Medan 20155</h3>
    </div>

    <div style="text-align: center; margin-bottom: 20px;">
        <h3 style="text-decoration: underline; font-weight: bold; font-size: 16px;">KARTU HASIL STUDI (KHS)</h3>
    </div>

    <table class="info-mhs">
        <tr>
            <td width="150">Nama Mahasiswa</td>
            <td width="10">:</td>
            <td><?= $khs['nama'] ?></td>
            <td width="100">Semester</td>
            <td width="10">:</td>
            <td><?= $khs['semester_aktif'] ?> (<?= $khs['semester'] ?>)</td>
        </tr>
        <tr>
            <td>NIM</td>
            <td>:</td>
            <td><?= $khs['nim'] ?></td>
            <td>Tahun Ajar</td>
            <td>:</td>
            <td><?= $khs['tahun_akademik'] ?></td>
        </tr>
        <tr>
            <td>Program Studi</td>
            <td>:</td>
            <td><?= $khs['nama_prodi'] ?></td>
        </tr>
    </table>

    <table class="table-nilai">
        <thead>
            <tr>
                <th width="30">No</th>
                <th width="80">Kode MK</th>
                <th>Mata Kuliah</th>
                <th width="40">SKS</th>
                <th width="60">Nilai</th>
                <th width="60">Huruf</th>
                <th width="60">Mutu</th>
                <th width="60">SKS x Mutu</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $total_sks = 0;
            $total_kn = 0; 
            
            if ($result_nilai->num_rows > 0) {
                while ($row = $result_nilai->fetch_assoc()) {
                    $nilai_akhir = $row['nilai_akhir'] ?? 0;
                    $huruf = getNilaiHuruf($nilai_akhir);
                    $mutu = getNilaiMutu($huruf);
                    $kn = $row['sks'] * $mutu;
                    
                    $total_sks += $row['sks'];
                    $total_kn += $kn;
                    
                    echo "<tr>";
                    echo "<td>" . $no++ . "</td>";
                    echo "<td>" . $row['kode_mk'] . "</td>";
                    echo "<td class='text-left'>" . $row['nama_mk'] . "</td>";
                    echo "<td>" . $row['sks'] . "</td>";
                    echo "<td>" . number_format($nilai_akhir, 2) . "</td>";
                    echo "<td>" . $huruf . "</td>";
                    echo "<td>" . number_format($mutu, 2) . "</td>";
                    echo "<td>" . number_format($kn, 2) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='8'>Data nilai belum tersedia</td></tr>";
            }
            ?>
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #f0f0f0;">
                <td colspan="3">Total</td>
                <td><?= $total_sks ?></td>
                <td colspan="3"></td>
                <td><?= number_format($total_kn, 2) ?></td>
            </tr>
        </tfoot>
    </table>

    <table style="width: 100%; margin-top: 10px;">
        <tr>
            <td width="60%">
                <strong>Indeks Prestasi Semester (IPS): <?= number_format($khs['ips'], 2) ?></strong><br>
                <strong>Indeks Prestasi Kumulatif (IPK): <?= number_format($khs['ipk'], 2) ?></strong><br>
                <strong>Maksimal SKS Semester Berikut: 24</strong>
            </td>
            <td width="40%">
                <div class="ttd-area">
                    Medan, <?= date('d F Y') ?><br>
                    Ketua Program Studi,<br><br><br><br>
                    <strong><?= $khs['kaprodi'] ?></strong>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>