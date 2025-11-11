<?php
// pages/tamu/data_tamu.php

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$active_page = 'data_tamu.php'; 

// --- LOGIKA DATABASE (QUERY FIXED) ---
// 🚨 Kolom 'preferensi' dihapus dari SELECT karena belum ada di DB lo 🚨
$query_tamu = "SELECT id_tamu, nama_lengkap, email, telepon FROM tamu ORDER BY id_tamu DESC";
$data_tamu = $koneksi->query($query_tamu);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>9. Data Tamu | HMS</title>
    
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <style>
        .btn-add { background-color: #2ecc71; color: white; padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; margin-bottom: 20px; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>👤 Data Tamu & Riwayat</h1>
        
        <button class="btn-add">Tambah Tamu Baru</button>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Aksi</th>
                    </tr>
            </thead>
            <tbody>
                <?php if ($data_tamu->num_rows > 0): ?>
                    <?php while($row = $data_tamu->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_tamu']; ?></td>
                            <td>**<?php echo $row['nama_lengkap']; ?>**</td>
                            <td><?php echo $row['email']; ?></td>
                            <td><?php echo $row['telepon']; ?></td>
                            <td>
                                <a href="edit_tamu.php?id=<?php echo $row['id_tamu']; ?>">Edit</a> | 
                                <a href="detail_tamu.php?id=<?php echo $row['id_tamu']; ?>">Riwayat</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">Belum ada data tamu terdaftar.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>