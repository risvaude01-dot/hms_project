<?php
// pages/master_data/manajemen_layanan.php (FINAL FIX & AMAN)

session_start();
include '../../koneksi.php'; 

// Pastikan BASE_URL sudah didefinisikan
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// ----------------------------------------------------
// INISIALISASI VARIABEL PENTING
// ----------------------------------------------------
$edit_data = null; 
$message = null;

// ----------------------------------------------------
// VALIDASI AKSES & PESAN SESI
// ----------------------------------------------------
// Hanya Manager dan Admin yang bisa akses master data
if (!isset($_SESSION['jabatan']) || (strtolower($_SESSION['jabatan']) !== 'manager' && strtolower($_SESSION['jabatan']) !== 'admin')) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

// Ambil pesan dari sesi jika ada
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']); 
}

// Fungsi format Rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format(round($angka), 0, ',', '.');
}

// ----------------------------------------------------
// 1. LOGIKA HAPUS LAYANAN
// ----------------------------------------------------
if (isset($_GET['delete_id'])) {
    $delete_id = filter_var($_GET['delete_id'], FILTER_VALIDATE_INT);
    
    if ($delete_id === false || $delete_id <= 0) {
        $_SESSION['message'] = ['error' => "ID layanan tidak valid."];
    } else {
        // Cek apakah ada transaksi yang menggunakan layanan ini
        // Asumsi ada tabel 'transaksi_layanan' yang mencatat penggunaan
        $stmt_check = $koneksi->prepare("SELECT COUNT(*) FROM transaksi_layanan WHERE id_layanan = ?");
        $stmt_check->bind_param("i", $delete_id);
        $stmt_check->execute();
        $count = $stmt_check->get_result()->fetch_row()[0];
        $stmt_check->close();

        if ($count > 0) {
            $_SESSION['message'] = ['error' => "Gagal menghapus layanan. Layanan ini memiliki **{$count}** transaksi terkait."];
        } else {
            // Lakukan Penghapusan
            $stmt = $koneksi->prepare("DELETE FROM layanan WHERE id_layanan = ?");
            $stmt->bind_param("i", $delete_id);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = ['success' => "Layanan ID #{$delete_id} berhasil dihapus."];
            } else {
                $_SESSION['message'] = ['error' => "Gagal menghapus layanan. Error: " . $stmt->error];
            }
            $stmt->close();
        }
    }
    
    header("Location: manajemen_layanan.php");
    exit;
}

// ----------------------------------------------------
// 2. LOGIKA TAMBAH/EDIT LAYANAN
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize dan Validate Input
    $nama_layanan = trim($_POST['nama_layanan'] ?? '');
    // Harga divalidasi sebagai float
    $harga_layanan = filter_var($_POST['harga_layanan'] ?? 0, FILTER_VALIDATE_FLOAT);
    $id_layanan = filter_var($_POST['id_layanan'] ?? null, FILTER_VALIDATE_INT);

    $is_edit = $id_layanan !== null;
    $errors = [];

    // Validasi Dasar
    if (empty($nama_layanan) || $harga_layanan === false || $harga_layanan < 0) {
        $errors[] = "Nama Layanan dan Harga wajib diisi dengan format yang benar.";
    } 

    // Cek duplikasi Nama Layanan
    if (empty($errors)) {
        $sql_check_duplicate = "SELECT id_layanan FROM layanan WHERE nama_layanan = ?";
        if ($is_edit) {
            $sql_check_duplicate .= " AND id_layanan != ?";
        }

        $stmt_check = $koneksi->prepare($sql_check_duplicate);
        if ($is_edit) {
             $stmt_check->bind_param("si", $nama_layanan, $id_layanan);
        } else {
             $stmt_check->bind_param("s", $nama_layanan);
        }

        $stmt_check->execute();
        $duplicate_row = $stmt_check->get_result()->fetch_assoc();
        $stmt_check->close();

        if ($duplicate_row) {
             $errors[] = "Nama Layanan **{$nama_layanan}** sudah terdaftar.";
        }
    }


    if (!empty($errors)) {
        // Terdapat ERROR! (TIDAK ADA REDIRECT)
        $message = ['error' => implode('<br>', $errors)];
        
        // --- PERBAIKAN KRUSIAL: ISI KEMBALI $edit_data ---
        $edit_data = [
            'id_layanan' => $id_layanan,
            'nama_layanan' => $nama_layanan,
            'harga_layanan' => $harga_layanan,
        ];
        
    } else {
        // Lanjutkan SIMPAN/UPDATE (Mode Sukses)
        
        if ($id_layanan) {
            // Mode EDIT
            $stmt = $koneksi->prepare("UPDATE layanan SET nama_layanan = ?, harga_layanan = ? WHERE id_layanan = ?");
            // sdi: string, double, integer
            $stmt->bind_param("sdi", $nama_layanan, $harga_layanan, $id_layanan);
            $action_message = 'diperbarui';
        } else {
            // Mode TAMBAH
            $stmt = $koneksi->prepare("INSERT INTO layanan (nama_layanan, harga_layanan) VALUES (?, ?)");
            // sd: string, double
            $stmt->bind_param("sd", $nama_layanan, $harga_layanan);
            $action_message = 'ditambahkan';
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = ['success' => "Layanan **{$nama_layanan}** berhasil {$action_message}."];
            // Redirect SUKSES
            header("Location: manajemen_layanan.php");
            exit;
        } else {
            // Jika error database
            $message = ['error' => "Gagal {$action_message} data layanan. Error: " . $stmt->error];
            
            // Isi kembali $edit_data jika ada error DB
            $edit_data = [
                'id_layanan' => $id_layanan,
                'nama_layanan' => $nama_layanan,
                'harga_layanan' => $harga_layanan,
            ];
        }
        $stmt->close();
    }
}

