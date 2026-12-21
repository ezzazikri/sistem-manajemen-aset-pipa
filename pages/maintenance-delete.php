<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('admin'); // Hanya admin yang bisa hapus

$id_maintenance = $_GET['id'] ?? 0;

if ($id_maintenance <= 0) {
    header('Location: maintenance.php?error=invalid_id');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM maintenance_history WHERE id_maintenance = ?");
    $stmt->execute([$id_maintenance]);
    $data = $stmt->fetch();

    if (!$data) {
        header('Location: maintenance.php?error=not_found');
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM maintenance_history WHERE id_maintenance = ?");
    $result = $stmt->execute([$id_maintenance]);

    if ($result) {
        header('Location: maintenance.php?success=deleted');
    } else {
        header('Location: maintenance.php?error=delete_failed');
    }
} catch (Exception $e) {
    header('Location: maintenance.php?error=' . urlencode($e->getMessage()));
}
?>
