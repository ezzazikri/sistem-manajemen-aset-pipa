<?php
$page_title = "Edit Maintenance";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('supervisor');

$id_maintenance = $_GET['id'] ?? 0;
$message = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM maintenance_history WHERE id_maintenance = ?");
$stmt->execute([$id_maintenance]);
$data = $stmt->fetch();

if (!$data) {
    header('Location: maintenance.php?error=not_found');
    exit;
}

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

        if (!$id_asset || !$jenis_maintenance || !$tanggal_maintenance || !$teknisi) {
            throw new Exception("Semua field bertanda * wajib diisi.");
        }

        $stmt = $pdo->prepare("
            UPDATE maintenance_history SET
                id_asset = ?, jenis_maintenance = ?, tanggal_maintenance = ?, deskripsi = ?, teknisi = ?, 
                biaya = ?, status_selesai = ?
            WHERE id_maintenance = ?
        ");
        $result = $stmt->execute([
            $id_asset, $jenis_maintenance, $tanggal_maintenance, $deskripsi, $teknisi, $biaya, $status_selesai, $id_maintenance
        ]);

        if ($result) {
            $message = "Data maintenance berhasil diupdate!";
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
                <div class="card-header bg-warning text-dark">
                    <h5><i class="fas fa-edit"></i> Edit Maintenance</h5>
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
                                    <option value="<?php echo $a['id_asset']; ?>" <?php echo $data['id_asset'] == $a['id_asset'] ? 'selected' : ''; ?>>
                                        <?php echo $a['kode_asset'] . ' - ' . $a['nama_pipa']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Maintenance *</label>
                            <select name="jenis_maintenance" class="form-select" required>
                                <option value="Rutin" <?php echo $data['jenis_maintenance'] == 'Rutin' ? 'selected' : ''; ?>>Rutin</option>
                                <option value="Darurat" <?php echo $data['jenis_maintenance'] == 'Darurat' ? 'selected' : ''; ?>>Darurat</option>
                                <option value="Perbaikan" <?php echo $data['jenis_maintenance'] == 'Perbaikan' ? 'selected' : ''; ?>>Perbaikan</option>
                                <option value="Penggantian" <?php echo $data['jenis_maintenance'] == 'Penggantian' ? 'selected' : ''; ?>>Penggantian</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Maintenance *</label>
                            <input type="date" name="tanggal_maintenance" class="form-control" value="<?php echo $data['tanggal_maintenance']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teknisi *</label>
                            <input type="text" name="teknisi" class="form-control" value="<?php echo $data['teknisi']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Biaya (Rp)</label>
                            <input type="number" name="biaya" class="form-control" step="0.01" value="<?php echo $data['biaya']; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status_selesai" class="form-select">
                                <option value="Dalam Proses" <?php echo $data['status_selesai'] == 'Dalam Proses' ? 'selected' : ''; ?>>Dalam Proses</option>
                                <option value="Selesai" <?php echo $data['status_selesai'] == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                                <option value="Ditunda" <?php echo $data['status_selesai'] == 'Ditunda' ? 'selected' : ''; ?>>Ditunda</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3"><?php echo $data['deskripsi']; ?></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="maintenance.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
