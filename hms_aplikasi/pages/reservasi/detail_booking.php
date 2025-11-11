<?php
// File: hms_aplikasi/pages/reservasi/detail_booking.php 
session_start();
// Pastikan path ke koneksi.php sudah benar
include '../../koneksi.php'; 

// Cek sesi login
if (!isset($_SESSION['jabatan'])) {
    // Asumsi BASE_URL didefinisikan di koneksi.php
    $base_url = defined('BASE_URL') ? BASE_URL : '/';
    header("Location: " . $base_url . "login.php"); 
    exit;
}

// 1. Ambil ID Reservasi dari URL
$id_res = $_GET['id'] ?? die("<div class='main-content' style='padding: 20px;'><h1>ID Reservasi tidak ditemukan.</h1></div>");

// 2. Query untuk mendapatkan detail reservasi
$sql = "
    SELECT 
        r.*, 
        t.nama_lengkap AS nama_tamu, 
        t.email AS email_tamu,
        t.telepon AS telp_tamu,
        k.nomor_kamar,
        tk.nama_tipe AS nama_tipe_kamar 
    FROM booking r 
    JOIN tamu t ON r.id_tamu = t.id_tamu
    LEFT JOIN kamar k ON r.id_kamar = k.id_kamar
    LEFT JOIN tipe_kamar tk ON tk.id_tipe = COALESCE(r.id_tipe_kamar, k.id_tipe_kamar)
    WHERE r.id_booking = ?
";
$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    die("Error prepare query: " . $koneksi->error);
}

$stmt->bind_param("i", $id_res);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("<div class='main-content' style='padding: 20px;'><h1>Data Reservasi #{$id_res} tidak ditemukan.</h1></div>");
}

$data = $result->fetch_assoc();

// Variabel utama yang dibutuhkan:
$status = strtolower($data['status_booking']); // 'pending', 'allocated', 'checkedin', etc.
$id_k = $data['id_kamar']; // id_kamar (bisa NULL)
$path_layanan = BASE_URL . 'pages/reservasi/'; 

// Logika tampilan kamar
$room_info_display = $data['nomor_kamar'] ? 
    "**Room " . htmlspecialchars($data['nomor_kamar']) . "**" : 
    "*(Belum Dialokasikan)*";
$tipe_kamar_display = htmlspecialchars($data['nama_tipe_kamar']);

// =========================================================
// 3. AMBIL DETAIL LAYANAN RESERVASI & HITUNG TOTAL (FINAL FIX)
// =========================================================
$total_biaya_layanan = 0;
$data_layanan = [];

$sql_layanan = "
    SELECT 
        lr.id_layanan_reservasi,
        lr.keterangan,         
        lr.jumlah,             
        lr.subtotal,
        l.harga_layanan AS harga_satuan, -- DIPERBAIKI: Menggunakan 'harga_layanan'
        l.nama_layanan           
    FROM layanan_reservasi lr
    JOIN layanan l ON lr.id_layanan = l.id_layanan 
    WHERE lr.id_reservasi = ?
    ORDER BY lr.id_layanan_reservasi DESC
";
$stmt_layanan = $koneksi->prepare($sql_layanan);

if ($stmt_layanan) {
    $stmt_layanan->bind_param("i", $id_res);
    $stmt_layanan->execute();
    $result_layanan = $stmt_layanan->get_result();

    while ($row_layanan = $result_layanan->fetch_assoc()) {
        $data_layanan[] = $row_layanan;
        $total_biaya_layanan += $row_layanan['subtotal'];
    }
    $stmt_layanan->close();
} else {
    // Tampilkan error jika ada masalah lain
    die("Query Error Layanan: " . $koneksi->error); 
}

$grand_total = $data['total_harga'] + $total_biaya_layanan;


