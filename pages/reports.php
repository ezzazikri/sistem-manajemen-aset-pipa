<?php
$page_title = "Laporan dan Analisis";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();

// Get report data
$total_assets = $pdo->query("SELECT COUNT(*) FROM assets")->fetchColumn();
$total_value = $pdo->query("SELECT SUM(nilai_asset) FROM assets")->fetchColumn();
$total_maintenance = $pdo->query("SELECT COUNT(*) FROM maintenance_history")->fetchColumn();
$total_cost = $pdo->query("SELECT SUM(biaya) FROM maintenance_history")->fetchColumn();

// Assets by status
$status_stats = $pdo->query("
    SELECT status_kondisi, COUNT(*) as jumlah 
    FROM assets 
    GROUP BY status_kondisi
")->fetchAll();

// Assets by region
$region_stats = $pdo->query("
    SELECT wilayah, COUNT(*) as jumlah, SUM(nilai_asset) as total_nilai
    FROM assets 
    GROUP BY wilayah 
    ORDER BY jumlah DESC
")->fetchAll();

// Assets by type
$type_stats = $pdo->query("
    SELECT jenis_pipa, COUNT(*) as jumlah 
    FROM assets 
    GROUP BY jenis_pipa
")->fetchAll();

// Monthly maintenance trend
$monthly_maintenance = $pdo->query("
    SELECT 
        DATE_FORMAT(tanggal_maintenance, '%Y-%m') as bulan,
        COUNT(*) as jumlah,
        SUM(biaya) as total_biaya
    FROM maintenance_history 
    WHERE tanggal_maintenance >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(tanggal_maintenance, '%Y-%m')
    ORDER BY bulan
")->fetchAll();

// Asset age analysis
$age_analysis = $pdo->query("
    SELECT 
        CASE 
            WHEN (YEAR(NOW()) - tahun_pemasangan) <= 5 THEN '0-5 tahun'
            WHEN (YEAR(NOW()) - tahun_pemasangan) <= 10 THEN '6-10 tahun'
            WHEN (YEAR(NOW()) - tahun_pemasangan) <= 15 THEN '11-15 tahun'
            WHEN (YEAR(NOW()) - tahun_pemasangan) <= 20 THEN '16-20 tahun'
            ELSE '> 20 tahun'
        END as kategori_umur,
        COUNT(*) as jumlah
    FROM assets
    GROUP BY kategori_umur
    ORDER BY MIN(YEAR(NOW()) - tahun_pemasangan)
")->fetchAll();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-chart-bar"></i> Laporan dan Analisis</h2>
        <div class="btn-group">
            <button onclick="exportReport('excel')" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button onclick="exportReport('pdf')" class="btn btn-danger">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button onclick="window.print()" class="btn btn-info">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <i class="fas fa-database fa-2x mb-2"></i>
                    <h3><?php echo number_format($total_assets); ?></h3>
                    <p class="mb-0">Total Aset</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                    <h3><?php echo formatRupiah($total_value); ?></h3>
                    <p class="mb-0">Nilai Total Aset</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <i class="fas fa-tools fa-2x mb-2"></i>
                    <h3><?php echo number_format($total_maintenance); ?></h3>
                    <p class="mb-0">Total Maintenance</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <i class="fas fa-money-bill fa-2x mb-2"></i>
                    <h3><?php echo formatRupiah($total_cost); ?></h3>
                    <p class="mb-0">Biaya Maintenance</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Asset Status Chart -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-pie"></i> Status Kondisi Aset</h5>
                </div>
                <div class="card-body">
                    <canvas id="statusChart"></canvas>
                    <div class="mt-3">
                        <?php foreach($status_stats as $stat): ?>
                        <div class="d-flex justify-content-between">
                            <span><?php echo $stat['status_kondisi']; ?></span>
                            <span class="badge bg-primary"><?php echo $stat['jumlah']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Asset Type Chart -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-doughnut"></i> Jenis Pipa</h5>
                </div>
                <div class="card-body">
                    <canvas id="typeChart"></canvas>
                    <div class="mt-3">
                        <?php foreach($type_stats as $stat): ?>
                        <div class="d-flex justify-content-between">
                            <span><?php echo $stat['jenis_pipa']; ?></span>
                            <span class="badge bg-info"><?php echo $stat['jumlah']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <!-- Regional Distribution -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-map-marker-alt"></i> Distribusi per Wilayah</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Wilayah</th>
                                    <th>Jumlah</th>
                                    <th>Nilai Total</th>
                                    <th>%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($region_stats as $stat): ?>
                                <tr>
                                    <td><?php echo $stat['wilayah']; ?></td>
                                    <td><?php echo $stat['jumlah']; ?></td>
                                    <td><?php echo formatRupiah($stat['total_nilai']); ?></td>
                                    <td>
                                        <?php echo number_format(($stat['jumlah'] / $total_assets) * 100, 1); ?>%
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Age Analysis -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-calendar"></i> Analisis Umur Aset</h5>
                </div>
                <div class="card-body">
                    <canvas id="ageChart"></canvas>
                    <div class="mt-3">
                        <?php foreach($age_analysis as $stat): ?>
                        <div class="d-flex justify-content-between">
                            <span><?php echo $stat['kategori_umur']; ?></span>
                            <span class="badge bg-secondary"><?php echo $stat['jumlah']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Maintenance Trend -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-line"></i> Tren Maintenance 12 Bulan Terakhir</h5>
                </div>
                <div class="card-body">
                    <canvas id="maintenanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Reports Table -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-table"></i> Laporan Detail Aset</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped" id="detailed-report">
                            <thead>
                                <tr>
                                    <th>Kode Aset</th>
                                    <th>Nama</th>
                                    <th>Jenis</th>
                                    <th>Wilayah</th>
                                    <th>Tahun</th>
                                    <th>Umur</th>
                                    <th>Status</th>
                                    <th>Nilai</th>
                                    <th>Maintenance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $detailed_assets = $pdo->query("
                                    SELECT a.*, 
                                           (YEAR(NOW()) - a.tahun_pemasangan) as umur,
                                           (SELECT COUNT(*) FROM maintenance_history WHERE id_asset = a.id_asset) as total_maintenance
                                    FROM assets a
                                    ORDER BY a.wilayah, a.kode_asset
                                ")->fetchAll();
                                
                                foreach($detailed_assets as $asset):
                                ?>
                                <tr>
                                    <td><?php echo $asset['kode_asset']; ?></td>
                                    <td><?php echo $asset['nama_pipa']; ?></td>
                                    <td><?php echo $asset['jenis_pipa']; ?></td>
                                    <td><?php echo $asset['wilayah']; ?></td>
                                    <td><?php echo $asset['tahun_pemasangan']; ?></td>
                                    <td><?php echo $asset['umur']; ?> tahun</td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $asset['status_kondisi'] == 'Baik' ? 'success' : 
                                                 ($asset['status_kondisi'] == 'Rusak Ringan' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo $asset['status_kondisi']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatRupiah($asset['nilai_asset']); ?></td>
                                    <td><?php echo $asset['total_maintenance']; ?>x</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Status Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_column($status_stats, 'status_kondisi')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($status_stats, 'jumlah')); ?>,
            backgroundColor: ['#28a745', '#ffc107', '#dc3545', '#6c757d']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Type Chart
const typeCtx = document.getElementById('typeChart').getContext('2d');
new Chart(typeCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($type_stats, 'jenis_pipa')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($type_stats, 'jumlah')); ?>,
            backgroundColor: ['#007bff', '#17a2b8', '#20c997', '#fd7e14', '#e83e8c']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Age Chart
const ageCtx = document.getElementById('ageChart').getContext('2d');
new Chart(ageCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($age_analysis, 'kategori_umur')); ?>,
        datasets: [{
            label: 'Jumlah Aset',
            data: <?php echo json_encode(array_column($age_analysis, 'jumlah')); ?>,
            backgroundColor: '#6f42c1'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Maintenance Trend Chart
const maintenanceCtx = document.getElementById('maintenanceChart').getContext('2d');
new Chart(maintenanceCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthly_maintenance, 'bulan')); ?>,
        datasets: [{
            label: 'Jumlah Maintenance',
            data: <?php echo json_encode(array_column($monthly_maintenance, 'jumlah')); ?>,
            borderColor: '#007bff',
            tension: 0.1
        }, {
            label: 'Biaya (Juta Rp)',
            data: <?php echo json_encode(array_map(fn($x) => $x['total_biaya'] / 1000000, $monthly_maintenance)); ?>,
            borderColor: '#dc3545',
            tension: 0.1,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                position: 'left'
            },
            y1: {
                beginAtZero: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false
                }
            }
        }
    }
});

// Export functions
function exportReport(type) {
    if (type === 'excel') {
        exportToExcel('detailed-report', 'laporan_aset_pipa');
    } else if (type === 'pdf') {
        window.print();
    }
}

// Print styles
const printStyles = `
    @media print {
        .no-print { display: none !important; }
        .card { break-inside: avoid; }
        .container { max-width: none; }
    }
`;
document.head.insertAdjacentHTML('beforeend', `<style>${printStyles}</style>`);
</script>

<?php include '../includes/footer.php'; ?>
