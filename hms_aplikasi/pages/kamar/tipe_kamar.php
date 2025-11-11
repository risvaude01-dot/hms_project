<?php
// pages/kamar/tipe_kamar.php

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

$active_page = 'tipe_kamar.php'; 

// LOGIKA: Ambil semua tipe kamar unik dan harga per malamnya
$query_tipe = "SELECT DISTINCT tipe_kamar, harga_per_malam FROM kamar GROUP BY tipe_kamar";
$data_tipe = $koneksi->query($query_tipe);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>7. Tipe & Fasilitas Kamar | HMS</title>
    
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🚪 Pengaturan Tipe, Harga & Fasilitas Kamar</h1>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tipe Kamar</th>
                    <th>Harga Per Malam</th>
                    <th>Fasilitas Utama</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($data_tipe->num_rows > 0): ?>
                    <?php while($row = $data_tipe->fetch_assoc()): ?>
                        <tr>
                            <td>**<?php echo $row['tipe_kamar']; ?>**</td>
                            <td>Rp <?php echo number_format($row['harga_per_malam'], 0, ',', '.'); ?></td>
                            <td>[Contoh: WiFi, AC, Breakfast]</td> 
                            <td>
                                <a href="edit_tipe.php?tipe=<?php echo urlencode($row['tipe_kamar']); ?>">Edit</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center;">Tidak ada tipe kamar yang terdaftar.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>