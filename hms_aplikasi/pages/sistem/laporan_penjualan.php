<?php
// File: hms_aplikasi/pages/sistem/laporan_penjualan.php

session_start();
include '../../koneksi.php'; // Pastikan path koneksi benar

// Asumsi BASE_URL didefinisikan di koneksi.php (jika tidak, hapus bagian ini)
if (!isset($_SESSION['jabatan'])) {
    // Asumsi BASE_URL di koneksi.php
    $base_url = defined('BASE_URL') ? BASE_URL : '/'; 
    header("Location: " . $base_url . "login.php"); 
    exit;
}

// ----------------------------------------------------
// 1. PENGATURAN FILTER TANGGAL
// ----------------------------------------------------

$periode_cepat = $_POST['periode_cepat'] ?? 'yearly'; // Default ke Tahunan
$tgl_mulai = $_POST['tgl_mulai'] ?? '';
$tgl_akhir = $_POST['tgl_akhir'] ?? '';

// --- Logika Penentuan Tanggal Berdasarkan Periode Cepat ---
if ($periode_cepat == 'daily') {
    $tgl_mulai = date('Y-m-d');
    $tgl_akhir = date('Y-m-d');
} elseif ($periode_cepat == 'monthly') {
    $tgl_mulai = date('Y-m-01');
    $tgl_akhir = date('Y-m-d');
} elseif ($periode_cepat == 'yearly') {
    $tgl_mulai = date('Y-01-01');
    $tgl_akhir = date('Y-m-d');
} elseif ($periode_cepat == 'custom') {
    // Jika custom dan tanggal kosong, gunakan default (Awal tahun sampai Hari ini)
    if (empty($tgl_mulai) || empty($tgl_akhir)) {
        $tgl_mulai = date('Y-01-01'); 
        $tgl_akhir = date('Y-m-d'); 
    }
}

$tgl_mulai_db = $koneksi->real_escape_string($tgl_mulai);
$tgl_akhir_db = $koneksi->real_escape_string($tgl_akhir);

// ----------------------------------------------------
// 2. QUERY UTAMA LAPORAN PENJUALAN (Room + Layanan Reservasi)
// ----------------------------------------------------

$sql_reservasi = "
    SELECT 
        b.id_booking,
        t.nama_lengkap AS nama_tamu,
        b.tgl_check_in, 
        b.tgl_check_out,
        b.total_harga AS room_revenue, 
        b.status_booking,
        COALESCE(SUM(tl.subtotal), 0) AS service_revenue_reservasi
    FROM booking b
    JOIN tamu t ON b.id_tamu = t.id_tamu
    LEFT JOIN layanan_reservasi tl ON b.id_booking = tl.id_reservasi 
    WHERE 
        b.status_booking IN ('checkedout', 'Checked Out') AND 
        b.tgl_check_out BETWEEN '{$tgl_mulai_db} 00:00:00' AND '{$tgl_akhir_db} 23:59:59'
    GROUP BY b.id_booking 
    ORDER BY b.tgl_check_out DESC
";

$result_reservasi = $koneksi->query($sql_reservasi);

if (!$result_reservasi) {
    die("Query Error Laporan Reservasi: " . $koneksi->error);
}

// ----------------------------------------------------
// 2B. QUERY PENDAPATAN FASILITAS (Transaksi Fasilitas)
// ----------------------------------------------------

$sql_fasilitas = "
    SELECT 
        COALESCE(SUM(total_harga), 0) AS facility_revenue 
    FROM transaksi_fasilitas
    WHERE 
        status_transaksi = 'Paid' AND 
        tgl_sewa BETWEEN '{$tgl_mulai_db} 00:00:00' AND '{$tgl_akhir_db} 23:59:59'
";

$result_fasilitas = $koneksi->query($sql_fasilitas);

if (!$result_fasilitas) {
    die("Query Error Laporan Fasilitas: " . $koneksi->error);
}

$data_fasilitas = $result_fasilitas->fetch_assoc();
$total_facility_revenue = $data_fasilitas['facility_revenue'];


// ----------------------------------------------------
// 3. PENGHITUNGAN TOTAL REVENUE DI PHP
// ----------------------------------------------------

$grand_total_room_revenue = 0;
$grand_total_service_revenue_reservasi = 0; // Total Layanan dari Reservasi
$grand_total_fasilitas_revenue = $total_facility_revenue; // Total Fasilitas dari Transaksi Fasilitas

$data_penjualan = []; 

