<?php
$page_title = "QR Scanner";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5><i class="fas fa-qrcode"></i> Scanner QR Code Aset</h5>
                </div>
                <div class="card-body">
                    <!-- Tab Navigation -->
                    <ul class="nav nav-tabs" id="scannerTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="camera-tab" data-bs-toggle="tab" 
                                    data-bs-target="#camera" type="button" role="tab">
                                <i class="fas fa-camera"></i> Scan dengan Kamera
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="manual-tab" data-bs-toggle="tab" 
                                    data-bs-target="#manual" type="button" role="tab">
                                <i class="fas fa-keyboard"></i> Input Manual
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="scannerTabContent">
                        <!-- Camera Scanner -->
                        <div class="tab-pane fade show active" id="camera" role="tabpanel">
                            <div class="text-center py-4">
                                <div id="qr-reader" style="width: 100%; max-width: 500px; margin: 0 auto;"></div>
                                <div id="qr-reader-results" class="mt-3"></div>
                                
                                <div class="mt-3">
                                    <button id="start-scanner" class="btn btn-success">
                                        <i class="fas fa-play"></i> Mulai Scanner
                                    </button>
                                    <button id="stop-scanner" class="btn btn-danger" style="display: none;">
                                        <i class="fas fa-stop"></i> Stop Scanner
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Manual Input -->
                        <div class="tab-pane fade" id="manual" role="tabpanel">
                            <div class="py-4">
                                <form id="manual-search-form">
                                    <div class="mb-3">
                                        <label class="form-label">Kode Aset atau ID</label>
                                        <input type="text" id="manual-input" class="form-control" 
                                               placeholder="Masukkan kode aset atau ID...">
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Cari Aset
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Result Display -->
                    <div id="asset-result" class="mt-4" style="display: none;">
                        <hr>
                        <h6>Hasil Pencarian:</h6>
                        <div id="asset-info"></div>
                    </div>
                </div>
            </div>

            <!-- Recent Scans -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6><i class="fas fa-history"></i> Riwayat Scan Terakhir</h6>
                </div>
                <div class="card-body">
                    <div id="recent-scans">
                        <?php
                        // Get recent scans for current user
                        $recent_scans = $pdo->prepare("
                            SELECT s.*, a.kode_asset, a.nama_pipa, a.wilayah
                            FROM qr_scans s
                            JOIN assets a ON s.id_asset = a.id_asset
                            WHERE s.user_scanner = ?
                            ORDER BY s.tanggal_scan DESC
                            LIMIT 5
                        ");
                        $recent_scans->execute([$_SESSION['user_id']]);
                        $scans = $recent_scans->fetchAll();

                        if (count($scans) > 0):
                        ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Kode Aset</th>
                                        <th>Nama Pipa</th>
                                        <th>Wilayah</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($scans as $scan): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($scan['tanggal_scan'])); ?></td>
                                        <td><?php echo $scan['kode_asset']; ?></td>
                                        <td><?php echo $scan['nama_pipa']; ?></td>
                                        <td><?php echo $scan['wilayah']; ?></td>
                                        <td>
                                            <a href="asset-detail.php?id=<?php echo $scan['id_asset']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center">Belum ada riwayat scan.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QR Code Scanner Script -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
let html5QrcodeScanner = null;

// Function to start scanner
function startScanner() {
    const config = { 
        fps: 10, 
        qrbox: { width: 250, height: 250 },
        rememberLastUsedCamera: true
    };

    html5QrcodeScanner = new Html5QrcodeScanner("qr-reader", config, false);
    
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    
    document.getElementById('start-scanner').style.display = 'none';
    document.getElementById('stop-scanner').style.display = 'inline-block';
}

// Function to stop scanner
function stopScanner() {
    if (html5QrcodeScanner) {
        html5QrcodeScanner.clear();
        html5QrcodeScanner = null;
    }
    
    document.getElementById('start-scanner').style.display = 'inline-block';
    document.getElementById('stop-scanner').style.display = 'none';
}

