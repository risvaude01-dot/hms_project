<?php
// File: pages/absensi/edit_absensi.php (Form Edit Absensi Manual)

// PENTING: Start session dan include koneksi diletakkan di awal
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// FIX: ob_start() untuk mencegah error header saat redirect setelah POST
ob_start(); 

date_default_timezone_set('Asia/Jakarta');
include '../../koneksi.php'; 

if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// =======================================================
// 1. OTORISASI & AMBIL PARAMETER
// =======================================================
$jabatan = strtolower(trim($_SESSION['jabatan'] ?? ''));
$is_super_user = in_array($jabatan, ['admin', 'manager', 'manajer']);

if (!$is_super_user) {
    header("Location: " . BASE_URL . "dashboard.php?msg=Akses Ditolak!"); 
    exit;
}

$user_id = $_REQUEST['user_id'] ?? null;
$edit_mode = 'monthly'; // Default mode
$target_date = null;

// Tentukan mode berdasarkan parameter URL
if (isset($_REQUEST['date']) && !empty($_REQUEST['date'])) {
    // Mode Edit Harian (dipanggil dari klik sel di rekap)
    $edit_mode = 'daily';
    $target_date = date('Y-m-d', strtotime($_REQUEST['date']));
    $selected_month = date('m', strtotime($target_date));
    $selected_year = date('Y', strtotime($target_date));
} else {
    // Mode Edit Bulanan (dipanggil dari tombol lama, jika masih ada)
    $selected_month = $_REQUEST['month'] ?? date('m');
    $selected_year = $_REQUEST['year'] ?? date('Y');
}

if (!$user_id) {
    header("Location: laporan_absensi_rekap.php?msg=ID Karyawan tidak ditemukan!");
    exit;
}

// Ambil info Karyawan
$q_karyawan = "SELECT nama_lengkap, jabatan FROM karyawan WHERE id_karyawan = ?";
$stmt_k = $koneksi->prepare($q_karyawan);
$stmt_k->bind_param("i", $user_id);
$stmt_k->execute();
$r_k = $stmt_k->get_result();
$karyawan_info = $r_k->fetch_assoc();
$stmt_k->close();

if (!$karyawan_info) {
    header("Location: laporan_absensi_rekap.php?msg=Karyawan tidak ditemukan!");
    exit;
}

// =======================================================
// 2. TENTUKAN PERIODE DATA YANG DIAMBIL
// =======================================================
if ($edit_mode == 'daily') {
    $start_date = $target_date;
    $end_date = $target_date;
    $days_to_loop = 1;
} else {
    $start_date = date("Y-m-01", strtotime("{$selected_year}-{$selected_month}-01"));
    $end_date = date("Y-m-t", strtotime("{$selected_year}-{$selected_month}-01"));
    $days_to_loop = date("t", strtotime($start_date));
}

// =======================================================
// 3. AMBIL DATA ABSENSI DARI DB
// =======================================================
$absensi_harian = [];
$query_absensi = "
    SELECT id_absensi, tanggal, jam_masuk, jam_pulang, status 
    FROM absensi 
    WHERE id_user = ? AND tanggal BETWEEN ? AND ?
";
$stmt_absensi = $koneksi->prepare($query_absensi);
$stmt_absensi->bind_param("iss", $user_id, $start_date, $end_date);
$stmt_absensi->execute();
$result_absensi = $stmt_absensi->get_result();

while ($row = $result_absensi->fetch_assoc()) {
    $absensi_harian[$row['tanggal']] = $row;
}
$stmt_absensi->close(); // Tutup setelah selesai mengambil data

