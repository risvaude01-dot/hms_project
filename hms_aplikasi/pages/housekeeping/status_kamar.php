<?php
// File: pages/housekeeping/status_kamar.php

session_start();
include '../../koneksi.php'; 
// Asumsi koneksi.php ada di hms_aplikasi/koneksi.php

// Pastikan BASE_URL sudah didefinisikan (fallback jika belum)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// ----------------------------------------------------
// VALIDASI AKSES: Admin, Manager, Housekeeping
// ----------------------------------------------------
$user_jabatan = strtolower($_SESSION['jabatan'] ?? '');

// User yang diizinkan: housekeeping, admin, manager
if (!isset($_SESSION['jabatan']) || !in_array($user_jabatan, ['housekeeping', 'admin', 'manager', 'manajer'])) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

// --- MENDAPATKAN PESAN STATUS DARI REDIRECT ---
$message = '';
$message_type = '';
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $message_type = $_GET['status'];
    $message = $_GET['msg'];
}

// --- FUNGSI HELPER UNTUK MENDAPATKAN WARNA STATUS ---
function get_status_color($status_text) {
    $status_text = strtolower($status_text);
    switch ($status_text) {
        case 'available':
            return 'color: #2ecc71; font-weight: bold;'; // Hijau (Siap ditempati)
        case 'cleaning':
            return 'color: #e74c3c; font-weight: bold;'; // Merah (Perlu dibersihkan)
        case 'occupied':
            return 'color: #3498db; font-weight: bold;'; // Biru (Ada Tamu)
        case 'maintenance':
        case 'out of order':
            return 'color: #f39c12; font-weight: bold;'; // Orange/Kuning (Perbaikan)
        default:
            return 'color: #34495e;';
    }
}

// --- LOGIKA QUERY DATA DARI DATABASE ---
$daftar_kamar = [];
// Perbaikan: Menggunakan tk.id_tipe untuk JOIN
$query = "
    SELECT 
        k.id_kamar, 
        k.nomor_kamar, 
        k.status_kamar, 
        tk.nama_tipe 
    FROM kamar k
    LEFT JOIN tipe_kamar tk ON k.id_tipe_kamar = tk.id_tipe 
    ORDER BY k.nomor_kamar ASC
";

$result = $koneksi->query($query);
if ($result === false) {
    // Menampilkan error SQL jika query gagal
    die("Query Gagal: " . $koneksi->error); 
}

