<?php
session_start();
require_once 'config/config.php';
require_once 'config/database.php';

$error = '';
$success = '';

// Handle Login
if (isset($_POST['action']) && $_POST['action'] == 'login') {
    $email = trim($_POST['email']);
    $password = md5($_POST['password']);
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ? AND password = ? AND status = 'aktif'");
        $stmt->execute([$email, $password]);
        $customer = $stmt->fetch();
        
        if ($customer) {
            $_SESSION['customer_id'] = $customer['id_customer'];
            $_SESSION['customer_name'] = $customer['nama_lengkap'];
            $_SESSION['customer_email'] = $customer['email'];
            $_SESSION['customer_wilayah'] = $customer['wilayah'];
            $_SESSION['customer_logged_in'] = true;
            
            // Update last login
            $pdo->prepare("UPDATE customers SET last_login = NOW() WHERE id_customer = ?")
                ->execute([$customer['id_customer']]);
            
            header('Location: customer/dashboard.php');
            exit;
        } else {
            $error = 'Email atau password salah!';
        }
    } catch (Exception $e) {
        $error = 'Terjadi kesalahan sistem!';
    }
}

// Handle Register
if (isset($_POST['action']) && $_POST['action'] == 'register') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email = trim($_POST['email']);
    $no_telepon = trim($_POST['no_telepon']);
    $alamat = trim($_POST['alamat']);
    $wilayah = trim($_POST['wilayah']);
    $password = md5($_POST['password']);
    $confirm_password = md5($_POST['confirm_password']);
    
    try {
        // Validasi password
        if ($password !== $confirm_password) {
            throw new Exception("Password dan konfirmasi password tidak sama!");
        }
        
        // Check if email exists
        $check = $pdo->prepare("SELECT id_customer FROM customers WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            throw new Exception("Email sudah terdaftar!");
        }
        
        // Insert new customer
        $stmt = $pdo->prepare("
            INSERT INTO customers (nama_lengkap, email, no_telepon, alamat, wilayah, password, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'aktif', NOW())
        ");
        
        if ($stmt->execute([$nama_lengkap, $email, $no_telepon, $alamat, $wilayah, $password])) {
            $success = 'Pendaftaran berhasil! Silakan login.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Daftar Pelanggan - PDAM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            padding: 20px 0;
        }
        
        /* Animated Background Circles */
        body::before {
            content: '';
            position: absolute;
            width: 600px;
            height: 600px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -300px;
            right: -300px;
            animation: float 20s infinite ease-in-out;
        }
        
        body::after {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            bottom: -200px;
            left: -200px;
            animation: float 15s infinite ease-in-out reverse;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-50px) rotate(180deg);
            }
        }
        
        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 500px;
            padding: 20px;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        
        .login-header i {
            font-size: 50px;
            margin-bottom: 15px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
        }
        
        .login-header h4 {
            font-weight: 600;
            font-size: 24px;
            margin: 0;
            letter-spacing: 0.5px;
        }
        
        /* Auth Tabs Styling */
        .auth-tabs {
            display: flex;
            background: #f7fafc;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .auth-tab {
            flex: 1;
            padding: 18px 20px;
            text-align: center;
            cursor: pointer;
            background: transparent;
            border: none;
            font-weight: 600;
            font-size: 16px;
            color: #718096;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .auth-tab:hover {
            background: rgba(102, 126, 234, 0.05);
            color: #667eea;
        }
        
        .auth-tab.active {
            color: #667eea;
            background: white;
        }
        
        .auth-tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .auth-tab i {
            margin-right: 8px;
        }
        
        /* Tab Content */
        .tab-content-wrapper {
            padding: 40px 30px;
        }
        
        .tab-pane {
            display: none;
            animation: fadeIn 0.4s ease;
        }
        
        .tab-pane.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-label {
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea.form-control {
            min-height: 80px;
            resize: vertical;
        }
        
        .btn-auth {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 16px;
            color: white;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-auth:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        
        .btn-auth:active {
            transform: translateY(0);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #a8edea 0%, #2ecc71 100%);
            color: white;
        }
        
        .password-hint {
            font-size: 12px;
            color: #718096;
            margin-top: 5px;
        }
        
        /* Responsive */
        @media (max-width: 576px) {
            .tab-content-wrapper {
                padding: 30px 20px;
            }
            
            .login-header {
                padding: 30px 20px;
            }
            
            .login-header h4 {
                font-size: 20px;
            }
            
            .auth-tab {
                padding: 15px 10px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-tint"></i>
                <h4>Sistem Pelanggan PDAM</h4>
            </div>
            
            <!-- Auth Tabs -->
            <div class="auth-tabs">
                <button class="auth-tab active" onclick="switchTab('login')">
                    <i class="fas fa-sign-in-alt"></i>Login
                </button>
                <button class="auth-tab" onclick="switchTab('register')">
                    <i class="fas fa-user-plus"></i>Daftar
                </button>
            </div>
            
            <div class="tab-content-wrapper">
                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Login Tab -->
                <div id="login-tab" class="tab-pane active">
                    <form method="POST">
                        <input type="hidden" name="action" value="login">
                        
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-envelope me-2"></i>Email
                            </label>
                            <input type="email" name="email" class="form-control" placeholder="nama@email.com" required autofocus>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-lock me-2"></i>Password
                            </label>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-auth">
                            <i class="fas fa-sign-in-alt me-2"></i>Masuk
                        </button>
                    </form>
                </div>
                
                <!-- Register Tab -->
                <div id="register-tab" class="tab-pane">
                    <form method="POST">
                        <input type="hidden" name="action" value="register">
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user me-2"></i>Nama Lengkap
                            </label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="Nama lengkap Anda" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-envelope me-2"></i>Email
                            </label>
                            <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-phone me-2"></i>No. Telepon
                            </label>
                            <input type="tel" name="no_telepon" class="form-control" placeholder="08xx xxxx xxxx" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-map-marker-alt me-2"></i>Alamat
                            </label>
                            <textarea name="alamat" class="form-control" placeholder="Alamat lengkap Anda" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-map me-2"></i>Wilayah
                            </label>
                            <select name="wilayah" class="form-select" required>
                                <option value="">Pilih Wilayah</option>
                                <option value="Wilayah 1">Wilayah 1</option>
                                <option value="Wilayah 2">Wilayah 2</option>
                                <option value="Wilayah 3">Wilayah 3</option>
                                <option value="Wilayah 4">Wilayah 4</option>
                                <option value="Wilayah 5">Wilayah 5</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-lock me-2"></i>Password
                            </label>
                            <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                            <div class="password-hint">
                                <i class="fas fa-info-circle"></i> Password minimal 6 karakter
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-lock me-2"></i>Konfirmasi Password
                            </label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password" required minlength="6">
                        </div>
                        
                        <button type="submit" class="btn btn-auth">
                            <i class="fas fa-user-plus me-2"></i>Daftar Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function switchTab(tab) {
            // Remove active class from all tabs and panes
            document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            
            // Add active class to selected tab and pane
            if (tab === 'login') {
                document.querySelector('.auth-tab:first-child').classList.add('active');
                document.getElementById('login-tab').classList.add('active');
            } else {
                document.querySelector('.auth-tab:last-child').classList.add('active');
                document.getElementById('register-tab').classList.add('active');
            }
        }
        
        // Auto switch to login tab if registration is successful
        <?php if($success): ?>
        setTimeout(() => {
            switchTab('login');
        }, 2000);
        <?php endif; ?>
    </script>
</body>
</html>