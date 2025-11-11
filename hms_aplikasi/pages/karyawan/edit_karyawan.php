<?php
// File: hms_aplikasi/pages/karyawan/edit_karyawan.php
session_start();
include '../../koneksi.php'; 

// Cek sesi login dan hak akses
if (!isset($_SESSION['jabatan']) || ($_SESSION['jabatan'] !== 'admin' && $_SESSION['jabatan'] !== 'manajer')) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

$id_karyawan = $_GET['id'] ?? 0;

if (empty($id_karyawan)) {
    $_SESSION['pesan'] = ['danger', 'ID Karyawan tidak ditemukan.'];
    header("Location: daftar_karyawan.php");
    exit;
}

// 1. Ambil data karyawan berdasarkan ID
$sql = "SELECT * FROM karyawan WHERE id_karyawan = ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("i", $id_karyawan);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['pesan'] = ['danger', 'Data Karyawan tidak ditemukan.'];
    header("Location: daftar_karyawan.php");
    exit;
}

$data_karyawan = $result->fetch_assoc();
$stmt->close();

// Daftar Jabatan Komprehensif (sama seperti di tambah_karyawan.php)
$jabatan_list = [
    'admin' => 'Administrator Sistem',
    'manajer' => 'Manajer Hotel',
    'resepsionis' => 'Resepsionis',
    'housekeeping' => 'Housekeeping',
    'security' => 'Security/Keamanan', 
    'finance' => 'Staff Keuangan/Kasir', 
    'fnb' => 'Staff F&B (Restoran)', 
    'staff' => 'Staff Umum Lainnya'
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Karyawan | HMS</title>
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
        .btn-submit { background-color: #f39c12; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 1em; font-weight: 600; transition: background-color 0.2s; }
        .btn-submit:hover { background-color: #d35400; }
        .btn-back { background-color: #7f8c8d; color: white; padding: 12px 20px; border: none; border-radius: 4px; text-decoration: none; margin-right: 10px; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-pencil-square-o"></i> Edit Data Karyawan: <?php echo htmlspecialchars($data_karyawan['nama_lengkap']); ?></h1>
        
        <?php 
        // Display session messages (alert)
        if (isset($_SESSION['pesan'])): 
            $alert_class = ($_SESSION['pesan'][0] == 'success') ? 'alert-success' : 'alert-danger';
        ?>
            <div class="alert <?php echo $alert_class; ?>">
                <?php echo $_SESSION['pesan'][1]; ?>
            </div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>
        
        <div class="form-container">
            <form action="aksi/karyawan_aksi.php?action=edit" method="POST">
                
                <input type="hidden" name="id_karyawan" value="<?php echo htmlspecialchars($data_karyawan['id_karyawan']); ?>">
                
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap:</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($data_karyawan['nama_lengkap']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email (Username Login):</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($data_karyawan['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Ganti Password (Kosongkan jika tidak diganti):</label>
                    <input type="password" id="password" name="password">
                    <small style="color: #7f8c8d;">*Isi kolom ini hanya jika Anda ingin mengubah *password*.</small>
                </div>

                <div class="form-group">
                    <label for="jabatan">Jabatan:</label>
                    <select id="jabatan" name="jabatan" required>
                        <option value="">-- Pilih Jabatan --</option>
                        <?php foreach ($jabatan_list as $value => $label): ?>
                            <option value="<?php echo $value; ?>" 
                                <?php echo ($data_karyawan['jabatan'] === $value) ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="telepon">Nomor Telepon:</label>
                    <input type="text" id="telepon" name="telepon" value="<?php echo htmlspecialchars($data_karyawan['telepon']); ?>">
                </div>
                
                <div class="form-group" style="text-align: right;">
                    <a href="daftar_karyawan.php" class="btn-back">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn-submit">
                        <i class="fa fa-refresh"></i> Update Data Karyawan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
</body>
</html>