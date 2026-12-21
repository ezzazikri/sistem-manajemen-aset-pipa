<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['customer_logged_in'])) {
    header('Location: ../customer-login.php');
    exit;
}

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

function sendEmergencyNotification($report_id) {
    global $pdo;
    
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(50) NOT NULL,
            message TEXT NOT NULL,
            target_users VARCHAR(50) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (type, message, target_users, created_at) 
            VALUES ('emergency', ?, 'admin', NOW())
        ");
        $stmt->execute(["Laporan kebocoran darurat dengan ID: " . $report_id]);
    } catch (Exception $e) {
        error_log("Error sending emergency notification: " . $e->getMessage());
    }
}

$message = '';
$error = '';

if ($_POST) {
    try {
        $customer_id = $_SESSION['customer_id'];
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

        // Upload foto kebocoran
        $foto_kebocoran = '';
        if (isset($_FILES['foto_kebocoran']) && $_FILES['foto_kebocoran']['error'] == 0) {
            $foto_kebocoran = uploadFile($_FILES['foto_kebocoran'], 'leaks');
            if (!$foto_kebocoran) {
                throw new Exception("Gagal upload foto! Pastikan file adalah gambar (JPG, PNG, GIF) dan ukuran maksimal 5MB.");
            }
        } else {
            throw new Exception("Foto kebocoran wajib diunggah!");
        }

        // Insert ke database
        $stmt = $pdo->prepare("
            INSERT INTO leak_reports (
                id_customer, judul_laporan, wilayah, tingkat_kerusakan,
                deskripsi, foto_kebocoran, alamat_kejadian, prioritas, tanggal_laporan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $result = $stmt->execute([
            $customer_id, $judul_laporan, $wilayah, $tingkat_kerusakan,
            $deskripsi, $foto_kebocoran, $alamat_kejadian, $prioritas
        ]);

        if ($result) {
            $report_id = $pdo->lastInsertId();
            $message = "Laporan berhasil dikirim dengan ID: #" . $report_id . ". Terima kasih atas partisipasinya!";
            
            // Send notification to admin if emergency
            if ($tingkat_kerusakan == 'Darurat') {
                sendEmergencyNotification($report_id);
            }
            
            // Reset form
            $_POST = [];
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get wilayah list
try {
    $wilayah_list = $pdo->query("SELECT DISTINCT wilayah FROM assets ORDER BY wilayah")->fetchAll();
} catch (Exception $e) {
    $wilayah_list = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporkan Kebocoran - PDAM</title>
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
                    <div class="card-header bg-danger text-white">
                        <h5><i class="fas fa-exclamation-triangle"></i> Laporkan Kebocoran Pipa</h5>
                    </div>
                    <div class="card-body">
                        <?php if($message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                                <div class="mt-2">
                                    <a href="my-reports.php" class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-list"></i> Lihat Laporan Saya
                                    </a>
                                </div>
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
                                               value="<?php echo htmlspecialchars($_POST['judul_laporan'] ?? ''); ?>"
                                               placeholder="Contoh: Kebocoran Pipa di Jalan ABC" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Wilayah *</label>
                                        <select name="wilayah" class="form-select" required>
                                            <option value="">Pilih Wilayah</option>
                                            <?php foreach($wilayah_list as $wilayah): ?>
                                            <option value="<?php echo $wilayah['wilayah']; ?>"
                                                    <?php echo ($_POST['wilayah'] ?? '') == $wilayah['wilayah'] ? 'selected' : ''; ?>>
                                                <?php echo $wilayah['wilayah']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Tingkat Kerusakan *</label>
                                        <select name="tingkat_kerusakan" class="form-select" required>
                                            <option value="">Pilih Tingkat Kerusakan</option>
                                            <option value="Ringan" <?php echo ($_POST['tingkat_kerusakan'] ?? '') == 'Ringan' ? 'selected' : ''; ?>>Ringan - Tetesan kecil</option>
                                            <option value="Sedang" <?php echo ($_POST['tingkat_kerusakan'] ?? '') == 'Sedang' ? 'selected' : ''; ?>>Sedang - Bocor menengah</option>
                                            <option value="Berat" <?php echo ($_POST['tingkat_kerusakan'] ?? '') == 'Berat' ? 'selected' : ''; ?>>Berat - Bocor besar</option>
                                            <option value="Darurat" <?php echo ($_POST['tingkat_kerusakan'] ?? '') == 'Darurat' ? 'selected' : ''; ?>>Darurat - Pipa pecah/semburan</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Foto Kebocoran *</label>
                                        <input type="file" name="foto_kebocoran" class="form-control" 
                                               accept="image/*" capture="environment" required>
                                        <small class="text-muted">Ambil foto yang jelas menunjukkan kebocoran (maks. 5MB)</small>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Alamat Kejadian *</label>
                                        <textarea name="alamat_kejadian" class="form-control" rows="4" 
                                                  placeholder="Masukkan alamat lengkap lokasi kebocoran dengan detail yang jelas. Contoh: Jl. Sudirman No. 123, dekat Indomaret, RT 02/RW 05, Kelurahan ABC" required><?php echo htmlspecialchars($_POST['alamat_kejadian'] ?? ''); ?></textarea>
                                        <small class="text-muted">Sertakan patokan yang mudah ditemukan (seperti toko, sekolah, atau landmark)</small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Deskripsi Kerusakan *</label>
                                        <textarea name="deskripsi" class="form-control" rows="6" 
                                                  placeholder="Jelaskan kondisi kebocoran secara detail:
- Ukuran kebocoran (kecil/sedang/besar)
- Tinggi semburan air (jika ada)
- Kondisi jalan/area sekitar
- Sudah berapa lama terjadi
- Dampak yang dirasakan" required><?php echo htmlspecialchars($_POST['deskripsi'] ?? ''); ?></textarea>
                                        <small class="text-muted">Informasi detail membantu petugas mempersiapkan alat dan material yang tepat</small>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> 
                                <strong>Informasi Penting:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Pastikan alamat yang diberikan akurat dan mudah ditemukan</li>
                                    <li>Foto yang jelas akan membantu petugas memahami kondisi kebocoran</li>
                                    <li>Untuk laporan darurat, tim akan segera diterjunkan</li>
                                    <li>Anda akan mendapat notifikasi status perkembangan laporan</li>
                                    <li>Laporan dapat diubah selama status masih "Baru"</li>
                                </ul>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-paper-plane"></i> Kirim Laporan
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
