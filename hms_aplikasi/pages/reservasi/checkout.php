<?php
// File: hms_aplikasi/pages/reservasi/checkout.php
// FIX FINAL: Semua masalah SQL (path, id_booking/id_reservasi, dan kolom id_tipe_kamar)

session_start();
// FIX PATH KONEKSI
include '../../koneksi.php'; 

// Jika session hilang, redirect ke login
if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// ----------------------------------------------------
// 1. PENGAMBILAN ID RESERVASI (MERUPAKAN NILAI DARI booking.id_booking)
// ----------------------------------------------------
$id_reservasi = $_GET['id_reservasi'] ?? null; 

if (!$id_reservasi) {
    $_SESSION['pesan'] = ['danger', 'ID Reservasi tidak ditemukan di URL.'];
    header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php");
    exit;
}

// ----------------------------------------------------
// 2. QUERY AMBIL DATA RESERVASI & TAMU (FINAL FIXED SQL)
// ----------------------------------------------------
$sql = "
    SELECT 
        r.*, 
        t.nama_lengkap AS nama_tamu, 
        k.nomor_kamar,
        tk.nama_tipe AS nama_tipe_kamar,
        TIMESTAMPDIFF(DAY, r.tgl_check_in, r.tgl_check_out) AS durasi_menginap,
        (
            SELECT SUM(jl.jumlah * l.harga_layanan) 
            FROM layanan_reservasi jl 
            JOIN layanan l ON jl.id_layanan = l.id_layanan 
            WHERE jl.id_reservasi = r.id_booking
        ) AS total_layanan,
        (
            SELECT SUM(p.jumlah)                 
            FROM pembayaran p 
            WHERE p.id_reservasi = r.id_booking
        ) AS total_sudah_dibayar
    FROM booking r 
    LEFT JOIN tamu t ON r.id_tamu = t.id_tamu 
    LEFT JOIN kamar k ON r.id_kamar = k.id_kamar
    LEFT JOIN tipe_kamar tk ON k.id_tipe_kamar = tk.id_tipe /* FIX: Menggunakan k.id_tipe_kamar */
    WHERE r.id_booking = ?                       
    AND r.status_booking IN ('checkedin', 'occupied', 'Checked-In') 
";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    $_SESSION['pesan'] = ['danger', 'SQL Error: ' . $koneksi->error];
    header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php");
    exit;
}

$stmt->bind_param("i", $id_reservasi); 
$stmt->execute();
$result = $stmt->get_result();
$data_reservasi = $result->fetch_assoc();

// ----------------------------------------------------
// 3. VALIDASI DATA DITEMUKAN
// ----------------------------------------------------
if (!$data_reservasi) {
    $_SESSION['pesan'] = ['danger', 'Data Reservasi **#' . $id_reservasi . '** tidak ditemukan, atau statusnya belum Checked-In.'];
    header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php?status=checkedin");
    exit;
}

$stmt->close();

// Hitung total tagihan akhir
$harga_kamar = $data_reservasi['total_harga'] ?? 0;
$total_layanan = $data_reservasi['total_layanan'] ?? 0;
$total_sudah_dibayar = $data_reservasi['total_sudah_dibayar'] ?? 0;

$total_tagihan = $harga_kamar + $total_layanan;
$sisa_tagihan = $total_tagihan - $total_sudah_dibayar;