// =======================================================
// 4. LOGIKA SIMPAN PERUBAHAN (POST)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_changes'])) {
    
    // Karena $stmt_absensi sudah ditutup di atas, kita perlu koneksi baru
    // atau gunakan $koneksi->query() atau buat statement baru jika perlu.
    
    $success_count = 0;
    $error_count = 0;
    $redirect_url = "edit_absensi.php?user_id={$user_id}";

    if ($edit_mode == 'daily') {
        $dates_to_process = [$target_date];
        $redirect_url .= "&date={$target_date}";
    } else {
        $dates_to_process = [];
        for ($d = 1; $d <= $days_to_loop; $d++) {
            $dates_to_process[] = date("Y-m-d", strtotime("{$selected_year}-{$selected_month}-{$d}"));
        }
        $redirect_url .= "&month={$selected_month}&year={$selected_year}";
    }

    foreach ($dates_to_process as $date) {
        $jam_masuk = trim($_POST['jam_masuk'][$date] ?? '');
        $jam_pulang = trim($_POST['jam_pulang'][$date] ?? '');
        $status = $_POST['status'][$date] ?? 'Alpha';
        
        // Konversi string kosong menjadi NULL untuk kolom time/datetime di database
        $jam_masuk = empty($jam_masuk) ? NULL : $jam_masuk;
        $jam_pulang = empty($jam_pulang) ? NULL : $jam_pulang;

        $is_data_exist = isset($absensi_harian[$date]);
        
        // --- PROSES SIMPAN/UPDATE ---
        
        // Cek apakah ada data yang harus disimpan/diupdate/dihapus (misal: semua diubah jadi Alpha)
        if (!empty($jam_masuk) || !empty($jam_pulang) || $status != 'Alpha') {
            
            if ($is_data_exist) {
                // UPDATE DATA YANG SUDAH ADA
                $id_absensi = $absensi_harian[$date]['id_absensi'];
                $q_update = "UPDATE absensi SET jam_masuk = ?, jam_pulang = ?, status = ? WHERE id_absensi = ?";
                $stmt_up = $koneksi->prepare($q_update);
                $stmt_up->bind_param("sssi", $jam_masuk, $jam_pulang, $status, $id_absensi);
                if ($stmt_up->execute()) {
                    $success_count++;
                } else {
                    $error_count++;
                }
                $stmt_up->close();
            } else {
                // INSERT DATA BARU
                $q_insert = "INSERT INTO absensi (id_user, tanggal, jam_masuk, jam_pulang, status) VALUES (?, ?, ?, ?, ?)";
                $stmt_in = $koneksi->prepare($q_insert);
                $stmt_in->bind_param("issss", $user_id, $date, $jam_masuk, $jam_pulang, $status);
                if ($stmt_in->execute()) {
                    $success_count++;
                } else {
                    $error_count++;
                }
                $stmt_in->close();
            }
        }
    }

    if ($error_count === 0) {
        // Hapus output buffering sebelum redirect
        ob_end_clean(); 
        header("Location: {$redirect_url}&msg=Perubahan berhasil disimpan! ({$success_count} entri)");
    } else {
        // Hapus output buffering sebelum redirect
        ob_end_clean(); 
        $error_msg = "Gagal menyimpan beberapa data. Berhasil: {$success_count}, Gagal: {$error_count}";
        header("Location: {$redirect_url}&error_msg=" . urlencode($error_msg));
    }
    exit;
}
// Catatan: Re-fetch data tidak diperlukan di sini karena kita redirect setelah POST

