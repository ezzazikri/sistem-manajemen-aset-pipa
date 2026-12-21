<?php
require_once __DIR__ . '/../vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

function generateQRCode($asset_id, $asset_code) {
    try {
        $qr_data = json_encode([
            'id'   => $asset_id,
            'code' => $asset_code,
            'url'  => BASE_URL . "pages/asset-detail.php?id=" . $asset_id
        ]);
        
        $qr_filename = "qr_" . $asset_code . "_" . time() . ".png";
        $qr_path = __DIR__ . "/../assets/uploads/qr/" . $qr_filename;
        
        // Pastikan folder ada
        $qr_dir = dirname($qr_path);
        if (!file_exists($qr_dir)) {
            mkdir($qr_dir, 0777, true);
        }

        // Opsi QR Code
        $options = new QROptions([
            'version'      => 5,
            'eccLevel'     => QRCode::ECC_L,
            'scale'        => 3, // Ukuran blok, bisa disesuaikan
            'quietzoneSize'=> 2, // Margin
            'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
        ]);

        // Generate dan simpan QR Code ke file
        $qrcode = new QRCode($options);
        file_put_contents($qr_path, $qrcode->render($qr_data));
        
        return $qr_filename;
        
    } catch (Exception $e) {
        error_log("QR Code generation failed: " . $e->getMessage());
        return false;
    }
}


// Fungsi record QR scan
if (!function_exists('recordQRScan')) {
    function recordQRScan($asset_id, $user_id, $location_note = '') {
        global $pdo;
        
        $stmt = $pdo->prepare("
            INSERT INTO qr_scans (id_asset, user_scanner, lokasi_scan, tanggal_scan)
            VALUES (?, ?, ?, NOW())
        ");
        
        return $stmt->execute([$asset_id, $user_id, $location_note]);
    }
}

// Fungsi add maintenance record
if (!function_exists('addMaintenanceRecord')) {
    function addMaintenanceRecord($asset_id, $jenis, $deskripsi, $biaya, $teknisi, $user_id) {
        global $pdo;
        
        $stmt = $pdo->prepare("
            INSERT INTO maintenance_history 
            (id_asset, jenis_maintenance, deskripsi, biaya, teknisi, tanggal_maintenance, user_input)
            VALUES (?, ?, ?, ?, ?, NOW(), ?)
        ");
        
        return $stmt->execute([$asset_id, $jenis, $deskripsi, $biaya, $teknisi, $user_id]);
    }
}

// Fungsi get maintenance notifications
if (!function_exists('getMaintenanceNotifications')) {
    function getMaintenanceNotifications() {
        global $pdo;
        
        return $pdo->query("
            SELECT a.*, 
                   (YEAR(NOW()) - a.tahun_pemasangan) as umur_tahun,
                   IFNULL(MAX(m.tanggal_maintenance), '1970-01-01') as maintenance_terakhir
            FROM assets a
            LEFT JOIN maintenance_history m ON a.id_asset = m.id_asset
            GROUP BY a.id_asset
            HAVING umur_tahun > 15 
            AND (maintenance_terakhir < DATE_SUB(NOW(), INTERVAL 6 MONTH) 
            OR maintenance_terakhir = '1970-01-01')
            LIMIT 10
        ")->fetchAll();
    }
}

// Fungsi format rupiah
if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        // Perbaikan untuk mengatasi error PHP 8+ ketika $angka bernilai null
        // Menggunakan null coalescing operator (??) untuk memberikan default value 0
        return "Rp " . number_format($angka ?? 0, 0, ',', '.');
    }
}

// Fungsi upload file
if (!function_exists('uploadFile')) {
    function uploadFile($file, $folder = 'assets') {
        $target_dir = __DIR__ . "/../assets/uploads/" . $folder . "/";
        
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($file["name"], PATHINFO_EXTENSION);
        $file_name = uniqid() . "." . $file_extension;
        $target_file = $target_dir . $file_name;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
        
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                return $file_name;
            }
        }
        
        return false;
    }
}

// Tambahkan function untuk upload ke folder leaks
function uploadFile($file, $folder) {
    $target_dir = "../" . UPLOAD_PATH . $folder . "/";
    
    // Create directory if not exists
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Check if file is valid
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_extension, $allowed_types)) {
        return false;
    }
    
    // Check file size (max 5MB)
    if ($file["size"] > 5000000) {
        return false;
    }
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return $new_filename;
    }
    
    return false;
}

function sendEmergencyNotification($report_id) {
    // Implementation for emergency notification
    // Could send email, SMS, or push notification to admin
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (type, message, target_users, created_at) 
        VALUES ('emergency', 'Laporan kebocoran darurat dengan ID: ?', 'admin', NOW())
    ");
    $stmt->execute([$report_id]);
}

function addMaintenanceRecord($asset_id, $jenis, $deskripsi, $biaya, $teknisi, $user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO maintenance_history (
            id_asset, tanggal_maintenance, jenis_maintenance, deskripsi, 
            biaya, teknisi, user_input, created_at
        ) VALUES (?, CURDATE(), ?, ?, ?, ?, ?, NOW())
    ");
    
    return $stmt->execute([$asset_id, $jenis, $deskripsi, $biaya, $teknisi, $user_id]);
}

?>