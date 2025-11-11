<?php
// File: hms_aplikasi/pages/reservasi/daftar_reservasi.php 
// FIX: Integrasi Pesan Redirect Sukses & Penyempurnaan Logika Status/Tampilan.

session_start();
// Pastikan path ke koneksi.php sudah benar
include '../../koneksi.php'; 

// Cek apakah BASE_URL sudah didefinisikan (penting untuk redirect)
if (!defined('BASE_URL')) {
    // Jika belum didefinisikan, beri nilai default (sesuaikan jika perlu)
    define('BASE_URL', '/'); 
}

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

$active_page = 'daftar_reservasi.php';

// ----------------------------------------------------
// 1. LOGIKA PESAN (Menerima dari redirect 'buat_reservasi.php' atau 'booking_aksi.php')
//    FIX: Menghindari redirect loop. Hanya simpan ke session jika ada GET, 
//    lalu hapus GET untuk menghindari pengulangan.
// ----------------------------------------------------
if (isset($_GET['msg']) && isset($_GET['status'])) {
    // Simpan pesan dari redirect ke session agar bisa ditampilkan di body HTML
    $_SESSION['pesan'] = [
        $_GET['status'] == 'success' ? 'success' : 'danger', // Map status ke class alert
        htmlspecialchars(urldecode($_GET['msg']))
    ];
    // Redirect ke halaman yang sama TANPA parameter status/msg untuk membersihkan URL, 
    // tapi tetap mempertahankan filter status saat ini.
    $redirect_url = "daftar_reservasi.php";
    if (isset($_GET['debug'])) {
        $redirect_url .= "?debug=true";
    } elseif (isset($_GET['current_status'])) {
        // Gunakan parameter ini untuk memastikan setelah redirect kembali ke tab yang benar
        $redirect_url .= "?status=" . $_GET['current_status'];
    }
    header("Location: " . $redirect_url);
    exit;
}


// ----------------------------------------------------
// 2. LOGIKA FILTER STATUS (Penyederhanaan Status Logic)
// ----------------------------------------------------

// Ambil status saat ini dari GET atau default ke 'pending'
$current_status = $_GET['status'] ?? 'pending'; 
$title_suffix = "Reservasi Aktif"; 

// Fungsi untuk menormalisasi status agar konsisten dengan CSS class
function normalize_status($status_raw) {
    return strtolower(str_replace([' ', '-'], '', $status_raw));
}

// Fungsi untuk menentukan filter SQL berdasarkan status tab yang dipilih
function get_sql_status_filter($status) {
    if ($status == 'pending') {
        // Mencakup: Belum dikonfirmasi (pending), Sudah dialokasikan (allocated), Sudah dikonfirmasi (Dikonfirmasi)
        return "IN ('pending', 'allocated', 'Dikonfirmasi')";
    } elseif ($status == 'checkedin') {
        // Mencakup: Sudah Check-in (checked-in/checkedin), Sedang menginap (occupied)
        return "IN ('checkedin', 'occupied', 'Checked-In')";
    } elseif ($status == 'completed') {
        // Mencakup: Sudah Check-out (checked-out/checkedout), Dibatalkan (cancelled/Dibatalkan)
        return "IN ('checkedout', 'cancelled', 'Checked-Out', 'Dibatalkan')";
    } elseif ($status == 'all') {
        // Semua status yang menunjukkan masih ada potensi action
        return "NOT IN ('checkedout', 'cancelled', 'Checked-Out', 'Dibatalkan')"; 
    }
    return "IN ('pending', 'allocated', 'Dikonfirmasi')"; // Default
}

// Tentukan WHERE clause dan judul berdasarkan status
if (isset($_GET['debug'])) {
    $sql_where_clause = ""; // Jika debug, tampilkan semua tanpa WHERE
    $title_suffix = "DEBUG: SEMUA DATA RESERVASI";
} else {
    $sql_status_filter = get_sql_status_filter($current_status);
    // Tambahkan 'r.id_kamar IS NULL' pada status pending jika ingin memprioritaskan yang belum dialokasi, tapi untuk filter utama cukup berdasarkan status booking.
    $sql_where_clause = "WHERE r.status_booking " . $sql_status_filter;
    
    // Tentukan Judul Berdasarkan Status
    if ($current_status == 'pending') {
        $title_suffix = "Reservasi Incoming (Belum Check-In)";
    } elseif ($current_status == 'checkedin') {
        $title_suffix = "Tamu Sedang Menginap (In-House)";
    } elseif ($current_status == 'completed') {
        $title_suffix = "Riwayat Reservasi (Selesai/Dibatalkan)";
    } elseif ($current_status == 'all') {
        $title_suffix = "Semua Reservasi Aktif";
    }
}


