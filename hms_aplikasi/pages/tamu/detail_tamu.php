<?php
// pages/tamu/detail_tamu.php (Detail Tamu + Riwayat Reservasi)

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$id_tamu = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tamu_info = null;
$reservasi_history = null;

if ($id_tamu > 0) {
    // A. Ambil Detail Tamu
    $query_tamu = "SELECT * FROM tamu WHERE id_tamu = ?";
    $stmt_tamu = $koneksi->prepare($query_tamu);
    $stmt_tamu->bind_param("i", $id_tamu);
    $stmt_tamu->execute();
    $result_tamu = $stmt_tamu->get_result();
    $tamu_info = $result_tamu->fetch_assoc();

    // B. Ambil Riwayat Reservasi Tamu
    $query_reservasi = "
        SELECT 
            r.id_reservasi, r.tgl_reservasi, r.tgl_check_in, r.tgl_check_out, 
            r.total_harga, r.status_reservasi,
            k.nomor_kamar, k.tipe_kamar
        FROM reservasi r
        JOIN kamar k ON r.id_kamar = k.id_kamar
        WHERE r.id_tamu = ?
        ORDER BY r.tgl_reservasi DESC
    ";
    $stmt_reservasi = $koneksi->prepare($query_reservasi);
    $stmt_reservasi->bind_param("i", $id_tamu);
    $stmt_reservasi->execute();
    $reservasi_history = $stmt_reservasi->get_result();
}

if (!$tamu_info) {
    // Redirect jika tamu tidak ditemukan
    header("Location: data_tamu.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Tamu <?php echo $tamu_info['nama_lengkap']; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .profile-box {
            background-color: #ecf0f1;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            gap: 40px;
        }
        .profile-detail { flex: 1; }
        .profile-detail p { margin-bottom: 8px; font-size: 1.1em; }
        .profile-detail strong { display: inline-block; width: 100px; color: #34495e; }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        .history-table th, .history-table td {
            border: 1px solid #ddd;
            padding: 10px 8px;
            text-align: left;
            font-size: 0.9em;
        }
        .history-table th { background-color: #556080; color: white; }
        
        .btn-print {
            background-color: #c0392b; /* Merah untuk Print */
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .btn-print:hover { background-color: #e74c3c; }
        
        /* Style untuk status badge (sama seperti riwayat_pemesanan.php) */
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
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>👤 Detail Profil Tamu: <?php echo htmlspecialchars($tamu_info['nama_lengkap']); ?></h1>
        
        <div class="profile-box">
            <div class="profile-detail">
                <h2>Informasi Kontak</h2>
                <p><strong>Nama:</strong> <?php echo htmlspecialchars($tamu_info['nama_lengkap']); ?></p>
                <p><strong>ID Card:</strong> <?php echo htmlspecialchars($tamu_info['id_card']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($tamu_info['email']); ?></p>
                <p><strong>Telepon:</strong> <?php echo htmlspecialchars($tamu_info['telepon']); ?></p>
            </div>
            <div class="profile-detail">
                <h2>Alamat Tinggal</h2>
                <p><?php echo nl2br(htmlspecialchars($tamu_info['alamat'] ?: '- Alamat tidak diisi -')); ?></p>
            </div>
        </div>

        <h2>Histori Reservasi</h2>
        <?php if ($reservasi_history->num_rows > 0): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>ID Reservasi</th>
                        <th>Kamar</th>
                        <th>Periode</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $reservasi_history->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_reservasi']; ?></td>
                            <td><?php echo htmlspecialchars($row['nomor_kamar'] . ' (' . $row['tipe_kamar']) . ')'; ?></td>
                            <td><?php echo date('d M Y', strtotime($row['tgl_check_in'])) . ' - ' . date('d M Y', strtotime($row['tgl_check_out'])); ?></td>
                            <td>**<?php echo 'Rp ' . number_format($row['total_harga'], 0, ',', '.'); ?>**</td>
                            <td>
                                <span class="status-badge status-<?php echo str_replace('-', '', $row['status_reservasi']); ?>">
                                    <?php echo htmlspecialchars($row['status_reservasi']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="../reservasi/invoice_print.php?id=<?php echo $row['id_reservasi']; ?>" 
                                   target="_blank" 
                                   class="btn-print">
                                    Cetak Invoice
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message error">Tamu ini belum memiliki riwayat reservasi.</div>
        <?php endif; ?>
    </div>
</body>
</html>