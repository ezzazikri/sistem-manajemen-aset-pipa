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

// Upload function
function uploadFile($file, $folder) {
    $upload_dir = "../uploads/";
    $target_dir = $upload_dir . $folder . "/";
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_extension, $allowed_types)) {
        return false;
    }
    
    if ($file["size"] > 5000000) {
        return false;
    }
    
    $check = getimagesize($file["tmp_name"]);
    if($check === false) {
        return false;
    }
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return $new_filename;
    }
    
    return false;
}

// Get report detail
$stmt = $pdo->prepare("
    SELECT * FROM leak_reports 
    WHERE id_report = ? AND id_customer = ? AND status_laporan = 'Baru'
");
$stmt->execute([$report_id, $customer_id]);
$report = $stmt->fetch();

if (!$report) {
    header('Location: my-reports.php');
    exit;
}

$message = '';
$error = '';

if ($_POST) {
    try {
        $judul_laporan = trim($_POST['judul_laporan']);
        $wilayah = trim($_POST['wilayah']);
        $tingkat_kerusakan = $_POST['tingkat_kerusakan'];
        $deskripsi = trim($_POST['deskripsi']);
        $alamat_kejadian = trim($_POST['alamat_kejadian']);
        
        // Validasi input
        if (empty($judul_laporan) || empty($wilayah) || empty($tingkat_kerusakan) || empty($deskripsi) || empty($alamat_kejadian)) {
            throw new Exception("Semua field wajib diisi!");
        }
        
        // Set prioritas berdasarkan tingkat kerusakan
        $prioritas = match($tingkat_kerusakan) {
            'Ringan' => 'Rendah',
            'Sedang' => 'Normal',
            'Berat' => 'Tinggi',
            'Darurat' => 'Darurat'
        };

        // Upload foto baru jika ada
        $foto_kebocoran = $report['foto_kebocoran']; // Keep existing photo
        if (isset($_FILES['foto_kebocoran']) && $_FILES['foto_kebocoran']['error'] == 0) {
            $new_photo = uploadFile($_FILES['foto_kebocoran'], 'leaks');
            if ($new_photo) {
                // Delete old photo
                if ($foto_kebocoran && file_exists("../uploads/leaks/" . $foto_kebocoran)) {
                    unlink("../uploads/leaks/" . $foto_kebocoran);
                }
                $foto_kebocoran = $new_photo;
            } else {
                throw new Exception("Gagal upload foto! Pastikan file adalah gambar (JPG, PNG, GIF) dan ukuran maksimal 5MB.");
            }
        }

        // Update database
        $stmt = $pdo->prepare("
            UPDATE leak_reports SET 
                judul_laporan = ?, wilayah = ?, tingkat_kerusakan = ?,
                deskripsi = ?, foto_kebocoran = ?, alamat_kejadian = ?, prioritas = ?
            WHERE id_report = ? AND id_customer = ?
        ");

        $result = $stmt->execute([
            $judul_laporan, $wilayah, $tingkat_kerusakan,
            $deskripsi, $foto_kebocoran, $alamat_kejadian, $prioritas,
            $report_id, $customer_id
        ]);

        if ($result) {
            $message = "Laporan berhasil diupdate!";
            
            // Refresh report data
            $stmt = $pdo->prepare("SELECT * FROM leak_reports WHERE id_report = ?");
            $stmt->execute([$report_id]);
            $report = $stmt->fetch();
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get wilayah list
$wilayah_list = $pdo->query("SELECT DISTINCT wilayah FROM assets ORDER BY wilayah")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Laporan #<?php echo $report['id_report']; ?> - PDAM</title>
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
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5><i class="fas fa-edit"></i> Edit Laporan #<?php echo $report['id_report']; ?></h5>
                    </div>
                    <div class="card-body">
                        <?php if($message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Judul Laporan *</label>
                                        <input type="text" name="judul_laporan" class="form-control" 
                                               value="<?php echo htmlspecialchars($report['judul_laporan']); ?>"
                                               placeholder="Contoh: Kebocoran Pipa di Jalan ABC" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Wilayah *</label>
                                        <select name="wilayah" class="form-select" required>
                                            <option value="">Pilih Wilayah</option>
                                            <?php foreach($wilayah_list as $wilayah): ?>
                                            <option value="<?php echo $wilayah['wilayah']; ?>"
                                                    <?php echo $report['wilayah'] == $wilayah['wilayah'] ? 'selected' : ''; ?>>
                                                <?php echo $wilayah['wilayah']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Tingkat Kerusakan *</label>
                                        <select name="tingkat_kerusakan" class="form-select" required>
                                            <option value="">Pilih Tingkat Kerusakan</option>
                                            <option value="Ringan" <?php echo $report['tingkat_kerusakan'] == 'Ringan' ? 'selected' : ''; ?>>Ringan - Tetesan kecil</option>
                                            <option value="Sedang" <?php echo $report['tingkat_kerusakan'] == 'Sedang' ? 'selected' : ''; ?>>Sedang - Bocor menengah</option>
                                            <option value="Berat" <?php echo $report['tingkat_kerusakan'] == 'Berat' ? 'selected' : ''; ?>>Berat - Bocor besar</option>
                                            <option value="Darurat" <?php echo $report['tingkat_kerusakan'] == 'Darurat' ? 'selected' : ''; ?>>Darurat - Pipa pecah/semburan</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Foto Kebocoran</label>
                                        <input type="file" name="foto_kebocoran" class="form-control" 
                                               accept="image/*" capture="environment">
                                        <small class="text-muted">Kosongkan jika tidak ingin mengubah foto</small>
                                        
                                        <?php if($report['foto_kebocoran']): ?>
                                        <div class="mt-2">
                                            <p class="mb-1"><strong>Foto saat ini:</strong></p>
                                            <img src="../uploads/leaks/<?php echo $report['foto_kebocoran']; ?>" 
                                                 class="img-thumbnail" style="max-width: 200px;">
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Alamat Kejadian *</label>
                                        <textarea name="alamat_kejadian" class="form-control" rows="4" 
                                                  placeholder="Masukkan alamat lengkap lokasi kebocoran" required><?php echo htmlspecialchars($report['alamat_kejadian']); ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Deskripsi Kerusakan *</label>
                                        <textarea name="deskripsi" class="form-control" rows="6" 
                                                  placeholder="Jelaskan kondisi kebocoran secara detail" required><?php echo htmlspecialchars($report['deskripsi']); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle"></i> 
                                <strong>Perhatian:</strong> Laporan hanya dapat diubah ketika status masih "Baru". 
                                Setelah diproses oleh admin, laporan tidak dapat diubah lagi.
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="report-detail.php?id=<?php echo $report_id; ?>" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-save"></i> Update Laporan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
