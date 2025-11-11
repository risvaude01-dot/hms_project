<?php
// pages/master_data/manajemen_tipe_kamar.php (FINAL FIX & AMAN)

session_start();
include '../../koneksi.php'; 

// Pastikan BASE_URL sudah didefinisikan (fallback jika belum)
if (!defined('BASE_URL')) {
    // BASE_URL disesuaikan dengan http://localhost/hms_project/hms_aplikasi/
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
    unset($_SESSION['message']); // Hapus pesan setelah ditampilkan
}

function formatRupiah($angka) {
    return 'Rp ' . number_format(round($angka), 0, ',', '.');
}

// ----------------------------------------------------
// 1. LOGIKA HAPUS TIPE KAMAR
// ----------------------------------------------------
if (isset($_GET['delete_id'])) {
    $delete_id = filter_var($_GET['delete_id'], FILTER_VALIDATE_INT);
    
    // ... (Logic Hapus sudah benar, menggunakan redirect sukses)
    if ($delete_id === false || $delete_id <= 0) {
        $_SESSION['message'] = ['error' => "ID tipe kamar tidak valid."];
    } else {
        $stmt_check = $koneksi->prepare("SELECT COUNT(*) FROM kamar WHERE id_tipe_kamar = ?");
        $stmt_check->bind_param("i", $delete_id);
        $stmt_check->execute();
        $count = $stmt_check->get_result()->fetch_row()[0];
        $stmt_check->close();

        if ($count > 0) {
            $_SESSION['message'] = ['error' => "Gagal menghapus Tipe Kamar. Ada **{$count}** kamar yang masih menggunakan tipe ini."];
        } else {
            $stmt = $koneksi->prepare("DELETE FROM tipe_kamar WHERE id_tipe = ?");
            $stmt->bind_param("i", $delete_id);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = ['success' => "Tipe Kamar ID #{$delete_id} berhasil dihapus."];
            } else {
                $_SESSION['message'] = ['error' => "Gagal menghapus Tipe Kamar. Error: " . $stmt->error];
            }
            $stmt->close();
        }
    }
    header("Location: manajemen_tipe_kamar.php");
    exit;
}

// ----------------------------------------------------
// 2. LOGIKA TAMBAH/EDIT TIPE KAMAR (FIXED: NO REDIRECT ON ERROR)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_tipe = trim($_POST['nama_tipe'] ?? '');
    $harga_per_malam = filter_var($_POST['harga_per_malam'] ?? 0, FILTER_VALIDATE_FLOAT);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $id_tipe = filter_var($_POST['id_tipe'] ?? null, FILTER_VALIDATE_INT);
    
    $is_edit = $id_tipe !== null;
    $errors = []; // Gunakan array errors

    // Validasi Dasar
    if (empty($nama_tipe) || $harga_per_malam === false || $harga_per_malam < 0) {
        $errors[] = "Nama tipe dan Harga Per Malam wajib diisi dengan format yang benar.";
    } 
    
    // Cek duplikasi Nama Tipe
    if (empty($errors)) {
        $sql_check_duplicate = "SELECT id_tipe FROM tipe_kamar WHERE nama_tipe = ?";
        if ($is_edit) {
            $sql_check_duplicate .= " AND id_tipe != ?";
        }
        $stmt_check = $koneksi->prepare($sql_check_duplicate);
        if ($is_edit) {
             $stmt_check->bind_param("si", $nama_tipe, $id_tipe);
        } else {
             $stmt_check->bind_param("s", $nama_tipe);
        }
        $stmt_check->execute();
        $duplicate_row = $stmt_check->get_result()->fetch_assoc();
        $stmt_check->close();

        if ($duplicate_row) {
             $errors[] = "Nama Tipe Kamar **{$nama_tipe}** sudah terdaftar.";
        }
    }


    if (!empty($errors)) {
        // Terdapat ERROR! (TIDAK ADA REDIRECT)
        $message = ['error' => implode('<br>', $errors)];
        
        // --- PERBAIKAN KRUSIAL: ISI KEMBALI $edit_data ---
        // Ini memastikan input POST yang gagal tetap ditampilkan di form.
        $edit_data = [
            'id_tipe' => $id_tipe,
            'nama_tipe' => $nama_tipe,
            'harga_per_malam' => $harga_per_malam,
            'deskripsi' => $deskripsi
        ];
        
    } else {
        // Lanjutkan SIMPAN/UPDATE (Mode Sukses)
        
        if ($id_tipe) {
            // Mode EDIT
            $stmt = $koneksi->prepare("UPDATE tipe_kamar SET nama_tipe = ?, harga_per_malam = ?, deskripsi = ? WHERE id_tipe = ?");
            $stmt->bind_param("sdsi", $nama_tipe, $harga_per_malam, $deskripsi, $id_tipe);
            $action_message = 'diperbarui';
        } else {
            // Mode TAMBAH
            $stmt = $koneksi->prepare("INSERT INTO tipe_kamar (nama_tipe, harga_per_malam, deskripsi) VALUES (?, ?, ?)");
            $stmt->bind_param("sds", $nama_tipe, $harga_per_malam, $deskripsi);
            $action_message = 'ditambahkan';
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = ['success' => "Tipe kamar **{$nama_tipe}** berhasil {$action_message}."];
            // Redirect SUKSES (Wajib untuk mencegah double submit)
            header("Location: manajemen_tipe_kamar.php");
            exit;
        } else {
            // Jika error database
            $message = ['error' => "Gagal {$action_message} data tipe kamar. Error: " . $stmt->error];
            
            // Isi kembali $edit_data jika ada error DB
            $edit_data = [
                'id_tipe' => $id_tipe,
                'nama_tipe' => $nama_tipe,
                'harga_per_malam' => $harga_per_malam,
                'deskripsi' => $deskripsi
            ];
        }
        $stmt->close();
    }
}
// BLOK REDIRECT ERROR LAMA TELAH DIHAPUS DI SINI!

