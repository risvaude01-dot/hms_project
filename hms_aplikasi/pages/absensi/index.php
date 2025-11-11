<?php
// File: pages/absensi/index.php (Tampilan Status Absensi Dari Data Mesin Fingerprint)

date_default_timezone_set('Asia/Jakarta');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../../koneksi.php'; 

if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// =======================================================
// 1. VALIDASI SESI & DATA
// =======================================================
if (!isset($_SESSION['id_user']) || empty($_SESSION['id_user'])) {
    header("Location: " . BASE_URL . "index.php?msg=Sesi Habis, Silakan Login!"); 
    exit;
}

$id_user = $_SESSION['id_user'];
$today_date = date('Y-m-d');
$current_time = date('H:i:s');

// =======================================================
// 2. AMBIL STATUS ABSENSI HARI INI DARI DB
// =======================================================
$status_hari_ini = [
    'masuk' => null,
    'pulang' => null,
    'absensi_status' => null, // Masuk/Telat
    'is_masuk' => false,
    'is_pulang' => false
];

// Ambil data absensi yang sudah diolah (dari import fingerprint)
$query_status = "SELECT jam_masuk, jam_pulang, status FROM absensi WHERE id_user = ? AND tanggal = ?";
$stmt_status = $koneksi->prepare($query_status);
$stmt_status->bind_param("is", $id_user, $today_date);
$stmt_status->execute();
$result_status = $stmt_status->get_result();

if ($result_status->num_rows > 0) {
    $row_status = $result_status->fetch_assoc();
    $status_hari_ini['masuk'] = $row_status['jam_masuk'];
    $status_hari_ini['absensi_status'] = $row_status['status'];
    $status_hari_ini['is_masuk'] = !empty($row_status['jam_masuk']);

    if (!empty($row_status['jam_pulang'])) {
        $status_hari_ini['pulang'] = $row_status['jam_pulang'];
        $status_hari_ini['is_pulang'] = true;
    }
}
$stmt_status->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Absensi | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .absensi-card {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 500px;
            margin: 30px auto;
            text-align: center;
        }
        .absensi-card h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }
        #realtime-clock {
            font-size: 2.5em;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 25px;
        }
        .absensi-info {
            background-color: #ecf0f1;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: left;
        }
        .absensi-info p {
            margin: 10px 0;
            font-size: 1.1em;
        }
        .absensi-info strong {
            color: #2c3e50;
        }
        .status-summary {
            font-size: 1.2em;
            font-weight: bold;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .status-complete {
            background-color: #d4edda;
            color: #155724;
        }
        .status-incomplete {
            background-color: #f8d7da;
            color: #721c24;
        }
        .status-not-found {
            background-color: #d1ecf1;
            color: #0c5460;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>⌚ Status Absensi Hari Ini</h1>
        <p>Data diambil dari sinkronisasi Mesin Fingerprint (Status: <?php echo $status_hari_ini['is_masuk'] ? 'Ditemukan' : 'Belum Tersedia'; ?>)</p>
        
        <div class="absensi-card">
            <h2>Status Absensi: <?php echo date('d F Y'); ?></h2>
            <div id="realtime-clock"></div>
            
            <div class="absensi-info">
                <p><strong>Nama:</strong> <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'N/A'); ?></p>
                <p><strong>Jabatan:</strong> <?php echo htmlspecialchars($_SESSION['jabatan'] ?? 'N/A'); ?></p>
                
                <p><strong>Jam Masuk:</strong> 
                    <?php if ($status_hari_ini['is_masuk']): ?>
                        <?php echo date('H:i:s', strtotime($status_hari_ini['masuk'])); ?> 
                        (Status: <span style="font-weight: bold; color: <?php echo ($status_hari_ini['absensi_status'] == 'Telat' ? 'red' : 'green'); ?>;"><?php echo $status_hari_ini['absensi_status']; ?></span>)
                    <?php else: ?>
                        <span style="color: red;">❌ Data Masuk Belum Tersedia (Cek Sinkronisasi Mesin)</span>
                    <?php endif; ?>
                </p>
                
                <p><strong>Jam Pulang:</strong> 
                    <?php if ($status_hari_ini['is_pulang']): ?>
                        <?php echo date('H:i:s', strtotime($status_hari_ini['pulang'])); ?>
                    <?php else: ?>
                        <span style="color: orange;">⚠️ Data Pulang Belum Tersedia</span>
                    <?php endif; ?>
                </p>
            </div>

            <?php if ($status_hari_ini['is_masuk'] && $status_hari_ini['is_pulang']): ?>
                <div class="status-summary status-complete">
                    ✅ Absensi Hari Ini Selesai.
                </div>
            <?php elseif ($status_hari_ini['is_masuk']): ?>
                 <div class="status-summary status-incomplete">
                    ⏳ Menunggu Data Absen Pulang dari Mesin.
                </div>
            <?php else: ?>
                <div class="status-summary status-not-found">
                    ❌ Data Absensi Hari Ini Belum Ditemukan.
                </div>
            <?php endif; ?>

        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>

    <script>
        function updateClock() {
            var now = new Date();
            var hours = now.getHours().toString().padStart(2, '0');
            var minutes = now.getMinutes().toString().padStart(2, '0');
            var seconds = now.getSeconds().toString().padStart(2, '0');
            document.getElementById('realtime-clock').textContent = hours + ':' + minutes + ':' + seconds;
        }
        setInterval(updateClock, 1000);
        updateClock(); // Panggil sekali untuk inisialisasi
    </script>
</body>
</html>