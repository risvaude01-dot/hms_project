<?php
// pages/layanan/layanan_tambahan.php (RIWAYAT TRANSAKSI LAYANAN - FIXED)

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// Format Rupiah
function formatRupiah($angka){
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// --- MENGAMBIL SEMUA RIWAYAT TRANSAKSI LAYANAN (FIXED QUERY) ---
$query_transaksi = "
    SELECT 
        tl.id_transaksi_layanan, tl.tanggal_transaksi, tl.jumlah, tl.subtotal_layanan,
        r.id_reservasi, 
        t.nama_lengkap, 
        k.nomor_kamar,
        l.nama_layanan, l.harga_layanan
    FROM transaksi_layanan tl
    JOIN reservasi r ON tl.id_reservasi = r.id_reservasi
    JOIN tamu t ON r.id_tamu = t.id_tamu
    JOIN kamar k ON r.id_kamar = k.id_kamar
    JOIN layanan l ON tl.id_layanan = l.id_layanan  -- BARIS INI YANG SEBELUMNYA HILANG
    ORDER BY tl.tanggal_transaksi DESC
    LIMIT 100 
";

$data_transaksi = $koneksi->query($query_transaksi);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Transaksi Layanan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .transaksi-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 0.9em;
        }
        .transaksi-table th, .transaksi-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        .transaksi-table th {
            background-color: #f39c12; /* Warna Oranye */
            color: white;
            font-weight: 600;
        }
        .btn-action {
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            color: white;
            font-size: 0.8em;
            background-color: #2c3e50;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🧺 Riwayat Pencatatan Layanan Tamu</h1>
        <p>Halaman ini menampilkan semua transaksi layanan tambahan yang sudah dimasukkan ke tagihan reservasi.</p>
        
        <div style="margin-bottom: 20px;">
             <a href="../reservasi/catat_layanan.php" class="btn-submit" style="background-color: #2ecc71;">
                ➕ Catat Layanan Baru
            </a>
            
             <a href="master_layanan.php" class="btn-action" style="background-color: #9b59b6;">
                ⚙️ Kelola Master Layanan
            </a>
        </div>


        <?php if ($data_transaksi->num_rows > 0): ?>
            <table class="transaksi-table">
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Tgl. Transaksi</th>
                        <th>Kamar/Tamu</th>
                        <th>Nama Layanan</th>
                        <th>Qty</th>
                        <th>Harga Satuan</th>
                        <th>Total Biaya</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $data_transaksi->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_transaksi_layanan']; ?></td>
                            <td><?php echo date('d M Y', strtotime($row['tanggal_transaksi'])); ?></td>
                            <td>
                                **Kmr. <?php echo htmlspecialchars($row['nomor_kamar']); ?>**<br>
                                <?php echo htmlspecialchars($row['nama_lengkap']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['nama_layanan']); ?></td>
                            <td><?php echo $row['jumlah']; ?></td>
                            <td><?php echo formatRupiah($row['harga_layanan']); ?></td>
                            <td>**<?php echo formatRupiah($row['subtotal_layanan']); ?>**</td>
                            <td>
                                <a href="../reservasi/detail_reservasi.php?id=<?php echo $row['id_reservasi']; ?>" 
                                   class="btn-action"
                                   title="Lihat Detail Tagihan Reservasi ini">
                                    Lihat Tagihan
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message error">Belum ada transaksi layanan yang dicatat.</div>
        <?php endif; ?>
    </div>
</body>
</html>