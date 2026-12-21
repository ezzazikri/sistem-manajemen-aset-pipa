<?php
$page_title = "Detail Laporan Kebocoran";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get report details with workflow
$stmt = $pdo->prepare("
    SELECT lr.*, c.nama_lengkap as customer_name, c.no_telepon, c.alamat, c.email,
           a.nama_pipa, a.kode_asset, a.wilayah, a.diameter, a.material,
           u.nama_lengkap as admin_name,
           t.nama_lengkap as teknisi_name, t.email as teknisi_email
    FROM leak_reports lr
    LEFT JOIN customers c ON lr.id_customer = c.id_customer
    LEFT JOIN assets a ON lr.kode_asset = a.kode_asset
    LEFT JOIN users u ON lr.admin_handler = u.id_user
    LEFT JOIN users t ON lr.assigned_teknisi = t.id_user
    WHERE lr.id_report = ?
");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    header("Location: leak-reports.php");
    exit;
}

// Helper function to safely escape output
function safe_html($value) {
    return $value !== null ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : '-';
}

// Get workflow history
$stmt = $pdo->prepare("
    SELECT w.*, u.nama_lengkap as updated_by_name
    FROM maintenance_workflow w
    LEFT JOIN users u ON w.updated_by = u.id_user
    WHERE w.id_report = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$report_id]);
$workflow_history = $stmt->fetchAll();

