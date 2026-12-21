<?php
$page_title = "Dashboard Teknisi";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('teknisi');

$teknisi_id = $_SESSION['user_id'];

// DEBUG: Log informasi
error_log("=== TEKNISI DASHBOARD DEBUG ===");
error_log("Teknisi ID: " . $teknisi_id);
error_log("Session User ID: " . $_SESSION['user_id']);
error_log("Session Role: " . $_SESSION['user_role']);

// Query 1: Cek maintenance tasks - PERBAIKAN BESAR
$sql = "SELECT 
            m.id_maintenance,
            m.id_asset,
            m.jenis_maintenance,
            m.tanggal_maintenance,
            m.deskripsi,
            m.status_selesai,
            m.assigned_teknisi_id,
            m.from_leak_report,
            m.created_at,
            a.kode_asset,
            a.nama_pipa,
            a.wilayah,
            lr.judul_laporan,
            lr.deskripsi as laporan_desc,
            lr.foto_kebocoran,
            lr.id_report,
            c.nama_lengkap as customer_name,
            c.no_telepon,
            u.nama_lengkap as admin_name
        FROM maintenance_history m
        LEFT JOIN assets a ON m.id_asset = a.id_asset
        LEFT JOIN leak_reports lr ON m.from_leak_report = lr.id_report
        LEFT JOIN customers c ON lr.id_customer = c.id_customer
        LEFT JOIN users u ON lr.admin_handler = u.id_user
        WHERE m.assigned_teknisi_id = ? 
        AND m.status_selesai != 'Selesai'
        ORDER BY m.created_at DESC";

error_log("SQL Query: " . $sql);
error_log("Teknisi ID Parameter: " . $teknisi_id);

$stmt = $pdo->prepare($sql);
$stmt->execute([$teknisi_id]);
$tasks = $stmt->fetchAll();

error_log("Tasks found: " . count($tasks));

// DEBUG: Tampilkan tasks yang ditemukan
foreach($tasks as $task) {
    error_log("Task ID: " . $task['id_maintenance'] . ", Status: " . $task['status_selesai']);
}

// Statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status_selesai IN ('Dalam Proses', 'Sedang Dikerjakan', 'Menunggu Verifikasi', 'Perlu Perbaikan Ulang') THEN 1 ELSE 0 END) as dalam_proses,
    SUM(CASE WHEN status_selesai = 'Selesai' THEN 1 ELSE 0 END) as selesai
    FROM maintenance_history 
    WHERE assigned_teknisi_id = ?";

$stmt = $pdo->prepare($stats_sql);
$stmt->execute([$teknisi_id]);
$stats = $stmt->fetch();

