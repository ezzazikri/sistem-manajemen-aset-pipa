<?php
$page_title = "Edit Aset Pipa";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('supervisor');

$asset_id = $_GET['id'] ?? 0;
$message = '';
$error = '';

if ($asset_id <= 0) {
    header('Location: asset-list.php');
    exit;
}

// Get asset data
$stmt = $pdo->prepare("SELECT * FROM assets WHERE id_asset = ?");
$stmt->execute([$asset_id]);
$asset = $stmt->fetch();

if (!$asset) {
    header('Location: asset-list.php');
    exit;
}

if ($_POST) {
    try {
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

        // Cek kode asset sudah ada atau belum (kecuali untuk asset ini)
        $check = $pdo->prepare("SELECT id_asset FROM assets WHERE kode_asset = ? AND id_asset != ?");
        $check->execute([$kode_asset, $asset_id]);
        if ($check->fetch()) {
            throw new Exception("Kode asset sudah digunakan!");
        }

        // Upload gambar baru jika ada
        $gambar = $asset['gambar']; // Keep existing image
        if ($_FILES['gambar']['error'] == 0) {
            $new_gambar = uploadFile($_FILES['gambar'], 'assets');
            if ($new_gambar) {
                // Delete old image
                if ($gambar && file_exists("../" . UPLOAD_PATH . "assets/" . $gambar)) {
                    unlink("../" . UPLOAD_PATH . "assets/" . $gambar);
                }
                $gambar = $new_gambar;
            }
        }

        // Update database
        $stmt = $pdo->prepare("
            UPDATE assets SET 
                kode_asset = ?, nama_pipa = ?, jenis_pipa = ?, diameter = ?, panjang_meter = ?, 
                material = ?, lokasi_alamat = ?, koordinat_lat = ?, koordinat_lng = ?, wilayah = ?,
                tahun_pemasangan = ?, umur_ekonomis = ?, nilai_asset = ?, status_kondisi = ?,
                status_operasional = ?, gambar = ?, keterangan = ?
            WHERE id_asset = ?
        ");

        $result = $stmt->execute([
            $kode_asset, $nama_pipa, $jenis_pipa, $diameter, $panjang_meter,
            $material, $lokasi_alamat, $koordinat_lat, $koordinat_lng, $wilayah,
            $tahun_pemasangan, $umur_ekonomis, $nilai_asset, $status_kondisi,
            $status_operasional, $gambar, $keterangan, $asset_id
        ]);

        if ($result) {
            // Log maintenance untuk perubahan data
            addMaintenanceRecord(
                $asset_id, 
                'Rutin', 
                'Update data aset: ' . $nama_pipa, 
                0, 
                $_SESSION['nama_lengkap'],
                $_SESSION['user_id']
            );

            $message = "Data aset berhasil diupdate!";
            
            // Refresh data
            $stmt = $pdo->prepare("SELECT * FROM assets WHERE id_asset = ?");
            $stmt->execute([$asset_id]);
            $asset = $stmt->fetch();
            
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
        <div class="col-md-10 mx-auto">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5><i class="fas fa-edit"></i> Edit Aset Pipa</h5>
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

                    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="row">
                            <!-- Informasi Dasar -->
                            <div class="col-md-6">
                                <h6 class="text-warning mb-3">Informasi Dasar</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Kode Aset *</label>
                                    <input type="text" name="kode_asset" class="form-control" 
                                           value="<?php echo $asset['kode_asset']; ?>" required>
                                    <div class="invalid-feedback">Kode aset harus diisi.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nama Pipa *</label>
                                    <input type="text" name="nama_pipa" class="form-control" 
                                           value="<?php echo $asset['nama_pipa']; ?>" required>
                                    <div class="invalid-feedback">Nama pipa harus diisi.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Jenis Pipa *</label>
                                    <select name="jenis_pipa" class="form-select" required>
                                        <option value="">Pilih Jenis Pipa</option>
                                        <option value="PVC" <?php echo $asset['jenis_pipa'] == 'PVC' ? 'selected' : ''; ?>>PVC</option>
                                        <option value="HDPE" <?php echo $asset['jenis_pipa'] == 'HDPE' ? 'selected' : ''; ?>>HDPE</option>
                                        <option value="GIP" <?php echo $asset['jenis_pipa'] == 'GIP' ? 'selected' : ''; ?>>GIP</option>
                                        <option value="PE" <?php echo $asset['jenis_pipa'] == 'PE' ? 'selected' : ''; ?>>PE</option>
                                        <option value="Lainnya" <?php echo $asset['jenis_pipa'] == 'Lainnya' ? 'selected' : ''; ?>>Lainnya</option>
                                    </select>
                                    <div class="invalid-feedback">Pilih jenis pipa.</div>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Diameter (mm) *</label>
                                            <input type="number" name="diameter" class="form-control" 
                                                   value="<?php echo $asset['diameter']; ?>" required>
                                            <div class="invalid-feedback">Diameter harus diisi.</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Panjang (meter) *</label>
                                            <input type="number" name="panjang_meter" class="form-control" 
                                                   step="0.01" value="<?php echo $asset['panjang_meter']; ?>" required>
                                            <div class="invalid-feedback">Panjang harus diisi.</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Material</label>
                                    <input type="text" name="material" class="form-control" 
                                           value="<?php echo $asset['material']; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Gambar Aset</label>
                                    <?php if($asset['gambar']): ?>
                                    <div class="mb-2">
                                        <img src="../<?php echo UPLOAD_PATH; ?>assets/<?php echo $asset['gambar']; ?>" 
                                             class="img-thumbnail" style="max-width: 200px;">
                                        <br><small class="text-muted">Gambar saat ini</small>
                                    </div>
                                    <?php endif; ?>
                                    <input type="file" name="gambar" class="form-control" accept="image/*">
                                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah gambar.</small>
                                </div>
                            </div>

                            <!-- Lokasi & Status -->
                            <div class="col-md-6">
                                <h6 class="text-warning mb-3">Lokasi & Status</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Alamat Lokasi *</label>
                                    <textarea name="lokasi_alamat" class="form-control" rows="3" required><?php echo $asset['lokasi_alamat']; ?></textarea>
                                    <div class="invalid-feedback">Alamat lokasi harus diisi.</div>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Latitude</label>
                                            <input type="number" name="koordinat_lat" class="form-control" 
                                                   step="0.000001" value="<?php echo $asset['koordinat_lat']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Longitude</label>
                                            <input type="number" name="koordinat_lng" class="form-control" 
                                                   step="0.000001" value="<?php echo $asset['koordinat_lng']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Wilayah *</label>
                                    <input type="text" name="wilayah" class="form-control" 
                                           value="<?php echo $asset['wilayah']; ?>" required>
                                    <div class="invalid-feedback">Wilayah harus diisi.</div>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Tahun Pemasangan *</label>
                                            <input type="number" name="tahun_pemasangan" class="form-control" 
                                                   min="1950" max="<?php echo date('Y'); ?>" 
                                                   value="<?php echo $asset['tahun_pemasangan']; ?>" required>
                                            <div class="invalid-feedback">Tahun pemasangan harus diisi.</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Umur Ekonomis (tahun)</label>
                                            <input type="number" name="umur_ekonomis" class="form-control" 
                                                   value="<?php echo $asset['umur_ekonomis']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nilai Aset (Rp)</label>
                                    <input type="number" name="nilai_asset" class="form-control" 
                                           step="0.01" value="<?php echo $asset['nilai_asset']; ?>">
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Status Kondisi</label>
                                            <select name="status_kondisi" class="form-select">
                                                <option value="Baik" <?php echo $asset['status_kondisi'] == 'Baik' ? 'selected' : ''; ?>>Baik</option>
                                                <option value="Rusak Ringan" <?php echo $asset['status_kondisi'] == 'Rusak Ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                                                <option value="Rusak Berat" <?php echo $asset['status_kondisi'] == 'Rusak Berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                                                <option value="Tidak Aktif" <?php echo $asset['status_kondisi'] == 'Tidak Aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Status Operasional</label>
                                            <select name="status_operasional" class="form-select">
                                                <option value="Aktif" <?php echo $asset['status_operasional'] == 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                                                <option value="Nonaktif" <?php echo $asset['status_operasional'] == 'Nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                                                <option value="Maintenance" <?php echo $asset['status_operasional'] == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3"><?php echo $asset['keterangan']; ?></textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="asset-detail.php?id=<?php echo $asset_id; ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Update Aset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<?php include '../includes/footer.php'; ?>
