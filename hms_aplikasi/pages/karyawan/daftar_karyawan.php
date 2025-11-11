<?php
// File: hms_aplikasi/pages/karyawan/daftar_karyawan.php
session_start();
include '../../koneksi.php'; 
// Asumsi BASE_URL sudah didefinisikan di koneksi.php
$base_url = defined('BASE_URL') ? BASE_URL : '/';

// Cek sesi login dan hak akses (hanya admin/manajer yang boleh akses)
if (!isset($_SESSION['jabatan']) || ($_SESSION['jabatan'] !== 'admin' && $_SESSION['jabatan'] !== 'manajer')) {
    header("Location: " . $base_url . "login.php"); 
    exit;
}

// Query untuk mengambil data seluruh karyawan
// Kita asumsikan tabel karyawan bernama 'karyawan'
$sql = "SELECT * FROM karyawan ORDER BY id_karyawan DESC";
$result = $koneksi->query($sql);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Karyawan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* CSS Tambahan untuk tampilan tabel dan tombol */
        .main-content { padding-top: 20px; }
        h1 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; font-weight: 400; color: #2c3e50; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .data-table th, .data-table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        .data-table th { background-color: #f39c12; color: white; font-weight: 600; }
        .data-table tr:nth-child(even) { background-color: #f9f9f9; }
        .action-links a { margin-right: 8px; text-decoration: none; font-weight: 600; padding: 6px 10px; border-radius: 4px; display: inline-block;}
        .btn-tambah { 
            background-color: #2ecc71; 
            color: white; 
            padding: 10px 15px; 
            border-radius: 5px; 
            text-decoration: none; 
            font-weight: 600; 
            margin-bottom: 15px;
            display: inline-block;
        }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-hapus { background-color: #e74c3c; color: white; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-users"></i> Daftar Seluruh Karyawan</h1>
        
        <?php 
        if (isset($_SESSION['pesan'])): 
            $alert_class = ($_SESSION['pesan'][0] == 'success') ? 'alert-success' : 'alert-danger';
        ?>
            <div class="alert <?php echo $alert_class; ?>">
                <?php echo $_SESSION['pesan'][1]; ?>
            </div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>

        <a href="tambah_karyawan.php" class="btn-tambah">
            <i class="fa fa-plus-circle"></i> Tambah Karyawan
        </a>

        <?php if ($result->num_rows > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 25%;">Nama Lengkap</th>
                        <th style="width: 15%;">Jabatan</th>
                        <th style="width: 20%;">Email</th>
                        <th style="width: 15%;">Telepon</th>
                        <th style="width: 20%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while ($row = $result->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                        <td><?php echo htmlspecialchars(ucwords($row['jabatan'])); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['telepon']); ?></td>
                        <td class="action-links">
                            <a href="edit_karyawan.php?id=<?php echo $row['id_karyawan']; ?>" class="btn-edit">
                                <i class="fa fa-pencil"></i> Edit
                            </a>
                            <a href="aksi/karyawan_aksi.php?action=delete&id=<?php echo $row['id_karyawan']; ?>" 
                               class="btn-hapus" 
                               onclick="return confirm('Yakin ingin menghapus karyawan ini?');">
                                <i class="fa fa-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="padding: 15px; background: #fff3cd; color: #856404; border: 1px solid #ffeeba; border-radius: 4px;">
                <i class="fa fa-info-circle"></i> Belum ada data karyawan yang tercatat.
            </p>
        <?php endif; ?>
    </div>

    <?php include '../../includes/footer.php'; ?>
</body>
</html>