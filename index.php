<?php
require_once 'config.php';
require_once 'includes.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = clean($_POST['username']);
    $password = $_POST['password'];
    $selected_role = $_POST['role'];

    if (empty($selected_role)) {
        $error = "Silakan pilih role!";
    }


    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi!";
    } else {
        $query = "SELECT * FROM users 
          WHERE username = '$username' 
          AND role = '$selected_role'
          AND is_active = 1";
        $result = $conn->query($query);

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];

                if ($user['role'] === 'mahasiswa') {
                    $mhs = $conn->query("SELECT nim, nama FROM mahasiswa WHERE user_id = {$user['id']}")->fetch_assoc();
                    $_SESSION['nim'] = $mhs['nim'];
                    $_SESSION['nama'] = $mhs['nama'];
                } elseif ($user['role'] === 'dosen') {
                    $dsn = $conn->query("SELECT nidn, nama FROM dosen WHERE user_id = {$user['id']}")->fetch_assoc();
                    $_SESSION['nidn'] = $dsn['nidn'];
                    $_SESSION['nama'] = $dsn['nama'];
                } elseif ($user['role'] === 'orang_tua') {
                    $ort = $conn->query("SELECT id, nama FROM orang_tua WHERE user_id = {$user['id']}")->fetch_assoc();
                    $_SESSION['ortu_id'] = $ort['id'];
                    $_SESSION['nama'] = $ort['nama'];
                } elseif ($user['role'] === 'prodi') {
                    $prd = $conn->query("SELECT id, nama_prodi FROM prodi WHERE user_id = {$user['id']}")->fetch_assoc();
                    $_SESSION['prodi_id'] = $prd['id'];
                    $_SESSION['nama'] = $prd['nama_prodi'];
                }

                $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");

                logAktivitas($user['id'], 'Login', 'User berhasil login');

                redirectToDashboard();
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan atau akun tidak aktif!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIAKAD D3 TI Vokasi USU</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-left">
                <img src="assets/logo usu.png" alt="Logo USU">
                <h1>SIAKAD D3 TI</h1>
                <p>Sistem Informasi Akademik<br>D3 Teknik Informatika<br>Vokasi Universitas Sumatera Utara</p>
            </div>

            <div class="login-right">
                <h2>Selamat Datang!</h2>
                <p>Silakan login untuk melanjutkan</p>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['registered'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        Registrasi berhasil! Silakan login.
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Username
                        </label>
                        <input type="text"
                            class="form-control"
                            id="username"
                            name="username"
                            placeholder="Masukkan username"
                            value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            required>
                    </div>
                    <div class="form-group">
                        <label for="role">
                            <i class="fas fa-users"></i> Masuk sebagai
                        </label>

                        <select id="role" name="role" class="form-control" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="dosen">Dosen</option>
                            <option value="prodi">Prodi</option>
                            <option value="orang_tua">Orang Tua</option>
                        </select>
                    </div>

                    <button type="submit" name="login" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <div class="register-link text-center">
                    Belum punya akun? <a href="register.php">Daftar di sini</a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>