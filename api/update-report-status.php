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
    $status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $estimasi_biaya = $_POST['estimasi_biaya'] ?? null;
    $admin_id = $_SESSION['user_id'];

    // Validasi input
    if (empty($report_id) || empty($status) || empty($notes)) {
        throw new Exception('Data tidak lengkap');
    }

    // Validasi status yang valid
    $valid_statuses = ['Baru', 'Diproses', 'Sedang Diperbaiki', 'Selesai', 'Ditolak'];
    if (!in_array($status, $valid_statuses)) {
        throw new Exception('Status tidak valid');
    }

    // Begin transaction
    $pdo->beginTransaction();

    // Update report status
    $update_fields = [
        'status_laporan' => $status,
        'admin_handler' => $admin_id,
        'catatan_admin' => $notes
    ];

    // Set tanggal berdasarkan status
    switch ($status) {
        case 'Diproses':
            $update_fields['tanggal_proses'] = date('Y-m-d H:i:s');
            break;
        case 'Selesai':
            $update_fields['tanggal_selesai'] = date('Y-m-d H:i:s');
            break;
    }

    // Add estimasi biaya if provided
    if ($estimasi_biaya && is_numeric($estimasi_biaya)) {
        $update_fields['estimasi_biaya'] = $estimasi_biaya;
    }

    // Build update query
    $set_clauses = [];
    $values = [];
    foreach ($update_fields as $field => $value) {
        $set_clauses[] = "$field = ?";
        $values[] = $value;
    }
    $values[] = $report_id;

    $sql = "UPDATE leak_reports SET " . implode(', ', $set_clauses) . " WHERE id_report = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute($values);

    if (!$result) {
        throw new Exception('Gagal update status laporan');
    }

    // Create status history table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS report_status_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_id INT NOT NULL,
        status VARCHAR(50) NOT NULL,
        notes TEXT,
        admin_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (report_id) REFERENCES leak_reports(id_report),
        FOREIGN KEY (admin_id) REFERENCES users(id_user)
    )");

    // Insert status history
    $stmt = $pdo->prepare("
        INSERT INTO report_status_history (report_id, status, notes, admin_id, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$report_id, $status, $notes, $admin_id]);

    // Send notification to customer
    sendStatusNotification($pdo, $report_id, $status, $notes);

    // Commit transaction
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Status laporan berhasil diupdate',
        'data' => [
            'report_id' => $report_id,
            'status' => $status,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);

} catch (Exception $e) {
    // Rollback transaction
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function sendStatusNotification($pdo, $report_id, $status, $notes) {
    try {
        // Get customer info
        $stmt = $pdo->prepare("
            SELECT c.email, c.nama_lengkap, c.no_telepon, lr.judul_laporan
            FROM leak_reports lr
            JOIN customers c ON lr.id_customer = c.id_customer
            WHERE lr.id_report = ?
        ");
        $stmt->execute([$report_id]);
        $customer = $stmt->fetch();

        if ($customer) {
            // Create notification table if not exists
            $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(50) NOT NULL,
                title VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                target_type ENUM('customer', 'admin') NOT NULL,
                target_id INT NOT NULL,
                is_read BOOLEAN DEFAULT FALSE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

            // Insert notification for customer
            $title = "Update Status Laporan #$report_id";
            $message = "Status laporan '{$customer['judul_laporan']}' telah diupdate menjadi: $status. Catatan: $notes";
            
            $stmt = $pdo->prepare("
                INSERT INTO notifications (type, title, message, target_type, target_id, created_at)
                VALUES ('status_update', ?, ?, 'customer', ?, NOW())
            ");
            $stmt->execute([$title, $message, $customer['id_customer']]);

            // Send email notification (optional)
            // sendEmailNotification($customer['email'], $title, $message);
        }
    } catch (Exception $e) {
        error_log("Error sending notification: " . $e->getMessage());
    }
}
?>
