<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('admin'); // Only admin can delete

$asset_id = $_GET['id'] ?? 0;

if ($asset_id <= 0) {
    header('Location: asset-list.php?error=invalid_id');
    exit;
}

try {
    // Get asset data first
    $stmt = $pdo->prepare("SELECT * FROM assets WHERE id_asset = ?");
    $stmt->execute([$asset_id]);
    $asset = $stmt->fetch();
    
    if (!$asset) {
        header('Location: asset-list.php?error=not_found');
        exit;
    }
    
    // Delete associated files
    if ($asset['qr_code'] && file_exists("../" . QR_PATH . $asset['qr_code'])) {
        unlink("../" . QR_PATH . $asset['qr_code']);
    }
    
    if ($asset['gambar'] && file_exists("../" . UPLOAD_PATH . "assets/" . $asset['gambar'])) {
        unlink("../" . UPLOAD_PATH . "assets/" . $asset['gambar']);
    }
    
    // Delete from database (cascade will handle related tables)
    $stmt = $pdo->prepare("DELETE FROM assets WHERE id_asset = ?");
    $result = $stmt->execute([$asset_id]);
    
    if ($result) {
        header('Location: asset-list.php?success=deleted');
    } else {
        header('Location: asset-list.php?error=delete_failed');
    }
    
} catch (Exception $e) {
    header('Location: asset-list.php?error=' . urlencode($e->getMessage()));
}
?>
