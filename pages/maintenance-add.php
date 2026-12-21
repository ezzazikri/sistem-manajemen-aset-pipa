<?php
$page_title = "Tambah Maintenance";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('supervisor');

$message = '';
$error = '';
$assets = $pdo->query("SELECT id_asset, kode_asset, nama_pipa FROM assets ORDER BY kode_asset")->fetchAll();

if ($_POST) {
    try {
        $id_asset = (int)$_POST['id_asset'];
        $jenis_maintenance = $_POST['jenis_maintenance'];
        $tanggal_maintenance = $_POST['tanggal_maintenance'];
        $deskripsi = trim($_POST['deskripsi']);
        $teknisi = trim($_POST['teknisi']);
        $biaya = (float)$_POST['biaya'];
        $status_selesai = $_POST['status_selesai'];

        // Validasi sederhana
        if (!$id_asset || !$jenis_maintenance || !$tanggal_maintenance || !$teknisi) {
            throw new Exception("Semua field bertanda * wajib diisi.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO maintenance_history 
            (id_asset, jenis_maintenance, tanggal_maintenance, deskripsi, teknisi, biaya, status_selesai, user_input, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $result = $stmt->execute([
            $id_asset, $jenis_maintenance, $tanggal_maintenance, $deskripsi, $teknisi, $biaya, $status_selesai, $_SESSION['user_id']
        ]);

        if ($result) {
            $message = "Maintenance berhasil ditambahkan.";
            header("refresh:2;url=maintenance.php");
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
                <div class="card-header bg-success text-white">
                    <h5><i class="fas fa-plus"></i> Tambah Maintenance</h5>
                </div>
                <div class="card-body">
                    <?php if($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Aset *</label>
                            <select name="id_asset" class="form-select" required>
                                <option value="">Pilih Aset</option>
                                <?php foreach($assets as $a): ?>
                                    <option value="<?php echo $a['id_asset']; ?>">
                                        <?php echo $a['kode_asset'] . ' - ' . $a['nama_pipa']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Maintenance *</label>
                            <select name="jenis_maintenance" class="form-select" required>
                                <option value="Rutin">Rutin</option>
                                <option value="Darurat">Darurat</option>
                                <option value="Perbaikan">Perbaikan</option>
                                <option value="Penggantian">Penggantian</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Maintenance *</label>
                            <input type="date" name="tanggal_maintenance" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teknisi *</label>
                            <input type="text" name="teknisi" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Biaya (Rp)</label>
                            <input type="number" name="biaya" class="form-control" step="0.01">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status_selesai" class="form-select">
                                <option value="Dalam Proses">Dalam Proses</option>
                                <option value="Selesai">Selesai</option>
                                <option value="Ditunda">Ditunda</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="maintenance.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
