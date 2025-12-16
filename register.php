<?php
require_once 'config.php';
require_once 'includes.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = clean($_POST['username']);
    $email = clean($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = clean($_POST['role']);
    $nama = clean($_POST['nama']);
    
    $errors = [];
    
    if (empty($username) || empty($email) || empty($password) || empty($nama)) {
        $errors[] = "Semua field harus diisi!";
    }
    
    if (strlen($username) < 4) {
        $errors[] = "Username minimal 4 karakter!";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter!";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Password dan konfirmasi password tidak sama!";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid!";
    }
    
    $check = $conn->query("SELECT id FROM users WHERE username = '$username'");
    if ($check->num_rows > 0) {
        $errors[] = "Username sudah digunakan!";
    }
    
    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        $errors[] = "Email sudah terdaftar!";
    }

    if ($role === 'mahasiswa' && !empty($_POST['nim'])) {
        $nim = clean($_POST['nim']);
        $check = $conn->query("SELECT nim FROM mahasiswa WHERE nim = '$nim'");
        if ($check->num_rows > 0) {
            $errors[] = "NIM sudah terdaftar!";
        }
    } elseif ($role === 'dosen' && !empty($_POST['nidn'])) {
        $nidn = clean($_POST['nidn']);
        $check = $conn->query("SELECT nidn FROM dosen WHERE nidn = '$nidn'");
        if ($check->num_rows > 0) {
            $errors[] = "NIDN sudah terdaftar!";
        }
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, password, role, email) 
                  VALUES ('$username', '$hashed_password', '$role', '$email')";
        
        if ($conn->query($query)) {
            $user_id = $conn->insert_id;
            
            if ($role === 'mahasiswa') {
                $nim = clean($_POST['nim']);
                $prodi_id = 1; 
                
                $query = "INSERT INTO mahasiswa (nim, user_id, nama, prodi_id, angkatan) 
                          VALUES ('$nim', $user_id, '$nama', $prodi_id, YEAR(NOW()))";
                $conn->query($query);
                
            } elseif ($role === 'dosen') {
                $nidn = clean($_POST['nidn']);
                $bidang_keahlian = clean($_POST['bidang_keahlian']);
                
                $query = "INSERT INTO dosen (nidn, user_id, nama, bidang_keahlian, prodi_id) 
                          VALUES ('$nidn', $user_id, '$nama', '$bidang_keahlian', 1)";
                $conn->query($query);
                
            } elseif ($role === 'orang_tua') {
                $telepon = clean($_POST['telepon']);
                
                $query = "INSERT INTO orang_tua (user_id, nama, telepon, email) 
                          VALUES ($user_id, '$nama', '$telepon', '$email')";
                $conn->query($query);
            }
            
            logAktivitas($user_id, 'Register', "User $username berhasil registrasi sebagai $role");
            
            header('Location: index.php?registered=1');
            exit();
            
        } else {
            $errors[] = "Gagal membuat akun: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - SIAKAD D3 TI Vokasi USU</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .register-box {
            max-width: 600px;
        }
        .register-box .login-left {
            display: none;
        }
        .register-box .login-right {
            flex: 1;
        }
        .role-fields {
            display: none;
        }
        .role-fields.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box register-box">
            <div class="login-right">
                <h2>Registrasi Akun</h2>
                <p>Buat akun baru SIAKAD D3 TI</p>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <ul style="margin: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="registerForm">
                    <div class="form-group">
                        <label for="role">
                            <i class="fas fa-user-tag"></i> Daftar Sebagai
                        </label>
                        <select class="form-control" id="role" name="role" required onchange="toggleRoleFields()">
                            <option value="">Pilih Role</option>
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="dosen">Dosen</option>
                            <option value="orang_tua">Orang Tua</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="nama">
                            <i class="fas fa-id-card"></i> Nama Lengkap
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="nama" 
                               name="nama" 
                               placeholder="Masukkan nama lengkap"
                               value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>"
                               required>
                    </div>
                    
                    <div id="mahasiswaFields" class="role-fields">
                        <div class="form-group">
                            <label for="nim">
                                <i class="fas fa-id-badge"></i> NIM
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="nim" 
                                   name="nim" 
                                   placeholder="Contoh: 2301010001">
                        </div>
                    </div>
                    
                    <div id="dosenFields" class="role-fields">
                        <div class="form-group">
                            <label for="nidn">
                                <i class="fas fa-id-badge"></i> NIDN
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="nidn" 
                                   name="nidn" 
                                   placeholder="Masukkan NIDN">
                        </div>
                        <div class="form-group">
                            <label for="bidang_keahlian">
                                <i class="fas fa-book"></i> Bidang Keahlian
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="bidang_keahlian" 
                                   name="bidang_keahlian" 
                                   placeholder="Contoh: Pemrograman Web">
                        </div>
                    </div>
                    
                    <div id="ortuFields" class="role-fields">
                        <div class="form-group">
                            <label for="telepon">
                                <i class="fas fa-phone"></i> No. Telepon
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="telepon" 
                                   name="telepon" 
                                   placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                        <input type="email" 
                               class="form-control" 
                               id="email" 
                               name="email" 
                               placeholder="email@example.com"
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Username
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="username" 
                               name="username" 
                               placeholder="Minimal 4 karakter"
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
                               placeholder="Minimal 6 karakter"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> Konfirmasi Password
                        </label>
                        <input type="password" 
                               class="form-control" 
                               id="confirm_password" 
                               name="confirm_password" 
                               placeholder="Ulangi password"
                               required>
                    </div>
                    
                    <button type="submit" name="register" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Daftar
                    </button>
                </form>
                
                <div class="register-link text-center">
                    Sudah punya akun? <a href="index.php">Login di sini</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function toggleRoleFields() {
            const role = document.getElementById('role').value;
            const allFields = document.querySelectorAll('.role-fields');
            
            allFields.forEach(field => {
                field.classList.remove('active');
                field.querySelectorAll('input').forEach(input => {
                    input.required = false;
                });
            });
            
            if (role === 'mahasiswa') {
                document.getElementById('mahasiswaFields').classList.add('active');
                document.getElementById('nim').required = true;
            } else if (role === 'dosen') {
                document.getElementById('dosenFields').classList.add('active');
                document.getElementById('nidn').required = true;
                document.getElementById('bidang_keahlian').required = true;
            } else if (role === 'orang_tua') {
                document.getElementById('ortuFields').classList.add('active');
                document.getElementById('telepon').required = true;
            }
        }
    </script>
</body>
</html>