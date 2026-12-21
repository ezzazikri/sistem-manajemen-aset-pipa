<?php
$page_title = "Verifikasi Perbaikan";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('admin');

$report_id = isset($_GET['report_id']) ? (int)$_GET['report_id'] : 0;

// Get report and maintenance details
$stmt = $pdo->prepare("
    SELECT lr.*, m.*, a.kode_asset, a.nama_pipa, a.wilayah,
           c.nama_lengkap as customer_name, c.no_telepon,
           t.nama_lengkap as teknisi_name, t.email as teknisi_email
    FROM leak_reports lr
    JOIN maintenance_history m ON lr.converted_to_maintenance = m.id_maintenance
    JOIN assets a ON lr.kode_asset = a.kode_asset
    LEFT JOIN customers c ON lr.id_customer = c.id_customer
    LEFT JOIN users t ON m.assigned_teknisi_id = t.id_user
    WHERE lr.id_report = ? AND lr.status_laporan = 'Menunggu Verifikasi'
");
$stmt->execute([$report_id]);
$data = $stmt->fetch();

if (!$data) {
    header("Location: leak-reports.php");
    exit;
}

$message = '';
$error = '';

if ($_POST) {
    try {
        $action = $_POST['action'];
        
        if ($action == 'approve') {
            $catatan_verifikasi = trim($_POST['catatan_verifikasi']);
            
            // Update maintenance status
            $stmt = $pdo->prepare("
                UPDATE maintenance_history 
                SET status_selesai = 'Selesai',
                    verified_by = ?,
                    verified_at = NOW(),
                    verification_notes = ?
                WHERE id_maintenance = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $catatan_verifikasi, $data['id_maintenance']]);
            
            // Update leak report
            $stmt = $pdo->prepare("
                UPDATE leak_reports 
                SET status_laporan = 'Selesai',
                    tanggal_selesai = NOW()
                WHERE id_report = ?
            ");
            $stmt->execute([$report_id]);
            
            // Update asset status
            $stmt = $pdo->prepare("
                UPDATE assets 
                SET status_kondisi = 'Baik',
                    status_operasional = 'Aktif'
                WHERE id_asset = ?
            ");
            $stmt->execute([$data['id_asset']]);
            
            // Add workflow tracking
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_workflow 
                (id_report, id_maintenance, status_workflow, assigned_teknisi, catatan, updated_by)
                VALUES (?, ?, 'Diverifikasi - Selesai', ?, ?, ?)
            ");
            $stmt->execute([
                $report_id, 
                $data['id_maintenance'], 
                $data['assigned_teknisi_id'], 
                $catatan_verifikasi, 
                $_SESSION['user_id']
            ]);
            
            $message = "Perbaikan berhasil diverifikasi dan diselesaikan!";
            header("refresh:2;url=leak-reports.php");
            
        } elseif ($action == 'reject') {
            $catatan_verifikasi = trim($_POST['catatan_verifikasi']);
            
            if (empty($catatan_verifikasi)) {
                throw new Exception("Catatan penolakan harus diisi.");
            }
            
            // Return to teknisi for revision
            $stmt = $pdo->prepare("
                UPDATE maintenance_history 
                SET status_selesai = 'Perlu Perbaikan Ulang',
                    verified_by = ?,
                    verified_at = NOW(),
                    verification_notes = ?
                WHERE id_maintenance = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $catatan_verifikasi, $data['id_maintenance']]);
            
            // Update leak report
            $stmt = $pdo->prepare("
                UPDATE leak_reports 
                SET status_laporan = 'Perlu Perbaikan Ulang'
                WHERE id_report = ?
            ");
            $stmt->execute([$report_id]);
            
            // Add workflow tracking
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_workflow 
                (id_report, id_maintenance, status_workflow, assigned_teknisi, catatan, updated_by)
                VALUES (?, ?, 'Ditolak - Perlu Perbaikan Ulang', ?, ?, ?)
            ");
            $stmt->execute([
                $report_id, 
                $data['id_maintenance'], 
                $data['assigned_teknisi_id'], 
                $catatan_verifikasi, 
                $_SESSION['user_id']
            ]);
            
            $message = "Perbaikan ditolak. Teknisi akan melakukan perbaikan ulang.";
            header("refresh:2;url=leak-reports.php");
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5><i class="fas fa-check-double"></i> Verifikasi Hasil Perbaikan</h5>
                </div>
                <div class="card-body">
                    <?php if($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <!-- Maintenance Details -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary">Informasi Laporan</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="180"><strong>ID Laporan</strong></td>
                                    <td>#<?php echo $data['id_report']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Judul Laporan</strong></td>
                                    <td><?php echo $data['judul_laporan']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Teknisi</strong></td>
                                    <td><?php echo $data['teknisi_name']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal Laporan</strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($data['tanggal_laporan'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Mulai Pengerjaan</strong></td>
                                    <td><?php echo $data['tanggal_mulai_kerja'] ? date('d/m/Y H:i', strtotime($data['tanggal_mulai_kerja'])) : '-'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Selesai Dikerjakan</strong></td>
                                    <td><?php echo $data['tanggal_selesai'] ? date('d/m/Y H:i', strtotime($data['tanggal_selesai'])) : '-'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Biaya</strong></td>
                                    <td>Rp <?php echo number_format($data['biaya'], 0, ',', '.'); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">Informasi Aset</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Kode Aset</strong></td>
                                    <td><?php echo $data['kode_asset']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Pipa</strong></td>
                                    <td><?php echo $data['nama_pipa']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Wilayah</strong></td>
                                    <td><?php echo $data['wilayah']; ?></td>
                                </tr>
                            </table>
                            
                            <h6 class="text-primary mt-3">Informasi Pelapor</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Nama</strong></td>
                                    <td><?php echo $data['customer_name']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>No. Telepon</strong></td>
                                    <td><?php echo $data['no_telepon']; ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Work Description & Notes -->
                    <div class="mb-4">
                        <h6 class="text-primary">Deskripsi Pekerjaan</h6>
                        <div class="alert alert-light">
                            <?php echo nl2br($data['deskripsi']); ?>
                        </div>
                        
                        <?php if($data['catatan']): ?>
                        <h6 class="text-primary">Catatan Teknisi</h6>
                        <div class="alert alert-info">
                            <?php echo nl2br($data['catatan']); ?>
                        </div>
                        <?php endif; ?>

                        <?php if($data['material_digunakan']): ?>
                        <h6 class="text-primary">Material Digunakan</h6>
                        <div class="alert alert-secondary">
                            <?php echo $data['material_digunakan']; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Evidence Photos -->
                    <div class="row mb-4">
                        <?php if($data['foto_kebocoran']): ?>
                        <div class="col-md-6">
                            <h6 class="text-primary">Foto Sebelum Perbaikan</h6>
                            <img src="../uploads/leak_reports/<?php echo $data['foto_kebocoran']; ?>" 
                                 class="img-fluid border rounded" style="max-height: 400px;">
                        </div>
                        <?php endif; ?>
                        
                        <?php if($data['bukti_selesai']): ?>
                        <div class="col-md-6">
                            <h6 class="text-primary">Foto Setelah Perbaikan</h6>
                            <img src="../uploads/bukti_perbaikan/<?php echo $data['bukti_selesai']; ?>" 
                                 class="img-fluid border rounded" style="max-height: 400px;">
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <hr>
                    
                    <!-- Verification Form -->
                    <form method="POST">
                        <h6 class="text-primary mb-3">Verifikasi Admin</h6>
                        
                        <div class="mb-3">
                            <label class="form-label">Catatan Verifikasi</label>
                            <textarea name="catatan_verifikasi" class="form-control" rows="3" 
                                      placeholder="Tambahkan catatan verifikasi (wajib jika menolak)"></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="leak-reports.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <div>
                                <button type="submit" name="action" value="reject" 
                                        class="btn btn-danger me-2"
                                        onclick="return confirm('Yakin ingin menolak hasil perbaikan ini?')">
                                    <i class="fas fa-times"></i> Tolak & Minta Perbaikan Ulang
                                </button>
                                <button type="submit" name="action" value="approve" 
                                        class="btn btn-success"
                                        onclick="return confirm('Yakin hasil perbaikan sudah sesuai?')">
                                    <i class="fas fa-check-double"></i> Verifikasi & Selesaikan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>