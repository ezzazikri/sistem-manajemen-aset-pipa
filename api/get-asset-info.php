<?php
require_once '../config/config.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$kode_asset = $_GET['kode'] ?? '';

if (empty($kode_asset)) {
    echo json_encode(['success' => false, 'message' => 'Kode asset tidak ditemukan']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM assets WHERE kode_asset = ?");
    $stmt->execute([$kode_asset]);
    $asset = $stmt->fetch();

    if ($asset) {
        echo json_encode([
            'success' => true,
            'asset' => $asset
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Asset tidak ditemukan'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
