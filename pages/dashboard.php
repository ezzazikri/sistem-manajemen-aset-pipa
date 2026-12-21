<?php
$page_title = "Dashboard";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

// Query statistik
$total_assets = $pdo->query("SELECT COUNT(*) FROM assets")->fetchColumn();
$assets_aktif = $pdo->query("SELECT COUNT(*) FROM assets WHERE status_operasional = 'Aktif'")->fetchColumn();
$assets_maintenance = $pdo->query("SELECT COUNT(*) FROM assets WHERE status_operasional = 'Maintenance'")->fetchColumn();
$assets_rusak = $pdo->query("SELECT COUNT(*) FROM assets WHERE status_kondisi IN ('Rusak Ringan', 'Rusak Berat')")->fetchColumn();

// Statistik per wilayah
$stats_wilayah = $pdo->query("
    SELECT wilayah, COUNT(*) as jumlah 
    FROM assets 
    GROUP BY wilayah 
    ORDER BY jumlah DESC
    LIMIT 5
")->fetchAll();

// Maintenance yang perlu dilakukan
$maintenance_needed = getMaintenanceNotifications();

// Asset terbaru
$recent_assets = $pdo->query("
    SELECT * FROM assets 
    ORDER BY tanggal_input DESC 
    LIMIT 5
")->fetchAll();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <!-- Statistik Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-database fa-3x me-3"></i>
                        <div>
                            <h5>Total Aset</h5>
                            <h2><?php echo $total_assets; ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-3x me-3"></i>
                        <div>
                            <h5>Aset Aktif</h5>
                            <h2><?php echo $assets_aktif; ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-tools fa-3x me-3"></i>
                        <div>
                            <h5>Maintenance</h5>
                            <h2><?php echo $assets_maintenance; ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-3x me-3"></i>
                        <div>
                            <h5>Rusak</h5>
                            <h2><?php echo $assets_rusak; ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Statistik per Wilayah -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-map-marker-alt"></i> Aset per Wilayah</h5>
                </div>
                <div class="card-body">
                    <?php foreach($stats_wilayah as $stat): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?php echo $stat['wilayah']; ?></span>
                        <span class="badge bg-primary"><?php echo $stat['jumlah']; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Notifikasi Maintenance -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bell"></i> Perlu Maintenance</h5>
                </div>
                <div class="card-body">
                    <?php if(count($maintenance_needed) > 0): ?>
                        <?php foreach($maintenance_needed as $asset): ?>
                        <div class="alert alert-warning alert-sm mb-2">
                            <strong><?php echo $asset['kode_asset']; ?></strong><br>
                            <small><?php echo $asset['nama_pipa']; ?> - Umur: <?php echo (date('Y') - $asset['tahun_pemasangan']); ?> tahun</small>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Tidak ada aset yang perlu maintenance segera.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Asset Terbaru -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-clock"></i> Aset Terbaru</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Kode Aset</th>
                                    <th>Nama Pipa</th>
                                    <th>Lokasi</th>
                                    <th>Status</th>
                                    <th>Tanggal Input</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_assets as $asset): ?>
                                <tr>
                                    <td><?php echo $asset['kode_asset']; ?></td>
                                    <td><?php echo $asset['nama_pipa']; ?></td>
                                    <td><?php echo $asset['wilayah']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $asset['status_kondisi'] == 'Baik' ? 'success' : 'warning'; ?>">
                                            <?php echo $asset['status_kondisi']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($asset['tanggal_input'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>