// Get maintenance details if exists
$maintenance = null;
if (isset($report['converted_to_maintenance']) && $report['converted_to_maintenance']) {
    $stmt = $pdo->prepare("
        SELECT m.*, a.nama_pipa
        FROM maintenance_history m
        JOIN assets a ON m.id_asset = a.id_asset
        WHERE m.id_maintenance = ?
    ");
    $stmt->execute([$report['converted_to_maintenance']]);
    $maintenance = $stmt->fetch();
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-file-alt"></i> Detail Laporan Kebocoran #<?php echo $report['id_report']; ?></h5>
                        <span class="badge bg-light text-dark fs-6">
                            <?php echo safe_html($report['status_laporan']); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    
                    <!-- Main Information -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2">Informasi Laporan</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Tanggal Laporan</strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_laporan'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Judul</strong></td>
                                    <td><?php echo safe_html($report['judul_laporan']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Deskripsi</strong></td>
                                    <td><?php echo nl2br(safe_html($report['deskripsi'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Prioritas</strong></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($report['prioritas'] ?? 'Normal') {
                                                'Darurat' => 'danger',
                                                'Tinggi' => 'warning',
                                                'Normal' => 'primary',
                                                'Rendah' => 'secondary',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo safe_html($report['prioritas']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($report['status_laporan'] ?? '') {
                                                'Menunggu Review' => 'warning',
                                                'Diproses' => 'info',
                                                'Sedang Diperbaiki' => 'primary',
                                                'Menunggu Verifikasi' => 'secondary',
                                                'Selesai' => 'success',
                                                'Ditolak' => 'danger',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo safe_html($report['status_laporan']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php if(!empty($report['admin_name'])): ?>
                                <tr>
                                    <td><strong>Ditangani oleh</strong></td>
                                    <td><?php echo safe_html($report['admin_name']); ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if(!empty($report['catatan_admin'])): ?>
                                <tr>
                                    <td><strong>Catatan Admin</strong></td>
                                    <td><?php echo nl2br(safe_html($report['catatan_admin'])); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2">Informasi Pelapor</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Nama</strong></td>
                                    <td><?php echo safe_html($report['customer_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>No. Telepon</strong></td>
                                    <td><?php echo safe_html($report['no_telepon']); ?></td>
                                </tr>
                                <?php if(!empty($report['email'])): ?>
                                <tr>
                                    <td><strong>Email</strong></td>
                                    <td><?php echo safe_html($report['email']); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td><strong>Alamat</strong></td>
                                    <td><?php echo safe_html($report['alamat']); ?></td>
                                </tr>
                            </table>
                            
                            <h6 class="text-primary border-bottom pb-2 mt-3">Informasi Aset</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Kode Aset</strong></td>
                                    <td><?php echo safe_html($report['kode_asset']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Pipa</strong></td>
                                    <td><?php echo safe_html($report['nama_pipa']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Wilayah</strong></td>
                                    <td><?php echo safe_html($report['wilayah']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Material</strong></td>
                                    <td><?php echo safe_html($report['material']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Diameter</strong></td>
                                    <td><?php echo safe_html($report['diameter']); ?> mm</td>
                                </tr>
                            </table>
                            
                            <?php if(!empty($report['teknisi_name'])): ?>
                            <h6 class="text-primary border-bottom pb-2 mt-3">Teknisi Ditugaskan</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Nama Teknisi</strong></td>
                                    <td><?php echo safe_html($report['teknisi_name']); ?></td>
                                </tr>
                                <?php if(!empty($report['teknisi_email'])): ?>
                                <tr>
                                    <td><strong>Email</strong></td>
                                    <td><?php echo safe_html($report['teknisi_email']); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Evidence Photos -->
                    <?php 
                    $has_foto_laporan = !empty($report['foto_laporan']) && file_exists("../uploads/leak_reports/" . $report['foto_laporan']);
                    $has_bukti_perbaikan = !empty($report['bukti_perbaikan']) && file_exists("../uploads/bukti_perbaikan/" . $report['bukti_perbaikan']);
                    
                    if($has_foto_laporan || $has_bukti_perbaikan): 
                    ?>
                    <div class="row mb-4">
                        <?php if($has_foto_laporan): ?>
                        <div class="col-md-6 mb-3">
                            <h6 class="text-primary border-bottom pb-2">Foto Bukti Laporan</h6>
                            <img src="../uploads/leak_reports/<?php echo safe_html($report['foto_laporan']); ?>" 
                                 class="img-fluid border rounded shadow-sm" 
                                 style="max-height: 400px; object-fit: cover;"
                                 alt="Foto Laporan">
                        </div>
                        <?php endif; ?>
                        
                        <?php if($has_bukti_perbaikan): ?>
                        <div class="col-md-6 mb-3">
                            <h6 class="text-primary border-bottom pb-2">Foto Setelah Perbaikan</h6>
                            <img src="../uploads/bukti_perbaikan/<?php echo safe_html($report['bukti_perbaikan']); ?>" 
                                 class="img-fluid border rounded shadow-sm" 
                                 style="max-height: 400px; object-fit: cover;"
                                 alt="Foto Perbaikan">
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Maintenance Info -->
                    <?php if($maintenance): ?>
                    <div class="mb-4">
                        <h6 class="text-primary border-bottom pb-2">Informasi Maintenance</h6>
                        <div class="alert alert-info">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>ID Maintenance:</strong> #<?php echo $maintenance['id_maintenance']; ?></p>
                                    <p class="mb-1"><strong>Jenis:</strong> <?php echo safe_html($maintenance['jenis_maintenance']); ?></p>
                                    <p class="mb-1"><strong>Status:</strong> <?php echo safe_html($maintenance['status_selesai']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Biaya:</strong> Rp <?php echo number_format($maintenance['biaya'] ?? 0, 0, ',', '.'); ?></p>
                                    <?php if(!empty($maintenance['tanggal_selesai'])): ?>
                                    <p class="mb-1"><strong>Selesai:</strong> <?php echo date('d/m/Y H:i', strtotime($maintenance['tanggal_selesai'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <a href="maintenance-detail.php?id=<?php echo $maintenance['id_maintenance']; ?>" 
                               class="btn btn-sm btn-primary mt-2">
                                <i class="fas fa-tools"></i> Lihat Detail Maintenance
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Workflow History -->
                    <?php if(count($workflow_history) > 0): ?>
                    <div class="mb-4">
                        <h6 class="text-primary border-bottom pb-2">Riwayat Workflow</h6>
                        <div class="timeline">
                            <?php foreach($workflow_history as $workflow): ?>
                            <div class="card mb-2">
                                <div class="card-body py-2">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo safe_html($workflow['status_workflow']); ?></strong>
                                            <?php if(!empty($workflow['catatan'])): ?>
                                            <br><small class="text-muted"><?php echo safe_html($workflow['catatan']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted">
                                                <?php echo date('d/m/Y H:i', strtotime($workflow['created_at'])); ?><br>
                                                oleh <?php echo safe_html($workflow['updated_by_name']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Actions -->
                    <div class="d-flex justify-content-between">
                        <a href="leak-reports.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        
                        <div>
                            <?php if(($report['status_laporan'] ?? '') == 'Menunggu Review' && $_SESSION['user_role'] == 'admin'): ?>
                            <a href="leak-report-approve.php?id=<?php echo $report['id_report']; ?>" 
                               class="btn btn-warning">
                                <i class="fas fa-check-circle"></i> Review Laporan
                            </a>
                            <?php endif; ?>
                            
                            <?php if($maintenance && isset($maintenance['status_selesai']) && $maintenance['status_selesai'] == 'Menunggu Verifikasi' && $_SESSION['user_role'] == 'admin'): ?>
                            <a href="maintenance-verify.php?id=<?php echo $maintenance['id_maintenance']; ?>" 
                               class="btn btn-info ms-2">
                                <i class="fas fa-check-double"></i> Verifikasi Perbaikan
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
