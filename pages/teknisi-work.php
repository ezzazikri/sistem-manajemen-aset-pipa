<?php
$page_title = "Pengerjaan Maintenance";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('teknisi');

$maintenance_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$teknisi_id = $_SESSION['user_id'];

// Get maintenance details
$stmt = $pdo->prepare("
    SELECT m.*, a.kode_asset, a.nama_pipa, a.wilayah, a.diameter, a.material,
           lr.judul_laporan, lr.deskripsi as laporan_desc, lr.foto_kebocoran as foto_laporan,
           lr.id_report,
           c.nama_lengkap as customer_name, c.no_telepon, c.alamat
    FROM maintenance_history m
    JOIN assets a ON m.id_asset = a.id_asset
    LEFT JOIN leak_reports lr ON m.from_leak_report = lr.id_report
    LEFT JOIN customers c ON lr.id_customer = c.id_customer
    WHERE m.id_maintenance = ? AND m.assigned_teknisi_id = ?
");
$stmt->execute([$maintenance_id, $teknisi_id]);
$maintenance = $stmt->fetch();

if (!$maintenance) {
    header("Location: teknisi-dashboard.php");
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'];
        
        if ($action == 'start') {
            // PERBAIKAN: Upload foto sebelum perbaikan saat mulai pengerjaan
            $foto_sebelum_filename = '';
            if (isset($_FILES['foto_sebelum']) && $_FILES['foto_sebelum']['error'] == 0) {
                $upload_dir = '../uploads/foto_sebelum/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Validasi file
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                $file_ext = strtolower(pathinfo($_FILES['foto_sebelum']['name'], PATHINFO_EXTENSION));
                
                if (!in_array($file_ext, $allowed_types)) {
                    throw new Exception("Hanya file gambar (JPG, PNG, GIF) yang diizinkan.");
                }
                
                if ($_FILES['foto_sebelum']['size'] > 5000000) {
                    throw new Exception("Ukuran file maksimal 5MB.");
                }
                
                $foto_sebelum_filename = 'sebelum_' . $maintenance_id . '_' . time() . '.' . $file_ext;
                
                if (!move_uploaded_file($_FILES['foto_sebelum']['tmp_name'], $upload_dir . $foto_sebelum_filename)) {
                    throw new Exception("Gagal upload foto sebelum perbaikan.");
                }
            } else {
                throw new Exception("Foto kondisi sebelum perbaikan wajib diupload.");
            }
            
            // Mulai pengerjaan - update status menjadi 'Sedang Dikerjakan' dan simpan foto sebelum
            $stmt = $pdo->prepare("
                UPDATE maintenance_history 
                SET status_selesai = 'Sedang Dikerjakan',
                    foto_sebelum = ?
                WHERE id_maintenance = ?
            ");
            
            $result = $stmt->execute([$foto_sebelum_filename, $maintenance_id]);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception("Gagal update status maintenance: " . $errorInfo[2]);
            }
            
            // Update leak report status jika ada
            if ($maintenance['from_leak_report']) {
                $stmt = $pdo->prepare("
                    UPDATE leak_reports 
                    SET status_laporan = 'Sedang Diperbaiki' 
                    WHERE id_report = ?
                ");
                $stmt->execute([$maintenance['from_leak_report']]);
            }
            
            // Add workflow tracking
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_workflow 
                (id_report, id_maintenance, status_workflow, assigned_teknisi, catatan, updated_by)
                VALUES (?, ?, 'Pengerjaan Dimulai', ?, 'Teknisi memulai perbaikan - foto kondisi awal telah diupload', ?)
            ");
            $stmt->execute([$maintenance['id_report'], $maintenance_id, $teknisi_id, $teknisi_id]);
            
            $message = "Pengerjaan dimulai! Foto kondisi sebelum perbaikan telah disimpan.";
            header("refresh:1;url=teknisi-work.php?id=$maintenance_id");
            exit;
            
        } elseif ($action == 'complete') {
            // Validasi input
            $catatan_teknisi = trim($_POST['catatan_teknisi']);
            if (empty($catatan_teknisi)) {
                throw new Exception("Catatan teknisi wajib diisi.");
            }
            
            // Upload bukti foto sesudah perbaikan
            $bukti_filename = '';
            if (isset($_FILES['bukti_selesai']) && $_FILES['bukti_selesai']['error'] == 0) {
                $upload_dir = '../uploads/bukti_perbaikan/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Validasi file
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                $file_ext = strtolower(pathinfo($_FILES['bukti_selesai']['name'], PATHINFO_EXTENSION));
                
                if (!in_array($file_ext, $allowed_types)) {
                    throw new Exception("Hanya file gambar (JPG, PNG, GIF) yang diizinkan.");
                }
                
                if ($_FILES['bukti_selesai']['size'] > 5000000) {
                    throw new Exception("Ukuran file maksimal 5MB.");
                }
                
                $bukti_filename = 'sesudah_' . $maintenance_id . '_' . time() . '.' . $file_ext;
                
                if (!move_uploaded_file($_FILES['bukti_selesai']['tmp_name'], $upload_dir . $bukti_filename)) {
                    throw new Exception("Gagal upload foto bukti.");
                }
            } else {
                throw new Exception("Foto bukti perbaikan (sesudah) wajib diupload.");
            }
            
            $material_digunakan = trim($_POST['material_digunakan'] ?? '');
            $biaya = (float)$_POST['biaya'];
            
            // Update maintenance
            $deskripsi_baru = $maintenance['deskripsi'] . "\n\n--- LAPORAN SELESAI ---\n" .
                             "Catatan Teknisi: " . $catatan_teknisi . 
                             (empty($material_digunakan) ? "" : "\nMaterial Digunakan: " . $material_digunakan) .
                             "\nBiaya: Rp " . number_format($biaya, 0, ',', '.');
            
            $stmt = $pdo->prepare("
                UPDATE maintenance_history 
                SET status_selesai = 'Selesai',
                    bukti_selesai = ?,
                    deskripsi = ?,
                    biaya = ?
                WHERE id_maintenance = ?
            ");
            
            $result = $stmt->execute([
                $bukti_filename, 
                $deskripsi_baru,
                $biaya, 
                $maintenance_id
            ]);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception("Gagal update maintenance complete: " . $errorInfo[2]);
            }
            
            // Update leak report
            if ($maintenance['from_leak_report']) {
                $stmt = $pdo->prepare("
                    UPDATE leak_reports 
                    SET bukti_perbaikan = ?,
                        status_laporan = 'Selesai',
                        tanggal_selesai = NOW()
                    WHERE id_report = ?
                ");
                $stmt->execute([$bukti_filename, $maintenance['from_leak_report']]);
                
                // Add status history
                $stmt = $pdo->prepare("
                    INSERT INTO report_status_history 
                    (report_id, status, notes, admin_id)
                    VALUES (?, 'Selesai', 'Perbaikan selesai oleh teknisi', ?)
                ");
                $stmt->execute([$maintenance['from_leak_report'], $teknisi_id]);
            }
            
            // Update asset status
            $stmt = $pdo->prepare("UPDATE assets SET status_kondisi = 'Baik', status_operasional = 'Aktif' WHERE id_asset = ?");
            $stmt->execute([$maintenance['id_asset']]);
            
            // Add workflow tracking
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_workflow 
                (id_report, id_maintenance, status_workflow, assigned_teknisi, catatan, updated_by)
                VALUES (?, ?, 'Perbaikan Selesai', ?, ?, ?)
            ");
            $stmt->execute([
                $maintenance['id_report'], 
                $maintenance_id, 
                $teknisi_id, 
                $catatan_teknisi . (empty($material_digunakan) ? "" : " | Material: " . $material_digunakan), 
                $teknisi_id
            ]);
            
            $message = "Perbaikan selesai dan dilaporkan!";
            header("refresh:2;url=teknisi-dashboard.php");
            exit;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Error in teknisi-work: " . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5><i class="fas fa-wrench"></i> Pengerjaan Maintenance</h5>
                </div>
                <div class="card-body">
                    <?php if($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <!-- Task Details -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary">Informasi Tugas</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>ID Maintenance</strong></td>
                                    <td>#<?php echo $maintenance['id_maintenance']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Jenis</strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $maintenance['jenis_maintenance'] == 'Darurat' ? 'danger' : 'primary'; ?>">
                                            <?php echo $maintenance['jenis_maintenance']; ?>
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
                                                'Ditunda' => 'secondary',
                                                default => 'secondary'
                                            };
                                        ?>">
                                            <?php echo $maintenance['status_selesai']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal Tugas</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($maintenance['tanggal_maintenance'])); ?></td>
                                </tr>
                            </table>
                            
                            <h6 class="text-primary mt-3">Deskripsi Tugas</h6>
                            <div class="alert alert-light">
                                <?php echo nl2br(htmlspecialchars($maintenance['deskripsi'])); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">Informasi Aset</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Kode Aset</strong></td>
                                    <td><?php echo $maintenance['kode_asset']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Pipa</strong></td>
                                    <td><?php echo $maintenance['nama_pipa']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Wilayah</strong></td>
                                    <td><?php echo $maintenance['wilayah']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Material</strong></td>
                                    <td><?php echo $maintenance['material']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Diameter</strong></td>
                                    <td><?php echo $maintenance['diameter']; ?> mm</td>
                                </tr>
                            </table>
                            
                            <?php if($maintenance['from_leak_report']): ?>
                            <h6 class="text-primary mt-3">Informasi Pelapor</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>Nama</strong></td>
                                    <td><?php echo $maintenance['customer_name']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>No. Telepon</strong></td>
                                    <td><?php echo $maintenance['no_telepon']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Alamat</strong></td>
                                    <td><?php echo $maintenance['alamat']; ?></td>
                                </tr>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Foto Laporan Customer (jika ada) -->
                    <?php if($maintenance['foto_laporan']): ?>
                    <div class="mb-4">
                        <h6 class="text-primary">Foto Laporan Customer</h6>
                        <img src="../uploads/leak_reports/<?php echo $maintenance['foto_laporan']; ?>" 
                             class="img-fluid border rounded" style="max-height: 300px;">
                        <small class="text-muted d-block">Foto dari customer saat melaporkan</small>
                    </div>
                    <?php endif; ?>
                    
                    <!-- TAMPILAN FOTO SEBELUM & SESUDAH (untuk status Sedang Dikerjakan atau Selesai) -->
                    <?php if($maintenance['status_selesai'] == 'Sedang Dikerjakan' || $maintenance['status_selesai'] == 'Selesai'): ?>
                    <div class="row mb-4">
                        <?php if(!empty($maintenance['foto_sebelum']) && file_exists("../uploads/foto_sebelum/" . $maintenance['foto_sebelum'])): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card border-warning">
                                <div class="card-header bg-warning text-dark">
                                    <h6 class="mb-0"><i class="fas fa-image"></i> Foto SEBELUM Perbaikan</h6>
                                </div>
                                <div class="card-body text-center">
                                    <img src="../uploads/foto_sebelum/<?php echo htmlspecialchars($maintenance['foto_sebelum']); ?>" 
                                         class="img-fluid border rounded shadow-sm" 
                                         style="max-height: 300px; object-fit: cover;"
                                         alt="Foto Sebelum Perbaikan">
                                    <small class="text-muted d-block mt-2">Diambil oleh teknisi saat memulai pengerjaan</small>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if(!empty($maintenance['bukti_selesai']) && file_exists("../uploads/bukti_perbaikan/" . $maintenance['bukti_selesai'])): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card border-success">
                                <div class="card-header bg-success text-white">
                                    <h6 class="mb-0"><i class="fas fa-check-circle"></i> Foto SESUDAH Perbaikan</h6>
                                </div>
                                <div class="card-body text-center">
                                    <img src="../uploads/bukti_perbaikan/<?php echo htmlspecialchars($maintenance['bukti_selesai']); ?>" 
                                         class="img-fluid border rounded shadow-sm" 
                                         style="max-height: 300px; object-fit: cover;"
                                         alt="Foto Sesudah Perbaikan">
                                    <small class="text-muted d-block mt-2">Diambil oleh teknisi setelah perbaikan selesai</small>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <!-- Action Forms -->
                    <?php if($maintenance['status_selesai'] == 'Dalam Proses'): ?>
                    <!-- Start Work - DENGAN UPLOAD FOTO SEBELUM -->
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="start">
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Langkah 1:</strong> Upload foto kondisi SEBELUM perbaikan, kemudian klik "Mulai Pengerjaan".
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>Upload Foto Kondisi Sebelum Perbaikan *</strong></label>
                            <input type="file" name="foto_sebelum" class="form-control" 
                                   accept="image/*" required>
                            <small class="text-muted">Upload foto kondisi kerusakan sebelum diperbaiki (maks 5MB, format: JPG, PNG, GIF)</small>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="teknisi-dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-play"></i> Mulai Pengerjaan
                            </button>
                        </div>
                    </form>
                    
                    <?php elseif($maintenance['status_selesai'] == 'Sedang Dikerjakan'): ?>
                    <!-- Complete Work - DENGAN UPLOAD FOTO SESUDAH -->
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="complete">
                        
                        <h6 class="text-primary mb-3"><i class="fas fa-flag-checkered"></i> Laporan Penyelesaian</h6>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Langkah 2:</strong> Upload foto kondisi SESUDAH perbaikan dan lengkapi laporan.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>Upload Foto Kondisi Sesudah Perbaikan *</strong></label>
                            <input type="file" name="bukti_selesai" class="form-control" 
                                   accept="image/*" required>
                            <small class="text-muted">Upload foto setelah perbaikan selesai (maks 5MB, format: JPG, PNG, GIF)</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Material yang Digunakan</label>
                            <input type="text" name="material_digunakan" class="form-control" 
                                   placeholder="Contoh: PVC 2 inch, lem pipa, klem, dll.">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Biaya Perbaikan (Rp)</label>
                            <input type="number" name="biaya" class="form-control" 
                                   step="1000" min="0" value="0" placeholder="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>Catatan Pekerjaan *</strong></label>
                            <textarea name="catatan_teknisi" class="form-control" rows="4" 
                                      placeholder="Jelaskan detail pekerjaan yang telah dilakukan, kondisi pipa, hasil perbaikan, dll." required></textarea>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Pastikan semua data sudah benar sebelum submit. Setelah submit, laporan akan selesai.
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="teknisi-dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-success btn-lg"
                                    onclick="return confirm('Yakin pekerjaan sudah selesai dan semua data sudah benar?')">
                                <i class="fas fa-check"></i> Laporkan Selesai
                            </button>
                        </div>
                    </form>
                    <?php else: ?>
                    <!-- Status lain -->
                    <div class="alert alert-secondary">
                        <i class="fas fa-info-circle"></i> 
                        Status pekerjaan saat ini: <strong><?php echo $maintenance['status_selesai']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="teknisi-dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