// Format tanggal
$tgl_checkin = date('d M Y', strtotime($data_reservasi['tgl_check_in']));
$tgl_checkout_target = date('d M Y', strtotime($data_reservasi['tgl_check_out']));

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout Reservasi #<?php echo $id_reservasi; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* Gaya CSS disesuaikan */
        .card-checkout { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); max-width: 800px; margin: 20px auto; }
        .detail-group { display: flex; justify-content: space-between; margin-bottom: 10px; padding: 5px 0; border-bottom: 1px dashed #eee; }
        .detail-group strong { font-size: 1.1em; }
        .summary-box { padding: 15px; border-radius: 6px; margin-top: 20px; font-weight: bold; }
        .summary-total { background-color: #e8f5e9; color: #1b5e20; border: 1px solid #c8e6c9; }
        .summary-sisa { background-color: #ffebee; color: #b71c1c; border: 1px solid #ffcdd2; }
        
        .table-layanan th, .table-layanan td { padding: 8px 10px; font-size: 0.9em; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-sign-out"></i> Checkout Reservasi #<?php echo $id_reservasi; ?></h1>

        <?php 
        // Display session messages (alert)
        if (isset($_SESSION['pesan'])): ?>
            <div class="alert alert-<?php echo $_SESSION['pesan'][0]; ?>">
                <?php echo $_SESSION['pesan'][1]; ?>
            </div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>
        
        <div class="card-checkout">
            <h2>Ringkasan Tagihan</h2>
            
            <div style="margin-bottom: 25px;">
                <div class="detail-group">
                    <span>Tamu</span>
                    <strong><?php echo htmlspecialchars($data_reservasi['nama_tamu']); ?></strong>
                </div>
                <div class="detail-group">
                    <span>Kamar & Tipe</span>
                    <strong><?php echo htmlspecialchars($data_reservasi['nomor_kamar'] . ' (' . $data_reservasi['nama_tipe_kamar'] . ')'); ?></strong>
                </div>
                <div class="detail-group">
                    <span>Durasi Menginap</span>
                    <strong><?php echo $data_reservasi['durasi_menginap']; ?> Malam (sampai <?php echo $tgl_checkout_target; ?>)</strong>
                </div>
            </div>

            <h3>Rincian Biaya</h3>
            <div class="detail-group">
                <span>Harga Kamar (Reservasi)</span>
                <strong>Rp <?php echo number_format($harga_kamar, 0, ',', '.'); ?></strong>
            </div>
            <div class="detail-group">
                <span>Total Layanan Tambahan</span>
                <strong>Rp <?php echo number_format($total_layanan, 0, ',', '.'); ?></strong>
            </div>
            <div class="detail-group summary-total">
                <span>TOTAL TAGIHAN KESELURUHAN</span>
                <strong>Rp <?php echo number_format($total_tagihan, 0, ',', '.'); ?></strong>
            </div>
            <div class="detail-group">
                <span>Sudah Dibayar</span>
                <strong style="color: green;">- Rp <?php echo number_format($total_sudah_dibayar, 0, ',', '.'); ?></strong>
            </div>
            <div class="detail-group summary-sisa">
                <span>SISA TAGIHAN / PERLU DIBAYAR</span>
                <strong style="font-size: 1.3em;">Rp <?php echo number_format($sisa_tagihan, 0, ',', '.'); ?></strong>
            </div>

            <form action="aksi/checkout_aksi.php" method="POST" style="margin-top: 30px;">
                <input type="hidden" name="id_reservasi" value="<?php echo $id_reservasi; ?>">
                
                <?php if ($sisa_tagihan > 0): ?>
                    <h3>Pembayaran Akhir</h3>
                    <p style="color: #b71c1c; font-weight: 600;">Tamu harus membayar sisa Rp <?php echo number_format($sisa_tagihan, 0, ',', '.'); ?> sebelum Check-out.</p>
                    
                    <div class="form-group">
                        <label for="jumlah_bayar_akhir">Jumlah Pembayaran Akhir (Min: Rp <?php echo number_format($sisa_tagihan, 0, ',', '.'); ?>)</label>
                        <input type="number" id="jumlah_bayar_akhir" name="jumlah_bayar_akhir" 
                               value="<?php echo round($sisa_tagihan); ?>" 
                               min="<?php echo round($sisa_tagihan); ?>" required class="form-control">
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="fa fa-check-circle"></i> Tagihan sudah lunas! Tidak ada pembayaran yang diperlukan.
                    </div>
                    <input type="hidden" name="jumlah_bayar_akhir" value="0">
                <?php endif; ?>

                <div class="form-group">
                    <button type="submit" name="checkout" class="btn btn-primary" style="background-color: #2ecc71; width: 100%; padding: 15px;">
                        <i class="fa fa-sign-out"></i> Selesaikan Check-out
                    </button>
                </div>
            </form>
            
            <a href="<?php echo BASE_URL; ?>pages/reservasi/daftar_reservasi.php?status=checkedin" class="btn btn-secondary" style="margin-top: 10px;">
                <i class="fa fa-arrow-left"></i> Kembali ke Daftar Check-In
            </a>

        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
</body>
</html>