<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['customer_logged_in'])) {
    header('Location: ../customer-login.php');
    exit;
}

$customer_id = $_SESSION['customer_id'];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter
$where = "WHERE id_customer = ?";
$params = [$customer_id];

if (isset($_GET['status']) && $_GET['status'] != '') {
    $where .= " AND status_laporan = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['prioritas']) && $_GET['prioritas'] != '') {
    $where .= " AND prioritas = ?";
    $params[] = $_GET['prioritas'];
}

// Get reports
$sql = "SELECT lr.*, a.nama_pipa 
        FROM leak_reports lr
        LEFT JOIN assets a ON lr.kode_asset = a.kode_asset
        $where
        ORDER BY lr.tanggal_laporan DESC
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Count total
$count_sql = "SELECT COUNT(*) FROM leak_reports $where";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Statistics
$stats = [
    'total' => $pdo->prepare("SELECT COUNT(*) FROM leak_reports WHERE id_customer = ?"),
    'baru' => $pdo->prepare("SELECT COUNT(*) FROM leak_reports WHERE id_customer = ? AND status_laporan = 'Baru'"),
    'diproses' => $pdo->prepare("SELECT COUNT(*) FROM leak_reports WHERE id_customer = ? AND status_laporan IN ('Diproses', 'Sedang Diperbaiki')"),
    'selesai' => $pdo->prepare("SELECT COUNT(*) FROM leak_reports WHERE id_customer = ? AND status_laporan = 'Selesai'")
];

foreach ($stats as $key => $stmt) {
    $stmt->execute([$customer_id]);
    $stats[$key] = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Saya - PDAM</title>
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

    <div class="container mt-3">
        <div class="card-body text-center">
            <a href="qr-scanner.php" class="btn btn-success btn-lg">
                <i class="fas fa-exclamation-triangle"></i> Laporkan Kebocoran
            </a>
        </div>

        <!-- Statistics Cards
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h5>Total Laporan</h5>
                        <h2><?php echo $stats['total']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body text-center">
                        <h5>Laporan Baru</h5>
                        <h2><?php echo $stats['baru']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h5>Sedang Diproses</h5>
                        <h2><?php echo $stats['diproses']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h5>Selesai</h5>
                        <h2><?php echo $stats['selesai']; ?></h2>
                    </div>
                </div>
            </div>
        </div> -->

        <!-- Filter Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Filter Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="Baru" <?php echo ($_GET['status'] ?? '') == 'Baru' ? 'selected' : ''; ?>>Baru</option>
                            <option value="Diproses" <?php echo ($_GET['status'] ?? '') == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="Sedang Diperbaiki" <?php echo ($_GET['status'] ?? '') == 'Sedang Diperbaiki' ? 'selected' : ''; ?>>Sedang Diperbaiki</option>
                            <option value="Selesai" <?php echo ($_GET['status'] ?? '') == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="Ditolak" <?php echo ($_GET['status'] ?? '') == 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Filter Prioritas</label>
                        <select name="prioritas" class="form-select">
                            <option value="">Semua Prioritas</option>
                            <option value="Rendah" <?php echo ($_GET['prioritas'] ?? '') == 'Rendah' ? 'selected' : ''; ?>>Rendah</option>
                            <option value="Normal" <?php echo ($_GET['prioritas'] ?? '') == 'Normal' ? 'selected' : ''; ?>>Normal</option>
                            <option value="Tinggi" <?php echo ($_GET['prioritas'] ?? '') == 'Tinggi' ? 'selected' : ''; ?>>Tinggi</option>
                            <option value="Darurat" <?php echo ($_GET['prioritas'] ?? '') == 'Darurat' ? 'selected' : ''; ?>>Darurat</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="my-reports.php" class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reports List -->
        <div class="card">
            <div class="card-body">
                <?php if(count($reports) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tanggal</th>
                                    <th>Judul Laporan</th>
                                    <th>Wilayah</th>
                                    <th>Prioritas</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($reports as $report): ?>
                                <tr>
                                    <td>#<?php echo $report['id_report']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_laporan'])); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($report['judul_laporan']); ?><br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars(substr($report['deskripsi'], 0, 50)) . '...'; ?>
                                        </small>
                                    </td>
                                    <td><?php echo $report['wilayah']; ?></td>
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
                                    <td>
                                        <div class="btn-group-vertical btn-group-sm">
                                            <a href="report-detail.php?id=<?php echo $report['id_report']; ?>" 
                                               class="btn btn-info btn-sm">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                            <?php if($report['status_laporan'] == 'Baru'): ?>
                                            <a href="report-update.php?id=<?php echo $report['id_report']; ?>" 
                                               class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_filter($_GET, fn($k) => $k != 'page', ARRAY_FILTER_USE_KEY)); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted"></i>
                        <h4 class="mt-3 text-muted">Belum Ada Laporan</h4>
                        <p class="text-muted">Anda belum membuat laporan kebocoran.</p>
                        <a href="report-leak.php" class="btn btn-danger">
                            <i class="fas fa-plus"></i> Buat Laporan Pertama
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
