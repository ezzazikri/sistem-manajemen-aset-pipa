<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Konfigurasi aplikasi
define('BASE_URL', 'http://localhost/pipe_asset_management/');
define('UPLOAD_PATH', 'assets/uploads/');
define('QR_PATH', 'assets/uploads/qr/');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Fungsi untuk cek login
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
}

// Fungsi untuk cek role
function checkRole($required_role) {
    if (!isset($_SESSION['user_role'])) {
        header('Location: ../login.php');
        exit;
    }
    
    $role_hierarchy = ['teknisi' => 1, 'supervisor' => 2, 'admin' => 3];
    
    if ($role_hierarchy[$_SESSION['user_role']] < $role_hierarchy[$required_role]) {
        die('Akses ditolak!');
    }
}
?>
