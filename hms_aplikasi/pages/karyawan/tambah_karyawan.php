<?php
// File: hms_aplikasi/pages/karyawan/tambah_karyawan.php
session_start();
include '../../koneksi.php'; 

// Cek sesi login dan hak akses
if (!isset($_SESSION['jabatan']) || ($_SESSION['jabatan'] !== 'admin' && $_SESSION['jabatan'] !== 'manajer')) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

// Daftar Jabatan Komprehensif
$jabatan_list = [
    'admin' => 'Administrator Sistem',
    'manajer' => 'Manajer Hotel',
    'resepsionis' => 'Resepsionis',
    'housekeeping' => 'Housekeeping',
    'security' => 'Security/Keamanan', // Ditambahkan
    'finance' => 'Staff Keuangan/Kasir', // Ditambahkan
    'fnb' => 'Staff F&B (Restoran)', // Ditambahkan
    'staff' => 'Staff Umum Lainnya'
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Karyawan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .main-content { padding-top: 20px; }
        h1 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; font-weight: 400; color: #2c3e50; }
        .form-container { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); max-width: 600px; margin: 0 auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #34495e; }
        .form-group input, .form-group select { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
            box-sizing: border-box; 
            font-size: 1em;
        }
        .btn-submit { background-color: #27ae60; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 1em; font-weight: 600; transition: background-color 0.2s; }
        .btn-submit:hover { background-color: #229954; }
        .btn-back { background-color: #7f8c8d; color: white; padding: 12px 20px; border: none; border-radius: 4px; text-decoration: none; margin-right: 10px; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-user-plus"></i> Tambah Data Karyawan Baru</h1>
        
        <div class="form-container">
            <form action="aksi/karyawan_aksi.php?action=add" method="POST">
                
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap:</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email (Username Login):</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password Awal:</label>
                    <input type="password" id="password" name="password" required>
                    <small style="color: #e74c3c;">*Password akan di-*hash* sebelum disimpan.</small>
                </div>

                <div class="form-group">
                    <label for="jabatan">Jabatan:</label>
                    <select id="jabatan" name="jabatan" required>
                        <option value="">-- Pilih Jabatan --</option>
                        <?php foreach ($jabatan_list as $value => $label): ?>
                            <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="telepon">Nomor Telepon:</label>
                    <input type="text" id="telepon" name="telepon">
                </div>
                
                <div class="form-group" style="text-align: right;">
                    <a href="daftar_karyawan.php" class="btn-back">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn-submit">
                        <i class="fa fa-floppy-o"></i> Simpan Data Karyawan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
</body>
</html>