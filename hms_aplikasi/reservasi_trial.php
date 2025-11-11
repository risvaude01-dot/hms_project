<?php
// hms_aplikasi/reservasi_trial.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
include '../koneksi.php'; // DIPERBAIKI: Mengarah ke folder induk (hms_project/)

// Fallback untuk BASE_URL
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// Guardrail sederhana: Hanya yang sudah login boleh akses
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

$page_title = "Reservasi Trial";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .content-box { 
            padding: 30px; 
            background-color: #ecf0f1; 
            border-radius: 8px; 
            text-align: center; 
            margin-top: 50px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; // Pastikan file ini ada ?>
    
    <div class="main-content">
        <h1><i class="fa fa-calendar-check-o"></i> Halaman Trial Reservasi</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Ini adalah halaman uji coba untuk fungsionalitas input dan manajemen reservasi.</p>

        <div class="content-box card-base">
            <h2>Modul Reservasi Hotel</h2>
            <p>Silakan kembangkan fungsionalitas CRUD reservasi di sini.</p>
            <p>**Pengembangan Selanjutnya:** Form input data tamu, pemilihan kamar, tanggal check-in/out, dan tombol proses.</p>
            
            <?php if (isset($_SESSION['nama_lengkap'])): ?>
                <p style="margin-top: 20px;">Halo, **<?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>**. Anda sedang menguji fitur Reservasi.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php 
    // include 'includes/footer.php'; // Opsional
    ?>
</body>
</html>