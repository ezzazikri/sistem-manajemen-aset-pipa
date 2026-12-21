<?php
$page_title = "Tambah Aset Pipa";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('supervisor');

$message = '';
$error = '';

if ($_POST) {
    try {
        // Validasi input
        $kode_asset = trim($_POST['kode_asset']);
        $nama_pipa = trim($_POST['nama_pipa']);
        $jenis_pipa = $_POST['jenis_pipa'];
        $diameter = (int)$_POST['diameter'];
        $panjang_meter = (float)$_POST['panjang_meter'];
        $material = trim($_POST['material']);
        $lokasi_alamat = trim($_POST['lokasi_alamat']);
        $koordinat_lat = $_POST['koordinat_lat'] ? (float)$_POST['koordinat_lat'] : null;
        $koordinat_lng = $_POST['koordinat_lng'] ? (float)$_POST['koordinat_lng'] : null;
        $wilayah = trim($_POST['wilayah']);
        $tahun_pemasangan = (int)$_POST['tahun_pemasangan'];
        $umur_ekonomis = (int)$_POST['umur_ekonomis'];
        $nilai_asset = (float)$_POST['nilai_asset'];
        $status_kondisi = $_POST['status_kondisi'];
        $status_operasional = $_POST['status_operasional'];
        $keterangan = trim($_POST['keterangan']);

        // Cek kode asset sudah ada atau belum
        $check = $pdo->prepare("SELECT id_asset FROM assets WHERE kode_asset = ?");
        $check->execute([$kode_asset]);
        if ($check->fetch()) {
            throw new Exception("Kode asset sudah digunakan!");
        }

        // Upload gambar jika ada
        $gambar = '';
        if ($_FILES['gambar']['error'] == 0) {
            $gambar = uploadFile($_FILES['gambar'], 'assets');
            if (!$gambar) {
                throw new Exception("Gagal upload gambar!");
            }
        }

        // Insert ke database
        $stmt = $pdo->prepare("
            INSERT INTO assets (
                kode_asset, nama_pipa, jenis_pipa, diameter, panjang_meter, 
                material, lokasi_alamat, koordinat_lat, koordinat_lng, wilayah,
                tahun_pemasangan, umur_ekonomis, nilai_asset, status_kondisi,
                status_operasional, gambar, keterangan, user_input, tanggal_input
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $result = $stmt->execute([
            $kode_asset, $nama_pipa, $jenis_pipa, $diameter, $panjang_meter,
            $material, $lokasi_alamat, $koordinat_lat, $koordinat_lng, $wilayah,
            $tahun_pemasangan, $umur_ekonomis, $nilai_asset, $status_kondisi,
            $status_operasional, $gambar, $keterangan, $_SESSION['user_id']
        ]);

        if ($result) {
            $asset_id = $pdo->lastInsertId();
            
            // Generate QR Code
            $qr_filename = generateQRCode($asset_id, $kode_asset);
            
            // Update QR code filename
            $pdo->prepare("UPDATE assets SET qr_code = ? WHERE id_asset = ?")
                ->execute([$qr_filename, $asset_id]);
            
            $message = "Aset berhasil ditambahkan dengan ID: " . $asset_id;
            
            // Redirect setelah 2 detik
            header("refresh:2;url=asset-detail.php?id=$asset_id");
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
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5><i class="fas fa-plus"></i> Tambah Aset Pipa Baru</h5>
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
                            <!-- Informasi Dasar -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Informasi Dasar</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Kode Aset *</label>
                                    <input type="text" name="kode_asset" class="form-control" 
                                           value="<?php echo $_POST['kode_asset'] ?? 'PIPE-' . date('YmdHis'); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nama Pipa *</label>
                                    <input type="text" name="nama_pipa" class="form-control" 
                                           value="<?php echo $_POST['nama_pipa'] ?? ''; ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Jenis Pipa *</label>
                                    <select name="jenis_pipa" class="form-select" required>
                                        <option value="">Pilih Jenis Pipa</option>
                                        <option value="PVC" <?php echo ($_POST['jenis_pipa'] ?? '') == 'PVC' ? 'selected' : ''; ?>>PVC</option>
                                        <option value="HDPE" <?php echo ($_POST['jenis_pipa'] ?? '') == 'HDPE' ? 'selected' : ''; ?>>HDPE</option>
                                        <option value="GIP" <?php echo ($_POST['jenis_pipa'] ?? '') == 'GIP' ? 'selected' : ''; ?>>GIP</option>
                                        <option value="PE" <?php echo ($_POST['jenis_pipa'] ?? '') == 'PE' ? 'selected' : ''; ?>>PE</option>
                                        <option value="Lainnya" <?php echo ($_POST['jenis_pipa'] ?? '') == 'Lainnya' ? 'selected' : ''; ?>>Lainnya</option>
                                    </select>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Diameter (mm) *</label>
                                            <input type="number" name="diameter" class="form-control" 
                                                   value="<?php echo $_POST['diameter'] ?? ''; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Panjang (meter) *</label>
                                            <input type="number" name="panjang_meter" class="form-control" 
                                                   step="0.01" value="<?php echo $_POST['panjang_meter'] ?? ''; ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Material</label>
                                    <input type="text" name="material" class="form-control" 
                                           value="<?php echo $_POST['material'] ?? ''; ?>">
                                </div>
                            </div>

                            <!-- Lokasi & Status -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Lokasi & Status</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Alamat Lokasi *</label>
                                    <textarea name="lokasi_alamat" class="form-control" rows="3" required><?php echo $_POST['lokasi_alamat'] ?? ''; ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Latitude</label>
                                            <input type="number" name="koordinat_lat" class="form-control" 
                                                   step="0.000001" value="<?php echo $_POST['koordinat_lat'] ?? ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Longitude</label>
                                            <input type="number" name="koordinat_lng" class="form-control" 
                                                   step="0.000001" value="<?php echo $_POST['koordinat_lng'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Wilayah *</label>
                                    <input type="text" name="wilayah" class="form-control" 
                                           value="<?php echo $_POST['wilayah'] ?? ''; ?>" required>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Tahun Pemasangan *</label>
                                            <input type="number" name="tahun_pemasangan" class="form-control" 
                                                   min="1950" max="<?php echo date('Y'); ?>" 
                                                   value="<?php echo $_POST['tahun_pemasangan'] ?? date('Y'); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Umur Ekonomis (tahun)</label>
                                            <input type="number" name="umur_ekonomis" class="form-control" 
                                                   value="<?php echo $_POST['umur_ekonomis'] ?? '20'; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nilai Aset (Rp)</label>
                                    <input type="number" name="nilai_asset" class="form-control" 
                                           step="0.01" value="<?php echo $_POST['nilai_asset'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Status Kondisi</label>
                                    <select name="status_kondisi" class="form-select">
                                        <option value="Baik" <?php echo ($_POST['status_kondisi'] ?? 'Baik') == 'Baik' ? 'selected' : ''; ?>>Baik</option>
                                        <option value="Rusak Ringan" <?php echo ($_POST['status_kondisi'] ?? '') == 'Rusak Ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                                        <option value="Rusak Berat" <?php echo ($_POST['status_kondisi'] ?? '') == 'Rusak Berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                                        <option value="Tidak Aktif" <?php echo ($_POST['status_kondisi'] ?? '') == 'Tidak Aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Status Operasional</label>
                                    <select name="status_operasional" class="form-select">
                                        <option value="Aktif" <?php echo ($_POST['status_operasional'] ?? 'Aktif') == 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="Nonaktif" <?php echo ($_POST['status_operasional'] ?? '') == 'Nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                                        <option value="Maintenance" <?php echo ($_POST['status_operasional'] ?? '') == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Gambar Aset</label>
                                    <input type="file" name="gambar" class="form-control" accept="image/*">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3"><?php echo $_POST['keterangan'] ?? ''; ?></textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="asset-list.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Aset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