// ----------------------------------------------------
// 3. QUERY UTAMA
// ----------------------------------------------------
$sql = "
    SELECT 
        r.id_booking, 
        r.tgl_check_in, 
        r.tgl_check_out, 
        r.total_harga, 
        r.status_booking, 
        r.jumlah_kamar, 
        r.id_kamar, 
        r.id_tipe_kamar,
        r.tanggal_booking, 
        COALESCE(t.nama_lengkap, 'Tamu N/A') AS nama_tamu, 
        k.nomor_kamar,
        COALESCE(r.id_tipe_kamar, k.id_tipe_kamar) AS valid_id_tipe_kamar, 
        tk.nama_tipe AS nama_tipe_kamar 
    FROM booking r 
    LEFT JOIN tamu t ON r.id_tamu = t.id_tamu 
    LEFT JOIN kamar k ON r.id_kamar = k.id_kamar
    LEFT JOIN tipe_kamar tk ON tk.id_tipe = COALESCE(r.id_tipe_kamar, k.id_tipe_kamar)
    " . $sql_where_clause . "
    ORDER BY r.tgl_check_in ASC, FIELD(r.status_booking, 'pending', 'allocated', 'Dikonfirmasi', 'Checked-In', 'occupied', 'Checked-Out', 'Dibatalkan')
";

// Hapus fungsi get_sql_status_filter dari sini karena sudah dipindahkan ke atas dan dipanggil
// di dalam logika penentuan $sql_where_clause

$result = $koneksi->query($sql);

if (!$result) {
    die("Query Error Reservasi: " . $koneksi->error);
}

// Fungsi helper untuk menentukan class aktif pada tab
function is_active_tab($status, $current) {
    if (isset($_GET['debug'])) return '';
    return $status == $current ? 'active' : '';
}