while ($row = $result->fetch_assoc()) {
    $daftar_kamar[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Update Status Kamar | Housekeeping HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* Tambahan style untuk tombol dan status */
        .btn-action { 
            padding: 8px 15px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-weight: 600;
        }
        .btn-success { background-color: #2ecc71; color: white; }
        .btn-warning { background-color: #f39c12; color: white; }
        .btn-info { background-color: #3498db; color: white; }
        
        /* Style untuk pesan status */
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; font-weight: bold; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* Style Khusus untuk Print */
        @media print {
            .sidebar, .main-content h1, .main-content p, .btn-print, .btn-action, .message, h3 {
                display: none; 
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .printable-area {
                display: block !important;
                width: 100%;
                margin: 0;
                padding: 0;
            }
            .table-data {
                width: 100%;
                border-collapse: collapse;
            }
            .table-data, .table-data th, .table-data td {
                border: 1px solid #000;
            }
        }
        .printable-area {
            display: none; 
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-refresh"></i> Update Status Kamar (Housekeeping)</h1>
        
        <p style="margin-bottom: 25px; color: #7f8c8d;">Kelola status kebersihan dan perbaikan kamar. Tekan tombol **"Cetak Worksheet Harian"** untuk mencetak daftar tugas.</p>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars(urldecode($message)); ?>
            </div>
        <?php endif; ?>

        <div class="card-base" style="margin-bottom: 20px;">
            <button onclick="window.print()" class="btn-action btn-info btn-print">
                <i class="fa fa-print"></i> Cetak Worksheet Harian
            </button>
        </div>
        
        <div class="card-base">
            <h2 style="margin-top: 0;">Daftar Status Kamar Saat Ini</h2>
            
            <table class="table-data">
                <thead>
                    <tr>
                        <th>No. Kamar</th>
                        <th>Tipe Kamar</th>
                        <th>Status Saat Ini</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_kamar as $kamar): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($kamar['nomor_kamar']); ?></td>
                            <td><?php echo htmlspecialchars($kamar['nama_tipe'] ?? 'N/A'); ?></td>
                            <td style="<?php echo get_status_color($kamar['status_kamar']); ?>">
                                **<?php echo htmlspecialchars($kamar['status_kamar']); ?>**
                            </td>
                            <td>
                                <?php $status = strtolower($kamar['status_kamar']); ?>
                                
                                <?php if ($status === 'maintenance' || $status === 'occupied'): ?>
                                    <button class="btn-action btn-warning" disabled>
                                        <?php echo ($status === 'occupied') ? 'Occupied' : 'Maintenance'; ?>
                                    </button>
                                <?php elseif ($status === 'cleaning'): ?>
                                    <form method="POST" action="proses_update_status.php" style="display:inline;">
                                        <input type="hidden" name="nomor_kamar" value="<?php echo $kamar['nomor_kamar']; ?>">
                                        <button type="submit" class="btn-action btn-success">Set Available</button>
                                    </form>
                                <?php else: // Available ?>
                                    <button class="btn-action" disabled style="background-color:#ccc;">Available</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <h3 style="margin-top: 30px;">Tambahkan / Hapus Kamar Maintenance</h3>
            <p style="color: #e74c3c;">Gunakan fitur ini untuk menandai kamar yang harus **Maintenance** (Out of Order). Kamar ini tidak dapat direservasi.</p>
            <form action="proses_maintenance.php" method="POST" style="display: flex; gap: 10px;">
                <input type="text" name="no_kamar_maintenance" placeholder="Nomor Kamar (Mis: 501)" required style="padding: 10px; width: 200px; border: 1px solid #ccc; border-radius: 4px;">
                <button type="submit" name="action" value="set_ooo" class="btn-action btn-warning"><i class="fa fa-wrench"></i> Set Maintenance</button>
                <button type="submit" name="action" value="release_ooo" class="btn-action btn-success"><i class="fa fa-check"></i> Rilis & Set Cleaning</button>
            </form>
            
        </div>
        
        <div class="printable-area">
            <center>
                <h2>WORKSHEET HOUSEKEEPING HARIAN</h2>
                <p>Tanggal: <?php echo date('d F Y'); ?></p>
            </center>
            
            <table class="table-data">
                <thead>
                    <tr>
                        <th style="width: 8%;">No. Kamar</th>
                        <th style="width: 15%;">Tipe Kamar</th>
                        <th style="width: 15%;">Status Saat Ini</th>
                        <th style="width: 25%;">Tugas Utama</th>
                        <th style="width: 25%;">Catatan HK</th>
                        <th style="width: 12%;">Paraf Selesai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_kamar as $kamar): ?>
                        <?php 
                        $status_kamar = strtolower($kamar['status_kamar']);
                        $tugas = '';
                        
                        if ($status_kamar === 'maintenance') {
                            $tugas = 'Inspeksi & Perbaikan Khusus';
                        } elseif ($status_kamar === 'cleaning') {
                            $tugas = '**Vacant Cleaning** (Siap Jual)';
                        } elseif ($status_kamar === 'occupied') {
                            $tugas = 'Make Up Room (Daily Service)';
                        } elseif ($status_kamar === 'available') {
                            $tugas = 'N/A (Cek Kesiapan)';
                        } else {
                            $tugas = 'N/A';
                        }
                        ?>
                        
                        <tr>
                            <td><?php echo htmlspecialchars($kamar['nomor_kamar']); ?></td>
                            <td><?php echo htmlspecialchars($kamar['nama_tipe'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($kamar['status_kamar']); ?></td>
                            <td><?php echo $tugas; ?></td>
                            <td></td> 
                            <td>.....................</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 50px;">
                <p>Catatan:</p>
                <ol>
                    <li>Cleaning: Pembersihan kamar kosong (Dirty/Checked Out) agar menjadi Available.</li>
                    <li>Make Up Room: Pembersihan harian saat tamu masih menginap.</li>
                    <li>Maintenance: Kamar tidak dapat dijual karena perbaikan.</li>
                </ol>
            </div>
        </div>
        </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>