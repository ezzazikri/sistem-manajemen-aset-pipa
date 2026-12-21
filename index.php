<?php
require_once 'config/config.php';
require_once 'config/database.php';

// Redirect ke dashboard jika sudah login
if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
} else {
    header('Location: login.php');
    exit;
}
?>
