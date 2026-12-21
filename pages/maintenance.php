<?php
$page_title = "Manajemen Maintenance";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Filter
$where = "WHERE 1=1";
$params = [];

if (isset($_GET['asset_id']) && $_GET['asset_id'] != '') {
    $where .= " AND m.id_asset = ?";
    $params[] = $_GET['asset_id'];
}

if (isset($_GET['jenis']) && $_GET['jenis'] != '') {
    $where .= " AND m.jenis_maintenance = ?";
    $params[] = $_GET['jenis'];
}

if (isset($_GET['status']) && $_GET['status'] != '') {
    $where .= " AND m.status_selesai = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['periode']) && $_GET['periode'] != '') {
    switch($_GET['periode']) {
        case 'today':
            $where .= " AND DATE(m.tanggal_maintenance) = CURDATE()";
            break;
        case 'week':
            $where .= " AND m.tanggal_maintenance >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $where .= " AND MONTH(m.tanggal_maintenance) = MONTH(NOW()) AND YEAR(m.tanggal_maintenance) = YEAR(NOW())";
            break;
    }
}

// Count total records
$count_sql = "SELECT COUNT(*) FROM maintenance_history m 
              JOIN assets a ON m.id_asset = a.id_asset 
              $where";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get maintenance data
$sql = "SELECT m.*, a.kode_asset, a.nama_pipa, a.wilayah, u.nama_lengkap as input_by
        FROM maintenance_history m
        JOIN assets a ON m.id_asset = a.id_asset
        LEFT JOIN users u ON m.user_input = u.id_user
        $where 
        ORDER BY m.tanggal_maintenance DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$maintenance_list = $stmt->fetchAll();

// Statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM maintenance_history")->fetchColumn(),
    'today' => $pdo->query("SELECT COUNT(*) FROM maintenance_history WHERE DATE(tanggal_maintenance) = CURDATE()")->fetchColumn(),
    'week' => $pdo->query("SELECT COUNT(*) FROM maintenance_history WHERE tanggal_maintenance >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM maintenance_history WHERE status_selesai = 'Dalam Proses'")->fetchColumn()
];

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-tools"></i> Manajemen Maintenance</h2>
        <a href="maintenance-add.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Tambah Maintenance
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p class="mb-0">Total Maintenance</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['today']; ?></h3>
                    <p class="mb-0">Hari Ini</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['week']; ?></h3>
                    <p class="mb-0">Minggu Ini</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p class="mb-0">Dalam Proses</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Jenis Maintenance</label>
                    <select name="jenis" class="form-select">
                        <option value="">Semua Jenis</option>
                        <option value="Rutin" <?php echo ($_GET['jenis'] ?? '') == 'Rutin' ? 'selected' : ''; ?>>Rutin</option>
                        <option value="Darurat" <?php echo ($_GET['jenis'] ?? '') == 'Darurat' ? 'selected' : ''; ?>>Darurat</option>
                        <option value="Perbaikan" <?php echo ($_GET['jenis'] ?? '') == 'Perbaikan' ? 'selected' : ''; ?>>Perbaikan</option>
                        <option value="Penggantian" <?php echo ($_GET['jenis'] ?? '') == 'Penggantian' ? 'selected' : ''; ?>>Penggantian</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Selesai" <?php echo ($_GET['status'] ?? '') == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                        <option value="Dalam Proses" <?php echo ($_GET['status'] ?? '') == 'Dalam Proses' ? 'selected' : ''; ?>>Dalam Proses</option>
                        <option value="Ditunda" <?php echo ($_GET['status'] ?? '') == 'Ditunda' ? 'selected' : ''; ?>>Ditunda</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Periode</label>
                    <select name="periode" class="form-select">
                        <option value="">Semua Waktu</option>
                        <option value="today" <?php echo ($_GET['periode'] ?? '') == 'today' ? 'selected' : ''; ?>>Hari Ini</option>
                        <option value="week" <?php echo ($_GET['periode'] ?? '') == 'week' ? 'selected' : ''; ?>>Minggu Ini</option>
                        <option value="month" <?php echo ($_GET['periode'] ?? '') == 'month' ? 'selected' : ''; ?>>Bulan Ini</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="maintenance.php" class="btn btn-secondary">
                            <i class="fas fa-refresh"></i> Reset
                        </a>
                        <button type="button" onclick="exportMaintenance()" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Export
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Maintenance List -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped" id="maintenance-table">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>Tanggal</th>
                            <th>Aset</th>
                            <th>Jenis</th>
                            <th>Deskripsi</th>
                            <th>Teknisi</th>
                            <th>Biaya</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($maintenance_list as $maintenance): ?>
                        <tr>
                            <td>
                                <?php echo date('d/m/Y', strtotime($maintenance['tanggal_maintenance'])); ?>
                                <br><small class="text-muted"><?php echo date('H:i', strtotime($maintenance['created_at'])); ?></small>
                            </td>
                            <td>
                                <strong><?php echo $maintenance['kode_asset']; ?></strong>
                                <br><small class="text-muted"><?php echo substr($maintenance['nama_pipa'], 0, 30); ?>...</small>
                                <br><small class="badge bg-secondary"><?php echo $maintenance['wilayah']; ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $maintenance['jenis_maintenance'] == 'Darurat' ? 'danger' : 
                                         ($maintenance['jenis_maintenance'] == 'Rutin' ? 'primary' : 'warning'); 
                                ?>">
                                    <?php echo $maintenance['jenis_maintenance']; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo substr($maintenance['deskripsi'], 0, 50); ?>
                                <?php if(strlen($maintenance['deskripsi']) > 50): ?>
                                    <a href="#" onclick="showFullDescription('<?php echo addslashes($maintenance['deskripsi']); ?>')">...selengkapnya</a>
                                <?php endif; ?>
                            </td>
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
                            <td>
                                <div class="btn-group-vertical btn-group-sm">
                                    <a href="asset-detail.php?id=<?php echo $maintenance['id_asset']; ?>" 
                                       class="btn btn-info btn-sm">
                                        <i class="fas fa-eye"></i> Lihat Aset
                                    </a>
                                    <?php if($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'supervisor'): ?>
                                        <a href="maintenance-edit.php?id=<?php echo $maintenance['id_maintenance']; ?>" 
                                        class="btn btn-primary btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    <?php endif; ?>
                                    <?php if($_SESSION['user_role'] == 'admin'): ?>
                                    <button onclick="deleteMaintenance(<?php echo $maintenance['id_maintenance']; ?>)" 
                                            class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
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
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>

            <div class="mt-3">
                <small class="text-muted">
                    Menampilkan <?php echo $offset + 1; ?> - <?php echo min($offset + $limit, $total_records); ?> 
                    dari <?php echo $total_records; ?> data
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Full Description -->
<div class="modal fade" id="descriptionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Deskripsi Lengkap</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="full-description"></p>
            </div>
        </div>
    </div>
</div>

<script>
function showFullDescription(description) {
    document.getElementById('full-description').textContent = description;
    new bootstrap.Modal(document.getElementById('descriptionModal')).show();
}

function updateMaintenanceStatus(id, status) {
    if (confirm('Apakah Anda yakin ingin mengubah status maintenance ini?')) {
        fetch('../api/api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=update_maintenance_status&id=${id}&status=${status}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Status maintenance berhasil diupdate!', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert('Gagal update status: ' + data.message, 'danger');
            }
        })
        .catch(error => {
            showAlert('Terjadi kesalahan sistem', 'danger');
        });
    }
}

function deleteMaintenance(id) {
    if (confirm('Apakah Anda yakin ingin menghapus data maintenance ini?')) {
        fetch('../api/api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=delete_maintenance&id=${id}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Data maintenance berhasil dihapus!', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert('Gagal hapus data: ' + data.message, 'danger');
            }
        })
        .catch(error => {
            showAlert('Terjadi kesalahan sistem', 'danger');
        });
    }
}

function exportMaintenance() {
    exportToExcel('maintenance-table', 'maintenance_data');
}
</script>

<?php include '../includes/footer.php'; ?>
