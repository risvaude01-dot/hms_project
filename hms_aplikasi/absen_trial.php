<?php
// hms_aplikasi/absen_trial.php - Modul Absensi AbsenKilat
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
include '../koneksi.php'; 

// Fallback untuk BASE_URL
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// Guardrail sederhana: Hanya yang sudah login boleh akses
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

$page_title = "Absen Kilat";
// MAPPING: id_karyawan di session digunakan sebagai id_user di tabel absensi
$id_user = $_SESSION['id_karyawan'] ?? 0; 
$nama_karyawan = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$tanggal_hari_ini = date('Y-m-d');
$waktu_saat_ini = date('H:i:s');
$status_absen_harian = "Belum Absen"; // Default untuk frontend

// Cek apakah karyawan sudah absen hari ini
// Menggunakan kolom id_user dan tanggal sesuai struktur database Anda
$stmt_check = $koneksi->prepare("SELECT jam_masuk, jam_pulang, status FROM absensi WHERE id_user = ? AND tanggal = ?");
$stmt_check->bind_param("is", $id_user, $tanggal_hari_ini);
$stmt_check->execute();
$result_absen = $stmt_check->get_result();
$data_absen = $result_absen->fetch_assoc();
$stmt_check->close();

if ($data_absen) {
    if ($data_absen['jam_masuk'] && $data_absen['jam_pulang']) {
        $status_absen_harian = "Sudah Pulang"; // Jika jam_pulang terisi
    } elseif ($data_absen['jam_masuk'] && !$data_absen['jam_pulang']) {
        $status_absen_harian = "Sudah Masuk"; // Jika jam_masuk terisi
    }
}

$message = null;

// --- LOGIC ABSENSI (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_absen'])) {
    
    // Perlu re-fetch data setelah POST agar status terbaru terambil
    $stmt_check_post = $koneksi->prepare("SELECT jam_masuk, jam_pulang FROM absensi WHERE id_user = ? AND tanggal = ?");
    $stmt_check_post->bind_param("is", $id_user, $tanggal_hari_ini);
    $stmt_check_post->execute();
    $result_absen_post = $stmt_check_post->get_result();
    $data_absen_post = $result_absen_post->fetch_assoc();
    $stmt_check_post->close();

    if (!$data_absen_post) {
        // Proses Absen Masuk (Insert)
        // Status awal (Absen Masuk) di set 'Masuk'
        $initial_status = "Masuk"; 
        
        $sql = "INSERT INTO absensi (id_user, tanggal, jam_masuk, status) VALUES (?, ?, ?, ?)";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("isss", $id_user, $tanggal_hari_ini, $waktu_saat_ini, $initial_status);
        if ($stmt->execute()) {
            $message = "Absen MASUK Berhasil dicatat pada jam: " . $waktu_saat_ini;
        } else {
            $message = "Gagal mencatat Absen Masuk: " . $koneksi->error;
        }
        $stmt->close();
        
    } elseif ($data_absen_post && !$data_absen_post['jam_pulang']) {
        // Proses Absen Pulang (Update)
        // Status akhir (Absen Pulang) di set 'Pulang'
        $final_status = "Pulang"; 
        
        $sql = "UPDATE absensi SET jam_pulang = ?, status = ? WHERE id_user = ? AND tanggal = ?";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("ssis", $waktu_saat_ini, $final_status, $id_user, $tanggal_hari_ini);
        if ($stmt->execute()) {
            $message = "Absen PULANG Berhasil dicatat pada jam: " . $waktu_saat_ini;
        } else {
            $message = "Gagal mencatat Absen Pulang: " . $koneksi->error;
        }
        $stmt->close();
    }
    
    // Redirect untuk menghindari POST resubmission dan update status
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($message));
    exit;
}

// Tampilkan pesan dari redirect
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .absen-container { 
            max-width: 500px; 
            margin: 50px auto; 
            padding: 30px; 
            text-align: center; 
        }
        .btn-absen { 
            padding: 15px 30px; 
            font-size: 1.2em; 
            font-weight: bold; 
            background-color: #3498db; 
            color: white; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            transition: background-color 0.3s;
            /* Warna tombol dinamis */
            <?php if ($status_absen_harian == "Sudah Masuk") echo "background-color: #e67e22;"; ?>
            <?php if ($status_absen_harian == "Sudah Pulang") echo "background-color: #2ecc71; cursor: default;"; ?>
        }
        .btn-absen:hover { 
            <?php if ($status_absen_harian == "Sudah Masuk") echo "background-color: #d35400;"; ?>
            <?php if ($status_absen_harian == "Belum Absen") echo "background-color: #2980b9;"; ?>
            <?php if ($status_absen_harian == "Sudah Pulang") echo "background-color: #2ecc71;"; ?>
        }
        .alert-success { background-color: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; }
        .alert-info { background-color: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-clock-o"></i> AbsenKilat - Trial</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Catat kehadiran Anda hari ini: <?php echo date('d M Y'); ?></p>

        <div class="absen-container card-base">
            <?php if ($message): ?>
                <div class="alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <h2>Absensi Karyawan</h2>
            <p>Karyawan: **<?php echo htmlspecialchars($nama_karyawan); ?>**</p>
            <p style="font-size: 2.5em; margin: 20px 0;">
                <span id="current-time"><?php echo $waktu_saat_ini; ?></span>
            </p>

            <form method="POST" action="">
                <?php
                $button_text = "Klik untuk Absen MASUK";
                if ($status_absen_harian == "Sudah Masuk") {
                    $button_text = "Klik untuk Absen PULANG";
                } elseif ($status_absen_harian == "Sudah Pulang") {
                    $button_text = "Anda Sudah Absen Hari Ini";
                }
                ?>
                <button type="submit" name="proses_absen" class="btn-absen" 
                    <?php echo ($status_absen_harian == "Sudah Pulang") ? 'disabled' : ''; ?>>
                    <i class="fa fa-hand-pointer-o"></i> <?php echo $button_text; ?>
                </button>
            </form>
            
            <?php if ($status_absen_harian == "Sudah Masuk" && $data_absen): ?>
                <div class="alert-info" style="margin-top: 20px;">
                    Anda sudah absen masuk pada jam **<?php echo $data_absen['jam_masuk']; ?>**. Jangan lupa Absen Pulang!
                </div>
            <?php elseif ($status_absen_harian == "Sudah Pulang" && $data_absen): ?>
                 <div class="alert-info" style="margin-top: 20px;">
                    Absensi hari ini Selesai. Masuk: **<?php echo $data_absen['jam_masuk']; ?>**, Pulang: **<?php echo $data_absen['jam_pulang']; ?>**. Status Akhir: **<?php echo htmlspecialchars($data_absen['status']); ?>**.
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        function updateTime() {
            const timeDisplay = document.getElementById('current-time');
            if (timeDisplay) {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                timeDisplay.textContent = `${hours}:${minutes}:${seconds}`;
            }
        }
        setInterval(updateTime, 1000);
    </script>
</body>
</html>