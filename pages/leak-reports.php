<?php
$page_title = "Manajemen Laporan Kebocoran";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

// Filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$wilayah_filter = isset($_GET['wilayah']) ? $_GET['wilayah'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT lr.*, c.nama_lengkap as customer_name, c.no_telepon,
               a.nama_pipa, a.wilayah,
               u.nama_lengkap as admin_name,
               t.nama_lengkap as teknisi_name
        FROM leak_reports lr
        LEFT JOIN customers c ON lr.id_customer = c.id_customer
        LEFT JOIN assets a ON lr.kode_asset = a.kode_asset
        LEFT JOIN users u ON lr.admin_handler = u.id_user
        LEFT JOIN users t ON lr.assigned_teknisi = t.id_user
        WHERE 1=1";

$params = [];

if ($status_filter != 'all') {
    $sql .= " AND lr.status_laporan = ?";
    $params[] = $status_filter;
}

if ($wilayah_filter != 'all') {
    $sql .= " AND a.wilayah = ?";
    $params[] = $wilayah_filter;
}

if (!empty($search)) {
    $sql .= " AND (lr.judul_laporan LIKE ? OR lr.deskripsi LIKE ? OR c.nama_lengkap LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " ORDER BY 
          CASE lr.prioritas
              WHEN 'Darurat' THEN 1
              WHEN 'Tinggi' THEN 2
              WHEN 'Normal' THEN 3
              WHEN 'Rendah' THEN 4
          END,
          lr.tanggal_laporan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Get wilayah list for filter
$wilayah_list = $pdo->query("SELECT DISTINCT wilayah FROM assets ORDER BY wilayah")->fetchAll(PDO::FETCH_COLUMN);

// Statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM leak_reports")->fetchColumn(),
    'baru' => $pdo->query("SELECT COUNT(*) FROM leak_reports WHERE status_laporan = 'Baru'")->fetchColumn(),
    'diproses' => $pdo->query("SELECT COUNT(*) FROM leak_reports WHERE status_laporan IN ('Diproses', 'Sedang Diperbaiki', 'Menunggu Verifikasi')")->fetchColumn(),
    'selesai' => $pdo->query("SELECT COUNT(*) FROM leak_reports WHERE status_laporan = 'Selesai'")->fetchColumn(),
];

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-exclamation-triangle text-danger"></i> Laporan Kebocoran</h2>
            <p class="text-muted">Kelola laporan kebocoran dari customer</p>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p class="mb-0">Total Laporan</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['baru']; ?></h3>
                    <p class="mb-0">Laporan Baru</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['diproses']; ?></h3>
                    <p class="mb-0">Dalam Proses</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['selesai']; ?></h3>
                    <p class="mb-0">Selesai</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="Baru" <?php echo $status_filter == 'Baru' ? 'selected' : ''; ?>>Baru</option>
                        <option value="Diproses" <?php echo $status_filter == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                        <option value="Sedang Diperbaiki" <?php echo $status_filter == 'Sedang Diperbaiki' ? 'selected' : ''; ?>>Sedang Diperbaiki</option>
                        <option value="Menunggu Verifikasi" <?php echo $status_filter == 'Menunggu Verifikasi' ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
                        <option value="Selesai" <?php echo $status_filter == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                        <option value="Ditolak" <?php echo $status_filter == 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Wilayah</label>
                    <select name="wilayah" class="form-select" onchange="this.form.submit()">
                        <option value="all">Semua Wilayah</option>
                        <?php foreach($wilayah_list as $wilayah): ?>
                        <option value="<?php echo $wilayah; ?>" <?php echo $wilayah_filter == $wilayah ? 'selected' : ''; ?>>
                            <?php echo $wilayah; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Pencarian</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Cari judul, deskripsi, atau nama customer..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Cari
                        </button>
                        <a href="leak-reports.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Reports Table -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5><i class="fas fa-list"></i> Daftar Laporan</h5>
        </div>
        <div class="card-body">
            <?php if(count($reports) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>Pelapor</th>
                            <th>Judul Laporan</th>
                            <th>Wilayah</th>
                            <th>Prioritas</th>
                            <th>Status</th>
                            <th>Tanggal Selesai</th>
                            <th>Teknisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reports as $report): ?>
                        <tr>
                            <td><?php echo $report['id_report']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_laporan'])); ?></td>
                            <td>
                                <?php echo $report['customer_name']; ?><br>
                                <small class="text-muted"><?php echo $report['no_telepon']; ?></small>
                            </td>
                            <td>
                                <strong><?php echo $report['judul_laporan']; ?></strong><br>
                                <small class="text-muted"><?php echo substr($report['deskripsi'], 0, 50); ?>...</small>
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
                                        'Baru' => 'warning',
                                        'Diproses' => 'info',
                                        'Sedang Diperbaiki' => 'primary',
                                        'Menunggu Verifikasi' => 'secondary',
                                        'Selesai' => 'success',
                                        'Ditolak' => 'danger',
                                        default => 'secondary'
                                    }; 
                                ?>">
                                    <?php echo $report['status_laporan']; ?>
                                </span>
                            </td>
                            <!-- KOLOM TANGGAL SELESAI BARU -->
                            <td>
                                <?php 
                                if ($report['tanggal_selesai'] && $report['tanggal_selesai'] != '0000-00-00 00:00:00') {
                                    echo date('d/m/Y H:i', strtotime($report['tanggal_selesai']));
                                } else {
                                    echo '<span class="text-muted">-</span>';
                                }
                                ?>
                            </td>
                            <td><?php echo $report['teknisi_name'] ?? '-'; ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="leak-report-detail.php?id=<?php echo $report['id_report']; ?>" 
                                    class="btn btn-info" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <?php if($report['status_laporan'] == 'Baru' && $_SESSION['user_role'] == 'admin'): ?>
                                    <a href="leak-report-approve.php?id=<?php echo $report['id_report']; ?>" 
                                    class="btn btn-warning" title="Review">
                                        <i class="fas fa-check-circle"></i>
                                    </a>
                                    <?php endif; ?>
                                    
                                    <?php if($report['converted_to_maintenance']): ?>
                                    <a href="maintenance-detail.php?id=<?php echo $report['converted_to_maintenance']; ?>" 
                                    class="btn btn-primary" title="Lihat Maintenance">
                                        <i class="fas fa-tools"></i>
                                    </a>
                                    <?php endif; ?>

                                    <?php if($report['status_laporan'] == 'Menunggu Verifikasi' && $_SESSION['user_role'] == 'admin'): ?>
                                    <a href="maintenance-verify.php?report_id=<?php echo $report['id_report']; ?>" 
                                    class="btn btn-success" title="Verifikasi">
                                        <i class="fas fa-check-double"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Tidak ada laporan ditemukan.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>