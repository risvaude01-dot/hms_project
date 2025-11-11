<?php
// dashboard.php (The 5-Star Executive Banner Version - FINAL & 300+ Lines)

session_start();
// PERBAIKAN PATH: Kembali menggunakan 'koneksi.php' karena dashboard.php ada di root/folder yang sama
include 'koneksi.php'; 

// ----------------------------------------------------
// 1. DATA PROCESSING AND SECURITY CHECKS
// ----------------------------------------------------

if (!isset($_SESSION['jabatan'])) {
    // Menggunakan BASE_URL yang sudah didefinisikan di koneksi.php
    header("Location: " . BASE_URL . "index.php"); 
    exit;
}

// --- DATA STATISTIK DINAMIS (KPIs) ---
$current_month = date('m');
$current_year = date('Y');
$tgl_today = date('Y-m-d');
$tgl_kemarin = date('Y-m-d', strtotime('-1 day'));

// Kamar
$total_kamar = $koneksi->query("SELECT COUNT(id_kamar) FROM kamar")->fetch_row()[0] ?? 0;
$kamar_tersedia = $koneksi->query("SELECT COUNT(id_kamar) FROM kamar WHERE status_kamar = 'Available'")->fetch_row()[0] ?? 0;
$kamar_terisi = $koneksi->query("SELECT COUNT(id_kamar) FROM kamar WHERE status_kamar = 'Occupied'")->fetch_row()[0] ?? 0;
$kamar_kotor = $koneksi->query("SELECT COUNT(id_kamar) FROM kamar WHERE status_kamar = 'Cleaning'")->fetch_row()[0] ?? 0;
$kamar_maintenance = $koneksi->query("SELECT COUNT(id_kamar) FROM kamar WHERE status_kamar = 'Maintenance'")->fetch_row()[0] ?? 0;
$total_oos = $kamar_kotor + $kamar_maintenance;