// ----------------------------------------------------
// 3. AMBIL DATA TIPE KAMAR (untuk tabel)
// ----------------------------------------------------
$sql_tipe = "
    SELECT 
        tk.id_tipe, tk.nama_tipe, tk.harga_per_malam, tk.deskripsi, 
        COUNT(k.id_kamar) AS total_kamar
    FROM tipe_kamar tk
    LEFT JOIN kamar k ON tk.id_tipe = k.id_tipe_kamar
    GROUP BY tk.id_tipe
    ORDER BY tk.harga_per_malam ASC
";
$result_tipe = $koneksi->query($sql_tipe);
if (!$result_tipe) {
    die("Query Error Tipe Kamar: " . $koneksi->error);
}

// ----------------------------------------------------
// 4. DATA UNTUK MODE EDIT (Pre-fill form dari GET)
// ----------------------------------------------------
// Logic ini hanya berjalan jika tidak ada error POST yang mem-populate $edit_data
if ($edit_data === null && isset($_GET['edit_id'])) {
    $edit_id = filter_var($_GET['edit_id'], FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $koneksi->prepare("SELECT * FROM tipe_kamar WHERE id_tipe = ?");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $edit_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$edit_data) {
             $_SESSION['message'] = ['error' => "ID tipe kamar untuk edit tidak ditemukan."];
             header("Location: manajemen_tipe_kamar.php");
             exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Tipe Kamar | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* CSS Konsisten */
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; font-weight: bold; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        /* STYLE ACTION CLEAN - ICON ONLY (FIXED) */
        .action-btn { 
            margin-right: 5px; 
            padding: 5px; 
            text-decoration: none; 
            border-radius: 3px; 
            font-size: 1.1em;
            display: inline-block; 
            color: #7f8c8d; /* Warna ikon abu-abu netral */
            transition: color 0.2s;
        }
        .action-btn:hover {
            color: #34495e; /* Warna gelap saat di-hover */
        }
        /* Hapus style .btn-edit dan .btn-delete karena menggunakan icon only */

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
        <h1><i class="fa fa-tag"></i> Manajemen Tipe Kamar</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Tambah, edit, atau hapus tipe kamar dan lihat jumlah kamar terkait. (Akses Admin/Manager)</p>

        <?php if ($message): ?>
            <div class="message <?php echo key($message); ?>">
                <?php echo reset($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-area card-base">
                <h2><?php echo $edit_data ? 'Edit Tipe Kamar #' . htmlspecialchars($edit_data['id_tipe']) : 'Tambah Tipe Baru'; ?></h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id_tipe" value="<?php echo htmlspecialchars($edit_data['id_tipe']); ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="nama_tipe">Nama Tipe Kamar</label>
                        <input type="text" id="nama_tipe" name="nama_tipe" required 
                            value="<?php echo htmlspecialchars($edit_data['nama_tipe'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="harga_per_malam">Harga Per Malam</label>
                        <input type="number" id="harga_per_malam" name="harga_per_malam" required step="any" min="0" 
                            value="<?php echo htmlspecialchars($edit_data['harga_per_malam'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" rows="4"><?php echo htmlspecialchars($edit_data['deskripsi'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn-submit"><i class="fa fa-save"></i> Simpan Tipe</button>
                    <?php if ($edit_data): ?>
                        <a href="manajemen_tipe_kamar.php" class="btn-cancel" style="margin-left: 10px;">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-area">
                <div class="card-base" style="overflow-x: auto;">
                    <h2>Daftar Tipe Kamar</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tipe Kamar</th>
                                <th>Harga/Malam</th>
                                <th>**Jumlah Kamar**</th> 
                                <th>Deskripsi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result_tipe->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id_tipe']); ?></td>
                                <td>**<?php echo htmlspecialchars($row['nama_tipe']); ?>**</td>
                                <td><?php echo formatRupiah($row['harga_per_malam']); ?></td>
                                <td>**<?php echo htmlspecialchars($row['total_kamar']); ?>**</td> 
                                <td><?php echo htmlspecialchars(substr($row['deskripsi'], 0, 50)); ?><?php if(strlen($row['deskripsi']) > 50) echo '...'; ?></td>
                                <td>
                                    <a href="?edit_id=<?php echo htmlspecialchars($row['id_tipe']); ?>" class="action-btn" title="Edit Data"><i class="fa fa-pencil"></i></a>
                                    
                                    <a href="?delete_id=<?php echo htmlspecialchars($row['id_tipe']); ?>" class="action-btn" title="Hapus Data"
                                        onclick="return confirm('Yakin ingin menghapus Tipe Kamar <?php echo htmlspecialchars($row['nama_tipe']); ?>? Ini TIDAK dapat dilakukan jika ada kamar terkait.');">
                                         <i class="fa fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($result_tipe->num_rows == 0): ?>
                                <tr><td colspan="6" style="text-align: center;">Belum ada data tipe kamar.</td></tr>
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