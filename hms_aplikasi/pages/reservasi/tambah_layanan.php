<?php
// File: hms_aplikasi/pages/reservasi/tambah_layanan.php (FINAL FIX SEMUA)

session_start();
// Pastikan path koneksi benar
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    // Sesuaikan BASE_URL Anda jika perlu
    // Diasumsikan BASE_URL didefinisikan di koneksi.php
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

$message = '';
$message_type = '';
$reservasi_info = null;

// ID yang ditangkap adalah id_booking dari tabel booking (diasumsikan parameter URL adalah id_reservasi)
$id_reservasi = (int)($_GET['id_reservasi'] ?? 0); 

if ($id_reservasi <= 0) {
    $message = "ID Reservasi tidak valid atau tidak ditemukan."; 
    $message_type = 'error';
} else {
    // ----------------------------------------------------
    // 1. Ambil Detail Reservasi
    // ----------------------------------------------------
    $stmt_detail = $koneksi->prepare("
        SELECT 
            r.id_booking, r.tgl_check_in, r.tgl_check_out, 
            r.status_booking, 
            t.nama_lengkap, 
            k.nomor_kamar,
            r.total_harga /* Kolom FIX */
        FROM booking r /* Tabel FIX */
        LEFT JOIN tamu t ON r.id_tamu = t.id_tamu 
        LEFT JOIN kamar k ON r.id_kamar = k.id_kamar
        WHERE r.id_booking = ? /* Kolom FIX */
    ");
    
    if (!$stmt_detail) {
        $message = "SQL Error saat prepare detail: " . $koneksi->error;
        $message_type = 'error';
    } else {
        $stmt_detail->bind_param("i", $id_reservasi);
        $stmt_detail->execute();
        $result_detail = $stmt_detail->get_result();
    
        if ($result_detail->num_rows > 0) {
            $reservasi_info = $result_detail->fetch_assoc();
            
            // LOGIKA FIX: Tambahkan status 'occupied' sebagai status yang aktif
            $aktif_status = ['checkedin', 'pending', 'occupied'];
            $current_status = strtolower($reservasi_info['status_booking']);

            if (!in_array($current_status, $aktif_status)) {
                $message = "Layanan hanya dapat ditambahkan pada reservasi yang aktif (Pending/Checkedin/Occupied). Status saat ini: " . $reservasi_info['status_booking'];
                $message_type = 'warning';
            }

        } else {
            $message = "Detail Reservasi tidak ditemukan.";
            $message_type = 'error';
        }
        $stmt_detail->close();
    }


    // ----------------------------------------------------
    // 2. Ambil Daftar Layanan Tersedia (dari tabel layanan)
    // ----------------------------------------------------
    $query_layanan = "SELECT id_layanan, nama_layanan, harga_layanan AS harga FROM layanan ORDER BY nama_layanan";
    $data_layanan = $koneksi->query($query_layanan);

    // ----------------------------------------------------
    // 3. Query untuk Ambil Layanan yang Sudah Ditambahkan (akan dieksekusi setelah CRUD)
    // ----------------------------------------------------
    $query_layanan_res = "
        SELECT 
            lr.id_layanan_reservasi, lr.jumlah, lr.subtotal, 
            l.nama_layanan, 
            l.harga_layanan 
        FROM layanan_reservasi lr 
        JOIN layanan l ON lr.id_layanan = l.id_layanan
        WHERE lr.id_reservasi = ?
    ";
}


// --- LOGIKA POST: MENAMBAH LAYANAN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_layanan') {
    if ($id_reservasi <= 0 || !$reservasi_info) {
        $message = "Gagal menambahkan layanan. ID Reservasi hilang atau tidak valid.";
        $message_type = 'error';
        goto skip_post_logic; 
    }

    $id_layanan = (int)$_POST['id_layanan'];
    $jumlah = (int)$_POST['jumlah'];
    // Ambil tanggal layanan dari form
    $tanggal_layanan = $_POST['tanggal_layanan'] ?? date('Y-m-d'); 
    
    $stmt_harga = $koneksi->prepare("SELECT harga_layanan AS harga FROM layanan WHERE id_layanan = ?");
    $stmt_harga->bind_param("i", $id_layanan);
    $stmt_harga->execute();
    $result_harga = $stmt_harga->get_result();
    $harga_master_row = $result_harga->fetch_assoc();
    $harga_satuan = $harga_master_row['harga'] ?? 0;
    $stmt_harga->close();
    
    $subtotal_layanan = $harga_satuan * $jumlah; 

    if ($harga_satuan > 0 && $jumlah > 0) {
        $stmt_insert = $koneksi->prepare("
            INSERT INTO layanan_reservasi (id_reservasi, id_layanan, jumlah, subtotal, tanggal_layanan) 
            VALUES (?, ?, ?, ?, ?) 
        ");
        // FIX: Menggunakan 's' untuk string tanggal
        $stmt_insert->bind_param("iiids", $id_reservasi, $id_layanan, $jumlah, $subtotal_layanan, $tanggal_layanan); 
        
        if ($stmt_insert->execute()) {
            $message = "Layanan berhasil ditambahkan!";
            $message_type = 'success';
            // Redirect untuk menghilangkan data POST (Pencegahan double submit)
            header("Location: tambah_layanan.php?id_reservasi=" . $id_reservasi . "&status=success&msg=" . urlencode($message));
            exit;
        } else {
            $message = "Gagal menambahkan layanan: " . $koneksi->error;
            $message_type = 'error';
        }
        $stmt_insert->close();
    } else {
        $message = "Data layanan atau jumlah tidak valid.";
        $message_type = 'error';
    }
}
skip_post_logic: 

// --- LOGIKA GET: HAPUS LAYANAN ---
if (isset($_GET['action']) && $_GET['action'] == 'delete_layanan' && isset($_GET['id_detail'])) {
    $id_detail = (int)$_GET['id_detail'];

    // Pastikan ID reservasi sesuai untuk keamanan
    $stmt_delete = $koneksi->prepare("DELETE FROM layanan_reservasi WHERE id_layanan_reservasi = ? AND id_reservasi = ?");
    $stmt_delete->bind_param("ii", $id_detail, $id_reservasi);

    if ($stmt_delete->execute()) {
        $message = "Layanan berhasil dihapus.";
        $message_type = 'success';
    } else {
        $message = "Gagal menghapus layanan: " . $koneksi->error;
        $message_type = 'error';
    }
    $stmt_delete->close();
    
    // Redirect setelah DELETE
    header("Location: tambah_layanan.php?id_reservasi=" . $id_reservasi . "&status=" . urlencode($message_type) . "&msg=" . urlencode($message));
    exit;
}

// Setelah LOGIKA POST/DELETE, kita harus ambil ulang data layanan res:
$data_layanan_res = false;
if ($id_reservasi > 0 && $reservasi_info) {
    $stmt_layanan_res_after_action = $koneksi->prepare($query_layanan_res);
    // Pastikan $query_layanan_res sudah diset di atas
    if ($stmt_layanan_res_after_action) {
        $stmt_layanan_res_after_action->bind_param("i", $id_reservasi);
        $stmt_layanan_res_after_action->execute();
        $data_layanan_res = $stmt_layanan_res_after_action->get_result();
        $stmt_layanan_res_after_action->close();
    } 
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Layanan | Reservasi #<?php echo $id_reservasi; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* --- STYLING TAMBAHAN UNTUK TAMPILAN YANG LEBIH BAIK --- */
        .detail-card { 
            background: #f8f8f8; 
            padding: 15px; 
            border-radius: 8px;
            margin-bottom: 25px; 
            border-left: 5px solid #3498db;
            display: flex;
            gap: 30px;
        }
        .detail-card p {
            margin: 0;
            font-size: 0.95em;
        }
        .detail-card strong { color: #2c3e50; font-weight: 600; }
        .grid-container { 
            display: grid; 
            grid-template-columns: 1fr 2.5fr; 
            gap: 30px;
        }
        .form-layanan-box, .list-layanan-box {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
        
        .list-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .list-table th, .list-table td { 
            padding: 12px; 
            border-bottom: 1px solid #ddd;
            text-align: left;
            font-size: 0.95em;
        }
        .list-table th {
            background-color: #ecf0f1;
            font-weight: 600;
            color: #2c3e50;
        }
        .list-table tfoot th {
            background-color: #34495e;
            color: white;
            font-size: 1.1em;
        }
        
        /* Styling untuk alert */
        .message { padding: 12px; margin-bottom: 20px; border-radius: 5px; font-weight: bold; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        
        .status-badge { padding: 3px 8px; border-radius: 3px; font-size: 0.9em; font-weight: 600; }
        .status-badge.status-checkedin, .status-badge.status-occupied { background-color: #4CAF50; color: white; }
        .status-badge.status-pending { background-color: #FFC107; color: #333; }
        .status-badge.status-checked-out { background-color: #7f8c8d; color: white; } /* Jika ada status checked-out */


        /* Styling Form */
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .form-group select, .form-group input[type="number"], .form-group input[type="date"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .btn-submit {
            background-color: #2ecc71;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
        }
        .btn-action {
             padding: 5px 8px; 
             font-size: 0.8em; 
             text-decoration: none; 
             border-radius: 4px; 
             color: white; 
             display: inline-block;
        }
        .btn-cancel {
             background-color: #e74c3c;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🍽️ Tambah Layanan Reservasi #<?php echo $id_reservasi; ?></h1>

        <?php 
        // Tampilkan pesan
        $display_msg = $_GET['msg'] ?? $message;
        $display_type = $_GET['status'] ?? $message_type;
        
        if ($display_msg): 
        ?>
            <div class="message <?php echo $display_type; ?>">
                <?php echo htmlspecialchars($display_msg); ?>
            </div>
        <?php endif; ?>

        <?php 
        if ($reservasi_info && $id_reservasi > 0): 
            $status_reservasi_display = htmlspecialchars($reservasi_info['status_booking']);
            
            // LOGIKA FIX: Ulangi pengecekan status yang diizinkan untuk form
            $current_status_lower = strtolower($reservasi_info['status_booking']);
            $can_add_layanan = ($current_status_lower == 'checkedin' || $current_status_lower == 'pending' || $current_status_lower == 'occupied');
        ?>
            <div class="detail-card">
                <p><strong>Tamu:</strong> <?php echo htmlspecialchars($reservasi_info['nama_lengkap'] ?? 'N/A (Data Tamu Kosong)'); ?></p>
                <p><strong>Kamar:</strong> <?php echo htmlspecialchars($reservasi_info['nomor_kamar'] ?? 'Belum Dialokasikan'); ?></p>
                <p><strong>Status:</strong> <span class="status-badge status-<?php echo str_replace(' ', '-', $current_status_lower); ?>"><?php echo $status_reservasi_display; ?></span></p>
            </div>
            
            <div class="grid-container">
                
                <div class="form-layanan-box">
                    <h2>Tambah Layanan Baru</h2>
                    <hr style="border: 0; border-top: 1px solid #eee; margin-bottom: 15px;">
                    <?php if ($can_add_layanan): ?>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add_layanan">

                            <div class="form-group">
                                <label for="id_layanan">Pilih Layanan:</label>
                                <select id="id_layanan" name="id_layanan" required>
                                    <option value="">-- Pilih Layanan --</option>
                                    <?php 
                                    if ($data_layanan) $data_layanan->data_seek(0);
                                    if ($data_layanan && $data_layanan->num_rows > 0): ?>
                                        <?php while($layanan = $data_layanan->fetch_assoc()): ?>
                                            <option value="<?php echo $layanan['id_layanan']; ?>" data-harga="<?php echo $layanan['harga']; ?>">
                                                <?php echo htmlspecialchars($layanan['nama_layanan'] . ' (Rp ' . number_format($layanan['harga'], 0, ',', '.') . ')'); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="jumlah">Jumlah:</label>
                                <input type="number" id="jumlah" name="jumlah" value="1" min="1" required>
                            </div>

                            <div class="form-group">
                                <label for="tanggal_layanan">Tanggal Layanan Diberikan:</label>
                                <input type="date" id="tanggal_layanan" name="tanggal_layanan" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <button type="submit" class="btn-submit">
                                <i class="fa fa-plus-circle"></i> Tambah Layanan
                            </button>
                        </form>
                    <?php else: ?>
                        <p style="color: #e74c3c; padding: 15px; border: 1px dashed #e74c3c; border-radius: 4px;">
                            **Penambahan Layanan ditutup.** Reservasi tidak dalam status aktif.
                        </p>
                    <?php endif; ?>
                </div>

                <div class="list-layanan-box">
                    <h2>Daftar Layanan pada Reservasi</h2>
                    <hr style="border: 0; border-top: 1px solid #eee; margin-bottom: 15px;">
                    
                    <?php if ($data_layanan_res && $data_layanan_res->num_rows > 0): ?>
                        <table class="list-table">
                            <thead>
                                <tr>
                                    <th>Layanan</th>
                                    <th>Jumlah</th>
                                    <th style="text-align: right;">Harga Satuan</th>
                                    <th style="text-align: right;">Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $grand_total_layanan = 0; ?>
                                <?php while($item = $data_layanan_res->fetch_assoc()): ?>
                                    <?php 
                                         $subtotal = $item['subtotal'];
                                         $harga_satuan_master = $item['harga_layanan'];
                                         $grand_total_layanan += $subtotal;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['nama_layanan']); ?></td>
                                        <td><?php echo $item['jumlah']; ?></td>
                                        <td style="text-align: right;">Rp <?php echo number_format($harga_satuan_master, 0, ',', '.'); ?></td>
                                        <td style="text-align: right;">**Rp <?php echo number_format($subtotal, 0, ',', '.'); ?>**</td>
                                        <td>
                                            <?php if ($can_add_layanan): ?>
                                                <a href="?action=delete_layanan&id_detail=<?php echo $item['id_layanan_reservasi']; ?>&id_reservasi=<?php echo $id_reservasi; ?>" 
                                                     onclick="return confirm('Yakin hapus layanan ini?');" 
                                                     class="btn-action btn-cancel">
                                                     <i class="fa fa-trash"></i> Hapus
                                                </a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" style="text-align: right;">Total Biaya Layanan:</th>
                                    <th style="text-align: right;">**Rp <?php echo number_format($grand_total_layanan, 0, ',', '.'); ?>**</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                        <br>
                        <p style="text-align: right; margin-top: 20px;">
                            <a href="daftar_reservasi.php?status=checkedin" class="btn-action" style="background-color: #7f8c8d; width: auto;">
                                <i class="fa fa-arrow-left"></i> Kembali ke Daftar Reservasi
                            </a>
                            <a href="checkout.php?id_reservasi=<?php echo $id_reservasi; ?>" class="btn-action" style="background-color: #3498db; width: auto;">
                                <i class="fa fa-credit-card"></i> Lanjut ke Checkout
                            </a>
                        </p>
                    <?php else: ?>
                        <p style="padding: 15px; background-color: #f7f7f7; border-radius: 4px;">Belum ada layanan tambahan untuk reservasi ini.</p>
                        <p style="text-align: right; margin-top: 20px;">
                            <a href="daftar_reservasi.php?status=checkedin" class="btn-action" style="background-color: #7f8c8d; width: auto;">
                                <i class="fa fa-arrow-left"></i> Kembali ke Daftar Reservasi
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <p style="color: #e74c3c; font-weight: bold; margin-top: 20px; padding: 20px; border: 1px solid #e74c3c; border-radius: 8px;">
                <i class="fa fa-warning"></i> Tidak dapat memproses layanan karena data reservasi tidak valid atau tidak ditemukan di database.
            </p>
            <p><a href="daftar_reservasi.php" style="color: #3498db;">Kembali ke Daftar Reservasi</a></p>
        <?php endif; ?>
    </div>
</body>
</html>