// Success callback
function onScanSuccess(decodedText, decodedResult) {
    console.log(`QR Code detected: ${decodedText}`);
    
    try {
        // Try to parse as JSON (our QR format)
        const qrData = JSON.parse(decodedText);
        if (qrData.id && qrData.code) {
            searchAsset(qrData.id, 'qr');
            return;
        }
    } catch(e) {
        // If not JSON, treat as plain text (kode_asset)
        searchAsset(decodedText, 'manual');
    }
}

// Error callback
function onScanFailure(error) {
    // console.warn(`QR Code scan error: ${error}`);
}

// Search asset function
function searchAsset(identifier, method = 'manual') {
    fetch('../api/api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=search_asset&identifier=${encodeURIComponent(identifier)}&method=${method}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayAssetInfo(data.asset);
            // Record scan if from QR
            if (method === 'qr') {
                recordScan(data.asset.id_asset);
            }
        } else {
            showError(data.message || 'Aset tidak ditemukan');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('Terjadi kesalahan saat mencari aset');
    });
}

// Display asset information
function displayAssetInfo(asset) {
    const resultDiv = document.getElementById('asset-result');
    const infoDiv = document.getElementById('asset-info');
    
    infoDiv.innerHTML = `
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5 class="card-title">${asset.nama_pipa}</h5>
                        <h6 class="card-subtitle mb-2 text-muted">Kode: ${asset.kode_asset}</h6>
                        <p class="card-text">
                            <strong>Jenis:</strong> ${asset.jenis_pipa}<br>
                            <strong>Diameter:</strong> ${asset.diameter}mm<br>
                            <strong>Panjang:</strong> ${asset.panjang_meter}m<br>
                            <strong>Lokasi:</strong> ${asset.wilayah}<br>
                            <strong>Status:</strong> 
                            <span class="badge bg-${asset.status_kondisi === 'Baik' ? 'success' : 'warning'}">
                                ${asset.status_kondisi}
                            </span>
                        </p>
                        <div class="d-flex gap-2">
                            <a href="asset-detail.php?id=${asset.id_asset}" class="btn btn-primary">
                                <i class="fas fa-eye"></i> Lihat Detail
                            </a>
                            <a href="maintenance-add.php?asset_id=${asset.id_asset}" class="btn btn-warning">
                                <i class="fas fa-tools"></i> Maintenance
                            </a>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        ${asset.qr_code ? `<img src="../${asset.qr_code}" class="img-fluid" style="max-width: 150px;">` : ''}
                    </div>
                </div>
            </div>
        </div>
    `;
    
    resultDiv.style.display = 'block';
    
    // Scroll to result
    resultDiv.scrollIntoView({ behavior: 'smooth' });
}

// Show error message
function showError(message) {
    const resultDiv = document.getElementById('asset-result');
    const infoDiv = document.getElementById('asset-info');
    
    infoDiv.innerHTML = `
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i> ${message}
        </div>
    `;
    
    resultDiv.style.display = 'block';
}

// Record scan
function recordScan(assetId) {
    fetch('../api/api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=record_scan&asset_id=${assetId}`
    });
}

// Event listeners
document.getElementById('start-scanner').addEventListener('click', startScanner);
document.getElementById('stop-scanner').addEventListener('click', stopScanner);

document.getElementById('manual-search-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const identifier = document.getElementById('manual-input').value.trim();
    if (identifier) {
        searchAsset(identifier, 'manual');
    }
});

// Start scanner automatically when camera tab is shown
document.getElementById('camera-tab').addEventListener('shown.bs.tab', function() {
    setTimeout(startScanner, 500);
});

// Stop scanner when switching tabs
document.getElementById('manual-tab').addEventListener('shown.bs.tab', function() {
    stopScanner();
});

// Auto-start scanner on page load
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(startScanner, 1000);
});
</script>

<?php include '../includes/footer.php'; ?>
