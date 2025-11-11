<?php
// pages/sistem/tarif_diskon.php (Manajemen Diskon/Promo - FINAL FIX)

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$message = '';
$message_type = '';
$edit_data = null; 

// --- FUNGSI MENGAMBIL DATA UNTUK EDIT ---
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $id_diskon = (int)$_GET['id'];
    $stmt_edit = $koneksi->prepare("SELECT * FROM diskon WHERE id_diskon = ?");
    $stmt_edit->bind_param("i", $id_diskon);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();
    if ($result_edit->num_rows > 0) {
        $edit_data = $result_edit->fetch_assoc();
    }
}

// --- LOGIKA POST (TAMBAH / UPDATE DISKON) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['tambah_diskon']) || isset($_POST['update_diskon']))) {
    $nama_diskon = $_POST['nama_diskon'];
    $persentase = (float)$_POST['persentase'];
    $deskripsi = $_POST['deskripsi'] ?? null;
    $is_active = $_POST['is_active'] ?? 'N'; // Fallback aman
    
    // Validasi dasar
    if (empty($nama_diskon) || $persentase < 0 || $persentase > 100) {
        $message = "Nama diskon harus diisi, dan persentase harus antara 0% sampai 100%.";
        $message_type = 'error';
    } else {
        if (isset($_POST['tambah_diskon'])) {
            // Logika TAMBAH
            $query = "INSERT INTO diskon (nama_diskon, persentase, deskripsi, is_active) VALUES (?, ?, ?, ?)";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("sdss", $nama_diskon, $persentase, $deskripsi, $is_active);
            $action_message = "ditambahkan";
        } else {
            // Logika UPDATE
            $id_diskon = (int)$_POST['id_diskon'];
            $query = "UPDATE diskon SET nama_diskon = ?, persentase = ?, deskripsi = ?, is_active = ? WHERE id_diskon = ?";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("ssdss", $nama_diskon, $persentase, $deskripsi, $is_active, $id_diskon);
            $action_message = "diperbarui";
        }
        
        if ($stmt->execute()) {
            $message = "Diskon **" . htmlspecialchars($nama_diskon) . "** berhasil **{$action_message}**!";
            $message_type = 'success';
            // Redirect untuk menghilangkan data POST/GET edit
            header("Location: tarif_diskon.php?status=success&msg=" . urlencode($message));
            exit;
        } else {
            $message = "Gagal {$action_message} diskon: " . $stmt->error;
            $message_type = 'error';
        }
    }
}

// --- LOGIKA GET (HAPUS DISKON) ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_diskon = (int)$_GET['id'];
    $stmt_delete = $koneksi->prepare("DELETE FROM diskon WHERE id_diskon = ?");
    $stmt_delete->bind_param("i", $id_diskon);
    
    if ($stmt_delete->execute()) {
        $message = "Diskon berhasil dihapus.";
        $message_type = 'success';
    } else {
        $message = "Gagal menghapus diskon. Diskon mungkin sedang digunakan pada Riwayat Reservasi.";
        $message_type = 'error';
    }
    header("Location: tarif_diskon.php?status={$message_type}&msg=" . urlencode($message));
    exit;
}

// Menampilkan pesan setelah redirect
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $message_type = $_GET['status'];
    $message = $_GET['msg'];
}

// --- MENGAMBIL DAFTAR DISKON ---
$query_diskon = "SELECT * FROM diskon ORDER BY persentase DESC";
$data_diskon = $koneksi->query($query_diskon);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Tarif & Diskon | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .diskon-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .diskon-table th, .diskon-table td {
            border: 1px solid #ddd;
            padding: 12px 15px;
            text-align: left;
            font-size: 0.9em;
        }
        .diskon-table th {
            background-color: #f39c12; 
            color: white;
            font-weight: 600;
        }
        .form-container {
            max-width: 600px;
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #f9f9f9;
        }
        .form-container h2 {
            border-bottom: 2px solid #f39c12;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .btn-edit { background-color: #3498db; }
        .btn-delete { background-color: #e74c3c; }
        .badge-active { background-color: #2ecc71; color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
        .badge-inactive { background-color: #95a5a6; color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>💲 Manajemen Diskon & Promo</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>" style="padding: 10px; margin-bottom: 20px; border: 1px solid; background: <?php echo ($message_type == 'success' ? '#d4edda; color: #155724; border-color: #c3e6cb;' : '#f8d7da; color: #721c24; border-color: #f5c6cb;'); ?>">
                <?php echo htmlspecialchars(urldecode($message)); ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <h2><?php echo $edit_data ? '✍️ Edit Diskon' : '➕ Tambah Diskon Baru'; ?></h2>
            <form method="POST" action="tarif_diskon.php">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_diskon" value="<?php echo $edit_data['id_diskon']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nama_diskon">Nama Diskon</label>
                    <input type="text" id="nama_diskon" name="nama_diskon" 
                           value="<?php echo htmlspecialchars($edit_data['nama_diskon'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="persentase">Persentase Diskon (%)</label>
                    <input type="number" id="persentase" name="persentase" step="0.01" min="0" max="100" 
                           value="<?php echo htmlspecialchars($edit_data['persentase'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="deskripsi">Deskripsi Singkat (Opsional)</label>
                    <textarea id="deskripsi" name="deskripsi"><?php echo htmlspecialchars($edit_data['deskripsi'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="is_active">Status</label>
                    <select id="is_active" name="is_active" required>
                        <option value="Y" <?php echo ($edit_data && $edit_data['is_active'] == 'Y') ? 'selected' : ''; ?>>Aktif</option>
                        <option value="N" <?php echo ($edit_data && $edit_data['is_active'] == 'N') ? 'selected' : ''; ?>>Tidak Aktif</option>
                    </select>
                </div>
                
                <button type="submit" name="<?php echo $edit_data ? 'update_diskon' : 'tambah_diskon'; ?>" class="btn-submit" style="background-color: #f39c12;">
                    <?php echo $edit_data ? 'Simpan Perubahan' : 'Tambah Diskon'; ?>
                </button>
                
                <?php if ($edit_data): ?>
                    <a href="tarif_diskon.php" class="btn-action" style="background-color: #95a5a6; margin-left: 10px;">Batal Edit</a>
                <?php endif; ?>
            </form>
        </div>

        <h2>Daftar Diskon Tersedia</h2>
        <?php if ($data_diskon->num_rows > 0): ?>
            <table class="diskon-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Diskon</th>
                        <th>Persentase</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $data_diskon->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_diskon']; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_diskon']); ?></td>
                            <td>**<?php echo number_format($row['persentase'], 2) . '%'; ?>**</td>
                            <td><?php echo htmlspecialchars($row['deskripsi'] ?: '-'); ?></td>
                            <td>
                                <span class="<?php echo (isset($row['is_active']) && $row['is_active'] == 'Y') ? 'badge-active' : 'badge-inactive'; ?>">
                                    <?php echo (isset($row['is_active']) && $row['is_active'] == 'Y') ? 'AKTIF' : 'NON-AKTIF'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="tarif_diskon.php?action=edit&id=<?php echo $row['id_diskon']; ?>" 
                                   class="btn-action btn-edit">
                                    Edit Harga
                                </a>
                                <a href="tarif_diskon.php?action=delete&id=<?php echo $row['id_diskon']; ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Yakin ingin menghapus diskon ini?');">
                                    Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message error">Belum ada diskon yang dimasukkan.</div>
        <?php endif; ?>
    </div>
</body>
</html>