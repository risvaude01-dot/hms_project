<?php
// pages/reservasi/daftar_reservasi.php (Check-in/Check-out Center)

session_start();
include '../../koneksi.php'; // Sesuaikan path jika koneksi.php bukan di root folder

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// ----------------------------------------------------
// 1. LOGIKA STATUS & FILTER
// ----------------------------------------------------
$filter_status = $_GET['status'] ?? 'all';
$query_where = "";
$page_title = "Daftar Semua Reservasi";

if ($filter_status == 'checkin') {
    $query_where = "WHERE status_reservasi = 'Reserved' AND tgl_check_in = CURDATE()";
    $page_title = "Reservasi Hari Ini (Siap Check-in)";
} elseif ($filter_status == 'checkout') {
    $query_where = "WHERE status_reservasi = 'Checked-in' AND tgl_check_out = CURDATE()";
    $page_title = "Tamu Hari Ini (Siap Check-out)";
} elseif ($filter_status == 'reserved') {
    $query_where = "WHERE status_reservasi = 'Reserved' AND tgl_check_in > CURDATE()";
    $page_title = "Reservasi Mendatang";
}

$sql = "SELECT 
            r.id_reservasi, r.nama_tamu, r.tgl_check_in, r.tgl_check_out, r.total_harga, r.status_reservasi, 
            k.no_kamar, tk.nama_tipe
        FROM reservasi r
        LEFT JOIN kamar k ON r.id_kamar = k.id_kamar
        LEFT JOIN tipe_kamar tk ON k.id_tipe_kamar = tk.id_tipe_kamar
        {$query_where}
        ORDER BY r.tgl_check_in ASC";

$result = $koneksi->query($sql);

// ----------------------------------------------------
// 2. LOGIKA PROSES CHECK-IN/CHECK-OUT
// ----------------------------------------------------
if (isset($_POST['action'])) {
    $id_reservasi = $_POST['id_reservasi'];
    $kamar_id = $_POST['id_kamar_reservasi']; // Asumsi Anda menyimpan ID kamar di form
    
    if ($_POST['action'] == 'checkin') {
        $new_status = 'Checked-in';
        $kamar_status = 'Occupied';
        $message_text = "Check-in berhasil! Tamu sudah menempati kamar.";
    } elseif ($_POST['action'] == 'checkout') {
        $new_status = 'Checked-out';
        $kamar_status = 'Cleaning'; // Kamar perlu dibersihkan setelah Check-out
        $message_text = "Check-out berhasil! Kamar dialihkan ke Housekeeping.";
    }

    $koneksi->begin_transaction();
    try {
        // 1. Update status reservasi
        $stmt_r = $koneksi->prepare("UPDATE reservasi SET status_reservasi = ? WHERE id_reservasi = ?");
        $stmt_r->bind_param("si", $new_status, $id_reservasi);
        $stmt_r->execute();

        // 2. Update status kamar
        $stmt_k = $koneksi->prepare("UPDATE kamar SET status_kamar = ? WHERE id_kamar = (SELECT id_kamar FROM reservasi WHERE id_reservasi = ?)");
        $stmt_k->bind_param("si", $kamar_status, $id_reservasi);
        $stmt_k->execute();

        $koneksi->commit();
        $_SESSION['message'] = ['success' => $message_text];
    } catch (Exception $e) {
        $koneksi->rollback();
        $_SESSION['message'] = ['error' => "Transaksi Gagal: " . $e->getMessage()];
    }
    header("Location: daftar_reservasi.php?status=" . $filter_status);
    exit;
}

// Ambil dan hapus message session
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* Styling Khusus Halaman Reservasi */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }
        .header-section h1 {
            color: #2c3e50;
            font-weight: 300;
            font-size: 2em;
        }
        .filter-nav a {
            padding: 8px 15px;
            margin-right: 5px;
            border-radius: 5px;
            transition: all 0.3s;
            font-weight: 600;
        }
        .filter-nav a.active {
            background-color: #b38b4d;
            color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }
        .filter-nav a:not(.active) {
            background-color: #f0f0f0;
            color: #2c3e50;
        }
        .action-button {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.3s;
        }
        .btn-checkin-table { background-color: #16a085; color: white; }
        .btn-checkout-table { background-color: #c0392b; color: white; }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 700;
            color: white;
        }
        .status-Reserved { background-color: #b38b4d; }
        .status-Checked-in { background-color: #16a085; }
        .status-Checked-out { background-color: #2c3e50; }
        .status-Cancelled { background-color: #c0392b; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php if ($message): ?>
            <div class="message <?php echo key($message); ?>">
                <?php echo reset($message); ?>
            </div>
        <?php endif; ?>

        <div class="header-section">
            <h1><?php echo htmlspecialchars($page_title); ?></h1>
            <div class="filter-nav">
                <a href="daftar_reservasi.php?status=all" class="<?php echo $filter_status == 'all' ? 'active' : ''; ?>">Semua</a>
                <a href="daftar_reservasi.php?status=checkin" class="<?php echo $filter_status == 'checkin' ? 'active' : ''; ?>">Siap Check-in</a>
                <a href="daftar_reservasi.php?status=checkout" class="<?php echo $filter_status == 'checkout' ? 'active' : ''; ?>">Siap Check-out</a>
                <a href="daftar_reservasi.php?status=reserved" class="<?php echo $filter_status == 'reserved' ? 'active' : ''; ?>">Mendatang</a>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Tamu</th>
                    <th>Tipe Kamar</th>
                    <th>No. Kamar</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Total Biaya</th>
                    <th>Status</th>
                    <th style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_reservasi']; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_tamu']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_tipe'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['no_kamar'] ?? '-'); ?></td>
                            <td><?php echo date('d M Y', strtotime($row['tgl_check_in'])); ?></td>
                            <td><?php echo date('d M Y', strtotime($row['tgl_check_out'])); ?></td>
                            <td>Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo str_replace('-', '', $row['status_reservasi']); ?>">
                                    <?php echo htmlspecialchars($row['status_reservasi']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($row['status_reservasi'] == 'Reserved'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Konfirmasi Check-in tamu <?php echo htmlspecialchars($row['nama_tamu']); ?>?');">
                                        <input type="hidden" name="action" value="checkin">
                                        <input type="hidden" name="id_reservasi" value="<?php echo $row['id_reservasi']; ?>">
                                        <button type="submit" class="action-button btn-checkin-table">Check-in</button>
                                    </form>
                                <?php elseif ($row['status_reservasi'] == 'Checked-in'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Konfirmasi Check-out tamu <?php echo htmlspecialchars($row['nama_tamu']); ?>?');">
                                        <input type="hidden" name="action" value="checkout">
                                        <input type="hidden" name="id_reservasi" value="<?php echo $row['id_reservasi']; ?>">
                                        <button type="submit" class="action-button btn-checkout-table">Check-out</button>
                                    </form>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 20px;">
                            Tidak ada data reservasi yang sesuai dengan filter **<?php echo htmlspecialchars($page_title); ?>** saat ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php include '../../includes/footer.php'; ?>

</body>
</html>