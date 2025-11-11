<?php
// pages/reservasi/detail_reservasi.php (Detail Tagihan dan Layanan)

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: riwayat_pemesanan.php");
    exit;
}

$id_reservasi = (int)$_GET['id'];
$reservasi_data = null;
$layanan_history = null;

// Format Rupiah
function formatRupiah($angka){
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// --- 1. AMBIL DETAIL RESERVASI & TAGIHAN ---
$query_reservasi = "
    SELECT 
        r.*,
        t.nama_lengkap, t.telepon, 
        k.nomor_kamar, k.tipe_kamar, k.harga_per_malam
    FROM reservasi r
    JOIN tamu t ON r.id_tamu = t.id_tamu
    JOIN kamar k ON r.id_kamar = k.id_kamar
    WHERE r.id_reservasi = ?
";

$stmt_reservasi = $koneksi->prepare($query_reservasi);
$stmt_reservasi->bind_param("i", $id_reservasi);
$stmt_reservasi->execute();
$result_reservasi = $stmt_reservasi->get_result();

if ($result_reservasi->num_rows > 0) {
    $reservasi_data = $result_reservasi->fetch_assoc();
    $in = new DateTime($reservasi_data['tgl_check_in']);
    $out = new DateTime($reservasi_data['tgl_check_out']);
    $lama_menginap = $out->diff($in)->days;

    // --- 2. AMBIL RIWAYAT TRANSAKSI LAYANAN ---
    $query_layanan = "
        SELECT 
            tl.*, l.nama_layanan
        FROM transaksi_layanan tl
        JOIN layanan l ON tl.id_layanan = l.id_layanan
        WHERE tl.id_reservasi = ?
        ORDER BY tl.tanggal_transaksi ASC
    ";
    $stmt_layanan = $koneksi->prepare($query_layanan);
    $stmt_layanan->bind_param("i", $id_reservasi);
    $stmt_layanan->execute();
    $layanan_history = $stmt_layanan->get_result();
    
    // Hitung total Layanan Tambahan
    $total_layanan_tambahan = 0;
    $layanan_history->data_seek(0);
    while($row = $layanan_history->fetch_assoc()) {
        $total_layanan_tambahan += $row['subtotal_layanan'];
    }
    $layanan_history->data_seek(0); // Reset lagi untuk tampilan

} else {
    header("Location: riwayat_pemesanan.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Tagihan Reservasi #<?php echo $id_reservasi; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .detail-box {
            background-color: #ecf0f1;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .tagihan-table, .layanan-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 0.9em;
        }
        .tagihan-table th, .layanan-table th, .tagihan-table td, .layanan-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .tagihan-table th, .layanan-table th {
            background-color: #556080; 
            color: white;
            font-weight: 600;
        }
        .summary-box {
            background-color: #2c3e50;
            color: white;
            padding: 15px;
            margin-top: 20px;
            border-radius: 6px;
            font-size: 1.2em;
            text-align: right;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🧾 Detail Tagihan Reservasi #<?php echo $id_reservasi; ?></h1>
        
        <div class="detail-box">
            <h2>Info Dasar</h2>
            <p><strong>Tamu:</strong> <?php echo htmlspecialchars($reservasi_data['nama_lengkap']); ?></p>
            <p><strong>Kamar:</strong> <?php echo htmlspecialchars($reservasi_data['nomor_kamar']); ?> (<?php echo htmlspecialchars($reservasi_data['tipe_kamar']); ?>)</p>
            <p><strong>Periode:</strong> <?php echo date('d M Y', strtotime($reservasi_data['tgl_check_in'])) . " s/d " . date('d M Y', strtotime($reservasi_data['tgl_check_out'])); ?> (<?php echo $lama_menginap; ?> Malam)</p>
            <p><strong>Status:</strong> <span class="status-badge status-<?php echo str_replace('-', '', $reservasi_data['status_reservasi']); ?>"><?php echo htmlspecialchars($reservasi_data['status_reservasi']); ?></span></p>
        </div>

        <h2>Rincian Biaya Akomodasi</h2>
        <table class="tagihan-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Harga Satuan</th>
                    <th>Jumlah Malam</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Kamar <?php echo htmlspecialchars($reservasi_data['tipe_kamar']); ?></td>
                    <td><?php echo formatRupiah($reservasi_data['harga_per_malam']); ?></td>
                    <td><?php echo $lama_menginap; ?></td>
                    <td>**<?php echo formatRupiah($reservasi_data['subtotal']); ?>**</td>
                </tr>
            </tbody>
        </table>

        <h2>Riwayat Layanan Tambahan</h2>
        <?php if ($layanan_history->num_rows > 0): ?>
            <table class="layanan-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Layanan</th>
                        <th>Harga Satuan</th>
                        <th>Qty</th>
                        <th>Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $layanan_history->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($row['tanggal_transaksi'])); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_layanan']); ?></td>
                            <td><?php echo formatRupiah($row['harga_saat_transaksi']); ?></td>
                            <td><?php echo $row['jumlah']; ?></td>
                            <td>**<?php echo formatRupiah($row['subtotal_layanan']); ?>**</td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" style="text-align: right;">Total Biaya Layanan:</th>
                        <th><?php echo formatRupiah($total_layanan_tambahan); ?></th>
                    </tr>
                </tfoot>
            </table>
        <?php else: ?>
            <div class="message success" style="background-color: #d4edda; color: #155724; border-color: #c3e6cb;">Tidak ada layanan tambahan yang dicatat untuk reservasi ini.</div>
        <?php endif; ?>

        <div class="summary-box">
            <p>Total Akomodasi (Net): <?php echo formatRupiah($reservasi_data['subtotal']); ?></p>
            <p>Total Layanan Tambahan: <?php echo formatRupiah($total_layanan_tambahan); ?></p>
            <p style="border-top: 1px solid white; padding-top: 10px;">Subtotal Bersih: <?php echo formatRupiah($reservasi_data['subtotal'] + $total_layanan_tambahan); ?></p>
            <p>PPN (11%): <?php echo formatRupiah($reservasi_data['ppn_amount']); ?></p>
            <h3 style="margin: 10px 0;">TOTAL TAGIHAN AKHIR: <?php echo formatRupiah($reservasi_data['total_harga']); ?></h3>
        </div>
        
        <div style="margin-top: 20px;">
            <a href="riwayat_pemesanan.php" class="btn-action btn-detail" style="background-color: #34495e;">Kembali ke Riwayat Pemesanan</a>
            <a href="invoice_print.php?id=<?php echo $id_reservasi; ?>" target="_blank" class="btn-print" style="background-color: #c0392b;">Cetak Invoice Terbaru</a>
        </div>
        
    </div>
</body>
</html>