<?php
// pages/laporan/laporan_pendapatan.php

session_start();
include '../../koneksi.php'; 

// Cek hak akses: HANYA MANAGER
if (!isset($_SESSION['jabatan']) || $_SESSION['jabatan'] !== 'Manager') {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

$active_page = 'laporan_pendapatan.php'; 

// --- LOGIKA DATABASE (MENGGUNAKAN RESERVASI SEBAGAI SUMBER PENDAPATAN) ---
// Kita asumsikan pendapatan berasal dari reservasi yang sudah 'Check-Out' di bulan ini.
$bulan_ini = date('Y-m');
$data_laporan = false;
$total_bulan_ini = 0;

$query_laporan = "
    SELECT 
        tgl_check_out AS tanggal, 
        SUM(total_harga) AS total_pendapatan
    FROM reservasi
    WHERE status_reservasi = 'Check-Out' /* Hanya yang sudah lunas/selesai */
    AND DATE_FORMAT(tgl_check_out, '%Y-%m') = '$bulan_ini'
    GROUP BY tanggal
    ORDER BY tanggal ASC
";

try {
    $result = $koneksi->query($query_laporan);
    if ($result) {
        // Jika query berhasil, hitung total
        $data_laporan = $result;
        $temp_data = [];
        
        while($row = $data_laporan->fetch_assoc()) {
            $total_bulan_ini += $row['total_pendapatan'];
            $temp_data[] = $row;
        }

        // Simpan data kembali ke objek mysqli_result yang bisa di-looping
        $data_laporan = new ArrayIterator($temp_data);
    }

} catch (mysqli_sql_exception $e) {
    error_log("SQL Error di laporan_pendapatan: " . $e->getMessage());
    // Biarkan $data_laporan = false
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>11. Laporan Pendapatan | HMS</title>
    
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <style>
        .summary-box { background: #ecf0f1; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 1.2em; font-weight: bold; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>📈 Laporan Pendapatan (Manager)</h1>
        
        <div class="summary-box">
            Total Pendapatan Bulan Ini (<?php echo date('F Y'); ?>): **Rp <?php echo number_format($total_bulan_ini, 0, ',', '.'); ?>**
        </div>
        
        <h2>Detail Harian (Berdasarkan Tgl Check-Out)</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Pendapatan Harian</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($data_laporan && $data_laporan->count() > 0): ?>
                    <?php 
                    // Looping menggunakan ArrayIterator karena kita sudah memproses result set
                    foreach($data_laporan as $row): 
                    ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($row['tanggal'])); ?></td>
                            <td>Rp <?php echo number_format($row['total_pendapatan'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="2" style="text-align:center;">Belum ada data pendapatan yang tercatat di bulan ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>