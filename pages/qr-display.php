<?php
require_once '../config/config.php';
require_once '../config/database.php';

$asset_id = $_GET['id'] ?? 0;
if ($asset_id <= 0) {
    die('Asset ID tidak valid');
}

// Ambil data asset
$stmt = $pdo->prepare("SELECT * FROM assets WHERE id_asset = ?");
$stmt->execute([$asset_id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    die('Asset tidak ditemukan');
}

// Path QR code
$qr_path = '../uploads/qr/' . $asset['qr_code'];
$qr_full_path = __DIR__ . '/../uploads/qr/' . $asset['qr_code'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code - <?php echo $asset['kode_asset']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .qr-container {
            max-width: 400px;
            margin: 0 auto;
            text-align: center;
        }
        .qr-image {
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            background: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        @media print {
            .no-print { display: none; }
            .qr-container { margin: 50px auto; }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="qr-container">
            <h2 class="mb-4"><?php echo $asset['kode_asset']; ?></h2>
            
            <div class="qr-image mb-4">
                <?php if ($asset['qr_code'] && file_exists($qr_full_path)): ?>
                    <img src="<?php echo $qr_path; ?>" 
                         alt="QR Code <?php echo $asset['kode_asset']; ?>" 
                         class="img-fluid"
                         style="max-width: 300px;">
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        QR Code belum dibuat atau file tidak ditemukan
                        <br><br>
                        <button onclick="generateQR(<?php echo $asset_id; ?>)" class="btn btn-primary">
                            <i class="fas fa-qrcode"></i> Generate QR Code
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <div class="asset-info mb-4">
                <h5>Informasi Asset</h5>
                <table class="table table-bordered">
                    <tr>
                        <td><strong>Kode Asset</strong></td>
                        <td><?php echo $asset['kode_asset']; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Nama Pipa</strong></td>
                        <td><?php echo $asset['nama_pipa'] ?? 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Lokasi</strong></td>
                        <td><?php echo $asset['lokasi_alamat'] ?? 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Status</strong></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $asset['status_kondisi'] == 'Baik' ? 'success' : 
                                     ($asset['status_kondisi'] == 'Rusak Ringan' ? 'warning' : 'danger'); 
                            ?>">
                                <?php echo $asset['status_kondisi'] ?? 'N/A'; ?>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="action-buttons no-print">
                <button onclick="window.print()" class="btn btn-success me-2">
                    <i class="fas fa-print"></i> Print QR Code
                </button>
                <a href="<?php echo $qr_path; ?>" download class="btn btn-primary me-2">
                    <i class="fas fa-download"></i> Download QR Code
                </a>
                <button onclick="window.close()" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function generateQR(assetId) {
            $.ajax({
                url: '../api/api.php',
                type: 'POST',
                data: {
                    action: 'generate_qr',
                    asset_id: assetId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('QR Code berhasil dibuat!');
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    alert('Terjadi kesalahan saat generate QR code');
                }
            });
        }
    </script>
</body>
</html>
