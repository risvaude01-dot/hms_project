<?php
// pages/layanan/layanan_tambahan.php (RIWAYAT TRANSAKSI LAYANAN - FINAL DESIGN)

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

// --- MENGAMBIL SEMUA RIWAYAT TRANSAKSI LAYANAN ---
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
    JOIN layanan l ON tl.id_layanan = l.id_layanan 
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
        /* Desain Umum Tabel */
        .transaksi-table {
            width: 100%;
            border-collapse: separate; /* Ubah ke separate untuk border-radius */
            border-spacing: 0;
            margin-top: 20px;
            font-size: 0.9em;
            overflow: hidden; /* Penting untuk border-radius di tabel */
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-radius: 8px; 
        }
        .transaksi-table th, .transaksi-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        /* Header Tabel (Lebih Cerah) */
        .transaksi-table th {
            background-color: #3498db; /* Warna Biru */
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Body Tabel */
        .transaksi-table tbody tr:nth-child(even) {
            background-color: #f7f9fa;
        }
        .transaksi-table tbody tr:hover {
            background-color: #e8f4fd; /* Hover Biru Muda */
            cursor: default;
        }
        
        /* Penekanan Data Kunci */
        .transaksi-table td:nth-child(3) { /* Kolom Kamar/Tamu */
            font-weight: bold;
        }
        .transaksi-table td:nth-child(7) { /* Kolom Total Biaya */
            font-weight: 700;
            color: #e74c3c; /* Merah untuk Biaya */
            background-color: #fff0f0;
            text-align: right;
        }
        
        /* Tombol Aksi */
        .action-container {
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .btn-submit { /* Catat Layanan Baru */
            background-color: #2ecc71;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .btn-submit:hover {
            background-color: #27ae60;
        }
        .btn-action { /* Kelola Master Layanan & Lihat Tagihan */
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-size: 0.9em;
            background-color: #34495e; /* Biru Tua */
            transition: background-color 0.3s;
        }
        .btn-action:hover {
            background-color: #2c3e50;
        }
        .text-right {
            text-align: right;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🧺 Riwayat Pencatatan Layanan Tamu</h1>
        <p>Halaman ini menampilkan semua transaksi layanan tambahan yang sudah dimasukkan ke tagihan reservasi.</p>
        
        <div class="action-container">
             <a href="../reservasi/catat_layanan.php" class="btn-submit">
                ➕ Catat Layanan Baru
            </a>
            
             <a href="master_layanan.php" class="btn-action">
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
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Total Biaya</th>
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
                                <span style="font-weight: normal; font-size: 0.9em; color: #555;">(<?php echo htmlspecialchars($row['nama_lengkap']); ?>)</span>
                            </td>
                            <td><?php echo htmlspecialchars($row['nama_layanan']); ?></td>
                            <td><?php echo $row['jumlah']; ?></td>
                            <td class="text-right"><?php echo formatRupiah($row['harga_layanan']); ?></td>
                            <td class="text-right">**<?php echo formatRupiah($row['subtotal_layanan']); ?>**</td>
                            <td>
                                <a href="../reservasi/detail_reservasi.php?id=<?php echo $row['id_reservasi']; ?>" 
                                   class="btn-action"
                                   title="Lihat Detail Tagihan Reservasi ini"
                                   style="background-color: #3498db; padding: 6px 10px;">
                                    Tagihan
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