<?php
$page_title = "Approval Laporan Kebocoran";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('admin');

$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get report details
$stmt = $pdo->prepare("
    SELECT lr.*, c.nama_lengkap as customer_name, c.no_telepon, c.alamat,
           a.nama_pipa, a.kode_asset, a.wilayah, a.id_asset
    FROM leak_reports lr
    LEFT JOIN customers c ON lr.id_customer = c.id_customer
    LEFT JOIN assets a ON lr.kode_asset = a.kode_asset
    WHERE lr.id_report = ? AND lr.status_laporan = 'Baru'
");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    header("Location: leak-reports.php");
    exit;
}

// Get available teknisi
$teknisi_list = $pdo->query("
    SELECT id_user, nama_lengkap, email, wilayah_kerja 
    FROM users 
    WHERE role = 'teknisi' AND status = 'aktif'
    ORDER BY nama_lengkap
")->fetchAll();

$message = '';
$error = '';

if ($_POST) {
    try {
        $action = $_POST['action'];
        
        if ($action == 'approve') {
            $assigned_teknisi = (int)$_POST['assigned_teknisi'];
            $prioritas = $_POST['prioritas'];
            $catatan_admin = trim($_POST['catatan_admin']);
            
            if (!$assigned_teknisi) {
                throw new Exception("Pilih teknisi yang akan menangani laporan ini.");
            }

            // DEBUG: Log sebelum transaction
            error_log("=== APPROVING REPORT ===");
            error_log("Report ID: " . $report_id);
            error_log("Asset ID: " . $report['id_asset']);
            error_log("Assigned Teknisi: " . $assigned_teknisi);
            
            // START TRANSACTION
            $pdo->beginTransaction();

            try {
                // 1. Update leak report
                $stmt = $pdo->prepare("
                    UPDATE leak_reports 
                    SET status_laporan = 'Diproses',
                        prioritas = ?,
                        assigned_teknisi = ?,
                        admin_handler = ?,
                        catatan_admin = ?,
                        tanggal_proses = NOW()
                    WHERE id_report = ?
                ");
                $result1 = $stmt->execute([$prioritas, $assigned_teknisi, $_SESSION['user_id'], $catatan_admin, $report_id]);
                
                if (!$result1) {
                    throw new Exception("Gagal update leak report");
                }
                error_log("Leak report updated successfully");

                // 2. Get teknisi name
                $stmt_teknisi = $pdo->prepare("SELECT nama_lengkap FROM users WHERE id_user = ?");
                $stmt_teknisi->execute([$assigned_teknisi]);
                $teknisi_data = $stmt_teknisi->fetch();
                
                if (!$teknisi_data) {
                    throw new Exception("Data teknisi tidak ditemukan");
                }
                
                $teknisi_name = $teknisi_data['nama_lengkap'];
                error_log("Teknisi name: " . $teknisi_name);

                // 3. Create maintenance record - FIXED VERSION
                $deskripsi = "Perbaikan kebocoran: " . $report['judul_laporan'] . " - " . $report['deskripsi'];
                
                $stmt = $pdo->prepare("
                    INSERT INTO maintenance_history 
                    (id_asset, jenis_maintenance, tanggal_maintenance, deskripsi, teknisi,
                     biaya, status_selesai, user_input, from_leak_report, assigned_teknisi_id, created_at)
                    VALUES (?, 'Perbaikan', CURDATE(), ?, ?, 0, 'Dalam Proses', ?, ?, ?, NOW())
                ");
                
                $result2 = $stmt->execute([
                    $report['id_asset'],
                    $deskripsi,
                    $teknisi_name,
                    $_SESSION['user_id'],
                    $report_id,
                    $assigned_teknisi
                ]);
                
                if (!$result2) {
                    $errorInfo = $stmt->errorInfo();
                    throw new Exception("Gagal insert maintenance history: " . $errorInfo[2]);
                }
                
                $maintenance_id = $pdo->lastInsertId();
                error_log("Maintenance record created with ID: " . $maintenance_id);

                // 4. Update leak report with maintenance ID
                $stmt = $pdo->prepare("UPDATE leak_reports SET converted_to_maintenance = ? WHERE id_report = ?");
                $result3 = $stmt->execute([$maintenance_id, $report_id]);
                
                if (!$result3) {
                    throw new Exception("Gagal update converted_to_maintenance");
                }
                error_log("Leak report updated with maintenance ID");

                // 5. Update asset status
                $stmt = $pdo->prepare("UPDATE assets SET status_kondisi = 'Rusak Ringan' WHERE id_asset = ?");
                $stmt->execute([$report['id_asset']]);
                error_log("Asset status updated");

                // 6. Create workflow tracking
                $stmt = $pdo->prepare("
                    INSERT INTO maintenance_workflow 
                    (id_report, id_maintenance, status_workflow, assigned_teknisi, catatan, updated_by)
                    VALUES (?, ?, 'Disetujui dan Ditugaskan ke Teknisi', ?, ?, ?)
                ");
                $stmt->execute([$report_id, $maintenance_id, $assigned_teknisi, $catatan_admin, $_SESSION['user_id']]);
                error_log("Workflow record created");

                // COMMIT TRANSACTION
                $pdo->commit();
                
                error_log("=== TRANSACTION SUCCESS ===");
                
                $message = "Laporan berhasil disetujui dan ditugaskan ke teknisi! Maintenance ID: " . $maintenance_id;

            } catch (Exception $e) {
                $pdo->rollBack();
                throw new Exception("Transaction failed: " . $e->getMessage());
            }
            
        } elseif ($action == 'reject') {
            $catatan_admin = trim($_POST['catatan_admin']);
            
            if (empty($catatan_admin)) {
                throw new Exception("Alasan penolakan harus diisi.");
            }
            
            $stmt = $pdo->prepare("
                UPDATE leak_reports 
                SET status_laporan = 'Ditolak',
                    admin_handler = ?,
                    catatan_admin = ?
                WHERE id_report = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $catatan_admin, $report_id]);
            
            $message = "Laporan ditolak.";
        }
        
        if ($message && !$error) {
            header("refresh:3;url=leak-reports.php");
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("ERROR in leak-report-approve: " . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card">
                <div class="card-header bg-warning text-white">
                    <h5><i class="fas fa-check-circle"></i> Approval Laporan Kebocoran</h5>
                </div>
                <div class="card-body">
                    <?php if($message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                            <?php if(isset($maintenance_id)): ?>
                                <br><small>Maintenance ID: <?php echo $maintenance_id; ?> | Teknisi ID: <?php echo $assigned_teknisi; ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Report Details -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary">Informasi Laporan</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>ID Laporan</strong></td>
                                    <td>#<?php echo $report['id_report']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal</strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_laporan'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Judul</strong></td>
                                    <td><?php echo $report['judul_laporan']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Deskripsi</strong></td>
                                    <td><?php echo nl2br($report['deskripsi']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Wilayah</strong></td>
                                    <td><?php echo $report['wilayah']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Asset ID</strong></td>
                                    <td><?php echo $report['id_asset']; ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">Informasi Pelapor</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Nama</strong></td>
                                    <td><?php echo $report['customer_name']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>No. Telepon</strong></td>
                                    <td><?php echo $report['no_telepon']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Alamat</strong></td>
                                    <td><?php echo $report['alamat']; ?></td>
                                </tr>
                            </table>
                            
                            <h6 class="text-primary mt-3">Informasi Aset</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Kode Aset</strong></td>
                                    <td><?php echo $report['kode_asset']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Pipa</strong></td>
                                    <td><?php echo $report['nama_pipa']; ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if($report['foto_kebocoran']): ?>
                    <div class="mb-4">
                        <h6 class="text-primary">Foto Bukti Kebocoran</h6>
                        <img src="../uploads/leak_reports/<?php echo $report['foto_kebocoran']; ?>" 
                             class="img-fluid rounded border" style="max-height: 400px;">
                    </div>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <!-- Approval Form -->
                    <form method="POST">
                        <h6 class="text-primary mb-3">Tindakan Admin</h6>
                        
                        <div class="mb-3">
                            <label class="form-label">Pilih Teknisi *</label>
                            <select name="assigned_teknisi" class="form-select" required>
                                <option value="">-- Pilih Teknisi --</option>
                                <?php foreach($teknisi_list as $teknisi): ?>
                                <option value="<?php echo $teknisi['id_user']; ?>">
                                    <?php echo $teknisi['nama_lengkap']; ?> 
                                    (ID: <?php echo $teknisi['id_user']; ?>)
                                    <?php if($teknisi['wilayah_kerja']): ?>
                                        - <?php echo $teknisi['wilayah_kerja']; ?>
                                    <?php endif; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Ubah Prioritas</label>
                            <select name="prioritas" class="form-select">
                                <option value="Rendah" <?php echo $report['prioritas'] == 'Rendah' ? 'selected' : ''; ?>>Rendah</option>
                                <option value="Normal" <?php echo $report['prioritas'] == 'Normal' ? 'selected' : ''; ?>>Normal</option>
                                <option value="Tinggi" <?php echo $report['prioritas'] == 'Tinggi' ? 'selected' : ''; ?>>Tinggi</option>
                                <option value="Darurat" <?php echo $report['prioritas'] == 'Darurat' ? 'selected' : ''; ?>>Darurat</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Catatan untuk Teknisi</label>
                            <textarea name="catatan_admin" class="form-control" rows="3" 
                                      placeholder="Berikan instruksi atau informasi tambahan untuk teknisi..."></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="leak-reports.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <div>
                                <button type="submit" name="action" value="reject" 
                                        class="btn btn-danger me-2"
                                        onclick="return confirm('Yakin ingin menolak laporan ini?')">
                                    <i class="fas fa-times"></i> Tolak Laporan
                                </button>
                                <button type="submit" name="action" value="approve" 
                                        class="btn btn-success"
                                        onclick="return confirm('Yakin ingin menyetujui dan menugaskan teknisi?')">
                                    <i class="fas fa-check"></i> Setujui & Tugaskan
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Debug Info -->
                    <div class="mt-4 p-3 bg-light rounded">
                        <h6>Debug Info:</h6>
                        <p><strong>Report ID:</strong> <?php echo $report_id; ?></p>
                        <p><strong>Asset ID:</strong> <?php echo $report['id_asset']; ?></p>
                        <p><strong>Current Status:</strong> <?php echo $report['status_laporan']; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>