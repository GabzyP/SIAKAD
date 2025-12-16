<?php
require_once 'config.php';
require_once 'includes.php';

requireLogin();

$user_id = $_SESSION['user_id'];

if (isset($_GET['read_id'])) {
    $notif_id = (int)$_GET['read_id'];
    
    $q_link = $conn->query("SELECT link FROM notifikasi WHERE id = $notif_id AND user_id = $user_id");
    $data = $q_link->fetch_assoc();
    
    $conn->query("UPDATE notifikasi SET is_read = 1 WHERE id = $notif_id AND user_id = $user_id");
    
    if (!empty($data['link'])) {
        header("Location: " . $data['link']);
    } else {
        header("Location: notifikasi.php");
    }
    exit();
}

if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE notifikasi SET is_read = 1 WHERE user_id = $user_id");
    header("Location: notifikasi.php");
    exit();
}

$query = "SELECT * FROM notifikasi WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 50";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Saya - SIAKAD</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .notif-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            gap: 15px;
            transition: background 0.2s;
            text-decoration: none;
            color: inherit;
            display: block; 
        }
        .notif-item:hover {
            background-color: #f8f9fa;
        }
        .notif-item.unread {
            background-color: #e8f4fd; 
            border-left: 4px solid #007bff;
        }
        .notif-icon {
            float: left;
            margin-right: 15px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        .bg-info { background-color: #17a2b8; }
        .bg-success { background-color: #28a745; }
        .bg-warning { background-color: #ffc107; }
        .bg-danger { background-color: #dc3545; }
        
        .notif-content h4 { margin: 0 0 5px; font-size: 16px; }
        .notif-content p { margin: 0; color: #666; font-size: 14px; }
        .notif-time { font-size: 12px; color: #999; margin-top: 5px; display: block; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>SIAKAD D3 TI</h3>
            </div>
            <ul class="sidebar-menu">
                <li><a href="javascript:history.back()"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <h2>Pusat Notifikasi</h2>
                <?php if ($result->num_rows > 0): ?>
                    <a href="?mark_all_read=1" class="btn btn-sm btn-secondary">
                        <i class="fas fa-check-double"></i> Tandai Semua Dibaca
                    </a>
                <?php endif; ?>
            </div>

            <div class="content-area">
                <div class="card" style="padding: 0; overflow: hidden;">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): 
                            $bg_class = 'bg-info';
                            $icon = 'fa-bell';
                            
                            if ($row['tipe'] == 'success') { $bg_class = 'bg-success'; $icon = 'fa-check-circle'; }
                            if ($row['tipe'] == 'warning') { $bg_class = 'bg-warning'; $icon = 'fa-exclamation-circle'; }
                            if ($row['tipe'] == 'danger')  { $bg_class = 'bg-danger';  $icon = 'fa-times-circle'; }
                            
                            $unread_class = ($row['is_read'] == 0) ? 'unread' : '';
                        ?>
                            <a href="?read_id=<?= $row['id'] ?>" class="notif-item <?= $unread_class ?>">
                                <div class="notif-icon <?= $bg_class ?>">
                                    <i class="fas <?= $icon ?>"></i>
                                </div>
                                <div class="notif-content">
                                    <h4><?= htmlspecialchars($row['judul']) ?></h4>
                                    <p><?= htmlspecialchars($row['pesan']) ?></p>
                                    <span class="notif-time">
                                        <i class="far fa-clock"></i> <?= date('d M Y, H:i', strtotime($row['created_at'])) ?>
                                    </span>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="padding: 40px; text-align: center; color: #999;">
                            <i class="fas fa-bell-slash" style="font-size: 48px; margin-bottom: 10px;"></i>
                            <p>Belum ada notifikasi baru.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>