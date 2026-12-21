<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['customer_logged_in'])) {
    header('Location: ../customer-login.php');
    exit;
}

$asset_id = $_GET['asset_id'] ?? 0;
$kode_asset = $_GET['kode_asset'] ?? '';

// Get asset details if available
$asset = null;
if ($asset_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM assets WHERE id_asset = ?");
    $stmt->execute([$asset_id]);
    $asset = $stmt->fetch();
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

$message = '';
$error = '';

if ($_POST) {
    try {
        $customer_id = $_SESSION['customer_id'];
        $judul_laporan = trim($_POST['judul_laporan']);
        $tingkat_kerusakan = $_POST['tingkat_kerusakan'];
        $deskripsi = trim($_POST['deskripsi']);
        $kode_asset = trim($_POST['kode_asset']);
        
        // Validasi input
        if (empty($judul_laporan) || empty($tingkat_kerusakan) || empty($deskripsi)) {
            throw new Exception("Semua field wajib diisi!");
        }
        
        // Get asset details
        $stmt = $pdo->prepare("SELECT * FROM assets WHERE kode_asset = ?");
        $stmt->execute([$kode_asset]);
        $asset = $stmt->fetch();
        
        if (!$asset) {
            throw new Exception("Kode aset tidak valid!");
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
            $foto_kebocoran = uploadFile($_FILES['foto_kebocoran'], 'leak_reports');
            if (!$foto_kebocoran) {
                throw new Exception("Gagal upload foto! Pastikan file adalah gambar (JPG, PNG, GIF) dan ukuran maksimal 5MB.");
            }
        } else {
            throw new Exception("Foto kebocoran wajib diunggah!");
        }

        // Insert ke database
        $stmt = $pdo->prepare("
            INSERT INTO leak_reports (
                id_customer, kode_asset, judul_laporan, wilayah, tingkat_kerusakan,
                deskripsi, foto_kebocoran, alamat_kejadian, prioritas, status_laporan, tanggal_laporan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Baru', NOW())
        ");

        $result = $stmt->execute([
            $customer_id, $kode_asset, $judul_laporan, $asset['wilayah'], $tingkat_kerusakan,
            $deskripsi, $foto_kebocoran, $asset['lokasi_alamat'], $prioritas
        ]);

        if ($result) {
            $report_id = $pdo->lastInsertId();
            $message = "Laporan berhasil dikirim dengan ID: #" . $report_id . ". Terima kasih atas partisipasinya!";
            
            // Reset form
            $_POST = [];
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporkan Kebocoran via QR - PDAM</title>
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
                    <div class="card-header bg-success text-white">
                        <h5><i class="fas fa-qrcode"></i> Laporkan Kebocoran via QR Code</h5>
                    </div>
                    <div class="card-body">
                        <?php if($message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                                <div class="mt-2">
                                    <a href="my-reports.php" class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-list"></i> Lihat Laporan Saya
                                    </a>
                                    <a href="qr-report.php" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-plus"></i> Buat Laporan Baru
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Asset Information -->
                        <?php if($asset): ?>
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle"></i> Informasi Aset</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td width="120"><strong>Kode Aset:</strong></td>
                                    <td><?php echo $asset['kode_asset']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Pipa:</strong></td>
                                    <td><?php echo $asset['nama_pipa']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Lokasi:</strong></td>
                                    <td><?php echo $asset['lokasi_alamat']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Wilayah:</strong></td>
                                    <td><?php echo $asset['wilayah']; ?></td>
                                </tr>
                            </table>
                        </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="kode_asset" value="<?php echo $asset ? $asset['kode_asset'] : $kode_asset; ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Judul Laporan *</label>
                                <input type="text" name="judul_laporan" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['judul_laporan'] ?? ''); ?>"
                                       placeholder="Contoh: Kebocoran Pipa di Lokasi Ini" required>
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
                                <label class="form-label">Deskripsi Kerusakan *</label>
                                <textarea name="deskripsi" class="form-control" rows="6" 
                                          placeholder="Jelaskan kondisi kebocoran secara detail:
- Ukuran kebocoran (kecil/sedang/besar)
- Tinggi semburan air (jika ada)  
- Kondisi sekitar kebocoran
- Sudah berapa lama terjadi
- Dampak yang dirasakan
- Informasi tambahan lainnya" required><?php echo htmlspecialchars($_POST['deskripsi'] ?? ''); ?></textarea>
                                <small class="text-muted">Informasi detail membantu petugas mempersiapkan alat dan material yang tepat</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Foto Kebocoran *</label>
                                <input type="file" name="foto_kebocoran" class="form-control" 
                                       accept="image/*" capture="environment" required>
                                <small class="text-muted">Ambil foto yang jelas menunjukkan kebocoran (maks. 5MB). Gunakan fitur kamera untuk mengambil foto langsung.</small>
                            </div>

                            <hr>

                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> 
                                <strong>Perhatian:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Pastikan foto jelas menunjukkan lokasi dan kondisi kebocoran</li>
                                    <li>Deskripsi yang detail akan mempercepat penanganan</li>
                                    <li>Untuk keadaan darurat, tim akan segera diterjunkan</li>
                                    <li>Laporan akan diproses maksimal 2x24 jam</li>
                                </ul>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-success">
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