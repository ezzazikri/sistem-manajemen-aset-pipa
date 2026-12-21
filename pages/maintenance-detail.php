<?php
$page_title = "Detail Maintenance";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('admin');

$maintenance_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get maintenance details dengan foto sebelum dan sesudah
$stmt = $pdo->prepare("
    SELECT m.*, m.foto_sebelum, m.bukti_selesai,
           a.kode_asset, a.nama_pipa, a.wilayah, a.diameter, a.material, a.status_kondisi,
           lr.judul_laporan, lr.deskripsi as laporan_desc, lr.foto_kebocoran as foto_laporan,
           lr.id_report, lr.status_laporan,
           c.nama_lengkap as customer_name, c.no_telepon, c.alamat,
           t.nama_lengkap as teknisi_name, t.email as teknisi_email
    FROM maintenance_history m
    JOIN assets a ON m.id_asset = a.id_asset
    LEFT JOIN leak_reports lr ON m.from_leak_report = lr.id_report
    LEFT JOIN customers c ON lr.id_customer = c.id_customer
    LEFT JOIN users t ON m.assigned_teknisi_id = t.id_user
    WHERE m.id_maintenance = ?
");
$stmt->execute([$maintenance_id]);
$maintenance = $stmt->fetch();

if (!$maintenance) {
    header("Location: maintenance-list.php");
    exit;
}

// Get workflow history
$stmt = $pdo->prepare("
    SELECT w.*, u.nama_lengkap as updated_by_name
    FROM maintenance_workflow w
    LEFT JOIN users u ON w.updated_by = u.id_user
    WHERE w.id_maintenance = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$maintenance_id]);
$workflow_history = $stmt->fetchAll();

