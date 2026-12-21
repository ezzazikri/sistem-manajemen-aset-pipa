<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['customer_logged_in'])) {
    header('Location: ../customer-login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code - PDAM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-water"></i> PDAM - Portal Pelanggan
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a class="nav-link" href="my-reports.php">
                    <i class="fas fa-list"></i> Laporan Saya
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-qrcode"></i> Scan QR Code Aset</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="mb-4">
                            <p class="text-muted">Arahkan kamera ke QR Code pada pipa yang mengalami kebocoran</p>
                        </div>
                        
                        <div id="qr-reader" style="width: 100%; max-width: 400px; margin: 0 auto;"></div>
                        <div id="qr-reader-results" class="mt-3"></div>
                        
                        <div class="mt-4">
                            <button id="start-scanner" class="btn btn-success btn-lg">
                                <i class="fas fa-play"></i> Mulai Scanner
                            </button>
                            <button id="stop-scanner" class="btn btn-danger btn-lg" style="display: none;">
                                <i class="fas fa-stop"></i> Stop Scanner
                            </button>
                        </div>
                        
                        <div class="mt-4">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Tips:</strong>
                                <ul class="mb-0 mt-2 text-start">
                                    <li>Pastikan pencahayaan cukup</li>
                                    <li>Jaga jarak 15-30 cm dari QR Code</li>
                                    <li>Pastikan QR Code tidak rusak atau terhalang</li>
                                    <li>Berikan izin akses kamera ketika diminta</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Manual Input Fallback -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6><i class="fas fa-keyboard"></i> Input Manual</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Jika QR Code tidak dapat dibaca, masukkan kode aset secara manual</p>
                        <form id="manual-form">
                            <div class="input-group">
                                <input type="text" id="manual-code" class="form-control" 
                                       placeholder="Masukkan kode aset (contoh: PIPE-20250711010147)">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-arrow-right"></i> Lanjut
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let html5QrcodeScanner = null;
        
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
        
        function stopScanner() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear();
                html5QrcodeScanner = null;
            }
            
            document.getElementById('start-scanner').style.display = 'inline-block';
            document.getElementById('stop-scanner').style.display = 'none';
        }
        
        function onScanSuccess(decodedText, decodedResult) {
            console.log(`QR Code detected: ${decodedText}`);
            stopScanner();
            
            try {
                // Try to parse as JSON (our QR format)
                const qrData = JSON.parse(decodedText);
                if (qrData.id && qrData.code) {
                    redirectToReport(qrData.id, qrData.code);
                    return;
                }
            } catch(e) {
                // If not JSON, treat as plain text (kode_asset)
                searchAsset(decodedText);
            }
        }
        
        function onScanFailure(error) {
            // Optional: Handle scan failure
        }
        
        function searchAsset(identifier) {
            fetch('../api/api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=search_asset&identifier=${encodeURIComponent(identifier)}&method=qr`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    redirectToReport(data.asset.id_asset, data.asset.kode_asset);
                } else {
                    alert('Aset tidak ditemukan. Pastikan kode aset benar.');
                    startScanner();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat mencari aset');
                startScanner();
            });
        }
        
        function redirectToReport(assetId, kodeAsset) {
            window.location.href = `qr-report.php?asset_id=${assetId}&kode_asset=${kodeAsset}`;
        }
        
        // Event listeners
        document.getElementById('start-scanner').addEventListener('click', startScanner);
        document.getElementById('stop-scanner').addEventListener('click', stopScanner);
        
        document.getElementById('manual-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const code = document.getElementById('manual-code').value.trim();
            if (code) {
                searchAsset(code);
            }
        });
        
        // Auto-start scanner
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(startScanner, 1000);
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>