// ----------------------------------------------------
// 3. AMBIL DATA LAYANAN (untuk tabel)
// ----------------------------------------------------
$sql_layanan = "SELECT * FROM layanan ORDER BY nama_layanan ASC";
$result_layanan = $koneksi->query($sql_layanan);
if (!$result_layanan) {
    die("Query Error Layanan: Pastikan tabel 'layanan' ada. Error MySQL: " . $koneksi->error);
}

// ----------------------------------------------------
// 4. DATA UNTUK MODE EDIT (Pre-fill form dari GET)
// ----------------------------------------------------
// Cek jika $edit_data masih null (bukan dari POST error) dan ada GET
if ($edit_data === null && isset($_GET['edit_id'])) {
    $edit_id = filter_var($_GET['edit_id'], FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $koneksi->prepare("SELECT * FROM layanan WHERE id_layanan = ?");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $edit_data_get = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($edit_data_get) {
            $edit_data = $edit_data_get;
        } else {
             $_SESSION['message'] = ['error' => "ID layanan untuk edit tidak ditemukan."];
             header("Location: manajemen_layanan.php");
             exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Layanan Hotel | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* CSS Konsisten */
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; font-weight: bold; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        /* STYLE ACTION CLEAN - ICON ONLY */
        .action-btn { 
            margin-right: 5px; 
            padding: 5px; 
            text-decoration: none; 
            border-radius: 3px; 
            font-size: 1.1em;
            display: inline-block; 
            color: #7f8c8d;
            transition: color 0.2s;
        }
        .action-btn:hover {
            color: #34495e;
        }

        .btn-submit { background-color: #2ecc77; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px;}
        .btn-cancel { background-color: #95a5a6; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px; text-decoration: none; }
        
        /* CSS yang dipakai oleh Form dan Tabel */
        .form-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }
        .form-area { border-right: 1px solid #ddd; padding-right: 30px; }
        .form-group label { font-weight: 600; display: block; margin-bottom: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-cutlery"></i> Manajemen Layanan Hotel</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Kelola daftar layanan tambahan seperti Room Service atau Laundry. (Akses Admin/Manager)</p>

        <?php if ($message): ?>
            <div class="message <?php echo key($message); ?>">
                <?php echo reset($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-area card-base">
                <h2><?php echo $edit_data ? 'Edit Layanan #' . htmlspecialchars($edit_data['id_layanan']) : 'Tambah Layanan Baru'; ?></h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id_layanan" value="<?php echo htmlspecialchars($edit_data['id_layanan']); ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="nama_layanan">Nama Layanan</label>
                        <input type="text" id="nama_layanan" name="nama_layanan" required 
                            value="<?php echo htmlspecialchars($edit_data['nama_layanan'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="harga_layanan">Harga Layanan (Satuan)</label>
                        <input type="number" id="harga_layanan" name="harga_layanan" required step="any" min="0" 
                            value="<?php echo htmlspecialchars($edit_data['harga_layanan'] ?? ''); ?>">
                        <small style="color: #888;">Contoh: Harga per item untuk Room Service, atau per Kg untuk Laundry.</small>
                    </div>

                    <button type="submit" class="btn-submit"><i class="fa fa-save"></i> Simpan Data Layanan</button>
                    <?php if ($edit_data): ?>
                        <a href="manajemen_layanan.php" class="btn-cancel" style="margin-left: 10px;">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-area">
                <div class="card-base" style="overflow-x: auto;">
                    <h2>Daftar Layanan Saat Ini</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Layanan</th>
                                <th>Harga Satuan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result_layanan->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id_layanan']); ?></td>
                                <td>**<?php echo htmlspecialchars($row['nama_layanan']); ?>**</td>
                                <td><?php echo formatRupiah($row['harga_layanan']); ?></td>
                                <td>
                                    <a href="?edit_id=<?php echo htmlspecialchars($row['id_layanan']); ?>" class="action-btn" title="Edit Data"><i class="fa fa-pencil"></i></a>
                                    
                                    <a href="?delete_id=<?php echo htmlspecialchars($row['id_layanan']); ?>" class="action-btn" title="Hapus Data"
                                        onclick="return confirm('Yakin ingin menghapus Layanan <?php echo htmlspecialchars($row['nama_layanan']); ?>? Ini tidak dapat dilakukan jika ada transaksi terkait.');">
                                         <i class="fa fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($result_layanan->num_rows == 0): ?>
                                <tr><td colspan="4" style="text-align: center;">Belum ada data layanan yang dimasukkan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
</body>
</html>