// =======================================================
// 5. HTML TAMPILAN
// =======================================================
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Absensi Manual | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .edit-form-container { max-width: 900px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 8px; background-color: #f9f9f9; }
        .info-card { background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 6px; margin-bottom: 20px; }
        .edit-table { width: 100%; border-collapse: collapse; }
        .edit-table th, .edit-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .edit-table th { background-color: #2c3e50; color: white; }
        .edit-table input[type="time"], .edit-table select { width: 100%; padding: 5px; box-sizing: border-box; }
        .submit-btn { margin-top: 20px; padding: 10px 20px; background-color: var(--primary-color); color: white; border: none; border-radius: 5px; cursor: pointer; }
        .note-harian { background-color: #ffcccc; color: #cc0000; padding: 10px; margin-bottom: 15px; border-radius: 4px; font-weight: bold; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>✍️ Koreksi Absensi Manual</h1>
        <p>Halaman untuk koreksi data absensi yang tidak terekam oleh mesin *fingerprint*.</p>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="info-card" style="background-color: #d4edda; color: #155724;"><?php echo htmlspecialchars($_GET['msg']); ?></div>
        <?php elseif (isset($_GET['error_msg'])): ?>
            <div class="info-card" style="background-color: #f8d7da; color: #721c24;"><?php echo htmlspecialchars($_GET['error_msg']); ?></div>
        <?php endif; ?>

        <div class="info-card">
            <p><strong>Karyawan:</strong> <?php echo htmlspecialchars($karyawan_info['nama_lengkap']); ?> (<?php echo htmlspecialchars($karyawan_info['jabatan']); ?>)</p>
            <p>
                <strong>Periode Edit:</strong> 
                <?php 
                    if ($edit_mode == 'daily') {
                        echo date('l, d F Y', strtotime($target_date)) . " (MODE HARIAN)";
                    } else {
                        echo date('F Y', strtotime($start_date)) . " (MODE BULANAN)";
                    }
                ?>
            </p>
            <p>
                <a href="laporan_absensi_rekap.php?month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>" style="text-decoration: none; color: #3498db;"><i class="fa fa-arrow-left"></i> Kembali ke Rekap</a>
            </p>
        </div>
        
        <?php if ($edit_mode == 'daily'): ?>
            <div class="note-harian">Anda hanya mengedit absensi untuk tanggal ini. Pastikan Jam Masuk/Pulang dikosongkan jika status adalah Izin/Sakit/Cuti/Alpha.</div>
        <?php endif; ?>

        <form method="POST" action="">
            <table class="edit-table">
                <thead>
                    <tr>
                        <th style="width: 15%;">Tanggal</th>
                        <th style="width: 25%;">Jam Masuk (00:00)</th>
                        <th style="width: 25%;">Jam Pulang (00:00)</th>
                        <th style="width: 20%;">Status</th>
                        <th style="width: 15%;">Data Awal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $status_options = ['Masuk', 'Telat', 'Izin', 'Sakit', 'Cuti', 'Alpha'];

                    // Tentukan loop tanggal berdasarkan mode
                    if ($edit_mode == 'daily') {
                        $dates_to_display = [$target_date];
                    } else {
                        $dates_to_display = [];
                        for ($d = 1; $d <= $days_to_loop; $d++) {
                            $dates_to_display[] = date("Y-m-d", strtotime("{$selected_year}-{$selected_month}-{$d}"));
                        }
                    }

                    foreach ($dates_to_display as $date):
                        $day_name = date('D', strtotime($date));
                        $data = $absensi_harian[$date] ?? ['jam_masuk' => '', 'jam_pulang' => '', 'status' => 'Alpha'];
                        $is_weekend = ($day_name == 'Sat' || $day_name == 'Sun');
                        
                        $row_style = $is_weekend ? 'style="background-color: #f2f2f2;"' : '';
                    ?>
                        <tr <?php echo $row_style; ?>>
                            <td><?php echo date('d F', strtotime($date)) . " (" . $day_name . ")"; ?></td>
                            <td>
                                <input type="time" name="jam_masuk[<?php echo $date; ?>]" 
                                    value="<?php echo !empty($data['jam_masuk']) ? date('H:i', strtotime($data['jam_masuk'])) : ''; ?>" step="1">
                            </td>
                            <td>
                                <input type="time" name="jam_pulang[<?php echo $date; ?>]" 
                                    value="<?php echo !empty($data['jam_pulang']) ? date('H:i', strtotime($data['jam_pulang'])) : ''; ?>" step="1">
                            </td>
                            <td>
                                <select name="status[<?php echo $date; ?>]">
                                    <?php foreach ($status_options as $opt): ?>
                                        <option value="<?php echo $opt; ?>" <?php echo (strcasecmp($data['status'], $opt) === 0) ? 'selected' : ''; ?>>
                                            <?php echo $opt; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <?php 
                                    $current_status = $data['status'] ?? 'Alpha';
                                    if (!empty($data['jam_masuk']) || !empty($data['jam_pulang'])) {
                                        echo "M: " . (empty($data['jam_masuk']) ? '-' : date('H:i', strtotime($data['jam_masuk']))) . "<br>";
                                        echo "P: " . (empty($data['jam_pulang']) ? '-' : date('H:i', strtotime($data['jam_pulang'])));
                                    }
                                    echo "<br>Status: " . htmlspecialchars($current_status);
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <button type="submit" name="save_changes" class="submit-btn"><i class="fa fa-save"></i> Simpan Perubahan Absensi</button>
        </form>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>