// 4. CSS Tambahan (dibuat inline di tag <style> untuk memudahkan)
?>
<style>
    /* CSS yang sudah ada */
    .main-content { padding-top: 20px; }
    h1 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; font-weight: 400; color: #2c3e50; }
    
    .card-detail { 
        background: white; 
        border-radius: 10px; 
        box-shadow: 0 4px 20px rgba(0,0,0,0.08); 
        overflow: hidden; 
        margin-bottom: 20px;
    }

    .header-detail {
        background-color: #f39c12;
        color: white;
        padding: 15px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .header-detail h2 {
        margin: 0;
        font-size: 1.5em;
    }

    /* Status Badge Styling */
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: 700;
        display: inline-block;
        font-size: 0.85em;
        text-transform: uppercase;
    }
    .status-pending { background-color: #fff3cd; color: #856404; }
    .status-allocated { background-color: #e0f7fa; color: #00796b; }
    .status-checkedin { background-color: #d4edda; color: #155724; }
    .status-checkedout { background-color: #d1ecf1; color: #0c5460; } 
    .status-cancelled { background-color: #f8d7da; color: #721c24; }

    .detail-content {
        padding: 25px;
    }
    .detail-section {
        display: flex;
        margin-bottom: 20px;
        border-bottom: 1px solid #eee;
        padding-bottom: 15px;
    }
    .detail-section:last-child {
        border-bottom: none;
        padding-bottom: 0;
        margin-bottom: 0;
    }

    .detail-group {
        flex: 1;
        padding-right: 30px;
    }
    .detail-item {
        margin-bottom: 15px;
    }
    .detail-item strong { 
        display: block; 
        color: #7f8c8d; 
        font-size: 0.85em; 
        margin-bottom: 3px; 
    }
    .detail-item span { 
        font-size: 1.05em; 
        font-weight: 600; 
        color: #34495e; 
    }

    /* Action Button Styling */
    .action-container { 
        padding: 15px 25px; 
        border-top: 1px solid #eee;
        display: flex; 
        gap: 10px; 
        justify-content: flex-end; 
    }
    .btn-action { 
        padding: 10px 15px; 
        border: none; 
        border-radius: 4px; 
        text-decoration: none; 
        font-weight: 600;
        transition: background-color 0.2s;
        font-size: 0.9em;
        display: inline-flex;
        align-items: center;
    }
    .btn-action i { margin-right: 5px; }
    .btn-checkin { background-color: #16a085; color: white; }
    .btn-checkout { background-color: #c0392b; color: white; }
    .btn-cancel { background-color: #e74c3c; color: white; }
    .btn-alokasi { background-color: #3498db; color: white; }
    .btn-default { background-color: #555; color: white; }
    .btn-layanan { background-color: #f0f0f0; color: #555; border: 1px solid #ccc; }
    .btn-invoice { background-color: #f0f0f0; color: #555; border: 1px solid #ccc; }

    /* CSS Tambahan untuk Layanan */
    .table-layanan th, .table-layanan td {
        padding: 10px;
        border: 1px solid #ddd;
        text-align: left;
    }
    .table-layanan th {
        background-color: #f2f2f2;
        font-weight: 600;
    }
    .total-box {
        margin-top: 20px;
        padding: 15px;
        background: #ecf0f1;
        border-radius: 8px;
        text-align: right;
        font-size: 1.2em;
        font-weight: 700;
        border: 1px solid #ccc;
    }
    .total-layanan-row {
        color: #16a085;
    }
    .grand-total-row {
        font-size: 1.5em;
        color: #c0392b;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #aaa;
    }
</style>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Reservasi #<?php echo $id_res; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-bed"></i> Detail Reservasi #<?php echo $id_res; ?></h1>
        
        <?php 
        // Display session messages (alert)
        if (isset($_SESSION['pesan'])): ?>
            <div class="alert alert-<?php echo $_SESSION['pesan'][0]; ?>">
                <?php echo $_SESSION['pesan'][1]; ?>
            </div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>

        <div class="card-detail">
            <div class="header-detail">
                <h2>Reservasi Tamu: <?php echo htmlspecialchars($data['nama_tamu']); ?></h2>
                <span class="status-badge status-<?php echo str_replace(' ', '-', $status); ?>">
                    <?php echo ucwords($status); ?>
                </span>
            </div>
            
            <div class="detail-content">
                
                <div class="detail-section">
                    <div class="detail-group">
                        <div class="detail-item">
                            <strong>Nama Tamu</strong>
                            <span><?php echo htmlspecialchars($data['nama_tamu']); ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Email Tamu</strong>
                            <span><?php echo htmlspecialchars($data['email_tamu']); ?></span>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-item">
                            <strong>No. Telepon</strong>
                            <span><?php echo htmlspecialchars($data['telp_tamu']); ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Tanggal Booking</strong>
                            <span><?php echo date('d M Y H:i', strtotime($data['tanggal_booking'])); ?></span>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-item">
                            <strong>Status Pembayaran</strong>
                            <span>**Lunas (Asumsi)**</span> 
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-group">
                        <div class="detail-item">
                            <strong>Kamar Dialokasikan</strong>
                            <span><?php echo $room_info_display; ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Tipe Kamar Dipesan</strong>
                            <span><?php echo $tipe_kamar_display; ?> (Qty: <?php echo $data['jumlah_kamar']; ?>)</span>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-item">
                            <strong>Check-in</strong>
                            <span>**<?php echo date('d M Y', strtotime($data['tgl_check_in'])); ?>**</span>
                        </div>
                        <div class="detail-item">
                            <strong>Check-out (Rencana)</strong>
                            <span>**<?php echo date('d M Y', strtotime($data['tgl_check_out'])); ?>**</span>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-item">
                            <strong>Total Biaya Kamar</strong>
                            <span>Rp **<?php echo number_format($data['total_harga'], 0, ',', '.'); ?>**</span>
                        </div>
                        <div class="detail-item">
                            <strong>Total Biaya Layanan</strong>
                            <span>Rp **<?php echo number_format($total_biaya_layanan, 0, ',', '.'); ?>**</span>
                        </div>
                    </div>
                </div>
                
                <h3 style="margin-top: 30px; border-bottom: 1px solid #eee; padding-bottom: 5px; color: #34495e;">
                    <i class="fa fa-list-alt"></i> Rincian Layanan Tambahan (Room Service, dll.)
                </h3>
                
                <?php if (!empty($data_layanan)): ?>
                <table class="table-layanan" style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 45%;">Keterangan Layanan</th>
                            <th style="width: 10%;">Jumlah</th>
                            <th style="width: 15%;">Harga Satuan</th>
                            <th style="width: 25%;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($data_layanan as $layanan): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($layanan['keterangan'] ?: $layanan['nama_layanan']); ?></td>
                            <td><?php echo htmlspecialchars($layanan['jumlah']); ?></td> 
                            <td>Rp <?php echo number_format($layanan['harga_satuan'], 0, ',', '.'); ?></td>
                            <td>Rp **<?php echo number_format($layanan['subtotal'], 0, ',', '.'); ?>**</td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-layanan-row">
                            <td colspan="4" style="text-align: right; font-weight: 700;">TOTAL BIAYA LAYANAN:</td>
                            <td>Rp **<?php echo number_format($total_biaya_layanan, 0, ',', '.'); ?>**</td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="total-box">
                    <p class="grand-total-row">GRAND TOTAL (Kamar + Layanan): Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></p>
                </div>
                
                <?php else: ?>
                    <p style="padding: 15px; background: #f9f9f9; border: 1px solid #eee; border-radius: 4px;">
                        Belum ada layanan tambahan yang dicatat untuk reservasi ini.
                    </p>
                <?php endif; ?>


            </div>
            
            <div class="action-container">
                
                <a href="daftar_reservasi.php?status=pending" class="btn-action btn-default" style="margin-right: auto;">
                    <i class="fa fa-arrow-left"></i> **Kembali ke Daftar**
                </a>

                <?php if ($status == 'pending'): ?>
                    
                    <?php if (!$id_k): // Status pending, BELUM ada kamar dialokasikan -> Munculkan Alokasi ?>
                        <a href="alokasi_kamar.php?id=<?php echo $id_res; ?>" 
                            class="btn-action btn-alokasi">
                            <i class="fa fa-handshake-o"></i> **Alokasi Kamar (Pilih)**
                        </a>
                    <?php else: // Status pending, SUDAH ada kamar dialokasikan -> Munculkan Check-in (Force) ?>
                        <a href="aksi/booking_aksi.php?action=checkin&id=<?php echo $id_res; ?>" 
                            class="btn-action btn-checkin" onclick="return confirm('Kamar sudah dialokasikan. Yakin Check-in tamu ini?');">
                            <i class="fa fa-sign-in"></i> **Check-in (Force)**
                        </a>
                    <?php endif; ?>
                    
                    <a href="aksi/booking_aksi.php?action=cancel&id=<?php echo $id_res; ?>" 
                        class="btn-action btn-cancel" onclick="return confirm('Yakin batalkan booking ini?');">
                        <i class="fa fa-times-circle"></i> **Batalkan Reservasi**
                    </a>
                    
                <?php elseif ($status == 'allocated'): // Status allocated -> Munculkan Check-in Normal ?>
                    <a href="aksi/booking_aksi.php?action=checkin&id=<?php echo $id_res; ?>" 
                        class="btn-action btn-checkin" onclick="return confirm('Yakin Check-in tamu ini?');">
                        <i class="fa fa-sign-in"></i> **Check-in**
                    </a>
                    
                    <a href="aksi/booking_aksi.php?action=cancel&id=<?php echo $id_res; ?>" 
                        class="btn-action btn-cancel" onclick="return confirm('Yakin batalkan alokasi dan reservasi ini?');">
                        <i class="fa fa-times-circle"></i> **Batalkan Reservasi**
                    </a>

                <?php elseif ($status == 'checkedin'): // Status checkedin ?>
                    
                    <a href="<?php echo $path_layanan; ?>tambah_layanan.php?id_reservasi=<?php echo $id_res; ?>" 
                        class="btn-action btn-layanan">
                        <i class="fa fa-cutlery"></i> **Tambah Layanan**
                    </a>
                    
                    <a href="checkout.php?id_reservasi=<?php echo $id_res; ?>" 
                        class="btn-action btn-checkout" >
                        <i class="fa fa-sign-out"></i> **Check-out**
                    </a>

                <?php elseif ($status == 'checkedout'): // Status checkedout (Selesai) ?>
                    
                    <a href="<?php echo $path_layanan; ?>tambah_layanan.php?id_reservasi=<?php echo $id_res; ?>" 
                        class="btn-action btn-layanan">
                        <i class="fa fa-cutlery"></i> **Lihat/Edit Layanan**
                    </a>
                    <a href="invoice.php?id_booking=<?php echo $id_res; ?>" 
                        class="btn-action btn-invoice" target="_blank">
                        <i class="fa fa-file-text-o"></i> **Cetak Invoice**
                    </a>
                    
                <?php endif; ?>
                
            </div>
            </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
</body>
</html>