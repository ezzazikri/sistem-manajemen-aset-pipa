<?php
$page_title = "Daftar Aset Pipa";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter
$where = "WHERE 1=1";
$params = [];

if (isset($_GET['wilayah']) && $_GET['wilayah'] != '') {
    $where .= " AND wilayah LIKE ?";
    $params[] = '%' . $_GET['wilayah'] . '%';
}

if (isset($_GET['status']) && $_GET['status'] != '') {
    $where .= " AND status_kondisi = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['search']) && $_GET['search'] != '') {
    $where .= " AND (kode_asset LIKE ? OR nama_pipa LIKE ? OR lokasi_alamat LIKE ?)";
    $params[] = '%' . $_GET['search'] . '%';
    $params[] = '%' . $_GET['search'] . '%';
    $params[] = '%' . $_GET['search'] . '%';
}

// Count total records
$count_sql = "SELECT COUNT(*) FROM assets $where";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get assets data
$sql = "SELECT a.*, u.nama_lengkap as input_by 
        FROM assets a 
        LEFT JOIN users u ON a.user_input = u.id_user 
        $where 
        ORDER BY a.tanggal_input DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();

// Get distinct wilayah for filter
$wilayah_list = $pdo->query("SELECT DISTINCT wilayah FROM assets ORDER BY wilayah")->fetchAll();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-list"></i> Daftar Aset Pipa</h2>
        <a href="asset-add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Aset
        </a>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Pencarian</label>
                    <input type="text" class="form-control" name="search" 
                           value="<?php echo $_GET['search'] ?? ''; ?>" 
                           placeholder="Kode aset, nama, lokasi...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Wilayah</label>
                    <select name="wilayah" class="form-select">
                        <option value="">Semua Wilayah</option>
                        <?php foreach($wilayah_list as $wilayah): ?>
                        <option value="<?php echo $wilayah['wilayah']; ?>" 
                                <?php echo (($_GET['wilayah'] ?? '') == $wilayah['wilayah']) ? 'selected' : ''; ?>>
                            <?php echo $wilayah['wilayah']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status Kondisi</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Baik" <?php echo (($_GET['status'] ?? '') == 'Baik') ? 'selected' : ''; ?>>Baik</option>
                        <option value="Rusak Ringan" <?php echo (($_GET['status'] ?? '') == 'Rusak Ringan') ? 'selected' : ''; ?>>Rusak Ringan</option>
                        <option value="Rusak Berat" <?php echo (($_GET['status'] ?? '') == 'Rusak Berat') ? 'selected' : ''; ?>>Rusak Berat</option>
                        <option value="Tidak Aktif" <?php echo (($_GET['status'] ?? '') == 'Tidak Aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Cari
                        </button>
                        <a href="asset-list.php" class="btn btn-secondary">
                            <i class="fas fa-refresh"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Assets Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>Kode Aset</th>
                            <th>Nama Pipa</th>
                            <th>Jenis/Material</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th>QR Code</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($assets as $asset): ?>
                        <tr>
                            <td>
                                <strong><?php echo $asset['kode_asset']; ?></strong><br>
                                <small class="text-muted">
                                    <?php echo $asset['diameter']; ?>mm | <?php echo $asset['panjang_meter']; ?>m
                                </small>
                            </td>
                            <td><?php echo $asset['nama_pipa']; ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo $asset['jenis_pipa']; ?></span><br>
                                <small><?php echo $asset['material']; ?></small>
                            </td>
                            <td>
                                <?php echo $asset['wilayah']; ?><br>
                                <small class="text-muted"><?php echo substr($asset['lokasi_alamat'], 0, 50); ?>...</small>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $asset['status_kondisi'] == 'Baik' ? 'success' : 
                                         ($asset['status_kondisi'] == 'Rusak Ringan' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo $asset['status_kondisi']; ?>
                                </span><br>
                                <small class="badge bg-secondary"><?php echo $asset['status_operasional']; ?></small>
                            </td>
                            <td class="text-center">
                                <?php if($asset['qr_code']): ?>
                                <img src="../<?php echo QR_PATH . $asset['qr_code']; ?>" 
                                     width="50" height="50" class="img-thumbnail">
                                <br>
                                <a href="../<?php echo QR_PATH . $asset['qr_code']; ?>" 
                                   download class="btn btn-sm btn-outline-primary mt-1">
                                    <i class="fas fa-download"></i>
                                </a>
                                <?php else: ?>
                                <span class="text-muted">Tidak ada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group-vertical btn-group-sm">
                                    <a href="asset-detail.php?id=<?php echo $asset['id_asset']; ?>" 
                                       class="btn btn-info btn-sm">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                    <a href="asset-edit.php?id=<?php echo $asset['id_asset']; ?>" 
                                       class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php if($_SESSION['user_role'] == 'admin'): ?>
                                    <button onclick="deleteAsset(<?php echo $asset['id_asset']; ?>)" 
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

<script>
function deleteAsset(id) {
    if(confirm('Apakah Anda yakin ingin menghapus aset ini?')) {
        window.location.href = 'asset-delete.php?id=' + id;
    }
}
</script>

<?php include '../includes/footer.php'; ?>
