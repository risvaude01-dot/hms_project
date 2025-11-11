<?php
// pages/sistem/pengaturan.php (Pengaturan Umum Hotel & Sistem)

session_start();
include '../../koneksi.php'; 

// Pastikan BASE_URL sudah didefinisikan (fallback jika belum)
if (!defined('BASE_URL')) {
    // BASE_URL disesuaikan dengan http://localhost/hms_project/hms_aplikasi/
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// ----------------------------------------------------
// PERBAIKAN: VALIDASI AKSES ADMIN DAN MANAGER
// ----------------------------------------------------
$user_jabatan = strtolower($_SESSION['jabatan'] ?? '');

// Izinkan jika jabatannya 'manager' ATAU 'admin'
if (!isset($_SESSION['jabatan']) || !in_array($user_jabatan, ['manager', 'admin'])) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

$message = '';
$message_type = '';

// --- LOGIKA POST (UPDATE PENGATURAN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pengaturan'])) {
    $nama_hotel = $_POST['nama_hotel'];
    $alamat_hotel = $_POST['alamat_hotel'];
    $telepon_hotel = $_POST['telepon_hotel'];
    $email_hotel = $_POST['email_hotel'];
    $ppn_persen = (float)$_POST['ppn_persen'];

    // Validasi dasar
    if (empty($nama_hotel) || $ppn_persen < 0 || $ppn_persen > 100) {
        // Hapus redirect error agar input tidak hilang
        $message = "Nama hotel dan Persentase PPN harus valid (0% - 100%).";
        $message_type = 'error';
    } else {
        // Gunakan INSERT OR UPDATE (UPSERT)
        $query = "
            INSERT INTO pengaturan (id, nama_hotel, alamat_hotel, telepon_hotel, email_hotel, ppn_persen) 
            VALUES (1, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                nama_hotel=?, alamat_hotel=?, telepon_hotel=?, email_hotel=?, ppn_persen=?
        ";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("ssssdssssd", 
            $nama_hotel, $alamat_hotel, $telepon_hotel, $email_hotel, $ppn_persen,
            $nama_hotel, $alamat_hotel, $telepon_hotel, $email_hotel, $ppn_persen
        );
        
        if ($stmt->execute()) {
            $message = "Pengaturan hotel berhasil diperbarui!";
            $message_type = 'success';
            // Redirect Sukses
            header("Location: pengaturan.php?status=success&msg=" . urlencode($message)); 
            exit;
        } else {
            // Jika Error DB
            $message = "Gagal memperbarui pengaturan: " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Menampilkan pesan setelah redirect
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $message_type = $_GET['status'];
    $message = $_GET['msg'];
}

// --- MENGAMBIL DATA PENGATURAN SAAT INI ---
$query_setting = "SELECT * FROM pengaturan WHERE id = 1";
$result_setting = $koneksi->query($query_setting);
$data_setting = $result_setting ? $result_setting->fetch_assoc() : null;

// Jika ada POST error, kita gunakan data POST agar form tidak kosong
if ($message_type == 'error' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data_setting = [
        'nama_hotel' => $_POST['nama_hotel'] ?? '',
        'alamat_hotel' => $_POST['alamat_hotel'] ?? '',
        'telepon_hotel' => $_POST['telepon_hotel'] ?? '',
        'email_hotel' => $_POST['email_hotel'] ?? '',
        'ppn_persen' => $_POST['ppn_persen'] ?? 0.00,
    ];
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengaturan Hotel & Sistem | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* Tambahkan style untuk pesan error/sukses */
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; font-weight: bold; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* CSS Tambahan dari Anda */
        .setting-section { 
            padding: 15px; 
            border: 1px solid #e0e0e0; 
            border-radius: 6px; 
            margin-bottom: 20px; 
            background-color: #f9f9f9;
        }
        .setting-section h2 { 
            margin-top: 0; 
            padding-bottom: 10px; 
            border-bottom: 1px solid #ccc;
            color: #2c3e50; 
            font-size: 1.2em;
        }
        .form-group label {
            font-weight: 600;
            display: block;
            margin-bottom: 5px;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .action-links {
            padding: 20px;
            background-color: #ecf0f1;
            border-radius: 8px;
            display: flex; 
            gap: 15px;
            align-items: center;
        }
        .action-links p {
            flex-grow: 1;
            margin: 0;
            color: #34495e;
        }
        .action-links a {
            padding: 12px 18px;
            text-decoration: none;
            color: white;
            border-radius: 6px;
            transition: background-color 0.3s;
            font-weight: 600;
        }
        .btn-user { 
            background-color: #2ecc71; 
        }
        .btn-user:hover { 
            background-color: #27ae60; 
        }
        .btn-submit { 
            width: auto;
            padding: 12px 25px;
            background-color: #3498db !important;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        .btn-submit:hover {
            background-color: #2980b9 !important;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-wrench"></i> Pengaturan Sistem Hotel</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Kelola informasi dasar hotel, persentase pajak, dan akses manajemen pengguna.</p>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars(urldecode($message)); ?>
            </div>
        <?php endif; ?>
        
        <div class="card-base"> 
            <form method="POST" action="pengaturan.php">
                
                <div class="setting-section">
                    <h2><i class="fa fa-building"></i> Informasi Dasar Hotel</h2>
                    <div class="form-group">
                        <label for="nama_hotel">Nama Hotel</label>
                        <input type="text" id="nama_hotel" name="nama_hotel" 
                               value="<?php echo htmlspecialchars($data_setting['nama_hotel'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="alamat_hotel">Alamat Hotel</label>
                        <textarea id="alamat_hotel" name="alamat_hotel" rows="3"><?php echo htmlspecialchars($data_setting['alamat_hotel'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="telepon_hotel">Telepon</label>
                        <input type="text" id="telepon_hotel" name="telepon_hotel" 
                               value="<?php echo htmlspecialchars($data_setting['telepon_hotel'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email_hotel">Email</label>
                        <input type="email" id="email_hotel" name="email_hotel" 
                               value="<?php echo htmlspecialchars($data_setting['email_hotel'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="setting-section">
                    <h2><i class="fa fa-percent"></i> Pengaturan Pajak & Tarif</h2>
                    <div class="form-group">
                        <label for="ppn_persen">Persentase PPN (%)</label>
                        <input type="number" id="ppn_persen" name="ppn_persen" step="0.01" min="0" max="100" 
                               value="<?php echo htmlspecialchars($data_setting['ppn_persen'] ?? '11.00'); ?>" required>
                        <small style="color:#7f8c8d;">Nilai ini akan memengaruhi perhitungan pajak di semua reservasi.</small>
                    </div>
                </div>
                
                <button type="submit" name="update_pengaturan" class="btn-submit">
                    <i class="fa fa-save"></i> Simpan Semua Pengaturan
                </button>
            </form>
        </div>
        
        <h2 style="margin-top: 30px;"><i class="fa fa-users"></i> Akses Cepat Manajemen</h2>
        <div class="action-links card-base">
            <p>Untuk mengelola akun karyawan (menambah user, ganti *password*, mengatur jabatan), silakan gunakan tombol di bawah:</p>
            <a href="../master_data/manajemen_user.php" class="btn-user">
                <i class="fa fa-user-plus"></i> Kelola User Karyawan
            </a>
        </div>
        
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>