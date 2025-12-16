<?php 
require '../config.php';
if(isset($_SESSION['user'])){ 
    header('Location: ../index.php'); 
    exit; 
}

$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $name = $conn->real_escape_string(trim($_POST['name']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = isset($_POST['role']) ? $conn->real_escape_string(trim($_POST['role'])) : 'anggota';
    
    // Validation
    if(empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Semua field harus diisi';
    } elseif($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok';
    } elseif(!in_array($role, ['manager', 'anggota', 'stakeholder'])) {
        $error = 'Role tidak valid';
    } else {
        // Check if email already exists
        $check = $conn->query("SELECT id FROM users WHERE email='$email'");
        if($check->num_rows > 0) {
            $error = 'Email sudah terdaftar';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $q = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($q);
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);
            
            if($stmt->execute()) {
                $_SESSION['success'] = 'Registrasi berhasil. Silakan login.';
                header('Location: login.php');
                exit;
            } else {
                $error = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - PM App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .register-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 1000px;
        }
        .register-left {
            background: linear-gradient(rgba(102, 126, 234, 0.8), rgba(118, 75, 162, 0.8)), url('https://source.unsplash.com/random/600x800?workspace,office');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .welcome-text {
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.3;
        }
        .welcome-subtext {
            opacity: 0.9;
            font-size: 0.95rem;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: #667eea;
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: #5a73e0;
            transform: translateY(-2px);
        }
        .form-floating>label {
            color: #6c757d;
        }
        .form-floating>.form-control:focus~label {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="row g-0">
                <div class="col-lg-6 d-none d-lg-block">
                    <div class="register-left">
                        <div class="mb-4">
                            <h2 class="welcome-text">Bergabung dengan<br>PM App</h2>
                            <p class="welcome-subtext">Kelola proyek Anda dengan lebih efisien dan terorganisir.</p>
                        </div>
                        <div class="mt-4">
                            <p><i class="bi bi-check-circle me-2"></i> Manajemen proyek yang mudah</p>
                            <p><i class="bi bi-check-circle me-2"></i> Pantau kemajuan tim</p>
                            <p><i class="bi bi-check-circle me-2"></i> Kolaborasi yang lebih baik</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="p-5">
                        <div class="text-center mb-4">
                            <h3 class="fw-bold">Buat Akun Baru</h3>
                            <p class="text-muted">Isi data diri Anda untuk mendaftar</p>
                        </div>

                        <?php if(!empty($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <?php if(isset($_SESSION['success'])): ?>
                            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                        <?php endif; ?>

                        <form method="post" class="needs-validation" novalidate>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="name" name="name" 
                                       placeholder="Nama Lengkap" required 
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                <label for="name">Nama Lengkap</label>
                                <div class="invalid-feedback">
                                    Mohon isi nama lengkap Anda
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="name@example.com" required 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                <label for="email">Alamat Email</label>
                                <div class="invalid-feedback">
                                    Mohon isi email yang valid
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">Pilih Peran</option>
                                    <option value="manager" <?php echo (isset($_POST['role']) && $_POST['role'] === 'manager') ? 'selected' : ''; ?>>Manager</option>
                                    <option value="anggota" <?php echo (!isset($_POST['role']) || $_POST['role'] === 'anggota') ? 'selected' : ''; ?>>Anggota Tim</option>
                                    <option value="stakeholder" <?php echo (isset($_POST['role']) && $_POST['role'] === 'stakeholder') ? 'selected' : ''; ?>>Stakeholder</option>
                                </select>
                                <label for="role">Peran</label>
                                <div class="form-text small text-muted">
                                    <i class="bi bi-info-circle me-1"></i> 
                                    Hanya Manager yang dapat membuat proyek baru
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Password" required minlength="6">
                                <label for="password">Password</label>
                                <div class="invalid-feedback">
                                    Password minimal 6 karakter
                                </div>
                            </div>

                            <div class="form-floating mb-4">
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" placeholder="Konfirmasi Password" required>
                                <label for="confirm_password">Konfirmasi Password</label>
                                <div class="invalid-feedback">
                                    Konfirmasi password harus sama dengan password
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                Daftar Sekarang
                            </button>

                            <p class="text-center text-muted mt-4">
                                Sudah punya akun? <a href="login.php" class="text-primary text-decoration-none fw-bold">Masuk di sini</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validasi form
        (function () {
            'use strict'
            
            var forms = document.querySelectorAll('.needs-validation')
            
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        
                        // Validasi konfirmasi password
                        var password = document.getElementById('password').value;
                        var confirmPassword = document.getElementById('confirm_password').value;
                        
                        if (password !== confirmPassword) {
                            document.getElementById('confirm_password').setCustomValidity('Konfirmasi password tidak cocok');
                            event.preventDefault();
                        } else {
                            document.getElementById('confirm_password').setCustomValidity('');
                        }
                        
                        form.classList.add('was-validated')
                    }, false)
                })
        })()
    </script>
</body>
</html>