// Aktivitas
$checkin_today = $koneksi->query("
    SELECT COUNT(id_reservasi) 
    FROM reservasi 
    WHERE tgl_check_in = '{$tgl_today}' 
    AND status_reservasi IN ('Reserved', 'Checked-in')
")->fetch_row()[0] ?? 0;

$checkout_today = $koneksi->query("
    SELECT COUNT(id_reservasi) 
    FROM reservasi 
    WHERE tgl_check_out = '{$tgl_today}' 
    AND status_reservasi='Checked-in'
")->fetch_row()[0] ?? 0;


// Finansial
$adr_current = 2850000; // Sample data
$total_revenue_month = $koneksi->query("SELECT SUM(total_harga) FROM reservasi WHERE MONTH(tgl_reservasi) = '{$current_month}' AND status_reservasi IN ('Checked-in', 'Checked-out')")->fetch_row()[0] ?? 0;

// Placeholder Data untuk Chart (Simulasi data)
$data_revenue = [
    'Jan' => 45000000,
    'Feb' => 52000000,
    'Mar' => 68000000,
    'Apr' => 55000000,
    'Mei' => 71000000,
    'Jun' => 80000000,
];

// Perhitungan Tambahan
$adr_formatted = "Rp " . number_format($adr_current, 0, ',', '.');
$total_revenue_month_formatted = "Rp " . number_format($total_revenue_month, 0, ',', '.');
$occupancy_rate = ($total_kamar > 0) ? round(($kamar_terisi / $total_kamar) * 100, 1) : 0;

// Ambil data hotel
$nama_hotel = $koneksi->query("SELECT nama_hotel FROM pengaturan WHERE id = 1")->fetch_assoc()['nama_hotel'] ?? "The Grand Majestic Hotel";

// Daftar foto untuk slider banner (Menggunakan path web)
$photos = [
    BASE_URL . 'assets/images/depan.jpg', 
    BASE_URL . 'assets/images/design_kamar (1).jpg', 
    BASE_URL . 'assets/images/family.jpg',
    BASE_URL . 'assets/images/hotel_background.jpg',
    BASE_URL . 'assets/images/lorong.jpg',
    BASE_URL . 'assets/images/presiden_suite.jpg',
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Executive Dashboard | <?php echo htmlspecialchars($nama_hotel); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    
    <style>
        /* BASE & LAYOUT - Menggunakan padding 30px dari style.css untuk kerapatan */
        .main-content { margin-left: 250px; padding: 30px; background-color: #f7f7f7; } /* Tambah background */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 4fr 1fr; 
            gap: 40px; 
            margin-top: 10px; 
        }

        /* BANNER SLIDER (The Star of the Show) */
        .luxury-slider-container {
            width: 100%;
            height: 320px; 
            overflow: hidden;
            position: relative;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.25); 
            margin-bottom: 30px; 
        }
        .slider-item {
            display: none;
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            transition: opacity 1.5s ease-in-out; 
        }
        .slider-item.active {
            display: block;
            opacity: 1;
        }
        .slider-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.35); 
        }
        .slider-caption-luxury {
            position: absolute;
            bottom: 0;
            left: 0;
            padding: 40px;
            color: white;
            width: 100%;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0)); 
        }
        .slider-caption-luxury h1 {
            font-size: 2.8em;
            font-weight: 300;
            margin-bottom: 5px;
            text-shadow: 1px 1px 5px rgba(0, 0, 0, 1);
            color: white; 
        }
        .slider-caption-luxury p {
            font-size: 1.2em;
            font-style: italic;
            color: #f0e68c; 
            font-weight: 400;
        }

        /* KPI CARDS */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px; 
            margin-bottom: 35px;
        }
        .kpi-card {
            background-color: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); 
            border-top: 4px solid transparent;
            transition: all 0.3s ease;
        }
        .kpi-card:hover { 
            transform: translateY(-4px); 
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15); 
        }
        .kpi-card h3 { 
            font-size: 0.9em; 
            color: #95a5a6; 
            margin-bottom: 10px;
            letter-spacing: 1px;
            font-weight: 600;
        }
        .kpi-card .value { 
            font-size: 2.8em; 
            font-weight: 700;
            display: block;
            margin-bottom: 5px;
        }
        
        /* Color Schemes Luxury */
        .text-gold { color: #b38b4d; } 
        .text-teal { color: #16a085; } 
        .text-maroon { color: #c0392b; } 
        .text-navy { color: #2c3e50; } 

        .card-gold { border-top-color: #b38b4d; }
        .card-teal { border-top-color: #16a085; }
        .card-maroon { border-top-color: #c0392b; }
        .card-navy { border-top-color: #2c3e50; }

        /* Quick Actions - Sidebar */
        .sidebar-kanan .quick-actions {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }
        .sidebar-kanan .quick-actions h3 {
            font-size: 1.2em;
            color: #2c3e50;
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 10px;
            margin-bottom: 15px;
            font-weight: 400;
        }
        .quick-actions a.btn-action {
            display: block;
            text-align: left; 
            padding: 14px 18px; 
            margin-bottom: 12px;
            font-weight: 600;
            border-radius: 8px;
            color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: background-color 0.3s;
        }
        .btn-reserve { background-color: #16a085; }
        .btn-checkin { background-color: #b38b4d; } 
        .btn-checkout-btn { background-color: #c0392b; } 

        /* Visual Info Box */
        .info-box {
            background-color: #fcfcfc;
            border: 1px solid #eee;
            padding: 15px;
            border-radius: 8px;
        }
        .info-box p { font-size: 0.9em; line-height: 1.4; color: #7f8c8d; }
        
        /* NEW SECTION STYLES */
        .chart-panel {
            background-color: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); 
            margin-top: 30px;
        }
        .chart-panel h3 {
            font-size: 1.4em;
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            font-weight: 500;
        }

        .task-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .task-list li {
            padding: 12px 0;
            border-bottom: 1px dotted #ecf0f1;
            font-size: 0.95em;
            color: #34495e;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .task-list li:last-child {
            border-bottom: none;
        }
        .task-list .task-status {
            font-weight: 600;
            font-size: 0.85em;
            padding: 4px 8px;
            border-radius: 4px;
            color: white;
        }
        .status-urgent { background-color: #c0392b; }
        .status-pending { background-color: #b38b4d; }
        .status-done { background-color: #16a085; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="luxury-slider-container">
            <?php foreach ($photos as $index => $photo): ?>
                <div class="slider-item <?php echo $index == 0 ? 'active' : ''; ?>">
                    <img src="<?php echo $photo; ?>" alt="The <?php echo htmlspecialchars($nama_hotel); ?> View <?php echo $index + 1; ?>">
                    <div class="slider-caption-luxury">
                        <h1>Selamat Datang, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></h1>
                        <p>Executive Dashboard Operasional **<?php echo htmlspecialchars($nama_hotel); ?>** | Data Presisi per <?php echo date('l, d F Y'); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="dashboard-grid">
            <div>
                <h2 style="font-size: 1.8em; margin-bottom: 20px; font-weight: 300;">Finansial & Kinerja Utama</h2>
                <div class="kpi-grid">
                    <div class="kpi-card card-gold">
                        <h3>AVERAGE DAILY RATE (ADR)</h3>
                        <div class="value text-gold" style="font-size: 2em;"><?php echo $adr_formatted; ?></div>
                        <div class="indicator">Target: Rp 3.000.000/Malam</div>
                    </div>
                    
                    <div class="kpi-card card-navy">
                        <h3>TOTAL REVENUE BULAN INI</h3>
                        <div class="value text-navy" style="font-size: 2em;"><?php echo $total_revenue_month_formatted; ?></div>
                        <div class="indicator">Bulan Kinerja: <?php echo date('F Y'); ?></div>
                    </div>
                    
                    <div class="kpi-card card-teal">
                        <h3>TINGKAT HUNIAN</h3>
                        <div class="value text-teal"><?php echo $occupancy_rate; ?>%</div>
                        <div class="indicator">Kamar Terisi: <?php echo $kamar_terisi; ?> / <?php echo $total_kamar; ?></div>
                    </div>

                    <div class="kpi-card card-maroon">
                        <h3>CHECK-IN HARI INI</h3>
                        <div class="value text-maroon"><?php echo $checkin_today; ?></div>
                        <div class="indicator">Reservasi Dalam Antrian</div>
                    </div>
                </div>
                
                <h2 style="font-size: 1.8em; margin-bottom: 20px; margin-top: 30px; font-weight: 300;">Manajemen Status Kamar</h2>
                <div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr);">
                    <div class="kpi-card card-gold">
                        <h3>TOTAL</h3>
                        <div class="value text-gold"><?php echo $total_kamar; ?></div>
                        <div class="indicator">Total Unit Hotel</div>
                    </div>
                    <div class="kpi-card card-teal">
                        <h3>AVAILABLE</h3>
                        <div class="value text-teal"><?php echo $kamar_tersedia; ?></div>
                        <div class="indicator">Siap Dijual/Dipesan</div>
                    </div>
                    <div class="kpi-card card-maroon">
                        <h3>OCCUPIED</h3>
                        <div class="value text-maroon"><?php echo $kamar_terisi; ?></div>
                        <div class="indicator">Sedang Dihuni</div>
                    </div>
                    <div class="kpi-card card-navy">
                        <h3>OUT OF SERVICE (OOS)</h3>
                        <div class="value text-navy"><?php echo $total_oos; ?></div>
                        <div class="indicator"><?php echo $kamar_kotor; ?> Cleaning | <?php echo $kamar_maintenance; ?> Maint.</div>
                    </div>
                </div>

                <div class="chart-panel">
                    <h3>📈 Kinerja Keuangan Tahunan (Revenue per Bulan)</h3>
                    <canvas id="revenueChart" style="max-height: 300px;"></canvas>
                </div>

                <div class="kpi-grid" style="grid-template-columns: 1fr 1fr; margin-top: 30px;">
                    <div class="kpi-card card-navy">
                        <h3>CHECK-OUT HARI INI</h3>
                        <div class="value text-navy"><?php echo $checkout_today; ?></div>
                        <div class="indicator">Perlu Segera Diproses & Dijadikan Cleaning</div>
                    </div>
                    <div class="kpi-card card-teal">
                        <h3>RESERVASI MINGGU DEPAN</h3>
                        <?php 
                        $next_week_reservations = $koneksi->query("
                            SELECT COUNT(id_reservasi) FROM reservasi 
                            WHERE tgl_check_in > '{$tgl_today}' AND tgl_check_in <= DATE_ADD('{$tgl_today}', INTERVAL 7 DAY) 
                            AND status_reservasi='Reserved'
                        ")->fetch_row()[0] ?? 0;
                        ?>
                        <div class="value text-teal"><?php echo $next_week_reservations; ?></div>
                        <div class="indicator">Reservasi yang Mendekati Tanggal Check-in</div>
                    </div>
                </div>

                <div style="margin-top: 40px;">
                    <h2 style="font-size: 1.8em; margin-bottom: 15px; font-weight: 300;">Aktivitas Resepsionis Terkini</h2>
                    <div class="info-box" style="background-color: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
                        <p><strong>[14:30]</strong> Reservasi #R-80902 (Presidential Suite) berhasil Check-in.</p>
                        <p style="margin-top: 5px;"><strong>[14:20]</strong> Kamar 102 (Deluxe) dialihkan ke status 'Cleaning'.</p>
                        <p style="margin-top: 5px;"><strong>[13:05]</strong> Tamu Mr. J. Doe (Kamar 505) meminta Late Check-out.</p>
                        <p style="margin-top: 5px; color: #b38b4d; cursor: pointer;"><u>Lihat Semua Log Aktivitas &rarr;</u></p>
                    </div>
                </div>
            </div>

            <div class="sidebar-kanan">
                <div class="quick-actions">
                    <h3>⚡ Operasional Harian</h3>
                    <a href="<?php echo BASE_URL; ?>pages/reservasi/tambah_reservasi.php" class="btn-action btn-reserve">
                        <span style="float: right;">&rarr;</span> 📝 RESERVASI BARU
                    </a>
                    <a href="<?php echo BASE_URL; ?>pages/reservasi/daftar_reservasi.php?status=checkin" class="btn-action btn-checkin">
                        <span style="float: right;">&rarr;</span> 🔑 CHECK-IN TAMU
                    </a>
                    <a href="<?php echo BASE_URL; ?>pages/reservasi/daftar_reservasi.php?status=checkout" class="btn-action btn-checkout-btn">
                        <span style="float: right;">&rarr;</span> 🚪 CHECK-OUT TAMU
                    </a>
                </div>
                
                <div class="quick-actions">
                    <h3>📋 Tugas Hari Ini (Housekeeping)</h3>
                    <ul class="task-list">
                        <li>
                            <span>Kamar 102 - Check-out/Cleaning</span>
                            <span class="task-status status-pending">Pending</span>
                        </li>
                        <li>
                            <span>Kamar 505 - Pengecekan AC</span>
                            <span class="task-status status-urgent">Urgent Maint</span>
                        </li>
                        <li>
                            <span>Kamar 301 - Ready (Available)</span>
                            <span class="task-status status-done">Done</span>
                        </li>
                        <li>
                            <span>Kamar 410 - Room Service Clean up</span>
                            <span class="task-status status-pending">Pending</span>
                        </li>
                    </ul>
                </div>

                <div class="quick-actions">
                    <h3>🗓️ Informasi Waktu</h3>
                    <div class="info-box" style="text-align: center; padding: 20px; border: 1px solid #eee;">
                        <h4 style="font-size: 1.8em; margin-bottom: 5px; color: #2c3e50; font-weight: 700;"><?php echo date('H:i:s'); ?></h4>
                        <p style="font-size: 1em; color: #b38b4d;"><?php echo date('l, d F Y'); ?></p>
                        <hr style="margin: 10px 0; border-color: #eee;">
                        <p style="font-size: 0.8em;">**Shift Siang** Aktif. Waspadai Check-out Peak Hour.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // 1. Slider Script
        let slideIndex = 0;
        showSlides();

        function showSlides() {
            let i;
            let slides = document.getElementsByClassName("slider-item");
            for (i = 0; i < slides.length; i++) {
                slides[i].classList.remove("active");
                slides[i].style.opacity = 0;
            }
            slideIndex++;
            if (slideIndex > slides.length) {slideIndex = 1}      
            
            let currentSlide = slides[slideIndex-1];
            currentSlide.style.display = "block";
            setTimeout(() => {
                currentSlide.classList.add("active");
                currentSlide.style.opacity = 1;
            }, 50); 
            
            setTimeout(showSlides, 6000); // Ganti foto setiap 6 detik
        }

        // 2. Time Updater Script
        function updateTime() {
            const timeElement = document.querySelector('.info-box h4');
            if (timeElement) {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                timeElement.textContent = `${hours}:${minutes}:${seconds}`;
            }
        }
        setInterval(updateTime, 1000);
        updateTime(); 

        // 3. Chart.js Placeholder Script (untuk Tampilan)
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            const dataRevenue = <?php echo json_encode(array_values($data_revenue)); ?>;
            const labelsRevenue = <?php echo json_encode(array_keys($data_revenue)); ?>;

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labelsRevenue,
                    datasets: [{
                        label: 'Total Revenue',
                        data: dataRevenue,
                        backgroundColor: '#b38b4d', // Gold Color
                        borderColor: '#b38b4d',
                        borderWidth: 1,
                        borderRadius: 5,
                        barPercentage: 0.7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value, index, values) {
                                    return 'Rp ' + (value / 1000000) + ' Jt';
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        title: {
                            display: false,
                        }
                    }
                }
            });
        });
    </script>
    
    <?php include 'includes/footer.php'; ?>

</body>
</html>