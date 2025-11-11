<?php
// File: pages/absensi/laporan_absensi_rekap.php (Rekapitulasi Absensi Bulanan - Sel Bisa Diklik)

date_default_timezone_set('Asia/Jakarta');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../../koneksi.php'; 

if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// =======================================================
// 1. OTORISASI (Hanya Admin & Manajer)
// =======================================================
$jabatan = strtolower(trim($_SESSION['jabatan'] ?? ''));
$is_super_user = in_array($jabatan, ['admin', 'manager', 'manajer']);

if (!$is_super_user) {
    header("Location: " . BASE_URL . "dashboard.php?msg=Akses Ditolak! Hanya untuk Admin/Manajer."); 
    exit;
}

// =======================================================
// 2. LOGIKA FILTER BULAN & TAHUN
// =======================================================
$current_month = date('m');
$current_year = date('Y');

$selected_month = $_GET['month'] ?? $current_month;
$selected_year = $_GET['year'] ?? $current_year;

// Ambil tanggal awal dan akhir bulan yang dipilih
$start_date = date("Y-m-01", strtotime("{$selected_year}-{$selected_month}-01"));
$end_date = date("Y-m-t", strtotime("{$selected_year}-{$selected_month}-01"));
$days_in_month = date("t", strtotime("{$selected_year}-{$selected_month}-01"));

// =======================================================
// 3. AMBIL DATA DARI DATABASE
// =======================================================
$data_absensi = [];
$data_karyawan = [];
$rekap_data = [];

// A. Ambil semua karyawan (yang aktif, jika ada kolom status aktif)
$query_karyawan = "SELECT id_karyawan, nama_lengkap, jabatan FROM karyawan ORDER BY nama_lengkap ASC";
$result_karyawan = $koneksi->query($query_karyawan);

while ($row = $result_karyawan->fetch_assoc()) {
    $data_karyawan[$row['id_karyawan']] = [
        'nama_lengkap' => $row['nama_lengkap'],
        'jabatan' => $row['jabatan']
    ];
    // Inisialisasi data rekap untuk setiap karyawan
    $rekap_data[$row['id_karyawan']] = [
        'hadir' => 0,
        'telat' => 0,
        'alpha' => 0,
        'izin' => 0, // Tambahkan counter untuk Izin jika ada
        'absensi' => [] // Untuk menyimpan data harian
    ];
}

// B. Ambil semua data absensi pada bulan ini
$query_absensi = "
    SELECT id_user, tanggal, jam_masuk, jam_pulang, status 
    FROM absensi 
    WHERE tanggal BETWEEN ? AND ?
";
$stmt_absensi = $koneksi->prepare($query_absensi);
$stmt_absensi->bind_param("ss", $start_date, $end_date);
$stmt_absensi->execute();
$result_absensi = $stmt_absensi->get_result();

while ($row = $result_absensi->fetch_assoc()) {
    $id_karyawan = $row['id_user'];
    $tanggal_hari_ini = date('j', strtotime($row['tanggal'])); // Hanya ambil tanggal (1-31)
    
    if (isset($rekap_data[$id_karyawan])) {
        // Simpan data harian untuk pivoting
        $rekap_data[$id_karyawan]['absensi'][$tanggal_hari_ini] = $row;

        // Hitung rekap
        $status = strtolower($row['status']);
        if ($status == 'masuk') {
            $rekap_data[$id_karyawan]['hadir']++;
        } elseif ($status == 'telat') {
            $rekap_data[$id_karyawan]['telat']++;
        } elseif ($status == 'alpha') {
            $rekap_data[$id_karyawan]['alpha']++;
        } elseif ($status == 'izin' || $status == 'sakit' || $status == 'cuti') {
            $rekap_data[$id_karyawan]['izin']++; // Digabung ke 'Izin'
        }
    }
}
$stmt_absensi->close();

