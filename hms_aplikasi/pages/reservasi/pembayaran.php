<?php
// pages/reservasi/pembayaran.php

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

$active_page = 'pembayaran.php'; 

// LOGIKA: Ambil reservasi yang statusnya memerlukan pembayaran (misal: belum lunas)
$query_tagihan = "
    SELECT 
        r.id_reservasi, 
        t.nama_lengkap, 
        r.total_harga,
        r.status_reservasi,  /* 🚨 FIX 1: Tambahkan status_reservasi di SELECT 🚨 */
        (r.total_harga - COALESCE(SUM(p.jumlah), 0)) AS sisa_tagihan
    FROM reservasi r
    JOIN tamu t ON r.id_tamu = t.id_tamu
    LEFT JOIN pembayaran p ON r.id_reservasi = p.id_reservasi
    GROUP BY r.id_reservasi, r.status_reservasi /* 🚨 FIX 2: Tambahkan status_reservasi di GROUP BY 🚨 */
    HAVING sisa_tagihan > 0 OR r.status_reservasi IN ('Dikonfirmasi', 'Check-In')
    ORDER BY r.id_reservasi ASC
";
$data_tagihan = $koneksi->query($query_tagihan);

// ... Logika POST untuk mencatat pembayaran baru di sini ...

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>5. Pengaturan Pembayaran | HMS</title>
    
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <style>
        .data-table th, .data-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .data-table th { background-color: #f2f2f2; }
        .btn-submit { background-color: #3498db; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>💳 Pengaturan Pembayaran & Tagihan</h1>
        
        <h2>Daftar Tagihan Belum Lunas / Perlu Diproses</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID Reservasi</th>
                    <th>Nama Tamu</th>
                    <th>Total Harga</th>
                    <th>Sisa Tagihan</th>
                    <th>Status Reservasi</th> <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($data_tagihan->num_rows > 0): ?>
                    <?php while($row = $data_tagihan->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_reservasi']; ?></td>
                            <td><?php echo $row['nama_lengkap']; ?></td>
                            <td>Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                            <td>**Rp <?php echo number_format($row['sisa_tagihan'], 0, ',', '.'); ?>**</td>
                            <td><?php echo $row['status_reservasi']; ?></td>
                            <td>
                                <?php if ($row['sisa_tagihan'] > 0): ?>
                                    <a href="detail_pembayaran.php?id=<?php echo $row['id_reservasi']; ?>" class="btn-submit">Proses Pembayaran</a>
                                <?php else: ?>
                                    Lunas
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">Tidak ada tagihan yang tertunda saat ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>