while($row = $result_reservasi->fetch_assoc()) {
    $data_penjualan[] = [
        'id_booking' => $row['id_booking'],
        'nama_tamu' => $row['nama_tamu'],
        'tgl_check_out' => $row['tgl_check_out'],
        'room_revenue' => $row['room_revenue'],
        'service_revenue' => $row['service_revenue_reservasi'],
        // Gabungkan pendapatan room dan service reservasi untuk total per baris
        'total_revenue' => $row['room_revenue'] + $row['service_revenue_reservasi']
    ];
    $grand_total_room_revenue += $row['room_revenue'];
    $grand_total_service_revenue_reservasi += $row['service_revenue_reservasi'];
}

// Total Pendapatan Layanan (Layanan Reservasi + Transaksi Fasilitas)
$grand_total_service_revenue_gabungan = $grand_total_service_revenue_reservasi + $grand_total_fasilitas_revenue;

// Grand Total Revenue Keseluruhan
$grand_total_revenue = $grand_total_room_revenue + $grand_total_service_revenue_gabungan;

// ----------------------------------------------------
// 4. TAMPILAN HTML
// ----------------------------------------------------
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan | HMS</title>
    <link rel="stylesheet" href="<?php echo defined('BASE_URL') ? BASE_URL : ''; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* CSS yang sudah ada */
        .main-content { padding-top: 20px; }
        h1 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; font-weight: 400; color: #2c3e50; }
        h2 { font-size: 1.5em; margin-top: 30px; margin-bottom: 15px; border-left: 5px solid #3498db; padding-left: 10px; color: #34495e; }
        .card-base { margin-bottom: 20px; padding: 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); background: white; }
        .filter-form { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; margin-bottom: 20px; }
        .filter-form > div { flex-grow: 1; min-width: 200px; }
        .filter-form label { font-weight: 600; color: #555; display: block; margin-bottom: 5px; }
        .filter-form input[type="date"], .filter-form select { padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 100%; box-sizing: border-box; }
        .filter-form button { background-color: #3498db; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; transition: background-color 0.2s; height: 38px; }
        .filter-form button:hover { background-color: #2980b9; }

        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .summary-card { padding: 20px; border-radius: 8px; color: white; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .summary-card h3 { font-size: 1.1em; margin-top: 0; font-weight: 400; }
        .summary-card p { font-size: 2em; font-weight: 700; margin-bottom: 0; }
        
        .card-room { background-color: #f39c12; }
        .card-service { background-color: #1abc9c; } 
        .card-facility { background-color: #9b59b6; } 
        .card-total { background-color: #2c3e50; }

        .data-table { width: 100%; border-collapse: separate; border-spacing: 0; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .data-table th, .data-table td { 
            padding: 12px 15px; 
            border-bottom: 1px solid #f0f0f0; 
            text-align: left;
            font-size: 0.9em;
        }
        .data-table th { 
            background-color: #ecf0f1; 
            color: #2c3e50; 
            font-weight: 600; 
            text-transform: uppercase;
        }
        .data-table tbody tr:last-child td { border-bottom: none; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-line-chart"></i> Laporan Penjualan (Revenue)</h1>
        
        <div class="card-base">
            <form action="" method="post" class="filter-form">
                
                <div style="flex-grow: 1;">
                    <label for="periode_cepat">Periode Cepat:</label>
                    <select id="periode_cepat" name="periode_cepat" class="form-select" onchange="this.form.submit()">
                        <option value="custom" <?php echo ($periode_cepat == 'custom') ? 'selected' : ''; ?>>Custom (Atur Tanggal)</option>
                        <option value="daily" <?php echo ($periode_cepat == 'daily') ? 'selected' : ''; ?>>Laporan Harian (Hari Ini)</option>
                        <option value="monthly" <?php echo ($periode_cepat == 'monthly') ? 'selected' : ''; ?>>Laporan Bulanan (Bulan Ini)</option>
                        <option value="yearly" <?php echo ($periode_cepat == 'yearly') ? 'selected' : ''; ?>>Laporan Tahunan (Tahun Ini)</option>
                    </select>
                </div>
                <div style="flex-grow: 1;">
                    <label for="tgl_mulai">Tanggal Mulai:</label>
                    <input type="date" id="tgl_mulai" name="tgl_mulai" value="<?php echo htmlspecialchars($tgl_mulai); ?>" required>
                </div>
                <div style="flex-grow: 1;">
                    <label for="tgl_akhir">Tanggal Akhir:</label>
                    <input type="date" id="tgl_akhir" name="tgl_akhir" value="<?php echo htmlspecialchars($tgl_akhir); ?>" required>
                </div>
                <button type="submit" style="white-space: nowrap;">Terapkan Filter</button>
            </form>
            <p style="font-size: 0.9em; color: #7f8c8d;">Laporan dari **<?php echo date('d M Y', strtotime($tgl_mulai)); ?>** sampai **<?php echo date('d M Y', strtotime($tgl_akhir)); ?>**</p>
        </div>

        <h2>Ringkasan Total Pendapatan</h2>
        <div class="summary-grid">
            <div class="summary-card card-room">
                <h3>Pendapatan Kamar (Room)</h3>
                <p>Rp <?php echo number_format($grand_total_room_revenue, 0, ',', '.'); ?></p>
            </div>
            <div class="summary-card card-service">
                <h3>Pendapatan Layanan (Reservasi)</h3>
                <p>Rp <?php echo number_format($grand_total_service_revenue_reservasi, 0, ',', '.'); ?></p>
            </div>
            <div class="summary-card card-facility">
                <h3>Pendapatan Fasilitas (Paid)</h3>
                <p>Rp <?php echo number_format($grand_total_fasilitas_revenue, 0, ',', '.'); ?></p>
            </div>
            <div class="summary-card card-total">
                <h3>TOTAL PENDAPATAN BERSIH</h3>
                <p>Rp <?php echo number_format($grand_total_revenue, 0, ',', '.'); ?></p>
            </div>
        </div>

        <h2>Detail Transaksi Checked-Out (<?php echo count($data_penjualan); ?> Transaksi Kamar)</h2>
        <div class="card-base" style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">ID Booking</th>
                        <th style="width: 20%;">Tamu</th>
                        <th style="width: 15%;">Check-Out</th>
                        <th style="width: 15%;">Pendapatan Kamar</th>
                        <th style="width: 15%;">Pendapatan Layanan</th>
                        <th style="width: 15%;">TOTAL PENJUALAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data_penjualan) > 0): ?>
                        <?php foreach($data_penjualan as $row): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($row['id_booking']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_tamu']); ?></td>
                                <td><?php echo date('d M Y', strtotime($row['tgl_check_out'])); ?></td>
                                <td>Rp **<?php echo number_format($row['room_revenue'], 0, ',', '.'); ?>**</td>
                                <td>Rp **<?php echo number_format($row['service_revenue'], 0, ',', '.'); ?>**</td>
                                <td><strong style="color: #27ae60;">Rp <?php echo number_format($row['total_revenue'], 0, ',', '.'); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #7f8c8d; padding: 30px;">
                                <i class="fa fa-info-circle" style="font-size: 2em; margin-bottom: 10px;"></i><br>
                                Tidak ada data penjualan (Checked-Out) dalam rentang tanggal ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h2 style="margin-top: 40px;">Detail Transaksi Fasilitas (Paid)</h2>
        <div class="card-base" style="overflow-x: auto;">
            <?php
            // Query untuk menampilkan detail Fasilitas yang sudah Paid
            $sql_fasilitas_detail = "
                SELECT 
                    tf.id_transaksi, 
                    tf.total_harga, 
                    tf.tgl_sewa, 
                    t.nama_lengkap AS nama_tamu,
                    f.nama_fasilitas
                FROM transaksi_fasilitas tf
                JOIN tamu t ON tf.id_tamu = t.id_tamu
                JOIN fasilitas f ON tf.id_fasilitas = f.id_fasilitas
                WHERE 
                    tf.status_transaksi = 'Paid' AND 
                    tf.tgl_sewa BETWEEN '{$tgl_mulai_db} 00:00:00' AND '{$tgl_akhir_db} 23:59:59'
                ORDER BY tf.tgl_sewa DESC
            ";
            $result_fasilitas_detail = $koneksi->query($sql_fasilitas_detail);
            
            if ($result_fasilitas_detail && $result_fasilitas_detail->num_rows > 0):
            ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Tamu</th>
                        <th>Fasilitas</th>
                        <th>Tanggal Sewa</th>
                        <th>PENDAPATAN FASILITAS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result_fasilitas_detail->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo htmlspecialchars($row['id_transaksi']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama_tamu']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama_fasilitas']); ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($row['tgl_sewa'])); ?></td>
                        <td><strong style="color: #9b59b6;">Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                 <p style="text-align: center; color: #7f8c8d; padding: 20px;">
                    Tidak ada data transaksi fasilitas Paid dalam rentang tanggal ini.
                 </p>
            <?php endif; ?>
        </div>
        </div>

    <?php include '../../includes/footer.php'; ?>
    <script>
        // Memastikan field tanggal tidak bisa diubah saat Periode Cepat dipilih
        document.addEventListener('DOMContentLoaded', function() {
            const periodeSelect = document.getElementById('periode_cepat');
            const tglMulaiInput = document.getElementById('tgl_mulai');
            const tglAkhirInput = document.getElementById('tgl_akhir');
            
            function toggleDateInputs() {
                const isDisabled = periodeSelect.value !== 'custom';
                tglMulaiInput.disabled = isDisabled;
                tglAkhirInput.disabled = isDisabled;
            }

            // Panggil saat dimuat dan saat nilai dropdown berubah
            toggleDateInputs();
            periodeSelect.addEventListener('change', toggleDateInputs);
        });
    </script>
</body>
</html> 