error_log("Stats - Total: " . $stats['total'] . ", Dalam Proses: " . $stats['dalam_proses'] . ", Selesai: " . $stats['selesai']);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-tools"></i> Dashboard Teknisi</h2>
    <p class="text-muted">Selamat datang, <?php echo $_SESSION['nama_lengkap']; ?>! (ID: <?php echo $teknisi_id; ?>)</p>
    
    <!-- Debug Info -->
    <div class="alert alert-info">
        <strong>Debug Info:</strong> 
        Teknisi ID: <?php echo $teknisi_id; ?> | 
        Tasks Found: <?php echo count($tasks); ?> |
        <a href="debug-teknisi.php" target="_blank" class="btn btn-sm btn-warning">View Detailed Debug</a>
    </div>
    
    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['total'] ?? 0; ?></h3>
                    <p class="mb-0">Total Tugas</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['dalam_proses'] ?? 0; ?></h3>
                    <p class="mb-0">Dalam Proses</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3><?php echo $stats['selesai'] ?? 0; ?></h3>
                    <p class="mb-0">Selesai</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Task List -->
    <div class="card">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list"></i> Tugas Perbaikan Saya</h5>
            <span class="badge bg-light text-dark"><?php echo count($tasks); ?> tasks</span>
        </div>
        <div class="card-body">
            <?php if(count($tasks) > 0): ?>
            <div class="row">
                <?php foreach($tasks as $task): ?>
                <div class="col-md-6 mb-3">
                    <div class="card h-100 border-<?php echo $task['jenis_maintenance'] == 'Darurat' ? 'danger' : 'primary'; ?>">
                        <div class="card-header bg-<?php echo $task['jenis_maintenance'] == 'Darurat' ? 'danger' : 'primary'; ?> text-white">
                            <strong>
                                <?php echo !empty($task['judul_laporan']) ? $task['judul_laporan'] : 'Maintenance ' . $task['jenis_maintenance']; ?>
                            </strong>
                            <span class="badge bg-light text-dark float-end">
                                <?php echo $task['jenis_maintenance']; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <p><strong>Aset:</strong> <?php echo $task['kode_asset']; ?> - <?php echo $task['nama_pipa']; ?></p>
                            <p><strong>Wilayah:</strong> <?php echo $task['wilayah']; ?></p>
                            <p><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($task['tanggal_maintenance'])); ?></p>
                            
                            <?php if(!empty($task['customer_name'])): ?>
                            <p><strong>Pelapor:</strong> <?php echo $task['customer_name']; ?> (<?php echo $task['no_telepon']; ?>)</p>
                            <p><strong>Deskripsi Masalah:</strong><br><?php echo substr($task['laporan_desc'], 0, 100); ?>...</p>
                            <?php endif; ?>
                            
                            <p><strong>Status:</strong> 
                                <span class="badge bg-<?php 
                                    echo match($task['status_selesai']) {
                                        'Dalam Proses' => 'warning',
                                        'Sedang Dikerjakan' => 'primary',
                                        'Menunggu Verifikasi' => 'info',
                                        'Perlu Perbaikan Ulang' => 'danger',
                                        'Selesai' => 'success',
                                        default => 'secondary'
                                    };
                                ?>">
                                    <?php echo $task['status_selesai']; ?>
                                </span>
                            </p>
                            
                            <?php if(!empty($task['foto_kebocoran'])): ?>
                            <p>
                                <strong>Foto Bukti:</strong> 
                                <a href="../uploads/leak_reports/<?php echo $task['foto_kebocoran']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> Lihat Foto
                                </a>
                            </p>
                            <?php endif; ?>
                            
                            <div class="d-grid gap-2 mt-3">
                                <?php if($task['status_selesai'] == 'Dalam Proses'): ?>
                                <a href="teknisi-work.php?id=<?php echo $task['id_maintenance']; ?>" 
                                   class="btn btn-success">
                                    <i class="fas fa-play"></i> Mulai Pengerjaan
                                </a>
                                <?php elseif($task['status_selesai'] == 'Sedang Dikerjakan'): ?>
                                <a href="teknisi-work.php?id=<?php echo $task['id_maintenance']; ?>" 
                                   class="btn btn-primary">
                                    <i class="fas fa-check"></i> Selesaikan Perbaikan
                                </a>
                                <?php elseif($task['status_selesai'] == 'Perlu Perbaikan Ulang'): ?>
                                <a href="teknisi-work.php?id=<?php echo $task['id_maintenance']; ?>" 
                                   class="btn btn-warning">
                                    <i class="fas fa-redo"></i> Perbaikan Ulang
                                </a>
                                <?php elseif($task['status_selesai'] == 'Menunggu Verifikasi'): ?>
                                <button class="btn btn-info" disabled>
                                    <i class="fas fa-clock"></i> Menunggu Verifikasi Admin
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-footer text-muted">
                            <small>
                                Maintenance ID: <?php echo $task['id_maintenance']; ?> | 
                                Ditugaskan: <?php echo date('d/m/Y H:i', strtotime($task['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <h6><i class="fas fa-exclamation-triangle"></i> Tidak ada tugas perbaikan ditemukan</h6>
                <p class="mb-1">Beberapa kemungkinan:</p>
                <ul class="mb-2">
                    <li>Admin belum menugaskan pekerjaan kepada Anda</li>
                    <li>Semua tugas sudah selesai</li>
                    <li>Ada masalah dengan data assignment</li>
                </ul>
                <small class="text-muted">
                    Teknisi ID: <?php echo $teknisi_id; ?> | 
                    Jika ini adalah kesalahan, hubungi administrator.
                </small>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>