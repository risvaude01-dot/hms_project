<?php
// File: pages/kamar/status_kamar.php (Manajemen Status Kamar - UNTUK FRONT OFFICE/RESEPSIONIS)

// PENTING: Pastikan sesi dimulai di awal file
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Sertakan file koneksi database
include '../../koneksi.php'; 

// Cek BASE_URL jika belum didefinisikan 
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// =======================================================
// 1. VALIDASI SESI & OTORISASI (BLOK DEBUG - sudah OK)
// =======================================================

// A. Validasi Sesi (Cek apakah user sudah login)
if (!isset($_SESSION['id_user']) || empty($_SESSION['id_user'])) {
    // PERBAIKAN: Arahkan ke login.php jika sesi habis
    header("Location: " . BASE_URL . "login.php?msg=Sesi Habis, Silakan Login!"); 
    exit;
}

// B. Validasi Otorisasi (Cek apakah jabatan diizinkan)
$jabatan = strtolower($_SESSION['jabatan'] ?? 'guest');
$allowed_roles = ['admin', 'manager', 'manajer', 'resepsionis', 'front office', 'housekeeping'];

if (!in_array($jabatan, $allowed_roles)) {
    // Hapus blok DEBUG, aktifkan redirect ke dashboard jika akses ditolak
    header("Location: " . BASE_URL . "dashboard.php?msg=Akses Ditolak! Anda tidak memiliki izin.");
    exit; 
}
// END OF VALIDASI

$message = '';
$message_type = '';

// Daftar semua status yang mungkin ada di tabel kamar (Sesuaikan dengan ENUM/isi kolom status Anda)
// Catatan: Di tabel kamar Anda ada kolom 'status' dan 'status_kamar'. 
// Asumsi logika POST ini mengupdate kolom 'status'.
$all_statuses = ['Kosong', 'Dibersihkan', 'Terisi', 'Dipesan', 'Perbaikan']; 

// --- LOGIKA POST (UPDATE STATUS KAMAR) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    // Menerima input POST dan membersihkan (intval/mysqli_real_escape_string)
    $id_kamar = (int)$_POST['id_kamar'];
    $new_status = $_POST['new_status'];
    
    // Safety check: Pastikan status yang dipilih valid
    if (!in_array($new_status, $all_statuses)) {
        $message = "Status yang dipilih tidak valid.";
        $message_type = 'error';
    } else {
        // Menggunakan Prepared Statement untuk keamanan
        // Menggunakan kolom 'status' (berdasarkan array $all_statuses Anda)
        $query_update = "UPDATE kamar SET status = ? WHERE id_kamar = ?"; 
        $stmt_update = $koneksi->prepare($query_update);
        $stmt_update->bind_param("si", $new_status, $id_kamar);
        
        if ($stmt_update->execute()) {
            $message = "Status kamar ID **{$id_kamar}** berhasil diubah menjadi **{$new_status}**.";
            $message_type = 'success';
        } else {
            $message = "Gagal mengupdate status kamar: " . $stmt_update->error;
            $message_type = 'error';
        }
    }
}

// --- MENGAMBIL SEMUA DATA KAMAR (FIXED QUERY) ---
// Perbaikan: JOIN dengan tipe_kamar untuk mendapatkan nama_tipe dan harga_per_malam
$query_kamar = "
    SELECT 
        k.id_kamar, 
        k.nomor_kamar, 
        k.status,                   /* Menggunakan kolom 'status' untuk logika update Anda */
        tk.nama_tipe AS nama_tipe_kamar,    /* Alias untuk nama tipe */
        tk.harga_per_malam AS harga_tipe   /* Alias untuk harga */
    FROM 
        kamar k
    JOIN 
        tipe_kamar tk ON k.id_tipe_kamar = tk.id_tipe /* Perbaikan JOIN KEY: id_tipe_kamar (kamar) = id_tipe (tipe_kamar) */
    ORDER BY 
        k.nomor_kamar ASC
";
// BARIS 86: $data_kamar = $koneksi->query($query_kamar);
$data_kamar = $koneksi->query($query_kamar);
if (!$data_kamar) {
    // Handle error jika query gagal
    die("Query Error: " . $koneksi->error . " | Query: " . $query_kamar);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Status Kamar | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .kamar-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .kamar-table th, .kamar-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .kamar-table th { background-color: #556080; color: white; font-weight: 600; }
        .kamar-table td:nth-child(1), .kamar-table td:nth-child(2) { font-weight: bold; }
        
        /* Badge Status */
        .status-badge { padding: 5px 10px; border-radius: 4px; font-weight: bold; font-size: 0.9em; color: white; display: inline-block; min-width: 80px; text-align: center; }
        /* Pastikan nama kelas CSS sesuai dengan isi status di DB tanpa spasi (Kosong -> .status-Kosong) */
        .status-Kosong { background-color: #2ecc71; } 
        .status-Dibersihkan { background-color: #f39c12; } 
        .status-Terisi { background-color: #e74c3c; } 
        .status-Perbaikan { background-color: #34495e; } 
        .status-Dipesan { background-color: #9b59b6; } 
        
        .form-update { display: flex; gap: 5px; }
        .form-update select { padding: 8px; border-radius: 4px; border: 1px solid #ccc; }
        .btn-update { background-color: #3498db; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; transition: background-color 0.3s; }
        .btn-update:hover { background-color: #2980b9; }

        .message { padding: 15px; border-radius: 4px; margin-bottom: 20px; border: 1px solid transparent; }
        .message.success { background-color: #d4edda; color: #155724; border-color: #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🛠️ Manajemen Status Kamar</h1>
        <p>Gunakan halaman ini untuk memperbarui status kamar secara manual (misal: mengubah **Dibersihkan** menjadi **Kosong**).</p>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($data_kamar->num_rows > 0): ?>
            <div class="card-base" style="overflow-x: auto;">
                <table class="kamar-table">
                    <thead>
                        <tr>
                            <th>Nomor Kamar</th>
                            <th>Tipe Kamar</th>
                            <th>Harga/Malam</th>
                            <th>Status Saat Ini</th>
                            <th>Ubah Status ke:</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $data_kamar->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['nomor_kamar']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_tipe_kamar']); ?></td>
                                <td><?php echo 'Rp ' . number_format($row['harga_tipe'], 0, ',', '.'); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo str_replace(' ', '', $row['status']); ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" class="form-update" action="">
                                        <input type="hidden" name="id_kamar" value="<?php echo $row['id_kamar']; ?>">
                                        <select name="new_status" required>
                                            <option value="">-- Pilih Status Baru --</option>
                                            <?php 
                                            // Tampilkan semua status kecuali status saat ini
                                            foreach ($all_statuses as $status_option): 
                                                if ($status_option == $row['status']) continue; 
                                            ?>
                                                <option value="<?php echo $status_option; ?>">
                                                    <?php echo $status_option; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="update_status" class="btn-update">Update</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="message error">Tidak ada data kamar yang ditemukan.</div>
        <?php endif; ?>
    </div>
    <?php include '../../includes/footer.php'; ?>
</body>
</html>