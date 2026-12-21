<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$report_id = $_GET['id'] ?? 0;

// Get report detail
$stmt = $pdo->prepare("
    SELECT lr.*, c.nama_lengkap as customer_name, c.no_telepon, c.email, c.alamat as customer_address,
           a.nama_pipa, a.diameter, a.material,
           u.nama_lengkap as handler_name
    FROM leak_reports lr
    LEFT JOIN customers c ON lr.id_customer = c.id_customer
    LEFT JOIN assets a ON lr.kode_asset = a.kode_asset
    LEFT JOIN users u ON lr.admin_handler = u.id_user
    WHERE lr.id_report = ?
");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    echo "Laporan tidak ditemukan";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kebocoran #<?php echo $report['id_report']; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 12px;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #333;
        }
        .header h2 {
            margin: 5px 0;
            font-size: 16px;
            color: #666;
        }
        .header h3 {
            margin: 10px 0 0 0;
            font-size: 14px;
            color: #000;
        }
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        .section h3 {
            background-color: #f0f0f0;
            padding: 10px;
            margin: 0 0 15px 0;
            font-size: 14px;
            border-left: 4px solid #007bff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table td {
            padding: 8px;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        table td:first-child {
            background-color: #f9f9f9;
            font-weight: bold;
            width: 30%;
        }
        .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .status.baru { background-color: #d1ecf1; color: #0c5460; }
        .status.diproses { background-color: #fff3cd; color: #856404; }
        .status.sedang-diperbaiki { background-color: #cce7ff; color: #004085; }
        .status.selesai { background-color: #d4edda; color: #155724; }
        .status.ditolak { background-color: #f8d7da; color: #721c24; }
        .priority {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .priority.darurat { background-color: #f8d7da; color: #721c24; }
        .priority.tinggi { background-color: #fff3cd; color: #856404; }
        .priority.normal { background-color: #cce7ff; color: #004085; }
        .priority.rendah { background-color: #e2e3e5; color: #383d41; }
        .signatures {
            margin-top: 50px;
            display: table;
            width: 100%;
        }
        .signature-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            padding: 20px;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            display: inline-block;
            width: 150px;
            margin-bottom: 5px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        @media print {
            body { margin: 0; }
            .no-print { display: none !important; }
            .section { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px;">
            <i class="fas fa-print"></i> Print Laporan
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;">
            <i class="fas fa-times"></i> Tutup
        </button>
    </div>

    <div class="header">
        <h1>PDAM - Perusahaan Daerah Air Minum</h1>
        <h2>Laporan Kebocoran Pipa Air</h2>
        <h3>ID Laporan: #<?php echo $report['id_report']; ?></h3>
    </div>

    <div class="section">
        <h3>Informasi Laporan</h3>
        <table>
            <tr>
                <td>ID Laporan</td>
                <td>#<?php echo $report['id_report']; ?></td>
            </tr>
            <tr>
                <td>Tanggal Laporan</td>
                <td><?php echo date('d/m/Y H:i', strtotime($report['tanggal_laporan'])); ?> WIB</td>
            </tr>
            <tr>
                <td>Judul Laporan</td>
                <td><?php echo htmlspecialchars($report['judul_laporan']); ?></td>
            </tr>
            <tr>
                <td>Wilayah</td>
                <td><?php echo $report['wilayah']; ?></td>
            </tr>
            <tr>
                <td>Tingkat Kerusakan</td>
                <td>
                    <span class="status <?php echo strtolower(str_replace(' ', '-', $report['tingkat_kerusakan'])); ?>">
                        <?php echo $report['tingkat_kerusakan']; ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td>Prioritas</td>
                <td>
                    <span class="priority <?php echo strtolower($report['prioritas']); ?>">
                        <?php echo $report['prioritas']; ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td>Status</td>
                <td>
                    <span class="status <?php echo strtolower(str_replace(' ', '-', $report['status_laporan'])); ?>">
                        <?php echo $report['status_laporan']; ?>
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h3>Informasi Pelapor</h3>
        <table>
            <tr>
                <td>Nama Lengkap</td>
                <td><?php echo $report['customer_name']; ?></td>
            </tr>
            <tr>
                <td>No. Telepon</td>
                <td><?php echo $report['no_telepon']; ?></td>
            </tr>
            <tr>
                <td>Email</td>
                <td><?php echo $report['email']; ?></td>
            </tr>
            <tr>
                <td>Alamat Pelapor</td>
                <td><?php echo nl2br(htmlspecialchars($report['customer_address'])); ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h3>Detail Lokasi dan Kerusakan</h3>
        <table>
            <tr>
                <td>Alamat Kejadian</td>
                <td><?php echo nl2br(htmlspecialchars($report['alamat_kejadian'])); ?></td>
            </tr>
            <tr>
                <td>Deskripsi Kerusakan</td>
                <td><?php echo nl2br(htmlspecialchars($report['deskripsi'])); ?></td>
            </tr>
        </table>
    </div>

    <?php if($report['kode_asset']): ?>
    <div class="section">
        <h3>Informasi Asset</h3>
        <table>
            <tr>
                <td>Kode Asset</td>
                <td><?php echo $report['kode_asset']; ?></td>
            </tr>
            <tr>
                <td>Nama Pipa</td>
                <td><?php echo $report['nama_pipa'] ?? '-'; ?></td>
            </tr>
            <tr>
                <td>Diameter</td>
                <td><?php echo $report['diameter'] ?? '-'; ?> mm</td>
            </tr>
            <tr>
                <td>Material</td>
                <td><?php echo $report['material'] ?? '-'; ?></td>
            </tr>
        </table>
    </div>
    <?php endif; ?>

    <div class="section">
        <h3>Informasi Penanganan</h3>
        <table>
            <tr>
                <td>Ditangani oleh</td>
                <td><?php echo $report['handler_name'] ?? 'Belum ditentukan'; ?></td>
            </tr>
            <tr>
                <td>Tanggal Diproses</td>
                <td><?php echo $report['tanggal_proses'] ? date('d/m/Y H:i', strtotime($report['tanggal_proses'])) . ' WIB' : '-'; ?></td>
            </tr>
            <tr>
                <td>Tanggal Selesai</td>
                <td><?php echo $report['tanggal_selesai'] ? date('d/m/Y H:i', strtotime($report['tanggal_selesai'])) . ' WIB' : '-'; ?></td>
            </tr>
        </table>
    </div>

    <?php if($report['catatan_admin']): ?>
    <div class="section">
        <h3>Catatan Admin</h3>
        <div style="padding: 15px; background-color: #f8f9fa; border-left: 4px solid #007bff;">
            <?php echo nl2br(htmlspecialchars($report['catatan_admin'])); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="signatures">
        <div class="signature-box">
            <div style="margin-bottom: 60px;"><strong>Pelapor</strong></div>
            <div class="signature-line"></div>
            <div style="margin-top: 5px;"><?php echo $report['customer_name']; ?></div>
        </div>
        <div class="signature-box">
            <div style="margin-bottom: 60px;"><strong>Petugas PDAM</strong></div>
            <div class="signature-line"></div>
            <div style="margin-top: 5px;"><?php echo $report['handler_name'] ?? '(________________)'; ?></div>
        </div>
    </div>

    <div class="footer">
        <p>Dicetak pada: <?php echo date('d/m/Y H:i'); ?> WIB oleh <?php echo $_SESSION['user_name'] ?? 'Admin'; ?></p>
        <p>Dokumen ini merupakan bukti resmi laporan kebocoran pipa PDAM</p>
    </div>

    <script>
        // Auto print when opened
        window.onload = function() {
            // Uncomment the line below to auto-print
            // window.print();
        }
    </script>
</body>
</html>