// Helper function untuk safety escape output
function safe_html($value) {
    return $value !== null ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : '-';
}

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action == 'verify') {
            // Verifikasi perbaikan
            $catatan_verifikasi = trim($_POST['catatan_verifikasi'] ?? '');
            
            if (empty($catatan_verifikasi)) {
                throw new Exception("Catatan verifikasi wajib diisi.");
            }
            
            // Update maintenance status
            $stmt = $pdo->prepare("
                UPDATE maintenance_history 
                SET status_selesai = 'Terverifikasi'
                WHERE id_maintenance = ?
            ");
            $stmt->execute([$maintenance_id]);
            
            // Update leak report status
            if ($maintenance['id_report']) {
                $stmt = $pdo->prepare("
                    UPDATE leak_reports 
                    SET status_laporan = 'Terverifikasi' 
                    WHERE id_report = ?
                ");
                $stmt->execute([$maintenance['id_report']]);
            }
            
            // Add workflow tracking
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_workflow 
                (id_report, id_maintenance, status_workflow, catatan, updated_by)
                VALUES (?, ?, 'Perbaikan Terverifikasi', ?, ?)
            ");
            $stmt->execute([$maintenance['id_report'], $maintenance_id, $catatan_verifikasi, $_SESSION['user_id']]);
            
            $message = "Perbaikan berhasil diverifikasi!";
            header("refresh:1;url=maintenance-detail.php?id=$maintenance_id");
            exit;
            
        } elseif ($action == 'reject') {
            // Tolak perbaikan
            $alasan_penolakan = trim($_POST['alasan_penolakan'] ?? '');
            
            if (empty($alasan_penolakan)) {
                throw new Exception("Alasan penolakan wajib diisi.");
            }
            
            // Update maintenance status
            $stmt = $pdo->prepare("
                UPDATE maintenance_history 
                SET status_selesai = 'Ditolak'
                WHERE id_maintenance = ?
            ");
            $stmt->execute([$maintenance_id]);
            
            // Update leak report status
            if ($maintenance['id_report']) {
                $stmt = $pdo->prepare("
                    UPDATE leak_reports 
                    SET status_laporan = 'Perbaikan Ditolak' 
                    WHERE id_report = ?
                ");
                $stmt->execute([$maintenance['id_report']]);
            }
            
            // Add workflow tracking
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_workflow 
                (id_report, id_maintenance, status_workflow, catatan, updated_by)
                VALUES (?, ?, 'Perbaikan Ditolak', ?, ?)
            ");
            $stmt->execute([$maintenance['id_report'], $maintenance_id, "Penolakan: " . $alasan_penolakan, $_SESSION['user_id']]);
            
            $message = "Perbaikan telah ditolak!";
            header("refresh:1;url=maintenance-detail.php?id=$maintenance_id");
            exit;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Error in maintenance-detail: " . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-tools"></i> Detail Maintenance #<?php echo $maintenance['id_maintenance']; ?></h5>
                        <span class="badge bg-light text-dark fs-6">
                            <?php echo safe_html($maintenance['status_selesai']); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    
                    <?php if($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Informasi Maintenance -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2"><i class="fas fa-info-circle"></i> Informasi Maintenance</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="180"><strong>ID Maintenance</strong></td>
                                    <td>#<?php echo $maintenance['id_maintenance']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Jenis Maintenance</strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $maintenance['jenis_maintenance'] == 'Darurat' ? 'danger' : 'info'; ?>">
                                            <?php echo safe_html($maintenance['jenis_maintenance']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($maintenance['status_selesai']) {
                                                'Dalam Proses' => 'warning',
                                                'Sedang Dikerjakan' => 'primary',
                                                'Selesai' => 'success',
                                                'Terverifikasi' => 'success',
                                                'Ditolak' => 'danger',
                                                'Ditunda' => 'secondary',
                                                default => 'secondary'
                                            };
                                        ?>">
                                            <?php echo safe_html($maintenance['status_selesai']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal Maintenance</strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($maintenance['tanggal_maintenance'])); ?></td>
                                </tr>
                                <?php if(!empty($maintenance['tanggal_selesai'])): ?>
                                <tr>
                                    <td><strong>Tanggal Selesai</strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($maintenance['tanggal_selesai'])); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td><strong>Biaya</strong></td>
                                    <td><strong class="text-success">Rp <?php echo number_format($maintenance['biaya'] ?? 0, 0, ',', '.'); ?></strong></td>
                                </tr>
                            </table>
                            
                            <h6 class="text-primary border-bottom pb-2 mt-4"><i class="fas fa-wrench"></i> Deskripsi Pekerjaan</h6>
                            <div class="alert alert-light">
                                <?php echo nl2br(safe_html($maintenance['deskripsi'])); ?>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2"><i class="fas fa-industry"></i> Informasi Aset</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="180"><strong>Kode Aset</strong></td>
                                    <td><?php echo safe_html($maintenance['kode_asset']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Pipa</strong></td>
                                    <td><?php echo safe_html($maintenance['nama_pipa']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Wilayah</strong></td>
                                    <td><?php echo safe_html($maintenance['wilayah']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Material</strong></td>
                                    <td><?php echo safe_html($maintenance['material']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Diameter</strong></td>
                                    <td><?php echo safe_html($maintenance['diameter']); ?> mm</td>
                                </tr>
                                <tr>
                                    <td><strong>Kondisi Aset</strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $maintenance['status_kondisi'] == 'Baik' ? 'success' : 'danger'; ?>">
                                            <?php echo safe_html($maintenance['status_kondisi']); ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                            
                            <?php if(!empty($maintenance['teknisi_name'])): ?>
                            <h6 class="text-primary border-bottom pb-2 mt-4"><i class="fas fa-user-wrench"></i> Teknisi Penugasan</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="180"><strong>Nama Teknisi</strong></td>
                                    <td><?php echo safe_html($maintenance['teknisi_name']); ?></td>
                                </tr>
                                <?php if(!empty($maintenance['teknisi_email'])): ?>
                                <tr>
                                    <td><strong>Email</strong></td>
                                    <td><?php echo safe_html($maintenance['teknisi_email']); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Foto Laporan Customer (jika ada) -->
                    <?php if(!empty($maintenance['foto_laporan']) && file_exists("../uploads/leak_reports/" . $maintenance['foto_laporan'])): ?>
                    <div class="mb-4 p-3 bg-light rounded">
                        <h6 class="text-primary border-bottom pb-2"><i class="fas fa-camera"></i> Foto Laporan dari Customer</h6>
                        <p class="text-muted small">Foto awal yang dilaporkan oleh customer</p>
                        <a href="../uploads/leak_reports/<?php echo safe_html($maintenance['foto_laporan']); ?>" 
                           target="_blank" class="d-inline-block">
                            <img src="../uploads/leak_reports/<?php echo safe_html($maintenance['foto_laporan']); ?>" 
                                 class="img-fluid border rounded shadow-sm" 
                                 style="max-height: 350px; object-fit: cover; cursor: zoom-in;"
                                 alt="Foto Laporan">
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <!-- DOKUMENTASI FOTO SEBELUM & SESUDAH PERBAIKAN OLEH TEKNISI -->
                    <?php 
                    $has_foto_sebelum = !empty($maintenance['foto_sebelum']) && file_exists("../uploads/foto_sebelum/" . $maintenance['foto_sebelum']);
                    $has_foto_sesudah = !empty($maintenance['bukti_selesai']) && file_exists("../uploads/bukti_perbaikan/" . $maintenance['bukti_selesai']);
                    
                    if($has_foto_sebelum || $has_foto_sesudah): 
                    ?>
                    <div class="mb-4 p-3 bg-gradient rounded" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <h6 class="text-white border-bottom pb-2">
                            <i class="fas fa-images"></i> <strong>Dokumentasi Foto Perbaikan oleh Teknisi</strong>
                        </h6>
                        <p class="text-white-50 small mb-3">Perbandingan kondisi sebelum dan sesudah perbaikan</p>
                        
                        <div class="row">
                            <?php if($has_foto_sebelum): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card border-warning h-100 shadow-sm">
                                    <div class="card-header bg-warning text-dark">
                                        <strong><i class="fas fa-image"></i> SEBELUM Perbaikan</strong>
                                    </div>
                                    <div class="card-body text-center p-0">
                                        <a href="../uploads/foto_sebelum/<?php echo safe_html($maintenance['foto_sebelum']); ?>" 
                                           target="_blank" title="Klik untuk memperbesar">
                                            <img src="../uploads/foto_sebelum/<?php echo safe_html($maintenance['foto_sebelum']); ?>" 
                                                 class="img-fluid rounded-bottom" 
                                                 style="max-height: 350px; width: 100%; object-fit: cover; cursor: zoom-in;"
                                                 alt="Foto Sebelum Perbaikan">
                                        </a>
                                    </div>
                                    <div class="card-footer text-muted text-center small">
                                        <i class="fas fa-user-cog"></i> Diambil saat memulai pengerjaan
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($has_foto_sesudah): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card border-success h-100 shadow-sm">
                                    <div class="card-header bg-success text-white">
                                        <strong><i class="fas fa-check-circle"></i> SESUDAH Perbaikan</strong>
                                    </div>
                                    <div class="card-body text-center p-0">
                                        <a href="../uploads/bukti_perbaikan/<?php echo safe_html($maintenance['bukti_selesai']); ?>" 
                                           target="_blank" title="Klik untuk memperbesar">
                                            <img src="../uploads/bukti_perbaikan/<?php echo safe_html($maintenance['bukti_selesai']); ?>" 
                                                 class="img-fluid rounded-bottom" 
                                                 style="max-height: 350px; width: 100%; object-fit: cover; cursor: zoom-in;"
                                                 alt="Foto Sesudah Perbaikan">
                                        </a>
                                    </div>
                                    <div class="card-footer text-muted text-center small">
                                        <i class="fas fa-user-cog"></i> Diambil setelah perbaikan selesai
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($has_foto_sebelum && !$has_foto_sesudah): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card border-secondary h-100 shadow-sm">
                                    <div class="card-header bg-secondary text-white">
                                        <strong><i class="fas fa-hourglass-half"></i> SESUDAH Perbaikan</strong>
                                    </div>
                                    <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 350px;">
                                        <div class="text-center">
                                            <p class="text-muted"><i class="fas fa-clock"></i></p>
                                            <p class="text-muted">Menunggu teknisi mengunggah foto sesudah perbaikan</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <!-- Workflow History -->
                    <?php if(count($workflow_history) > 0): ?>
                    <div class="mb-4">
                        <h6 class="text-primary border-bottom pb-2"><i class="fas fa-history"></i> Riwayat Workflow</h6>
                        <div class="timeline">
                            <?php foreach($workflow_history as $workflow): ?>
                            <div class="card mb-2 border-left" style="border-left: 4px solid <?php 
                                echo match($workflow['status_workflow']) {
                                    'Pengerjaan Dimulai' => '#0d6efd',
                                    'Perbaikan Selesai' => '#198754',
                                    'Perbaikan Terverifikasi' => '#51cf66',
                                    'Perbaikan Ditolak' => '#dc3545',
                                    default => '#6c757d'
                                };
                            ?>;">
                                <div class="card-body py-2">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo safe_html($workflow['status_workflow']); ?></strong>
                                            <?php if(!empty($workflow['catatan'])): ?>
                                            <br><small class="text-muted"><?php echo nl2br(safe_html($workflow['catatan'])); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar-alt"></i> <?php echo date('d/m/Y H:i', strtotime($workflow['created_at'])); ?><br>
                                                <i class="fas fa-user"></i> <?php echo safe_html($workflow['updated_by_name']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="maintenance-list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                        
                        <div>
                            <!-- Verifikasi Button (jika status Selesai) -->
                            <?php if($maintenance['status_selesai'] == 'Selesai' && ($has_foto_sebelum && $has_foto_sesudah)): ?>
                            <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#verifyModal">
                                <i class="fas fa-check-double"></i> Verifikasi Perbaikan
                            </button>
                            <?php elseif($maintenance['status_selesai'] == 'Selesai' && !($has_foto_sebelum && $has_foto_sesudah)): ?>
                            <div class="alert alert-warning d-inline-block mb-0">
                                <small><i class="fas fa-exclamation-triangle"></i> Menunggu teknisi mengupload semua foto</small>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Reject Button (jika status Selesai atau Terverifikasi) -->
                            <?php if(in_array($maintenance['status_selesai'], ['Selesai', 'Terverifikasi'])): ?>
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                <i class="fas fa-times-circle"></i> Tolak Perbaikan
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Verify Modal -->
<div class="modal fade" id="verifyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-check-double"></i> Verifikasi Perbaikan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="verify">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><strong>Catatan Verifikasi *</strong></label>
                        <textarea name="catatan_verifikasi" class="form-control" rows="4" required
                                  placeholder="Tuliskan hasil verifikasi, kondisi aset, dan kesimpulan perbaikan..."></textarea>
                        <small class="text-muted">Catatan ini akan dicatat dalam riwayat perbaikan</small>
                    </div>
                    <div class="alert alert-success">
                        <i class="fas fa-info-circle"></i> Setelah verifikasi, status maintenance akan menjadi <strong>Terverifikasi</strong> dan perbaikan dianggap selesai sempurna.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Verifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-times-circle"></i> Tolak Perbaikan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reject">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><strong>Alasan Penolakan *</strong></label>
                        <textarea name="alasan_penolakan" class="form-control" rows="4" required
                                  placeholder="Jelaskan alasan penolakan, apa yang tidak sesuai, atau perbaikan apa yang masih diperlukan..."></textarea>
                        <small class="text-muted">Penolakan akan dikirim ke teknisi untuk diperbaiki kembali</small>
                    </div>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> Penolakan akan mengubah status maintenance menjadi <strong>Ditolak</strong> dan memerlukan perbaikan ulang dari teknisi.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times"></i> Tolak Perbaikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>