// Mapping Status Singkat (mirip Excel)
function map_status_code($absensi_data) {
    // Jika tidak ada data di DB, kita anggap 'A' (Alpha) untuk hari kerja
    if (empty($absensi_data) || empty($absensi_data['status'])) {
        return 'A'; 
    }
    
    $status = strtolower($absensi_data['status']);
    
    if ($status == 'masuk') {
        return 'H'; // Hadir / Masuk Tepat Waktu
    } elseif ($status == 'telat') {
        return 'T'; // Telat
    } elseif ($status == 'izin' || $status == 'sakit' || $status == 'cuti') {
        return 'I'; // Izin/Sakit/Cuti
    } elseif ($status == 'alpha') {
         return 'A'; // Alpha
    }
    return 'N/A';
}

// =======================================================
// 4. HTML DAN TAMPILAN
// =======================================================
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Absensi Bulanan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .filter-form { background-color: #ecf0f1; padding: 15px; border-radius: 6px; margin-bottom: 20px; display: flex; gap: 15px; align-items: center; }
        .filter-form label { font-weight: bold; }
        .filter-form select, .filter-form button { padding: 8px; border-radius: 4px; border: 1px solid #bdc3c7; }
        .filter-form button { background-color: var(--secondary-color); color: white; border: none; cursor: pointer; }

        .rekap-table-container { overflow-x: auto; margin-top: 20px; }
        .rekap-table { border-collapse: collapse; min-width: 100%; }
        .rekap-table th, .rekap-table td { border: 1px solid #ccc; padding: 0; text-align: center; white-space: nowrap; } /* Hapus padding default */
        .rekap-table th { background-color: var(--secondary-color); color: white; font-weight: 600; padding: 8px; }
        
        .rekap-table .nama-col { text-align: left; min-width: 200px; font-weight: bold; padding: 8px; }
        .rekap-table .day-col { max-width: 30px; padding: 0; } /* Padding 0 agar link mengisi penuh */
        
        /* Pewarnaan Status */
        .status-H { background-color: #d4edda; } 
        .status-T { background-color: #ffeeba; } 
        .status-I { background-color: #cce5ff; } 
        .status-A { background-color: #f8d7da; font-weight: bold; } 
        .weekend { background-color: #f2f2f2; } 
        
        /* Style untuk link di dalam TD agar mengisi penuh dan terpusat */
        .rekap-table .day-col a {
            display: block;
            padding: 8px 5px; /* Tambahkan padding di link */
            text-decoration: none;
            color: inherit;
            font-weight: bold;
            height: 100%;
            box-sizing: border-box;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>📋 Rekapitulasi Absensi Bulanan</h1>
        <p>Tampilan Rekapitulasi Absensi Karyawan untuk bulan yang dipilih. <span style="font-weight: bold; color: #3498db;">Klik pada sel Status (H/T/A/I) untuk melakukan koreksi absensi harian.</span></p>

        <div class="filter-form">
            <form method="GET" action="">
                <label for="month">Bulan:</label>
                <select name="month" id="month">
                    <?php 
                    $months = [1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April', 5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus', 9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'];
                    foreach ($months as $num => $name) {
                        $selected = ($num == $selected_month) ? 'selected' : '';
                        echo "<option value='{$num}' {$selected}>{$name}</option>";
                    }
                    ?>
                </select>
                
                <label for="year">Tahun:</label>
                <select name="year" id="year">
                    <?php 
                    for ($y = $current_year - 2; $y <= $current_year; $y++) {
                        $selected = ($y == $selected_year) ? 'selected' : '';
                        echo "<option value='{$y}' {$selected}>{$y}</option>";
                    }
                    ?>
                </select>
                
                <button type="submit"><i class="fa fa-filter"></i> Tampilkan</button>
            </form>
        </div>
        
        <div class="rekap-table-container">
            <table class="rekap-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="nama-col">Nama Karyawan / Jabatan</th>
                        
                        <th colspan="<?php echo $days_in_month; ?>">Tanggal Absensi (Bulan <?php echo $months[(int)$selected_month]; ?>)</th>
                        <th colspan="4" style="background-color: #8395a7;">REKAP</th>
                    </tr>
                    <tr>
                        <?php for ($i = 1; $i <= $days_in_month; $i++): ?>
                            <?php 
                            $date_to_check = date("Y-m-d", strtotime("{$selected_year}-{$selected_month}-{$i}"));
                            $day_of_week = date('D', strtotime($date_to_check));
                            $is_weekend = ($day_of_week == 'Sat' || $day_of_week == 'Sun');
                            ?>
                            <th class="day-col <?php echo $is_weekend ? 'weekend' : ''; ?>" title="<?php echo $day_of_week; ?>">
                                <?php echo $i; ?>
                            </th>
                        <?php endfor; ?>
                        <th style="background-color: #27ae60;">H</th> <th style="background-color: #f39c12;">T</th> <th style="background-color: #e74c3c;">A</th> <th style="background-color: #3498db;">I</th> 
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekap_data as $id => $data): ?>
                        <tr>
                            <td class="nama-col">
                                <?php echo htmlspecialchars($data_karyawan[$id]['nama_lengkap']); ?>
                                <small>(<?php echo htmlspecialchars($data_karyawan[$id]['jabatan']); ?>)</small>
                            </td>
                            
                            <?php for ($i = 1; $i <= $days_in_month; $i++): ?>
                                <?php 
                                $date_to_check = date("Y-m-d", strtotime("{$selected_year}-{$selected_month}-{$i}"));
                                $day_of_week = date('D', strtotime($date_to_check));
                                $is_weekend = ($day_of_week == 'Sat' || $day_of_week == 'Sun');
                                
                                $status_code = '';
                                $css_class = '';
                                
                                if (isset($data['absensi'][$i])) {
                                    $status_code = map_status_code($data['absensi'][$i]);
                                    $css_class = 'status-' . $status_code;
                                } else {
                                    if (!$is_weekend) {
                                        $status_code = 'A';
                                        $css_class = 'status-A';
                                    } else {
                                        $status_code = ''; 
                                        $css_class = 'weekend';
                                    }
                                }
                                
                                // Tentukan URL untuk edit spesifik hari ini
                                $edit_url_harian = "edit_absensi.php?user_id={$id}&date={$date_to_check}";
                                ?>
                                <td class="<?php echo $css_class; ?> day-col">
                                    <a href="<?php echo $edit_url_harian; ?>" title="Edit Absensi <?php echo date('d F Y', strtotime($date_to_check)); ?>" style="color: <?php echo ($status_code == 'A' || $status_code == 'T') ? '#721c24' : '#000'; ?>;">
                                        <?php echo $status_code; ?>
                                    </a>
                                </td>
                            <?php endfor; ?>
                            
                            <td style="background-color: #d4edda; font-weight: bold; padding: 8px;"><?php echo $data['hadir']; ?></td>
                            <td style="background-color: #ffeeba; font-weight: bold; padding: 8px;"><?php echo $data['telat']; ?></td>
                            <td style="background-color: #f8d7da; font-weight: bold; padding: 8px;"><?php 
                                $hari_kerja = 0;
                                for ($i = 1; $i <= $days_in_month; $i++) {
                                     $date_to_check = date("Y-m-d", strtotime("{$selected_year}-{$selected_month}-{$i}"));
                                     $day_of_week = date('D', strtotime($date_to_check));
                                     if (!($day_of_week == 'Sat' || $day_of_week == 'Sun')) {
                                         $hari_kerja++;
                                     }
                                }
                                $alpha_count = $hari_kerja - ($data['hadir'] + $data['telat'] + $data['izin']);
                                echo max(0, $alpha_count); 
                            ?></td>
                            <td style="background-color: #cce5ff; font-weight: bold; padding: 8px;"><?php echo $data['izin']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>