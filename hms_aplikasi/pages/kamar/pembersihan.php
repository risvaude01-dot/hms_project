<?php
// pages/kamar/pembersihan.php

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

$active_page = 'pembersihan.php'; 

// LOGIKA: Ambil kamar yang statusnya 'Dibersihkan' atau 'Kosong' setelah Check-Out
$query_cleaning = "
    SELECT 
        nomor_kamar, 
        tipe_kamar, 
        status
    FROM kamar 
    WHERE status IN ('Dibersihkan', 'Terisi') 
    ORDER BY nomor_kamar ASC
";
$data_cleaning = $koneksi->query($query_cleaning);

// ... Logika POST untuk menandai kamar 'Selesai Dibersihkan' ...

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>8. Penjadwalan Pembersihan | HMS</title>
    
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <style>
        .btn-done { background-color: #3498db; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🧹 Penjadwalan Pembersihan (Housekeeping)</h1>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>No. Kamar</th>
                    <th>Tipe Kamar</th>
                    <th>Status Saat Ini</th>
                    <th>Kebutuhan Aksi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($data_cleaning->num_rows > 0): ?>
                    <?php while($row = $data_cleaning->fetch_assoc()): ?>
                        <tr>
                            <td>**<?php echo $row['nomor_kamar']; ?>**</td>
                            <td><?php echo $row['tipe_kamar']; ?></td>
                            <td><?php echo $row['status']; ?></td>
                            <td>
                                <?php echo ($row['status'] == 'Dibersihkan') ? 'Perlu dicek ulang' : 'Perlu dibersihkan segera'; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] != 'Kosong'): ?>
                                    <a href="pembersihan.php?action=done&kamar=<?php echo $row['nomor_kamar']; ?>" class="btn-done">Tandai Selesai</a>
                                <?php else: ?>
                                    Sudah Kosong & Siap
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">Semua kamar sudah bersih dan siap digunakan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>