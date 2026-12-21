<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

// Check customer login
if (!isset($_SESSION['customer_logged_in'])) {
    header('Location: ../customer-login.php');
    exit;
}

$customer_id = $_SESSION['customer_id'];

// Get customer reports statistics
$total_reports = $pdo->prepare("SELECT COUNT(*) FROM leak_reports WHERE id_customer = ?");
$total_reports->execute([$customer_id]);
$total_reports = $total_reports->fetchColumn();

$pending_reports = $pdo->prepare("SELECT COUNT(*) FROM leak_reports WHERE id_customer = ? AND status_laporan IN ('Baru', 'Diproses')");
$pending_reports->execute([$customer_id]);
$pending_reports = $pending_reports->fetchColumn();

$recent_reports = $pdo->prepare("SELECT * FROM leak_reports WHERE id_customer = ? ORDER BY tanggal_laporan DESC LIMIT 5");
$recent_reports->execute([$customer_id]);
$recent_reports = $recent_reports->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan - PDAM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-water"></i> PDAM - Portal Pelanggan
            </a>
            <div class="navbar-nav ms-auto">
                <!-- <a class="nav-link" href="qr-scanner.php">
                    <i class="fas fa-qrcode me-1"></i> Scan QR Laporan
                </a> -->
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?php echo $_SESSION['customer_name']; ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <h2>Selamat Datang, <?php echo $_SESSION['customer_name']; ?>!</h2>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h5>Total Laporan</h5>
                                <h2><?php echo $total_reports; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <h5>Laporan Pending</h5>
                                <h2><?php echo $pending_reports; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5>Laporan Terbaru</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($recent_reports) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Judul</th>
                                            <th>Tingkat</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($recent_reports as $report): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($report['tanggal_laporan'])); ?></td>
                                            <td><?php echo $report['judul_laporan']; ?></td>
                                            <td><span class="badge bg-<?php echo $report['tingkat_kerusakan'] == 'Darurat' ? 'danger' : 'warning'; ?>">
                                                <?php echo $report['tingkat_kerusakan']; ?>
                                            </span></td>
                                            <td><span class="badge bg-primary"><?php echo $report['status_laporan']; ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-center text-muted">Belum ada laporan.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5> Buat Laporan</h5>
                    </div>
                    <div class="card-body text-center">
                        <p>Temukan kebocoran pipa?</p>
                        <a href="qr-scanner.php" class="btn btn-success btn-lg">
                            <i class="fas fa-exclamation-triangle"></i> Laporkan Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
