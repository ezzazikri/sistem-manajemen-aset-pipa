<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['customer_logged_in'])) {
    header('Location: ../customer-login.php');
    exit;
}

$customer_id = $_SESSION['customer_id'];
$report_id = $_GET['id'] ?? 0;

// Get report detail
$stmt = $pdo->prepare("
    SELECT lr.*, c.nama_lengkap as customer_name, c.no_telepon, c.email,
           a.nama_pipa, a.diameter, u.nama_lengkap as handler_name
    FROM leak_reports lr
    LEFT JOIN customers c ON lr.id_customer = c.id_customer
    LEFT JOIN assets a ON lr.kode_asset = a.kode_asset
    LEFT JOIN users u ON lr.admin_handler = u.id_user
    WHERE lr.id_report = ? AND lr.id_customer = ?
");
$stmt->execute([$report_id, $customer_id]);
$report = $stmt->fetch();

if (!$report) {
    header('Location: my-reports.php');
    exit;
}

// Get status history (jika ada tabel history)
$history = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM report_status_history 
        WHERE id_report = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$report_id]);
    $history = $stmt->fetchAll();
} catch (Exception $e) {
    // Tabel history mungkin belum ada
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan #<?php echo $report['id_report']; ?> - PDAM</title>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-eye"></i> Detail Laporan #<?php echo $report['id_report']; ?></h2>
            <div class="btn-group">
                <?php if($report['status_laporan'] == 'Baru'): ?>
                <a href="report-update.php?id=<?php echo $report['id_report']; ?>" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Edit Laporan
                </a>
                <?php endif; ?>
                <a href="my-reports.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <!-- Informasi Laporan -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> Informasi Laporan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>ID Laporan:</strong></td>
                                        <td>#<?php echo $report['id_report']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tanggal Laporan:</strong></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_laporan'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Judul:</strong></td>
                                        <td><?php echo htmlspecialchars($report['judul_laporan']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Wilayah:</strong></td>
                                        <td><?php echo $report['wilayah']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tingkat Kerusakan:</strong></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($report['tingkat_kerusakan']) {
                                                    'Darurat' => 'danger',
                                                    'Berat' => 'warning',
                                                    'Sedang' => 'primary',
                                                    'Ringan' => 'secondary'
                                                }; 
                                            ?>">
                                                <?php echo $report['tingkat_kerusakan']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Prioritas:</strong></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($report['prioritas']) {
                                                    'Darurat' => 'danger',
                                                    'Tinggi' => 'warning',
                                                    'Normal' => 'primary',
                                                    'Rendah' => 'secondary'
                                                }; 
                                            ?>">
                                                <?php echo $report['prioritas']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($report['status_laporan']) {
                                                    'Baru' => 'info',
                                                    'Diproses' => 'warning',
                                                    'Sedang Diperbaiki' => 'primary',
                                                    'Selesai' => 'success',
                                                    'Ditolak' => 'danger'
                                                }; 
                                            ?>">
                                                <?php echo $report['status_laporan']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php if($report['kode_asset']): ?>
                                    <tr>
                                        <td><strong>Kode Asset:</strong></td>
                                        <td><?php echo $report['kode_asset']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nama Pipa:</strong></td>
                                        <td><?php echo $report['nama_pipa'] ?? '-'; ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($report['tanggal_proses']): ?>
                                    <tr>
                                        <td><strong>Tanggal Diproses:</strong></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_proses'])); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($report['tanggal_selesai']): ?>
                                    <tr>
                                        <td><strong>Tanggal Selesai:</strong></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_selesai'])); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alamat dan Deskripsi -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-map-marker-alt"></i> Lokasi dan Deskripsi</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Alamat Kejadian:</strong>
                            <p class="mt-2"><?php echo nl2br(htmlspecialchars($report['alamat_kejadian'])); ?></p>
                        </div>
                        <div class="mb-3">
                            <strong>Deskripsi Kerusakan:</strong>
                            <p class="mt-2"><?php echo nl2br(htmlspecialchars($report['deskripsi'])); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Foto Kebocoran -->
                <?php if($report['foto_kebocoran']): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-camera"></i> Foto Kebocoran</h5>
                    </div>
                    <div class="card-body text-center">
                        <img src="../uploads/leaks/<?php echo $report['foto_kebocoran']; ?>" 
                             class="img-fluid rounded" 
                             style="max-height: 400px;"
                             alt="Foto Kebocoran">
                    </div>
                </div>
                <?php endif; ?>

                <!-- Catatan Admin -->
                <?php if($report['catatan_admin']): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-comment"></i> Catatan dari Admin</h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo nl2br(htmlspecialchars($report['catatan_admin'])); ?></p>
                        <?php if($report['handler_name']): ?>
                        <small class="text-muted">
                            <i class="fas fa-user"></i> Ditangani oleh: <?php echo $report['handler_name']; ?>
                        </small>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <!-- Status Progress -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-tasks"></i> Progress Penanganan</h5>
                    </div>
                    <div class="card-body">
                        <div class="progress-step">
                            <div class="step <?php echo in_array($report['status_laporan'], ['Baru', 'Diproses', 'Sedang Diperbaiki', 'Selesai']) ? 'completed' : ''; ?>">
                                <i class="fas fa-file-alt"></i>
                                <span>Laporan Diterima</span>
                                <small><?php echo date('d/m/Y H:i', strtotime($report['tanggal_laporan'])); ?></small>
                            </div>
                            
                            <div class="step <?php echo in_array($report['status_laporan'], ['Diproses', 'Sedang Diperbaiki', 'Selesai']) ? 'completed' : ''; ?>">
                                <i class="fas fa-eye"></i>
                                <span>Sedang Diproses</span>
                                <?php if($report['tanggal_proses']): ?>
                                <small><?php echo date('d/m/Y H:i', strtotime($report['tanggal_proses'])); ?></small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="step <?php echo in_array($report['status_laporan'], ['Sedang Diperbaiki', 'Selesai']) ? 'completed' : ''; ?>">
                                <i class="fas fa-tools"></i>
                                <span>Sedang Diperbaiki</span>
                            </div>
                            
                            <div class="step <?php echo $report['status_laporan'] == 'Selesai' ? 'completed' : ''; ?>">
                                <i class="fas fa-check-circle"></i>
                                <span>Selesai</span>
                                <?php if($report['tanggal_selesai']): ?>
                                <small><?php echo date('d/m/Y H:i', strtotime($report['tanggal_selesai'])); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informasi Pelapor -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user"></i> Informasi Pelapor</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless table-sm">
                            <tr>
                                <td><strong>Nama:</strong></td>
                                <td><?php echo $report['customer_name']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Telepon:</strong></td>
                                <td><?php echo $report['no_telepon']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td><?php echo $report['email']; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
    .progress-step .step {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
        padding: 10px;
        border-radius: 5px;
        background: #f8f9fa;
        position: relative;
    }

    .progress-step .step.completed {
        background: #d4edda;
        color: #155724;
    }

    .progress-step .step i {
        margin-right: 10px;
        width: 20px;
    }

    .progress-step .step span {
        font-weight: bold;
        flex: 1;
    }

    .progress-step .step small {
        font-size: 0.8em;
        opacity: 0.7;
    }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
