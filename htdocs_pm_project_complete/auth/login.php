<?php 
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../config.php';
// If user is already logged in, redirect to index
if(isset($_SESSION['user'])){ 
    header('Location: /htdocs_pm_project_complete/index.php'); 
    exit; 
}

$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    
    if(empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi';
    } else {
        $res = $conn->query("SELECT * FROM users WHERE email = '$email' LIMIT 1");
        
        if($res && $res->num_rows) {
            $u = $res->fetch_assoc();
            
            if(password_verify($password, $u['password'])) { 
                // Set session data
                $_SESSION['user'] = [
                    'id' => $u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role']
                ];
                
                // Debug: Check if session is set
                error_log("Login successful for user: " . $u['email']);
                
                // Redirect with absolute URL
                header('Location: /htdocs_pm_project_complete/index.php'); 
                exit; 
            }
        }
        
        // Generic error message for security
        $error = 'Email atau password salah';
    }
}

// Rest of your login form HTML...
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - PM App</title>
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
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 1000px;
        }
        .login-left {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 3rem 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-right {
            padding: 3rem 2.5rem;
        }
        .welcome-text {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        .welcome-subtext {
            opacity: 0.9;
            font-size: 1rem;
            margin-bottom: 2rem;
        }
        .form-control:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        }
        .btn-primary {
            background-color: #4361ee;
            border: none;
            padding: 0.6rem 1.5rem;
            font-weight: 500;
        }
        .btn-primary:hover {
            background-color: #3a56d4;
        }
        .feature-icon {
            background: rgba(255, 255, 255, 0.2);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="row g-0">
                <div class="col-lg-6 d-none d-lg-block">
                    <div class="login-left">
                        <div class="mb-4">
                            <h2 class="welcome-text">Selamat Datang di<br>PM App</h2>
                            <p class="welcome-subtext">Kelola proyek Anda dengan lebih mudah dan efisien bersama tim Anda.</p>
                        </div>
                        
                        <div class="mt-4">
                            <h5 class="mb-3">Mengapa menggunakan PM App?</h5>
                            <div class="feature-item">
                                <span class="feature-icon"><i class="bi bi-kanban"></i></span>
                                <span>Kelola tugas dengan Kanban Board yang interaktif</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon"><i class="bi bi-people"></i></span>
                                <span>Kolaborasi dengan tim secara real-time</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon"><i class="bi bi-graph-up"></i></span>
                                <span>Pantau perkembangan proyek dengan mudah</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="login-right">
                        <div class="text-center mb-4">
                            <h3 class="fw-bold text-primary">Masuk ke Akun Anda</h3>
                            <p class="text-muted">Silakan masukkan email dan password Anda</p>
                        </div>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="post" class="mt-4">
                            <div class="mb-3">
                                <label for="email" class="form-label">Alamat Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                           placeholder="contoh@email.com">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required
                                           placeholder="Masukkan password Anda">
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember">
                                    <label class="form-check-label" for="remember">
                                        Ingat saya
                                    </label>
                                </div>
                                <a href="#" class="text-decoration-none text-primary">Lupa password?</a>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 py-2">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                            </button>
                            
                            <div class="text-center mt-4">
                                <p class="text-muted">Belum punya akun? 
                                    <a href="register.php" class="text-primary fw-semibold text-decoration-none">
                                        Daftar Sekarang
                                    </a>
                                </p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
