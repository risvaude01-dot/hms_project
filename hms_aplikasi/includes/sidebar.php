<?php
// File: includes/sidebar.php (Fixed & Cleaned)

// PENTING: Jika file yang memanggil sidebar belum ada session_start(), UNCOMMENT baris ini:
if (session_status() == PHP_SESSION_NONE) { session_start(); }

// Cek BASE_URL jika belum didefinisikan 
if (!defined('BASE_URL')) {
    // BASE_URL disesuaikan dengan http://localhost/hms_project/hms_aplikasi/
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// Ambil jabatan dan ubah ke huruf kecil dan trim untuk pengecekan yang aman
$raw_jabatan = $_SESSION['jabatan'] ?? 'Guest';
$jabatan = strtolower(trim($raw_jabatan)); 
$nama_user = $_SESSION['nama_lengkap'] ?? 'User';

// --- FUNGSI HELPER UNTUK MENGATUR KELAS AKTIF ---
function get_active_class($page_path) {
    // Mendapatkan URI saat ini
    $current_uri = $_SERVER['REQUEST_URI'];
    
    // Mengecek apakah URI mengandung path spesifik
    // Gunakan stripos untuk pengecekan yang lebih fleksibel
    if (stripos($current_uri, $page_path) !== false) {
        return 'active';
    }
    return '';
}

// --- DEFINISI HAK AKSES BERDASARKAN JABATAN ---
$is_admin = ($jabatan === 'admin'); 
$is_manajer = ($jabatan === 'manager' || $jabatan === 'manajer'); 
$is_super_user = in_array($jabatan, ['admin', 'manager', 'manajer']); 
$is_front_office_user = in_array($jabatan, ['admin', 'manager', 'manajer', 'resepsionis', 'front office']); 
$is_housekeeping_user = in_array($jabatan, ['admin', 'manager', 'manajer', 'housekeeping']); 
$is_finance_user = in_array($jabatan, ['admin', 'manager', 'manajer', 'finance']); 

// --- JABATAN YANG BISA MELIHAT LAPORAN ABSENSI ---
$is_absensi_reporter = $is_super_user; // Hanya Admin dan Manajer yang lihat laporan absensi

// --- Variabel untuk menentukan apakah menu Absensi sedang aktif (untuk sub-menu) ---
$is_absensi_menu_active = (
    stripos($_SERVER['REQUEST_URI'], 'pages/absensi/laporan_absensi.php') !== false ||
    stripos($_SERVER['REQUEST_URI'], 'pages/absensi/laporan_absensi_rekap.php') !== false
);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 

<style>
    /* Definisi variabel warna (Asumsi sama dengan style.css) */
    :root {
        --primary-color: #f39c12; 
        --secondary-color: #2c3e50; 
        --text-light: #ecf0f1; 
        --danger-color: #e74c3c; 
        --border-color: #34495e; 
    }

    /* ************************************************* */
    /* CSS SIDEBAR UTAMA */
    /* ************************************************* */
    .sidebar {
        width: 300px; 
        padding: 20px 0;
        position: fixed;
        top: 0; 
        left: 0; 
        height: 100%;
        overflow-y: auto;
        box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
        background-color: var(--secondary-color);
        color: var(--text-light);
        border-right: 1px solid var(--border-color);
        z-index: 1000; 
    }
    .main-content {
        margin-left: 300px; /* Offset content agar tidak tertutup sidebar */
        padding: 20px;
    }
    .sidebar-header {
        text-align: center;
        padding: 25px 0 15px;
        border-bottom: 1px solid var(--border-color);
        margin-bottom: 20px;
    }
    .sidebar-header img {
        width: 100px; 
        height: 100px; 
        margin-bottom: 5px;
        border-radius: 50%; 
    }
    .sidebar-header h2 {
        color: var(--primary-color);
        font-size: 1.5em; 
        margin-top: 0;
    }
    .sidebar-header p {
        font-size: 0.8em; 
        color: #bdc3c7;
    }
    .user-info { 
        padding: 0 20px 15px; 
        border-bottom: 1px solid var(--border-color); 
        margin-bottom: 15px; 
    }
    .user-info h3 { 
        font-size: 1.2em; 
        color: var(--text-light); 
        margin-bottom: 3px; 
    }
    .user-info .user-role { 
        font-size: 0.9em; 
        color: var(--primary-color); 
        font-weight: bold; 
    }
    .nav-links { list-style: none; padding: 0; margin: 0; }
    
    /* JUDUL SECTION */
    .nav-links .nav-title {
        color: #7f8c8d;
        font-size: 0.9em;
        text-transform: uppercase;
        padding: 10px 20px;
        margin-top: 20px; 
        margin-bottom: 5px;
        display: block;
        font-weight: 600;
    }

    /* LINK NAVIGASI UTAMA */
    .nav-links .nav-item-base a {
        display: block;
        padding: 14px 20px; 
        color: var(--text-light);
        text-decoration: none;
        font-size: 1.1em; 
        transition: background-color 0.2s, color 0.2s;
    }
    .nav-links .nav-item-base a:hover { 
        background-color: #34495e; 
        color: white; 
    }
    
    /* STYLE UNTUK MENU AKTIF */
    .nav-links .nav-item-base a.active,
    .nav-links .nav-item-base.active-parent > a { /* Tambahkan active-parent */
        background-color: var(--primary-color); /* Warna oranye aktif */
        color: var(--secondary-color); /* Teks gelap */
        font-weight: bold;
    }
    .nav-links .nav-item-base a.active:hover {
        background-color: #e67e22; /* sedikit lebih gelap dari primary */
        color: var(--secondary-color);
    }
    
    /* SUB MENU STYLE */
    .nav-links ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .nav-links .nav-item-sub a {
        display: block;
        padding: 10px 20px 10px 40px; /* Indentasi */
        color: #bdc3c7;
        font-size: 1em;
        transition: color 0.2s;
    }
    .nav-links .nav-item-sub a:hover {
        color: white;
        background-color: #34495e; 
    }
    .nav-links .nav-item-sub a.active {
        color: var(--primary-color); /* Warna aktif sub-menu */
        background-color: #34495e;
    }

    /* ************************************************* */
    /* CSS LAINNYA */
    /* ************************************************* */
    .logout-link {
        background-color: var(--danger-color) !important;
        margin: 15px 10px 10px !important;
        text-align: center;
        border-radius: 4px;
        padding: 10px 20px !important;
    }
    .logout-link:hover {
        background-color: #a33226 !important;
    }
</style>

<div class="sidebar">
    <div class="sidebar-header">
        <img src="<?php echo BASE_URL; ?>assets/images/logo_hms.png" alt="HMS Logo">
        <h2>Hotel Bintang Luxury</h2>
        <p>Hotel Management System</p>
    </div>

    <div class="user-info">
        <h3><?php echo htmlspecialchars($nama_user); ?></h3>
        <span class="user-role"><?php echo htmlspecialchars($raw_jabatan); ?></span> 
    </div>

    <ul class="nav-links">
        <li class="nav-item-base">
            <a href="<?php echo BASE_URL; ?>dashboard.php" class="<?php echo get_active_class('dashboard.php'); ?>">
                <i class="fa fa-tachometer" style="margin-right: 10px;"></i> 🏠 Dashboard
            </a>
        </li>
        
        <?php if ($is_super_user): ?>
            <li class="nav-title">Master Data & Sistem</li>
            
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/master_data/manajemen_karyawan.php" 
                    class="<?php echo get_active_class('manajemen_karyawan.php'); ?>"> 
                    <i class="fa fa-users" style="margin-right: 10px;"></i> 👥 Manajemen Karyawan
                </a>
            </li>
            
            <li class="nav-item-base <?php echo $is_absensi_menu_active ? 'active-parent' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>pages/absensi/laporan_absensi.php" class="<?php echo get_active_class('absensi/laporan_absensi.php'); ?>">
                    <i class="fa fa-list-alt" style="margin-right: 10px;"></i> 📊 Laporan Absensi
                </a>
                <ul>
                    <li class="nav-item-sub">
                        <a href="<?php echo BASE_URL; ?>pages/absensi/laporan_absensi.php" class="<?php echo get_active_class('absensi/laporan_absensi.php'); ?>">
                            <i class="fa fa-file-text-o"></i> Laporan Harian
                        </a>
                    </li>
                    <li class="nav-item-sub">
                        <a href="<?php echo BASE_URL; ?>pages/absensi/laporan_absensi_rekap.php" class="<?php echo get_active_class('absensi/laporan_absensi_rekap.php'); ?>">
                            <i class="fa fa-th-list"></i> Rekap Bulanan
                        </a>
                    </li>
                </ul>
            </li>
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/master_data/manajemen_kamar.php" class="<?php echo get_active_class('manajemen_kamar.php'); ?>">
                    <i class="fa fa-bed" style="margin-right: 10px;"></i> 🚪 Manajemen Kamar
                </a>
            </li>
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/master_data/manajemen_tipe_kamar.php" class="<?php echo get_active_class('manajemen_tipe_kamar.php'); ?>">
                    <i class="fa fa-tags" style="margin-right: 10px;"></i> 🛏️ Tipe Kamar & Tarif
                </a>
            </li>
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/master_data/manajemen_layanan.php" class="<?php echo get_active_class('manajemen_layanan.php'); ?>">
                    <i class="fa fa-cutlery" style="margin-right: 10px;"></i> 🛎️ Layanan Hotel
                </a>
            </li>
            
            <?php if ($is_manajer || $is_admin): ?> 
                <li class="nav-item-base">
                    <a href="<?php echo BASE_URL; ?>pages/sistem/pengaturan.php" class="<?php echo get_active_class('pengaturan.php'); ?>">
                        <i class="fa fa-cog" style="margin-right: 10px;"></i> ⚙️ Pengaturan Hotel
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($is_front_office_user): ?>
            <li class="nav-title">Reservasi & Front Office</li>
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/reservasi/tambah_reservasi.php" class="<?php echo get_active_class('tambah_reservasi.php'); ?>">
                    <i class="fa fa-plus-square" style="margin-right: 10px;"></i> 📝 Reservasi Baru
                </a>
            </li>
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/reservasi/daftar_reservasi.php" class="<?php echo get_active_class('daftar_reservasi.php'); ?>">
                    <i class="fa fa-calendar-check-o" style="margin-right: 10px;"></i> 📅 Daftar Reservasi
                </a>
            </li>
            
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/kamar/status_kamar.php" class="<?php echo get_active_class('pages/kamar/status_kamar.php'); ?>">
                    <i class="fa fa-bed" style="margin-right: 10px;"></i> 🚪 Status Kamar
                </a>
            </li>
            
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/transaksi_fasilitas/index.php" class="<?php echo get_active_class('transaksi_fasilitas/index.php'); ?>">
                    <i class="fa fa-ticket" style="margin-right: 10px;"></i> 🏊 Transaksi Fasilitas
                </a>
            </li>
        <?php endif; ?>
        
        <?php if ($is_housekeeping_user): ?>
            <li class="nav-title">Housekeeping</li>
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/housekeeping/status_kamar.php" 
                    class="<?php echo get_active_class('housekeeping/status_kamar.php'); ?>"> 
                    <i class="fa fa-refresh" style="margin-right: 10px;"></i> 🧹 Update Status Kamar
                </a>
            </li>
        <?php endif; ?>

        <?php if ($is_finance_user): ?>
            <li class="nav-title">Laporan & Keuangan</li>
            
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>penggajian.php" class="<?php echo get_active_class('penggajian.php'); ?>">
                    <i class="fa fa-calculator" style="margin-right: 10px;"></i> 💵 Penggajian Karyawan
                </a>
            </li>
            
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/sistem/laporan_penjualan.php" class="<?php echo get_active_class('laporan_penjualan.php'); ?>">
                    <i class="fa fa-line-chart" style="margin-right: 10px;"></i> 📈 Laporan Penjualan
                </a>
            </li>
            <li class="nav-item-base">
                <a href="<?php echo BASE_URL; ?>pages/sistem/laporan_tamu.php" class="<?php echo get_active_class('laporan_tamu.php'); ?>">
                    <i class="fa fa-book" style="margin-right: 10px;"></i> 📋 Laporan Tamu
                </a>
            </li>
        <?php endif; ?>

        
        <li class="nav-title">Akun</li>
        <li class="nav-item-base">
            <a href="<?php echo BASE_URL; ?>pages/profil/profil.php" class="<?php echo get_active_class('pages/profil/profil.php'); ?>">
                <i class="fa fa-user-circle" style="margin-right: 10px;"></i> 👤 Profil Saya
            </a>
        </li>
        <li class="nav-item-base">
            <a href="<?php echo BASE_URL; ?>logout.php" class="logout-link">
                <i class="fa fa-sign-out" style="margin-right: 10px;"></i> ➡️ Logout
            </a>
        </li>
    </ul>
</div>