// Deklarasi path (sudah benar)
$path_layanan = BASE_URL . 'pages/reservasi/'; 

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title_suffix; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* CSS STYLING */
        .main-content { padding-top: 20px; }
        h1 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; font-weight: 400; color: #2c3e50; }
        
        /* ALERT STYLING */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            font-weight: 600;
        }
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }

        /* === TAB STYLING === */
        .tab-nav { margin-bottom: 20px; border-bottom: 2px solid #eee; display: flex; }
        .tab-nav a {
            padding: 10px 20px;
            text-decoration: none;
            color: #7f8c8d;
            font-weight: 600;
            border-bottom: 3px solid transparent;
            margin-right: 5px;
            transition: all 0.3s ease;
        }
        .tab-nav a:hover, .tab-nav a.active {
            color: #f39c12; 
            border-bottom-color: #f39c12;
            background-color: #fafafa;
        }

        /* === TABLE STYLING === */
        .data-table { width: 100%; border-collapse: separate; border-spacing: 0; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .data-table th, .data-table td { 
            padding: 15px 15px; 
            border: none; 
            border-bottom: 1px solid #f0f0f0; 
            text-align: left;
            vertical-align: middle; 
            font-size: 0.9em;
        }
        .data-table th { 
            background-color: #2c3e50; 
            color: white; 
            font-weight: 600; 
            text-transform: uppercase;
        }
        .data-table tr:hover {
            background-color: #f9f9f9;
        }
        
        /* === STATUS BADGE STYLING === */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 700;
            display: inline-block;
            font-size: 0.8em;
            text-transform: uppercase;
        }
        /* Mapping status ke class CSS (Gunakan fungsi PHP normalize_status) */
        .status-pending { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; } 
        .status-allocated, .status-dikonfirmasi { background-color: #e0f7fa; color: #00796b; border: 1px solid #b2ebf2; } 
        .status-checkedin, .status-occupied, .status-checked-in { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; } 
        .status-checkedout, .status-checked-out { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; } 
        .status-cancelled, .status-dibatalkan { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; } 
        
        /* === ACTION BUTTON STYLING === */
        .action-cell { min-width: 250px; text-align: left; } 
        .action-container { 
            display: flex; 
            flex-direction: row; 
            gap: 5px; 
            flex-wrap: wrap; 
        }

        .btn-action, .btn { 
            padding: 7px 10px; 
            border: none; 
            border-radius: 4px; 
            text-decoration: none; 
            font-weight: 600;
            transition: background-color 0.2s;
            font-size: 0.85em;
            display: inline-flex;
            align-items: center;
        }
        .btn-action i, .btn i { margin-right: 5px; }

        /* Warna Tombol Quick Action */
        .btn-alokasi { background-color: #3498db; color: white; }
        .btn-checkin { background-color: #16a085; color: white; }
        .btn-checkout { background-color: #c0392b; color: white; }
        .btn-cancel { background-color: #e74c3c; color: white; }
        .btn-detail { background-color: #555; color: white; } 

        .btn-layanan, .btn-invoice { 
            background-color: #f0f0f0; 
            color: #555; 
            border: 1px solid #ccc;
            padding: 5px 8px; 
            font-size: 0.8em;
        }
        
        .btn-alokasi:hover { background-color: #2980b9; }
        .btn-checkin:hover { background-color: #1abc9c; }
        .btn-checkout:hover { background-color: #d35400; }
        .btn-cancel:hover { background-color: #c0392b; }
        .btn-detail:hover { background-color: #444; }
        .btn-invoice:hover { background-color: #e0e0e0; }
        .btn-layanan:hover { background-color: #e0e0e0; }

        /* Detail Info */
        .room-info { font-weight: bold; color: #2c3e50; }
        .date-info { font-size: 0.9em; color: #7f8c8d; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-bed"></i> Daftar Reservasi Terbaru (<?php echo $title_suffix; ?>)</h1>
        
        <?php 
        // Display session messages (alert)
        if (isset($_SESSION['pesan'])): ?>
            <div class="alert alert-<?php echo $_SESSION['pesan'][0]; ?>">
                <?php echo $_SESSION['pesan'][1]; ?>
            </div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>
        
        <div class="tab-nav">
            <a href="daftar_reservasi.php?status=pending" class="<?php echo is_active_tab('pending', $current_status); ?>">
                <i class="fa fa-clock-o"></i> Incoming
            </a>
            <a href="daftar_reservasi.php?status=checkedin" class="<?php echo is_active_tab('checkedin', $current_status); ?>">
                <i class="fa fa-key"></i> In-House
            </a>
            <a href="daftar_reservasi.php?status=completed" class="<?php echo is_active_tab('completed', $current_status); ?>">
                <i class="fa fa-check-square-o"></i> Selesai
            </a>
            <a href="daftar_reservasi.php?status=all" class="<?php echo is_active_tab('all', $current_status); ?>">
                <i class="fa fa-th-list"></i> Semua Aktif
            </a>
            <?php if (!isset($_GET['debug'])): ?>
            <a href="daftar_reservasi.php?debug=true" style="color:#e74c3c; font-weight:700;">
                <i class="fa fa-bug"></i> DEBUG MODE
            </a>
            <?php endif; ?>
        </div>
        
        <div class="card-base">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">ID</th>
                        <th style="width: 25%;">Tamu & Kamar</th>
                        <th style="width: 15%;">Check-in / Check-out</th>
                        <th style="width: 15%;">Total Biaya</th>
                        <th style="width: 10%;">Status</th>
                        <th class="action-cell">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <?php 
                            $id_res = $row['id_booking']; 
                            $id_k = $row['id_kamar']; 
                            
                            // Normalisasi status untuk logic dan CSS class
                            $status = normalize_status($row['status_booking']); 
                            $status_display = ucwords(str_replace('-', ' ', $row['status_booking'])); 
                            
                            // Logika penentuan tanggal Check-out
                            $tgl_checkout_display = date('d M Y', strtotime($row['tgl_check_out']));
                            $tgl_checkout_color = '#2c3e50';
                            
                            if (strpos($row['tgl_check_out'], '0000') !== false || $row['tgl_check_out'] === null || $status == 'pending' || $status == 'allocated' || $status == 'dikonfirmasi') {
                                $tgl_checkout_display = ($row['tgl_check_out'] && $row['tgl_check_out'] !== '0000-00-00') ? date('d M Y', strtotime($row['tgl_check_out'])) : 'TBA'; 
                                $tgl_checkout_color = '#e74c3c'; 
                            }
                            
                            // Logika Tampilan Kamar/Tipe
                            $tipe_display = trim(htmlspecialchars($row['nama_tipe_kamar'])); 
                            
                            if ($row['nomor_kamar']) {
                                $room_display = 'Room ' . trim(htmlspecialchars($row['nomor_kamar']));
                                $room_detail = !empty($tipe_display) ? $tipe_display : 'Tipe N/A'; 
                            } else {
                                $room_display = 'BELUM DIALOKASIKAN';
                                $room_detail = 'Tipe: ' . (!empty($tipe_display) ? $tipe_display : 'Tipe N/A'); 
                            }
                            $nama_tamu_display = htmlspecialchars($row['nama_tamu']);
                            ?>
                            <tr>
                                <td>
                                    #<?php echo $id_res; ?><br>
                                    <span class="date-info" style="font-size: 0.75em;">Booked: <?php echo date('H:i', strtotime($row['tanggal_booking'])); ?></span>
                                </td>
                                <td>
                                    <strong style="font-size: 1.1em;"><?php echo $nama_tamu_display; ?></strong><br>
                                    <span class="room-info"><?php echo $room_display; ?></span> 
                                    <span class="date-info">(<?php echo $room_detail; ?>)</span>
                                </td>
                                <td>
                                    <span class="date-info">In: **<?php echo date('d M Y', strtotime($row['tgl_check_in'])); ?>**</span><br>
                                    <span class="date-info" style="color:<?php echo $tgl_checkout_color; ?>">Out: **<?php echo $tgl_checkout_display; ?>**</span>
                                </td>
                                
                                <td>
                                    <?php if ($row['total_harga'] > 0): ?>
                                        Rp **<?php echo number_format($row['total_harga'], 0, ',', '.'); ?>**
                                    <?php else: ?>
                                        **Menunggu Konfirmasi**
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <span class="status-badge status-<?php echo $status; ?>">
                                        <?php echo htmlspecialchars($status_display); ?>
                                    </span>
                                </td>
                                <td class="action-cell">
                                    <div class="action-container">
                                        
                                        <?php if ($status == 'pending' || $status == 'allocated' || $status == 'dikonfirmasi'): ?>
                                            <?php if (!$id_k): // Hanya tampilkan Alokasi jika belum ada id_kamar yang dialokasikan ?>
                                                <a href="alokasi_kamar.php?id=<?php echo $id_res; ?>" 
                                                    class="btn-action btn-alokasi">
                                                    <i class="fa fa-handshake-o"></i> **Alokasi**
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php // Tombol Check-in harus muncul jika sudah ada id_kamar atau status sudah 'allocated'/'dikonfirmasi' (asumsi kamar sudah ditentukan/diurus di belakang layar)
                                            if ($id_k || $status == 'allocated' || $status == 'dikonfirmasi'): ?>
                                                <a href="aksi/booking_aksi.php?action=checkin&id=<?php echo $id_res; ?>&current_status=<?php echo $current_status; ?>" 
                                                    class="btn-action btn-checkin" onclick="return confirm('Yakin Check-in tamu ini?');">
                                                    <i class="fa fa-sign-in"></i> **Check-in**
                                                </a>
                                            <?php endif; ?>

                                            <a href="detail_booking.php?id=<?php echo $id_res; ?>" 
                                                class="btn-action btn-detail">
                                                <i class="fa fa-info-circle"></i> **Detail**
                                            </a>
                                            <a href="aksi/booking_aksi.php?action=cancel&id=<?php echo $id_res; ?>&current_status=<?php echo $current_status; ?>" 
                                                class="btn-action btn-cancel" onclick="return confirm('Yakin batalkan booking ini?');">
                                                <i class="fa fa-times-circle"></i> **Batal**
                                            </a>
                                            
                                        <?php elseif ($status == 'checkedin' || $status == 'occupied' || $status == 'checked-in'): // KONDISI TAMU MENGINAP ?>
                                            
                                            <a href="checkout.php?id_reservasi=<?php echo $id_res; ?>" 
                                                class="btn-action btn-checkout" >
                                                <i class="fa fa-sign-out"></i> **Check-out**
                                            </a>
                                            
                                            <a href="<?php echo $path_layanan; ?>tambah_layanan.php?id_reservasi=<?php echo $id_res; ?>" 
                                                class="btn-action btn-layanan">
                                                <i class="fa fa-cutlery"></i> **Layanan**
                                            </a>

                                            <a href="detail_booking.php?id=<?php echo $id_res; ?>" 
                                                class="btn-action btn-detail">
                                                <i class="fa fa-info-circle"></i> **Detail**
                                            </a>

                                        <?php else: // checkedout / cancelled / dibatalkan ?>
                                            
                                            <a href="<?php echo $path_layanan; ?>tambah_layanan.php?id_reservasi=<?php echo $id_res; ?>" 
                                                class="btn-action btn-layanan">
                                                <i class="fa fa-cutlery"></i> **Layanan**
                                            </a>
                                            <a href="invoice.php?id_booking=<?php echo $id_res; ?>" 
                                                class="btn-action btn-invoice" target="_blank">
                                                <i class="fa fa-file-text-o"></i> **Invoice**
                                            </a>
                                            <a href="detail_booking.php?id=<?php echo $id_res; ?>" 
                                                class="btn-action btn-detail">
                                                <i class="fa fa-info-circle"></i> **Detail**
                                            </a>
                                        <?php endif; ?>
                                        
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #7f8c8d; padding: 30px;">
                                <i class="fa fa-frown-o" style="font-size: 2em; margin-bottom: 10px;"></i><br>
                                Tidak ada data reservasi untuk status **<?php echo $title_suffix; ?>**.
                                <?php if (!isset($_GET['debug'])): ?>
                                <br>Coba cek dengan **<a href="daftar_reservasi.php?debug=true">MODE DEBUG</a>** untuk melihat semua data.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
</body>
</html>