<?php
// File: pages/sistem/laporan_tamu.php

// Pastikan session_start() dan koneksi di awal
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../../koneksi.php'; 

// Pengecekan BASE_URL (Pastikan sesuai dengan yang ada di sidebar.php)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// ----------------------------------------------------
// VALIDASI AKSES: Khusus Finance, Admin, Manager
// ----------------------------------------------------
$user_jabatan = strtolower($_SESSION['jabatan'] ?? '');
if (!in_array($user_jabatan, ['finance', 'admin', 'manager', 'manajer'])) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

// ----------------------------------------------------
// LOGIKA FILTER DAN QUERY DATABASE
// ----------------------------------------------------
$daftar_tamu = [];
// MENGGUNAKAN NAMA KOLOM TANGGAL DARI SKEMA 'booking'
$filter_start_date = $_GET['start_date'] ?? date('Y-m-01');
$filter_end_date = $_GET['end_date'] ?? date('Y-m-t');

// MENGGANTI NAMA KOLOM DI WHERE CLAUSE SESUAI SKEMA 'booking'
$where_clause = " WHERE r.tgl_check_in >= ? AND r.tgl_check_out <= ? "; 

// !!! KODE QUERY FINAL DENGAN NAMA TABEL DAN KOLOM YANG BENAR !!!
$query = "
    SELECT 
        r.id_booking AS id_reservasi, /* ID Reservasi dari id_booking */
        t.nama_lengkap AS nama_tamu_lengkap, 
        r.tgl_check_in,         /* Sesuai skema: tgl_check_in */
        r.tgl_check_out,        /* Sesuai skema: tgl_check_out */
        r.total_harga AS total_biaya, /* Menggunakan total_harga sebagai total biaya */
        k.nomor_kamar,
        r.status_booking AS status_reservasi /* Menggunakan status_booking */
    FROM booking r /* Ganti dari 'reservasi' menjadi 'booking' */
    LEFT JOIN kamar k ON r.id_kamar = k.id_kamar
    LEFT JOIN tamu t ON r.id_tamu = t.id_tamu 
    " . $where_clause . "
    ORDER BY r.tgl_check_in DESC
";

$stmt = $koneksi->prepare($query);

// Baris 52 adalah $stmt->prepare($query);
if ($stmt) {
    // Bind parameter (ss = string, string) untuk start_date dan end_date
    $stmt->bind_param("ss", $filter_start_date, $filter_end_date);
    
    if ($stmt->execute()) { 
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            // Mapping hasil query ke array tamu
            $row['nama_tamu'] = $row['nama_tamu_lengkap']; 
            $row['tanggal_checkin'] = $row['tgl_check_in']; 
            $row['tanggal_checkout'] = $row['tgl_check_out'];
            $daftar_tamu[] = $row;
        }
    } else {
        // Jika error, kemungkinan ada kolom lain yang salah
        $db_error = "Gagal eksekusi query. Cek apakah kolom 'id_kamar', 'id_tamu', 'id_tipe_kamar', atau 'status_booking' sudah benar di tabel booking: " . $stmt->error;
    }
    $stmt->close();
} else {
    $db_error = "Gagal menyiapkan query: " . $koneksi->error;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Tamu | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* Gaya dasar untuk filter dan print */
        .filter-form { margin-bottom: 20px; padding: 15px; border: 1px solid #ccc; border-radius: 4px; display: flex; gap: 15px; align-items: flex-end; }
        .filter-form label { font-weight: bold; margin-bottom: 5px; display: block; }
        .filter-form input[type="date"], .filter-form button { padding: 10px; border: 1px solid #ccc; border-radius: 4px; }
        .btn-primary { background-color: #3498db; color: white; border: none; cursor: pointer; }
        .btn-print { background-color: #2c3e50; }
        .table-data td { font-size: 0.9em; }

        @media print {
            .sidebar, .main-content h1, .filter-form, .btn-print, .main-content p {
                display: none; 
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .print-header { display: block; text-align: center; margin-bottom: 20px; }
            .table-data { width: 100%; border-collapse: collapse; }
            .table-data, .table-data th, .table-data td { border: 1px solid #000; }
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-book"></i> Laporan Riwayat Tamu</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Laporan ini menampilkan daftar tamu yang pernah menginap pada periode tertentu.</p>
        
        <?php if (isset($db_error)): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                <strong>Error Database:</strong> <?php echo $db_error; ?>
            </div>
        <?php endif; ?>

        <form method="GET" action="" class="filter-form">
            <div>
                <label for="start_date">Tanggal Check-In Awal:</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($filter_start_date); ?>" required>
            </div>
            <div>
                <label for="end_date">Tanggal Check-Out Akhir:</label>
                <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($filter_end_date); ?>" required>
            </div>
            <button type="submit" class="btn-primary"><i class="fa fa-filter"></i> Filter</button>
            <button type="button" onclick="window.print()" class="btn-primary btn-print"><i class="fa fa-print"></i> Cetak Laporan</button>
        </form>

        <div class="print-header" style="display: none;">
            <h2>Laporan Tamu Periode: <?php echo date('d M Y', strtotime($filter_start_date)) . " s/d " . date('d M Y', strtotime($filter_end_date)); ?></h2>
        </div>
        
        <div class="card-base">
            <h2 style="margin-top: 0;">Data Tamu (Total: <?php echo count($daftar_tamu); ?> Transaksi)</h2>
            
            <table class="table-data">
                <thead>
                    <tr>
                        <th style="width: 5%;">ID</th>
                        <th style="width: 20%;">Nama Tamu</th>
                        <th style="width: 10%;">No. Kamar</th>
                        <th style="width: 15%;">Check-In</th>
                        <th style="width: 15%;">Check-Out</th>
                        <th style="width: 15%;">Status</th>
                        <th style="width: 20%;">Total Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftar_tamu)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">Tidak ada data tamu pada periode ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftar_tamu as $tamu): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tamu['id_reservasi']); ?></td>
                                <td><?php echo htmlspecialchars($tamu['nama_tamu'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($tamu['nomor_kamar'] ?? 'N/A'); ?></td>
                                <td><?php echo date('d M Y', strtotime($tamu['tanggal_checkin'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($tamu['tanggal_checkout'])); ?></td>
                                <td><?php echo htmlspecialchars($tamu['status_reservasi']); ?></td>
                                <td>Rp <?php echo number_format($tamu['total_biaya'], 2, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>