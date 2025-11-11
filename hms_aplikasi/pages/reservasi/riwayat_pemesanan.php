<?php
// pages/reservasi/riwayat_pemesanan.php (Master List Reservasi)

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$message = '';
$message_type = '';

// --- LOGIKA AKSI (Pembatalan Reservasi) ---
if (isset($_GET['action']) && $_GET['action'] == 'batal' && isset($_GET['id'])) {
    $id_reservasi = (int)$_GET['id'];
    
    // Ambil id_kamar yang dibooking
    $stmt_kamar_id = $koneksi->prepare("SELECT id_kamar FROM reservasi WHERE id_reservasi = ? AND status_reservasi = 'Dikonfirmasi'");
    $stmt_kamar_id->bind_param("i", $id_reservasi);
    $stmt_kamar_id->execute();
    $result_kamar_id = $stmt_kamar_id->get_result();
    
    if ($result_kamar_id->num_rows > 0) {
        $id_kamar = $result_kamar_id->fetch_assoc()['id_kamar'];
        
        $koneksi->begin_transaction();
        try {
            // 1. Update status reservasi menjadi Dibatalkan
            $query_reservasi = "UPDATE reservasi SET status_reservasi = 'Dibatalkan' WHERE id_reservasi = ?";
            $stmt_reservasi = $koneksi->prepare($query_reservasi);
            $stmt_reservasi->bind_param("i", $id_reservasi);
            $stmt_reservasi->execute();
            
            // 2. Update status kamar menjadi 'Kosong'
            $query_kamar = "UPDATE kamar SET status = 'Kosong' WHERE id_kamar = ?";
            $stmt_kamar = $koneksi->prepare($query_kamar);
            $stmt_kamar->bind_param("i", $id_kamar);
            $stmt_kamar->execute();

            $koneksi->commit();
            $message = "Reservasi berhasil dibatalkan dan kamar telah dikosongkan.";
            $message_type = 'success';

        } catch (Exception $e) {
            $koneksi->rollback();
            $message = "Gagal membatalkan reservasi: " . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        $message = "Reservasi tidak ditemukan atau tidak dapat dibatalkan (sudah Check-in/out).";
        $message_type = 'error';
    }
}


// --- FUNGSI MENGAMBIL SEMUA DATA RESERVASI LENGKAP ---
$query_reservasi = "
    SELECT 
        r.id_reservasi, r.tgl_reservasi, r.tgl_check_in, r.tgl_check_out, 
        r.subtotal, r.ppn_amount, r.total_harga, r.status_reservasi,
        t.nama_lengkap, t.email, 
        k.nomor_kamar, k.tipe_kamar
    FROM reservasi r
    JOIN tamu t ON r.id_tamu = t.id_tamu
    JOIN kamar k ON r.id_kamar = k.id_kamar
    ORDER BY r.tgl_reservasi DESC
";

$data_reservasi = $koneksi->query($query_reservasi);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>1. Riwayat Pemesanan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .reservasi-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 0.9em;
        }
        .reservasi-table th, .reservasi-table td {
            border: 1px solid #ddd;
            padding: 10px 8px;
            text-align: left;
        }
        .reservasi-table th {
            background-color: #3498db;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
        }
        .reservasi-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .reservasi-table tr:hover {
            background-color: #ddd;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.8em;
            color: white;
            display: inline-block;
        }
        .status-Dikonfirmasi { background-color: #f39c12; }
        .status-Check-in { background-color: #2ecc71; }
        .status-Check-out { background-color: #3498db; }
        .status-Dibatalkan { background-color: #e74c3c; }
        
        .btn-action {
            padding: 5px 8px;
            border-radius: 4px;
            text-decoration: none;
            color: white;
            font-size: 0.8em;
            margin-right: 5px;
            transition: opacity 0.3s;
        }
        .btn-batal { background-color: #e74c3c; }
        .btn-batal:hover { opacity: 0.8; }
        .btn-detail { background-color: #34495e; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>📊 Riwayat & Arsip Semua Pemesanan</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>" style="padding: 10px; margin-bottom: 20px; border: 1px solid; background: <?php echo ($message_type == 'success' ? '#d4edda; color: #155724; border-color: #c3e6cb;' : '#f8d7da; color: #721c24; border-color: #f5c6cb;'); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($data_reservasi->num_rows > 0): ?>
            <table class="reservasi-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tgl Reservasi</th>
                        <th>Tamu</th>
                        <th>Kamar</th>
                        <th>Check In/Out</th>
                        <th>Subtotal</th>
                        <th>PPN (11%)</th>
                        <th>Total Akhir</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $data_reservasi->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_reservasi']; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($row['tgl_reservasi'])); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($row['nomor_kamar'] . ' (' . $row['tipe_kamar']) . ')'; ?></td>
                            <td>
                                Masuk: <?php echo date('d/m', strtotime($row['tgl_check_in'])); ?><br>
                                Keluar: <?php echo date('d/m/Y', strtotime($row['tgl_check_out'])); ?>
                            </td>
                            <td><?php echo 'Rp ' . number_format($row['subtotal'], 0, ',', '.'); ?></td>
                            <td><?php echo 'Rp ' . number_format($row['ppn_amount'], 0, ',', '.'); ?></td>
                            <td>**<?php echo 'Rp ' . number_format($row['total_harga'], 0, ',', '.'); ?>**</td>
                            <td>
                                <span class="status-badge status-<?php echo str_replace('-', '', $row['status_reservasi']); ?>">
                                    <?php echo htmlspecialchars($row['status_reservasi']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="#" class="btn-action btn-detail" title="Lihat detail lengkap">Detail</a>
                                
                                <?php if ($row['status_reservasi'] == 'Dikonfirmasi'): ?>
                                    <a href="riwayat_pemesanan.php?action=batal&id=<?php echo $row['id_reservasi']; ?>" 
                                       class="btn-action btn-batal"
                                       onclick="return confirm('Yakin ingin membatalkan reservasi <?php echo $row['id_reservasi']; ?>?');">
                                        Batal
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message error">Belum ada data reservasi yang tercatat.</div>
        <?php endif; ?>
    </div>
</body>
</html>