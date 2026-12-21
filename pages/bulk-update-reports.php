<?php
$page_title = "Update Bulk Laporan";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

$message = '';
$error = '';

if ($_POST) {
    try {
        $report_ids = $_POST['report_ids'] ?? [];
        $bulk_action = $_POST['bulk_action'] ?? '';
        $bulk_notes = $_POST['bulk_notes'] ?? '';
        $admin_id = $_SESSION['user_id'];

        if (empty($report_ids) || empty($bulk_action)) {
            throw new Exception('Data tidak lengkap');
        }

        $pdo->beginTransaction();

        foreach ($report_ids as $report_id) {
            // Update report status
            $stmt = $pdo->prepare("
                UPDATE leak_reports 
                SET status_laporan = ?, admin_handler = ?, catatan_admin = ?
                WHERE id_report = ?
            ");
            $stmt->execute([$bulk_action, $admin_id, $bulk_notes, $report_id]);

            // Insert status history
            $stmt = $pdo->prepare("
                INSERT INTO report_status_history (report_id, status, notes, admin_id, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$report_id, $bulk_action, $bulk_notes, $admin_id]);
        }

        $pdo->commit();
        $message = "Berhasil update " . count($report_ids) . " laporan";

    } catch (Exception $e) {
        $pdo->rollback();
        $error = $e->getMessage();
    }
}

// Get pending reports
$stmt = $pdo->prepare("
    SELECT lr.id_report, lr.judul_laporan, lr.wilayah, lr.tingkat_kerusakan, 
           lr.tanggal_laporan, c.nama_lengkap as customer_name
    FROM leak_reports lr
    JOIN customers c ON lr.id_customer = c.id_customer
    WHERE lr.status_laporan = 'Baru'
    ORDER BY lr.tanggal_laporan DESC
");
$stmt->execute();
$pending_reports = $stmt->fetchAll();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-tasks"></i> Update Bulk Laporan</h2>
        <a href="leak-reports.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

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

    <div class="card">
        <div class="card-header">
            <h5>Laporan Baru yang Perlu Diproses</h5>
        </div>
        <div class="card-body">
            <?php if(count($pending_reports) > 0): ?>
                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Aksi Bulk</label>
                            <select name="bulk_action" class="form-select" required>
                                <option value="">Pilih Aksi</option>
                                <option value="Diproses">Proses Laporan</option>
                                <option value="Ditolak">Tolak Laporan</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Catatan</label>
                            <input type="text" name="bulk_notes" class="form-control" 
                                   placeholder="Catatan untuk semua laporan terpilih" required>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>
                                        <input type="checkbox" id="select-all">
                                    </th>
                                    <th>ID</th>
                                    <th>Tanggal</th>
                                    <th>Pelapor</th>
                                    <th>Judul</th>
                                    <th>Wilayah</th>
                                    <th>Tingkat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($pending_reports as $report): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="report_ids[]" 
                                               value="<?php echo $report['id_report']; ?>" 
                                               class="report-checkbox">
                                    </td>
                                    <td>#<?php echo $report['id_report']; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($report['tanggal_laporan'])); ?></td>
                                    <td><?php echo $report['customer_name']; ?></td>
                                    <td><?php echo htmlspecialchars($report['judul_laporan']); ?></td>
                                    <td><?php echo $report['wilayah']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($report['tingkat_kerusakan']) {
                                                'Darurat' => 'danger',
                                                'Berat' => 'warning',
                                                'Sedang' => 'primary',
                                                'Ringan' => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo $report['tingkat_kerusakan']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="leak-report-detail.php?id=<?php echo $report['id_report']; ?>" 
                                           class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary" id="bulk-submit" disabled>
                            <i class="fas fa-check"></i> Proses Laporan Terpilih
                        </button>
                        <span class="text-muted ms-2">
                            <span id="selected-count">0</span> laporan terpilih
                        </span>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-check-circle fa-3x text-success"></i>
                    <h4 class="mt-3">Semua Laporan Telah Diproses</h4>
                    <p class="text-muted">Tidak ada laporan baru yang perlu diproses.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('select-all');
    const reportCheckboxes = document.querySelectorAll('.report-checkbox');
    const bulkSubmitBtn = document.getElementById('bulk-submit');
    const selectedCountSpan = document.getElementById('selected-count');

    // Select all functionality
    selectAllCheckbox.addEventListener('change', function() {
        reportCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateSelectedCount();
    });

    // Individual checkbox change
    reportCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateSelectedCount();
            
            // Update select all checkbox
            const checkedCount = document.querySelectorAll('.report-checkbox:checked').length;
            const totalCount = reportCheckboxes.length;
            
            selectAllCheckbox.checked = checkedCount === totalCount;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < totalCount;
        });
    });

    function updateSelectedCount() {
        const checkedCount = document.querySelectorAll('.report-checkbox:checked').length;
        selectedCountSpan.textContent = checkedCount;
        bulkSubmitBtn.disabled = checkedCount === 0;
    }

    // Form submission confirmation
    document.querySelector('form').addEventListener('submit', function(e) {
        const checkedCount = document.querySelectorAll('.report-checkbox:checked').length;
        const action = document.querySelector('select[name="bulk_action"]').value;
        
        if (!confirm(`Apakah Anda yakin ingin ${action.toLowerCase()} ${checkedCount} laporan?`)) {
            e.preventDefault();
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
