<?php
// pages/tamu/data_tamu.php (List Tamu - Tanpa Edit)

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// --- FUNGSI MENGAMBIL DATA TAMU ---
$query_tamu = "
    SELECT 
        id_tamu, nama_lengkap, email, telepon, id_card, alamat
    FROM tamu
    ORDER BY nama_lengkap ASC
";

$data_tamu = $koneksi->query($query_tamu);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Tamu | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .tamu-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .tamu-table th, .tamu-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        .tamu-table th {
            background-color: #3498db;
            color: white;
            font-weight: 600;
        }
        .tamu-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        
        .btn-action {
            padding: 6px 10px;
            border-radius: 4px;
            text-decoration: none;
            color: white;
            font-size: 0.9em;
            transition: opacity 0.3s;
        }
        .btn-detail { background-color: #2c3e50; } /* Warna Biru Tua */
        .btn-detail:hover { opacity: 0.8; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>👥 Daftar Riwayat Tamu (Customer List)</h1>
        <p>Lihat detail tamu dan riwayat reservasinya di sini.</p>

        <?php if ($data_tamu->num_rows > 0): ?>
            <table class="tamu-table">
                <thead>
                    <tr>
                        <th>ID Tamu</th>
                        <th>Nama Lengkap</th>
                        <th>ID Card</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $data_tamu->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_tamu']; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($row['id_card']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['telepon']); ?></td>
                            <td>
                                <a href="detail_tamu.php?id=<?php echo $row['id_tamu']; ?>" 
                                   class="btn-action btn-detail">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message error">Tidak ada data tamu yang ditemukan.</div>
        <?php endif; ?>
    </div>
</body>
</html>