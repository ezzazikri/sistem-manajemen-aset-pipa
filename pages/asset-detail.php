<?php
$page_title = "Detail Aset Pipa";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

$asset_id = $_GET['id'] ?? 0;

if ($asset_id <= 0) {
    header('Location: asset-list.php');
    exit;
}

// Get asset data
$stmt = $pdo->prepare("
    SELECT a.*, u.nama_lengkap as input_by,
           (SELECT COUNT(*) FROM maintenance_history WHERE id_asset = a.id_asset) as total_maintenance,
           (SELECT MAX(tanggal_maintenance) FROM maintenance_history WHERE id_asset = a.id_asset) as last_maintenance,
           (SELECT COUNT(*) FROM qr_scans WHERE id_asset = a.id_asset) as total_scans
    FROM assets a 
    LEFT JOIN users u ON a.user_input = u.id_user 
    WHERE a.id_asset = ?
");
$stmt->execute([$asset_id]);
$asset = $stmt->fetch();

if (!$asset) {
    header('Location: asset-list.php');
    exit;
}

// Get maintenance history
$maintenance_history = $pdo->prepare("
    SELECT m.*, u.nama_lengkap as input_by
    FROM maintenance_history m
    LEFT JOIN users u ON m.user_input = u.id_user
    WHERE m.id_asset = ?
    ORDER BY m.tanggal_maintenance DESC
    LIMIT 10
");
$maintenance_history->execute([$asset_id]);
$maintenance_list = $maintenance_history->fetchAll();

// Get scan history
$scan_history = $pdo->prepare("
    SELECT s.*, u.nama_lengkap as scanner_name
    FROM qr_scans s
    LEFT JOIN users u ON s.user_scanner = u.id_user
    WHERE s.id_asset = ?
    ORDER BY s.tanggal_scan DESC
    LIMIT 10
");
$scan_history->execute([$asset_id]);
$scan_list = $scan_history->fetchAll();

// Calculate asset age
$asset_age = date('Y') - $asset['tahun_pemasangan'];
$remaining_life = max(0, $asset['umur_ekonomis'] - $asset_age);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-info-circle"></i> Detail Aset Pipa</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../pages/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="asset-list.php">Daftar Aset</a></li>
                    <li class="breadcrumb-item active"><?php echo $asset['kode_asset']; ?></li>
                </ol>
            </nav>
        </div>
        <div class="btn-group">
            <a href="asset-edit.php?id=<?php echo $asset_id; ?>" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>
            <a href="maintenance-add.php?asset_id=<?php echo $asset_id; ?>" class="btn btn-success">
                <i class="fas fa-tools"></i> Maintenance
            </a>
            <button onclick="printAssetDetail()" class="btn btn-info">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>

    <div class="row">
        <!-- Asset Information -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5><i class="fas fa-pipe"></i> Informasi Aset</h5>
                </div>
                <div class="card-body" id="asset-detail-print">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Kode Aset:</th>
                                    <td><strong><?php echo $asset['kode_asset']; ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Nama Pipa:</th>
                                    <td><?php echo $asset['nama_pipa']; ?></td>
                                </tr>
                                <tr>
                                    <th>Jenis Pipa:</th>
                                    <td><span class="badge bg-info"><?php echo $asset['jenis_pipa']; ?></span></td>
                                </tr>
                                <tr>
                                    <th>Material:</th>
                                    <td><?php echo $asset['material']; ?></td>
                                </tr>
                                <tr>
                                    <th>Diameter:</th>
                                    <td><?php echo $asset['diameter']; ?> mm</td>
                                </tr>
                                <tr>
                                    <th>Panjang:</th>
                                    <td><?php echo number_format($asset['panjang_meter'], 2); ?> meter</td>
                                </tr>
                                <tr>
                                    <th>Tahun Pemasangan:</th>
                                    <td><?php echo $asset['tahun_pemasangan']; ?></td>
                                </tr>
                                <tr>
                                    <th>Umur Aset:</th>
                                    <td>
                                        <span class="badge bg-<?php echo $asset_age > 15 ? 'warning' : 'success'; ?>">
                                            <?php echo $asset_age; ?> tahun
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Sisa Umur Ekonomis:</th>
                                    <td>
                                        <span class="badge bg-<?php echo $remaining_life < 5 ? 'danger' : 'primary'; ?>">
                                            <?php echo $remaining_life; ?> tahun
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Lokasi:</th>
                                    <td><?php echo $asset['lokasi_alamat']; ?></td>
                                </tr>
                                <tr>
                                    <th>Wilayah:</th>
                                    <td><?php echo $asset['wilayah']; ?></td>
                                </tr>
                                <tr>
                                    <th>Koordinat:</th>
                                    <td>
                                        <?php if($asset['koordinat_lat'] && $asset['koordinat_lng']): ?>
                                        <a href="https://maps.google.com/?q=<?php echo $asset['koordinat_lat']; ?>,<?php echo $asset['koordinat_lng']; ?>" 
                                           target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-map-marker-alt"></i> 
                                            <?php echo $asset['koordinat_lat']; ?>, <?php echo $asset['koordinat_lng']; ?>
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted">Tidak tersedia</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Status Kondisi:</th>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $asset['status_kondisi'] == 'Baik' ? 'success' : 
                                                 ($asset['status_kondisi'] == 'Rusak Ringan' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo $asset['status_kondisi']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Status Operasional:</th>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $asset['status_operasional'] == 'Aktif' ? 'success' : 
                                                 ($asset['status_operasional'] == 'Maintenance' ? 'warning' : 'secondary'); 
                                        ?>">
                                            <?php echo $asset['status_operasional']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Nilai Aset:</th>
                                    <td><strong><?php echo formatRupiah($asset['nilai_asset']); ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Tanggal Input:</th>
                                    <td><?php echo date('d/m/Y H:i', strtotime($asset['tanggal_input'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Diinput oleh:</th>
                                    <td><?php echo $asset['input_by'] ?? 'N/A'; ?></td>
                                </tr>
                                <tr>
                                    <th>Total Maintenance:</th>
                                    <td><span class="badge bg-info"><?php echo $asset['total_maintenance']; ?></span></td>
                                </tr>
                                <tr>
                                    <th>Total QR Scan:</th>
                                    <td><span class="badge bg-secondary"><?php echo $asset['total_scans']; ?></span></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if($asset['keterangan']): ?>
                    <hr>
                    <h6>Keterangan:</h6>
                    <p class="text-muted"><?php echo nl2br($asset['keterangan']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Status Update -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6><i class="fas fa-edit"></i> Update Status Cepat</h6>
                </div>
                <div class="card-body">
                    <form id="quick-update-form">
                        <input type="hidden" name="asset_id" value="<?php echo $asset_id; ?>">
                        <div class="row">
                            <div class="col-md-4">
                                <select name="status_kondisi" class="form-select">
                                    <option value="Baik" <?php echo $asset['status_kondisi'] == 'Baik' ? 'selected' : ''; ?>>Baik</option>
                                    <option value="Rusak Ringan" <?php echo $asset['status_kondisi'] == 'Rusak Ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                                    <option value="Rusak Berat" <?php echo $asset['status_kondisi'] == 'Rusak Berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                                    <option value="Tidak Aktif" <?php echo $asset['status_kondisi'] == 'Tidak Aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="status_operasional" class="form-select">
                                    <option value="Aktif" <?php echo $asset['status_operasional'] == 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="Nonaktif" <?php echo $asset['status_operasional'] == 'Nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                                    <option value="Maintenance" <?php echo $asset['status_operasional'] == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Status
                                </button>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <input type="text" name="keterangan" class="form-control" 
                                       placeholder="Keterangan perubahan status...">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- QR Code & Image -->
        <div class="col-md-4">
            <!-- QR Code -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6><i class="fas fa-qrcode"></i> QR Code</h6>
                </div>
                <div class="card-body text-center">
                    <?php if($asset['qr_code']): ?>
                        <img src="../<?php echo QR_PATH . $asset['qr_code']; ?>" 
                            class="img-fluid qr-code-img" style="max-width: 200px;">
                        <div class="mt-3">
                            <button onclick="openQRCode(<?php echo $asset_id; ?>)" 
                                    class="btn btn-success btn-sm me-1">
                                <i class="fas fa-external-link-alt"></i> Lihat QR
                            </button>
                            <a href="../<?php echo QR_PATH . $asset['qr_code']; ?>" 
                            download class="btn btn-outline-primary btn-sm me-1">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <button onclick="printQR()" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="text-muted mb-3">
                            <i class="fas fa-qrcode fa-3x"></i>
                            <p class="mt-2">QR Code belum tersedia</p>
                        </div>
                        <button onclick="generateQR(<?php echo $asset_id; ?>)" 
                                class="btn btn-primary btn-sm">
                            <i class="fas fa-qrcode"></i> Generate QR Code
                        </button>
                    <?php endif; ?>
                </div>
            </div>


            <!-- Asset Image -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6><i class="fas fa-image"></i> Foto Aset</h6>
                </div>
                <div class="card-body text-center">
                    <?php if($asset['gambar']): ?>
                        <img src="../<?php echo UPLOAD_PATH; ?>assets/<?php echo $asset['gambar']; ?>" 
                             class="img-fluid asset-image" style="max-width: 100%;">
                    <?php else: ?>
                        <div class="placeholder-image">
                            <i class="fas fa-camera fa-3x text-muted"></i>
                            <p class="text-muted mt-2">Tidak ada foto</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Asset Statistics -->
            <div class="card">
                <div class="card-header">
                    <h6><i class="fas fa-chart-bar"></i> Statistik</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="border-end">
                                <h4 class="text-primary"><?php echo $asset['total_maintenance']; ?></h4>
                                <small class="text-muted">Maintenance</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <h4 class="text-secondary"><?php echo $asset['total_scans']; ?></h4>
                            <small class="text-muted">QR Scans</small>
                        </div>
                    </div>
                    <hr>
                    <div class="text-center">
                        <small class="text-muted">
                            Maintenance terakhir:<br>
                            <?php echo $asset['last_maintenance'] ? 
                                date('d/m/Y', strtotime($asset['last_maintenance'])) : 'Belum pernah'; ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Maintenance History -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6><i class="fas fa-tools"></i> Riwayat Maintenance</h6>
            <a href="maintenance-add.php?asset_id=<?php echo $asset_id; ?>" class="btn btn-sm btn-success">
                <i class="fas fa-plus"></i> Tambah Maintenance
            </a>
        </div>
        <div class="card-body">
            <?php if(count($maintenance_list) > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Deskripsi</th>
                            <th>Teknisi</th>
                            <th>Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($maintenance_list as $maintenance): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($maintenance['tanggal_maintenance'])); ?></td>
                            <td><span class="badge bg-info"><?php echo $maintenance['jenis_maintenance']; ?></span></td>
                            <td><?php echo substr($maintenance['deskripsi'], 0, 50) . '...'; ?></td>
                            <td><?php echo $maintenance['teknisi']; ?></td>
                            <td><?php echo formatRupiah($maintenance['biaya']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $maintenance['status_selesai'] == 'Selesai' ? 'success' : 
                                         ($maintenance['status_selesai'] == 'Dalam Proses' ? 'warning' : 'secondary'); 
                                ?>">
                                    <?php echo $maintenance['status_selesai']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center">
                <a href="maintenance.php?asset_id=<?php echo $asset_id; ?>" class="btn btn-outline-primary">
                    <i class="fas fa-list"></i> Lihat Semua Maintenance
                </a>
            </div>
            <?php else: ?>
            <p class="text-center text-muted">Belum ada riwayat maintenance.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scan History -->
    <div class="card">
        <div class="card-header">
            <h6><i class="fas fa-history"></i> Riwayat QR Scan</h6>
        </div>
        <div class="card-body">
            <?php if(count($scan_list) > 0): ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Tanggal Scan</th>
                            <th>Petugas</th>
                            <th>Lokasi</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($scan_list as $scan): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($scan['tanggal_scan'])); ?></td>
                            <td><?php echo $scan['scanner_name']; ?></td>
                            <td><?php echo $scan['lokasi_scan'] ?: '-'; ?></td>
                            <td><?php echo $scan['catatan'] ?: '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-center text-muted">Belum ada riwayat scan QR.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>

// Quick status update
document.getElementById('quick-update-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'update_status');
    
    fetch('../api/api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Status berhasil diupdate!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert('Gagal update status: ' + data.message, 'danger');
        }
    })
    .catch(error => {
        showAlert('Terjadi kesalahan sistem', 'danger');
    });
});

// Function untuk membuka QR code di halaman terpisah
function openQRCode(assetId) {
    window.open('qr-display.php?id=' + assetId, '_blank', 'width=600,height=800,scrollbars=yes');
}

// Function untuk print QR code langsung
function printQR() {
    const qrImage = document.querySelector('.qr-code-img');
    if (qrImage) {
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
                <head>
                    <title>Print QR Code</title>
                    <style>
                        body { 
                            display: flex; 
                            justify-content: center; 
                            align-items: center; 
                            height: 100vh; 
                            margin: 0; 
                            font-family: Arial, sans-serif;
                        }
                        .print-container { 
                            text-align: center; 
                        }
                        img { 
                            max-width: 300px; 
                            border: 2px solid #000; 
                            padding: 20px; 
                        }
                        h3 { margin-top: 20px; }
                    </style>
                </head>
                <body>
                    <div class="print-container">
                        <img src="${qrImage.src}" alt="QR Code">
                        <h3><?php echo $asset['kode_asset']; ?></h3>
                        <p><?php echo $asset['nama_pipa']; ?></p>
                    </div>
                </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.print();
        printWindow.close();
    }
}

// Function untuk generate QR code (improved version)
function generateQR(assetId) {
    console.log('generateQR called with assetId:', assetId);
    
    if (confirm('Generate QR Code untuk asset ini?')) {
        fetch('../api/api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=generate_qr&asset_id=${assetId}`
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.text(); // Gunakan text() dulu untuk debugging
        })
        .then(text => {
            console.log('Raw response:', text);
            try {
                const data = JSON.parse(text);
                console.log('Parsed data:', data);
                
                if (data.success) {
                    showAlert('QR Code berhasil dibuat!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('Gagal membuat QR Code: ' + data.message, 'danger');
                }
            } catch (e) {
                console.error('JSON parse error:', e);
                showAlert('Response tidak valid: ' + text, 'danger');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showAlert('Terjadi kesalahan saat generate QR code: ' + error.message, 'danger');
        });
    }
}

// Function untuk print detail asset
function printAssetDetail() {
    const printContent = document.getElementById('asset-detail-print').innerHTML;
    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write(`
        <html>
        <head>
            <title>Detail Aset - <?php echo $asset['kode_asset']; ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body { padding: 20px; }
                @media print { .no-print { display: none !important; } }
            </style>
        </head>
        <body>
            <h2>Detail Aset Pipa</h2>
            ${printContent}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}

// Function untuk show alert
function showAlert(message, type) {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.querySelector('.container').insertBefore(alert, document.querySelector('.container').firstChild);
    
    // Auto hide after 3 seconds
    setTimeout(() => {
        alert.remove();
    }, 3000);
}

</script>

<?php include '../includes/footer.php'; ?>
