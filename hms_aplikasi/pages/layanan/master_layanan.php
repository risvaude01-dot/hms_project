<?php
// pages/layanan/master_layanan.php (CRUD Master Layanan)

session_start();
include '../../koneksi.php'; 

// Hanya Manager dan Front Office yang bisa akses, tapi hanya Manager yang boleh edit
if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$message = '';
$message_type = '';
$edit_data = null; 
$is_manager = ($_SESSION['jabatan'] == 'Manager');

// Format Rupiah
function formatRupiah($angka){
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// --- LOGIKA GET (AMBIL DATA UNTUK EDIT) ---
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $id_layanan = (int)$_GET['id'];
    $stmt_edit = $koneksi->prepare("SELECT * FROM layanan WHERE id_layanan = ?");
    $stmt_edit->bind_param("i", $id_layanan);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();
    if ($result_edit->num_rows > 0) {
        $edit_data = $result_edit->fetch_assoc();
    }
}

// --- LOGIKA POST (TAMBAH / UPDATE LAYANAN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_manager) {
    if (isset($_POST['tambah_layanan']) || isset($_POST['update_layanan'])) {
        $nama_layanan = $_POST['nama_layanan'];
        $harga_layanan = (float)$_POST['harga_layanan'];
        $deskripsi = $_POST['deskripsi'] ?? null;
        $is_active = $_POST['is_active'] ?? 'Y';
        $action_message = '';
        
        if (empty($nama_layanan) || $harga_layanan <= 0) {
            $message = "Nama layanan dan Harga harus diisi dengan nilai positif.";
            $message_type = 'error';
        } else {
            if (isset($_POST['tambah_layanan'])) {
                // Logika TAMBAH
                $query = "INSERT INTO layanan (nama_layanan, harga_layanan, deskripsi, is_active) VALUES (?, ?, ?, ?)";
                $stmt = $koneksi->prepare($query);
                $stmt->bind_param("sdss", $nama_layanan, $harga_layanan, $deskripsi, $is_active);
                $action_message = "ditambahkan";
            } else {
                // Logika UPDATE
                $id_layanan = (int)$_POST['id_layanan'];
                $query = "UPDATE layanan SET nama_layanan = ?, harga_layanan = ?, deskripsi = ?, is_active = ? WHERE id_layanan = ?";
                $stmt = $koneksi->prepare($query);
                $stmt->bind_param("sdsi", $nama_layanan, $harga_layanan, $deskripsi, $is_active, $id_layanan);
                $action_message = "diperbarui";
            }
            
            if ($stmt->execute()) {
                $message = "Layanan **" . htmlspecialchars($nama_layanan) . "** berhasil **{$action_message}**!";
                $message_type = 'success';
                header("Location: master_layanan.php?status=success&msg=" . urlencode($message));
                exit;
            } else {
                $message = "Gagal {$action_message} layanan: " . $stmt->error;
                $message_type = 'error';
            }
        }
    }
}

// Menampilkan pesan setelah redirect
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $message_type = $_GET['status'];
    $message = $_GET['msg'];
}

// --- MENGAMBIL DAFTAR LAYANAN ---
$query_layanan = "SELECT * FROM layanan ORDER BY is_active DESC, nama_layanan ASC";
$data_layanan = $koneksi->query($query_layanan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Master Layanan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .layanan-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .layanan-table th, .layanan-table td {
            border: 1px solid #ddd;
            padding: 12px 15px;
            text-align: left;
            font-size: 0.9em;
        }
        .layanan-table th {
            background-color: #3498db; 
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
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .badge-active { background-color: #2ecc71; color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
        .badge-inactive { background-color: #e74c3c; color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
        .price-col {
            text-align: right;
            font-weight: bold;
            color: #27ae60;
        }
        .disabled-form {
            opacity: 0.6;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🛠️ Manajemen Master Layanan</h1>
        <p>Kelola daftar layanan tambahan (misal: Extra Bed, Laundry, Makanan) beserta harga standarnya.</p>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>" style="padding: 10px; margin-bottom: 20px; border: 1px solid; background: <?php echo ($message_type == 'success' ? '#d4edda; color: #155724; border-color: #c3e6cb;' : '#f8d7da; color: #721c24; border-color: #f5c6cb;'); ?>">
                <?php echo htmlspecialchars(urldecode($message)); ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container <?php echo $is_manager ? '' : 'disabled-form'; ?>">
            <h2><?php echo $edit_data ? '✍️ Edit Layanan' : '➕ Tambah Layanan Baru'; ?></h2>
            <?php if (!$is_manager): ?>
                 <div class="message error">Anda harus login sebagai **Manager** untuk menambah/mengubah master layanan.</div>
            <?php endif; ?>
            <form method="POST" action="master_layanan.php">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_layanan" value="<?php echo $edit_data['id_layanan']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nama_layanan">Nama Layanan</label>
                    <input type="text" id="nama_layanan" name="nama_layanan" 
                           value="<?php echo htmlspecialchars($edit_data['nama_layanan'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="harga_layanan">Harga Standar Satuan (Rp)</label>
                    <input type="number" id="harga_layanan" name="harga_layanan" step="1000" min="1000" 
                           value="<?php echo htmlspecialchars($edit_data['harga_layanan'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="deskripsi">Deskripsi (Opsional)</label>
                    <textarea id="deskripsi" name="deskripsi"><?php echo htmlspecialchars($edit_data['deskripsi'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="is_active">Status</label>
                    <select id="is_active" name="is_active" required>
                        <option value="Y" <?php echo ($edit_data && $edit_data['is_active'] == 'Y') ? 'selected' : ''; ?>>Aktif (Bisa dijual)</option>
                        <option value="N" <?php echo ($edit_data && $edit_data['is_active'] == 'N') ? 'selected' : ''; ?>>Non-Aktif (Arsip)</option>
                    </select>
                </div>
                
                <button type="submit" name="<?php echo $edit_data ? 'update_layanan' : 'tambah_layanan'; ?>" class="btn-submit" style="background-color: #3498db;">
                    <?php echo $edit_data ? 'Simpan Perubahan' : 'Tambah Layanan'; ?>
                </button>
                
                <?php if ($edit_data): ?>
                    <a href="master_layanan.php" class="btn-action" style="background-color: #95a5a6; margin-left: 10px;">Batal Edit</a>
                <?php endif; ?>
            </form>
        </div>

        <h2>Daftar Layanan Tersedia</h2>
        <?php if ($data_layanan->num_rows > 0): ?>
            <table class="layanan-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Layanan</th>
                        <th>Deskripsi</th>
                        <th>Harga Satuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $data_layanan->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_layanan']; ?></td>
                            <td>**<?php echo htmlspecialchars($row['nama_layanan']); ?>**</td>
                            <td><?php echo htmlspecialchars($row['deskripsi'] ?: '-'); ?></td>
                            <td class="price-col"><?php echo formatRupiah($row['harga_layanan']); ?></td>
                            <td>
                                <span class="<?php echo ($row['is_active'] == 'Y') ? 'badge-active' : 'badge-inactive'; ?>">
                                    <?php echo ($row['is_active'] == 'Y') ? 'AKTIF' : 'NON-AKTIF'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($is_manager): ?>
                                    <a href="master_layanan.php?action=edit&id=<?php echo $row['id_layanan']; ?>" 
                                       class="btn-action" style="background-color: #e67e22;">
                                        Edit Harga
                                    </a>
                                <?php else: ?>
                                    <span style="color: #95a5a6;">(Akses Manager)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message error">Belum ada layanan yang dimasukkan.</div>
        <?php endif; ?>
    </div>
</body>
</html>