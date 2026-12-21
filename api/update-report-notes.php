<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $report_id = $_POST['report_id'] ?? 0;
    $catatan_admin = $_POST['catatan_admin'] ?? '';
    $admin_id = $_SESSION['user_id'];

    // Validasi input
    if (empty($report_id)) {
        throw new Exception('Report ID tidak valid');
    }

    // Check if report exists
    $stmt = $pdo->prepare("SELECT id_report FROM leak_reports WHERE id_report = ?");
    $stmt->execute([$report_id]);
    if (!$stmt->fetch()) {
        throw new Exception('Laporan tidak ditemukan');
    }

    // Update catatan admin
    $stmt = $pdo->prepare("
        UPDATE leak_reports 
        SET catatan_admin = ?, admin_handler = ?
        WHERE id_report = ?
    ");
    $result = $stmt->execute([$catatan_admin, $admin_id, $report_id]);

    if (!$result) {
        throw new Exception('Gagal update catatan');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Catatan berhasil disimpan',
        'data' => [
            'report_id' => $report_id,
            'notes' => $catatan_admin,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
