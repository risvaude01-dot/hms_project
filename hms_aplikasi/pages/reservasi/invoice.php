<?php
// File: pages/reservasi/invoice.php (FINAL & SINKRON DENGAN daftar_reservasi.php)

session_start();
// PATH KONEKSI DIPERBAIKI: Keluar dua level dari pages/reservasi/ ke root hms_aplikasi/
// KOREKSI: Hanya butuh dua kali '../' untuk kembali ke hms_aplikasi/
include '../../koneksi.php'; 

// PATH HEADER DIPERBAIKI: BASE_URL harus kembali ke root hms_aplikasi/
if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "index.php"); 
    exit;
}

// Fungsi helper untuk format Rupiah
function formatRupiah($angka){
    return number_format($angka, 0, ',', '.');
}


// 1. Tangkap ID Reservasi (SINKRONKAN DENGAN id_booking dari link)
$id_reservasi = isset($_GET['id_booking']) ? (int)$_GET['id_booking'] : 0; 
if ($id_reservasi == 0) {
    $_SESSION['pesan'] = ['danger', 'Invoice reservasi tidak ditemukan.'];
    // PATH REDIRECT DIPERBAIKI: Ke folder reservasi/
    header("Location: daftar_reservasi.php"); 
    exit;
}

// 2. Ambil semua Data yang dibutuhkan untuk Invoice
$q_invoice = $koneksi->prepare("
    SELECT 
        r.*, 
        t.nama_lengkap AS nama_tamu, 
        t.email AS email_tamu, 
        k.nomor_kamar, 
        tk.nama_tipe, 
        p.nama_hotel,
        p.alamat AS alamat_hotel 
    FROM reservasi r 
    JOIN tamu t ON r.id_tamu = t.id_tamu 
    JOIN kamar k ON r.id_kamar = k.id_kamar 
    LEFT JOIN tipe_kamar tk ON k.id_tipe_kamar = tk.id_tipe 
    JOIN pengaturan p ON p.id = 1
    WHERE r.id_reservasi = ?
");
// Error 'Call to a member function prepare() on null' akan hilang
// setelah $koneksi berhasil di-include.
$q_invoice->bind_param("i", $id_reservasi);
$q_invoice->execute();
$data_invoice = $q_invoice->get_result()->fetch_assoc();
$q_invoice->close();

if (!$data_invoice) {
    $_SESSION['pesan'] = ['danger', 'Data invoice reservasi tidak ditemukan.'];
    // PATH REDIRECT DIPERBAIKI
    header("Location: daftar_reservasi.php");
    exit;
}

// Ambil Layanan Tambahan yang sudah terinput
$q_layanan = $koneksi->prepare("
    SELECT lr.*, l.nama_layanan, l.harga_layanan AS harga_satuan 
    FROM layanan_reservasi lr 
    JOIN layanan l ON lr.id_layanan = l.id_layanan 
    WHERE lr.id_reservasi = ?
");
$q_layanan->bind_param("i", $id_reservasi);
$q_layanan->execute();
$layanan_tambahan = $q_layanan->get_result()->fetch_all(MYSQLI_ASSOC);
$q_layanan->close();

// 3. Perhitungan Total
// Catatan: Jika 'subtotal' di layanan_reservasi tidak tersedia, hitung manual:
foreach ($layanan_tambahan as &$item) {
    if (!isset($item['subtotal'])) {
        $item['subtotal'] = $item['harga_satuan'] * $item['jumlah'];
    }
}
$biaya_kamar = $data_invoice['total_harga'];
$total_layanan = array_sum(array_column($layanan_tambahan, 'subtotal'));
$grand_total = $biaya_kamar + $total_layanan;

// Tentukan Durasi Menginap
$check_in = new DateTime($data_invoice['tgl_check_in']);
$check_out = new DateTime($data_invoice['tgl_check_out']);

// Jika Check-out masih '0000-00-00', gunakan hari ini atau tgl checkin + 1 (minimal 1 malam)
if ($data_invoice['tgl_check_out'] === '0000-00-00' || $data_invoice['tgl_check_out'] === null) {
    $durasi = 1; // Jika belum Check-out, minimal 1 malam
} else {
    $durasi = $check_in->diff($check_out)->days;
    $durasi = ($durasi == 0) ? 1 : $durasi; // Minimal 1 hari
}
// Harga per malam untuk ditampilkan di invoice (total harga kamar / durasi)
$harga_per_malam_display = $biaya_kamar / $durasi; 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $id_reservasi; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* CSS KHUSUS INVOICE A4 (Minimalis) */
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 0; 
            background: #f4f4f4;
            color: #333;
        }
        .invoice-body { 
            background: white; 
            padding: 20mm; 
            margin: 20px auto; 
            width: 210mm; /* Lebar A4 */
            box-shadow: 0 0 10px rgba(0,0,0,0.1); 
            min-height: 297mm; /* Tinggi A4 */
            box-sizing: border-box;
        }

        /* Header & Info */
        .header-section { 
            display: flex; 
            justify-content: space-between; 
            border-bottom: 2px solid #ccc; 
            padding-bottom: 15px; 
            margin-bottom: 30px; 
        }
        .hotel-info h1 { 
            margin: 0; 
            font-size: 1.8em; 
            color: #2c3e50;
        }
        .invoice-title { 
            text-align: right; 
        }
        .invoice-title h2 { 
            margin: 0; 
            font-size: 1.5em; 
            color: #f39c12; /* Aksen */
        }
        .info-detail { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 30px; 
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .info-detail div { width: 48%; }
        .info-detail strong { 
            display: block; 
            margin-bottom: 5px; 
            color: #555; 
            border-bottom: 1px solid #ccc;
            padding-bottom: 3px;
            font-size: 0.9em;
        }
        .info-detail p { margin: 5px 0; font-size: 0.9em; }

        /* Tabel Tagihan */
        .invoice-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 50px; 
        }
        .invoice-table th, .invoice-table td { 
            border: 1px solid #ddd; 
            padding: 10px; 
            text-align: left; 
            font-size: 0.9em; 
        }
        .invoice-table th { 
            background-color: #f7f7f7; 
            font-weight: bold;
        }
        
        /* Baris Total */
        .total-row td { 
            border-top: 2px solid #333;
            font-size: 1em !important; 
            font-weight: bold; 
        }
        .grand-total-row td { 
            background-color: #f39c12; 
            color: white !important; 
            font-size: 1.2em !important; 
            font-weight: bold;
        }
        
        /* Tanda Tangan */
        .signature-box { 
            width: 250px; 
            float: right; 
            text-align: center; 
            margin-top: 40px;
        }
        .signature-box p { margin: 5px 0; }

        /* Print Styles */
        @media print {
            body { 
                margin: 0; 
                padding: 0; 
                background: white !important;
                -webkit-print-color-adjust: exact;
            }
            .invoice-body { 
                width: 100%; 
                margin: 0; 
                padding: 0; 
                box-shadow: none; 
                min-height: auto; 
            }
            .no-print { display: none !important; }
            .grand-total-row td { background-color: #f39c12 !important; color: white !important; } 
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: right; padding: 10px 20px;">
        <a href="daftar_reservasi.php" class="btn-action" style="background-color: #7f8c8d; padding: 10px 15px; border-radius: 5px; text-decoration: none; color: white; margin-right: 5px;"><i class="fa fa-list"></i> Kembali</a>
        <button onclick="window.print()" class="btn-action" style="background-color: #16a085; padding: 10px 15px; border: none; border-radius: 5px; cursor: pointer; color: white;"><i class="fa fa-print"></i> CETAK INVOICE</button>
    </div>
    
    <div class="invoice-body">
        
        <div class="header-section">
            <div class="hotel-info">
                <h1><?php echo htmlspecialchars($data_invoice['nama_hotel']); ?></h1>
                <p style="margin: 5px 0 0; font-size: 0.9em; color: #555;"><?php echo htmlspecialchars($data_invoice['alamat_hotel']); ?></p>
            </div>
            <div class="invoice-title">
                <h2>INVOICE TAGIHAN</h2>
                <p style="margin: 5px 0 0;">No. Invoice: **#INV-<?php echo $id_reservasi; ?>**</p>
                <p>Tanggal Cetak: **<?php echo date('d M Y'); ?>**</p>
            </div>
        </div>

        <div class="info-detail">
            <div>
                <strong>DITAGI KEPADA:</strong>
                <p>Nama: **<?php echo htmlspecialchars($data_invoice['nama_tamu']); ?>**</p>
                <p>Email: **<?php echo htmlspecialchars($data_invoice['email_tamu']); ?>**</p>
            </div>
            <div>
                <strong>DETAIL RESERVASI:</strong>
                <p>Kamar: **<?php echo htmlspecialchars($data_invoice['nomor_kamar']); ?>** (<?php echo htmlspecialchars($data_invoice['nama_tipe']); ?>)</p>
                <p>Check-in: **<?php echo date('d M Y', strtotime($data_invoice['tgl_check_in'])); ?>**</p>
                <p>Check-out: **<?php echo ($data_invoice['tgl_check_out'] === '0000-00-00' || $data_invoice['tgl_check_out'] === null) ? 'Belum Tentu' : date('d M Y', strtotime($data_invoice['tgl_check_out'])); ?>**</p>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 45%;">DESKRIPSI</th>
                    <th style="width: 15%; text-align: right;">HARGA SATUAN</th>
                    <th style="width: 10%; text-align: center;">JML/DURASI</th>
                    <th style="width: 25%; text-align: right;">TOTAL (IDR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>Biaya Kamar: **<?php echo htmlspecialchars($data_invoice['nama_tipe']); ?>** (<?php echo $durasi; ?> malam)</td>
                    <td style="text-align: right;">Rp <?php echo formatRupiah($harga_per_malam_display); ?></td>
                    <td style="text-align: center;"><?php echo $durasi; ?></td>
                    <td style="text-align: right;">Rp **<?php echo formatRupiah($biaya_kamar); ?>**</td>
                </tr>
                
                <?php $no = 2; $has_layanan = false; foreach ($layanan_tambahan as $item): $has_layanan = true; ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td>Layanan Tambahan: **<?php echo htmlspecialchars($item['nama_layanan']); ?>**</td>
                    <td style="text-align: right;">Rp <?php echo formatRupiah($item['harga_satuan']); ?></td>
                    <td style="text-align: center;"><?php echo $item['jumlah']; ?></td>
                    <td style="text-align: right;">Rp <?php echo formatRupiah($item['subtotal']); ?></td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (!$has_layanan): ?>
                <tr>
                    <td>2</td>
                    <td>Layanan Tambahan</td>
                    <td style="text-align: right;">Rp 0</td>
                    <td style="text-align: center;">0</td>
                    <td style="text-align: right;">Rp 0</td>
                </tr>
                <?php endif; ?>

                <tr class="total-row">
                    <td colspan="4" style="text-align: right; border: none;">SUBTOTAL KESELURUHAN (IDR)</td>
                    <td style="text-align: right;">Rp <?php echo formatRupiah($grand_total); ?></td>
                </tr>
                <tr class="grand-total-row">
                    <td colspan="4" style="text-align: right; border: none;">GRAND TOTAL TAGIHAN (IDR)</td>
                    <td style="text-align: right;">Rp **<?php echo formatRupiah($grand_total); ?>**</td>
                </tr>
            </tbody>
        </table>

        <div style="margin-top: 50px;">
            <p style="font-style: italic; font-size: 0.8em; color: #7f8c8d;">
                <i class="fa fa-info-circle"></i> Catatan: Pembayaran ini berlaku sebagai bukti sah transaksi.
            </p>
            <div class="signature-box">
                <p>Karawang, <?php echo date('d M Y'); ?></p>
                <p style="font-weight: 600;">Hormat Kami,</p>
                <br><br><br>
                <p style="border-top: 1px solid #333; font-weight: bold; padding-top: 5px;">(<?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Petugas Hotel'); ?>)</p>
                <p style="margin-top: 5px; font-size: 0.85em; color: #7f8c8d;"><?php echo htmlspecialchars($_SESSION['jabatan'] ?? 'Resepsionis'); ?></p>
            </div>
        </div>

    </div>
    
</body>
</html>