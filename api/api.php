<?php
header('Content-Type: application/json');
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} else {
    echo json_encode(['success' => false, 'message' => 'Autoload tidak ditemukan']);
    exit;
}
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Cek login untuk API
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Tambahkan cek di awal api.php
if (!extension_loaded('gd')) {
    die('Extension GD tidak tersedia');
}

if (!extension_loaded('mbstring')) {
    die('Extension mbstring tidak tersedia');
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'search_asset':
        searchAsset();
        break;
    
    case 'record_scan':
        recordScanAPI();
        break;
    
    case 'get_asset':
        getAsset();
        break;
    
    case 'update_status':
        updateAssetStatus();
        break;
    
    case 'get_maintenance':
        getMaintenanceHistory();
        break;
    
    case 'add_quick_maintenance':
        addQuickMaintenance();
        break;
    
    case 'get_statistics':
        getStatistics();
        break;

    case 'generate_qr':
        generateQR();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function searchAsset() {
    global $pdo;
    
    $identifier = $_POST['identifier'] ?? '';
    $method = $_POST['method'] ?? 'manual';
    
    if (empty($identifier)) {
        echo json_encode(['success' => false, 'message' => 'Identifier kosong']);
        return;
    }
    
    // Search by ID or kode_asset
    $sql = "SELECT *, CONCAT('../', '" . QR_PATH . "', qr_code) as qr_code_url FROM assets WHERE id_asset = ? OR kode_asset = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$identifier, $identifier]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($asset) {
        echo json_encode([
            'success' => true, 
            'asset' => $asset,
            'method' => $method
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Aset tidak ditemukan']);
    }
}

function recordScanAPI() {
    global $pdo;
    
    $asset_id = $_POST['asset_id'] ?? 0;
    $location_note = $_POST['location'] ?? '';
    
    if ($asset_id > 0) {
        $result = recordQRScan($asset_id, $_SESSION['user_id'], $location_note);
        echo json_encode(['success' => $result]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Asset ID tidak valid']);
    }
}

function getAsset() {
    global $pdo;
    
    $id = $_GET['id'] ?? 0;
    
    if ($id > 0) {
        $stmt = $pdo->prepare("
            SELECT a.*, u.nama_lengkap as input_by,
                   (SELECT COUNT(*) FROM maintenance_history WHERE id_asset = a.id_asset) as total_maintenance,
                   (SELECT MAX(tanggal_maintenance) FROM maintenance_history WHERE id_asset = a.id_asset) as last_maintenance
            FROM assets a 
            LEFT JOIN users u ON a.user_input = u.id_user 
            WHERE a.id_asset = ?
        ");
        $stmt->execute([$id]);
        $asset = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($asset) {
            echo json_encode(['success' => true, 'asset' => $asset]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Aset tidak ditemukan']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    }
}

function updateAssetStatus() {
    global $pdo;
    
    $asset_id = $_POST['asset_id'] ?? 0;
    $status_kondisi = $_POST['status_kondisi'] ?? '';
    $status_operasional = $_POST['status_operasional'] ?? '';
    $keterangan = $_POST['keterangan'] ?? '';
    
    if ($asset_id > 0 && $status_kondisi) {
        $stmt = $pdo->prepare("
            UPDATE assets 
            SET status_kondisi = ?, status_operasional = ?, keterangan = ? 
            WHERE id_asset = ?
        ");
        $result = $stmt->execute([$status_kondisi, $status_operasional, $keterangan, $asset_id]);
        
        if ($result) {
            // Log perubahan status sebagai maintenance record
            addMaintenanceRecord(
                $asset_id, 
                'Rutin', 
                'Update status: ' . $status_kondisi . ' - ' . $keterangan, 
                0, 
                $_SESSION['nama_lengkap'],
                $_SESSION['user_id']
            );
        }
        
        echo json_encode(['success' => $result]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    }
}

function getMaintenanceHistory() {
    global $pdo;
    
    $asset_id = $_GET['asset_id'] ?? 0;
    
    if ($asset_id > 0) {
        $stmt = $pdo->prepare("
            SELECT m.*, u.nama_lengkap as input_by
            FROM maintenance_history m
            LEFT JOIN users u ON m.user_input = u.id_user
            WHERE m.id_asset = ?
            ORDER BY m.tanggal_maintenance DESC
        ");
        $stmt->execute([$asset_id]);
        $maintenance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'maintenance' => $maintenance]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Asset ID tidak valid']);
    }
}

function addQuickMaintenance() {
    global $pdo;
    
    $asset_id = $_POST['asset_id'] ?? 0;
    $jenis = $_POST['jenis'] ?? 'Rutin';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $biaya = $_POST['biaya'] ?? 0;
    $teknisi = $_POST['teknisi'] ?? $_SESSION['nama_lengkap'];
    
    if ($asset_id > 0 && $deskripsi) {
        $result = addMaintenanceRecord($asset_id, $jenis, $deskripsi, $biaya, $teknisi, $_SESSION['user_id']);
        echo json_encode(['success' => $result]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    }
}

function getStatistics() {
    global $pdo;
    
    $stats = [];
    
    // Total assets
    $stats['total_assets'] = $pdo->query("SELECT COUNT(*) FROM assets")->fetchColumn();
    
    // Status breakdown
    $status_query = $pdo->query("
        SELECT status_kondisi, COUNT(*) as jumlah 
        FROM assets 
        GROUP BY status_kondisi
    ");
    $stats['status_breakdown'] = $status_query->fetchAll(PDO::FETCH_ASSOC);
    
    // Wilayah breakdown
    $wilayah_query = $pdo->query("
        SELECT wilayah, COUNT(*) as jumlah 
        FROM assets 
        GROUP BY wilayah 
        ORDER BY jumlah DESC 
        LIMIT 10
    ");
    $stats['wilayah_breakdown'] = $wilayah_query->fetchAll(PDO::FETCH_ASSOC);
    
    // Maintenance this month
    $stats['maintenance_this_month'] = $pdo->query("
        SELECT COUNT(*) FROM maintenance_history 
        WHERE MONTH(tanggal_maintenance) = MONTH(NOW()) 
        AND YEAR(tanggal_maintenance) = YEAR(NOW())
    ")->fetchColumn();
    
    // Assets needing maintenance
    $stats['need_maintenance'] = $pdo->query("
        SELECT COUNT(*) FROM assets 
        WHERE (YEAR(NOW()) - tahun_pemasangan) > 15 
        AND status_kondisi != 'Tidak Aktif'
    ")->fetchColumn();
    
    echo json_encode(['success' => true, 'statistics' => $stats]);
}

function generateQR() {
    global $pdo;
    
    $asset_id = $_POST['asset_id'] ?? 0;
    if ($asset_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Asset ID tidak valid']);
        return;
    }

    $stmt = $pdo->prepare("SELECT kode_asset FROM assets WHERE id_asset = ?");
    $stmt->execute([$asset_id]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$asset) {
        echo json_encode(['success' => false, 'message' => 'Asset tidak ditemukan']);
        return;
    }

    $upload_dir = __DIR__ . '/../uploads/qr/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $qr_filename = $asset['kode_asset'] . '.png';
    $qr_path = $upload_dir . $qr_filename;

    // Method 1: phpqrcode (paling reliable)
    $phpqrcode_path = __DIR__ . '/../libraries/phpqrcode/qrlib.php';
    if (file_exists($phpqrcode_path)) {
        try {
            require_once $phpqrcode_path;
            QRcode::png($asset['kode_asset'], $qr_path, QR_ECLEVEL_L, 8, 2);
            
            if (file_exists($qr_path) && filesize($qr_path) > 0) {
                $update = $pdo->prepare("UPDATE assets SET qr_code = ? WHERE id_asset = ?");
                $update->execute([$qr_filename, $asset_id]);
                
                echo json_encode([
                    'success' => true, 
                    'qr_file' => $qr_filename,
                    'method' => 'phpqrcode',
                    'message' => 'QR Code berhasil dibuat'
                ]);
                return;
            }
        } catch(Exception $e) {
            // Continue to next method
        }
    }

    // Method 2: Alternative API
    $alt_apis = [
        'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($asset['kode_asset']),
        'https://qrcode.show/' . urlencode($asset['kode_asset'])
    ];

    foreach ($alt_apis as $api_url) {
        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 15,
                    'user_agent' => 'Mozilla/5.0'
                ]
            ]);
            
            $qr_data = @file_get_contents($api_url, false, $context);
            
            if ($qr_data !== false && strlen($qr_data) > 100) {
                if (file_put_contents($qr_path, $qr_data) !== false) {
                    $update = $pdo->prepare("UPDATE assets SET qr_code = ? WHERE id_asset = ?");
                    $update->execute([$qr_filename, $asset_id]);
                    
                    echo json_encode([
                        'success' => true, 
                        'qr_file' => $qr_filename,
                        'method' => 'alternative_api',
                        'message' => 'QR Code berhasil dibuat'
                    ]);
                    return;
                }
            }
        } catch(Exception $e) {
            continue;
        }
    }

    echo json_encode([
        'success' => false, 
        'message' => 'Semua metode generate QR gagal. Silakan download library phpqrcode.'
    ]);
}

?>
