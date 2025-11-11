<?php
// File: pages/absensi/laporan_absensi.php (Laporan Rekap Harian Karyawan)

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../../koneksi.php'; 

// Pastikan BASE_URL sudah didefinisikan
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// =======================================================
// 1. OTORISASI (Hanya Super User: Admin & Manajer)
// =======================================================
$jabatan = strtolower(trim($_SESSION['jabatan'] ?? ''));
$is_super_user = in_array($jabatan, ['admin', 'manager', 'manajer']);

if (!$is_super_user) {
    header("Location: " . BASE_URL . "dashboard.php?msg=Akses Ditolak! Hanya untuk Admin/Manajer."); 
    exit;
}

// =======================================================
// 2. LOGIKA FILTER TANGGAL
// =======================================================
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // Default: awal bulan
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Default: hari ini

// Pastikan format tanggal valid
if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $date_from)) {
    $date_from = date('Y-m-01');
}
if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $date_to)) {
    $date_to = date('Y-m-d');
}

// =======================================================
// 3. AMBIL DATA LAPORAN ABSENSI PER HARI
// =======================================================
$laporan = [];
$query = "
    SELECT 
        a.tanggal,
        a.jam_masuk,
        a.jam_pulang,
        a.status,
        k.nama_lengkap,
        k.jabatan
    FROM 
        absensi a
    JOIN 
        karyawan k ON a.id_user = k.id_karyawan
    WHERE 
        a.tanggal BETWEEN ? AND ?
    ORDER BY 
        a.tanggal DESC, k.nama_lengkap ASC
";

$stmt = $koneksi->prepare($query);
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$result = $stmt->get_result();

// Mengelompokkan data berdasarkan tanggal
while ($row = $result->fetch_assoc()) {
    $laporan[$row['tanggal']][] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .filter-form {
            background-color: #ecf0f1;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .filter-form label {
            font-weight: bold;
        }
        .filter-form input[type="date"] {
            padding: 8px;
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            width: 150px;
        }
        .filter-form button {
            padding: 8px 15px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .filter-form button:hover {
            background-color: #34495e;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
            color: white;
            min-width: 60px;
            text-align: center;
        }
        .status-Masuk { background-color: #27ae60; }
        .status-Telat { background-color: #f39c12; }
        .status-Pulang { background-color: #3498db; }
        .status-Izin, .status-Alpha { background-color: #e74c3c; }
        .table-absensi { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table-absensi th, .table-absensi td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .table-absensi th { background-color: var(--secondary-color); color: white; }
        
        /* Style untuk Header Tanggal */
        .date-header {
            background-color: var(--primary-color);
            color: var(--secondary-color);
            font-size: 1.3em;
            font-weight: bold;
            padding: 10px;
            text-align: center;
        }
        
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>📊 Laporan Absensi Harian Karyawan</h1>
        <p>Rekapitulasi detail kehadiran karyawan per hari pada periode yang dipilih.</p>

        <div class="filter-form">
            <form method="GET" action="">
                <label for="date_from">Dari Tanggal:</label>
                <input type="date" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                
                <label for="date_to">Sampai Tanggal:</label>
                <input type="date" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                
                <button type="submit"><i class="fa fa-filter"></i> Filter</button>
            </form>
        </div>
        
        <p>Menampilkan data dari **<?php echo date('d F Y', strtotime($date_from)); ?>** sampai **<?php echo date('d F Y', strtotime($date_to)); ?>**.</p>

        <?php if (empty($laporan)): ?>
            <div class="alert info">Tidak ada data absensi ditemukan pada periode tanggal ini.</div>
        <?php else: ?>
            
            <?php 
            // Loop melalui data yang sudah dikelompokkan berdasarkan tanggal (DESC)
            $sorted_dates = array_keys($laporan);
            rsort($sorted_dates); // Urutkan tanggal secara menurun (terbaru dulu)
            
            foreach ($sorted_dates as $tanggal): 
                $data_per_tanggal = $laporan[$tanggal];
            ?>
                <h2 class="date-header">
                    <i class="fa fa-calendar"></i> Tanggal: <?php echo date('l, d F Y', strtotime($tanggal)); ?>
                </h2>

                <div class="card-base" style="margin-bottom: 30px; padding: 10px;">
                    <table class="table-absensi">
                        <thead>
                            <tr>
                                <th>Nama Karyawan</th>
                                <th>Jabatan</th>
                                <th>Jam Masuk</th>
                                <th>Jam Pulang</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data_per_tanggal as $data): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($data['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($data['jabatan']); ?></td>
                                <td><?php echo $data['jam_masuk'] ?? '<span style="color:red;">-- Belum Masuk --</span>'; ?></td>
                                <td><?php echo $data['jam_pulang'] ?? '<span style="color:orange;">-- Belum Pulang --</span>'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo str_replace(' ', '', $data['status']); ?>">
                                        <?php echo htmlspecialchars($data['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>