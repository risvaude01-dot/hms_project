<?php
// pages/master_data/manajemen_kamar.php (FINAL FIX & AMAN)

session_start();
include '../../koneksi.php'; 

// Pastikan BASE_URL sudah didefinisikan (fallback jika belum)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// ----------------------------------------------------
// INISIALISASI VARIABEL PENTING (MENGATASI UNDEFINED)
// ----------------------------------------------------
$edit_data = null; 
$message = null;

// ----------------------------------------------------
// VALIDASI AKSES & PESAN SESI
// ----------------------------------------------------
// Hanya Manager dan Admin yang bisa akses master data kamar
if (!isset($_SESSION['jabatan']) || (strtolower($_SESSION['jabatan']) !== 'manager' && strtolower($_SESSION['jabatan']) !== 'admin')) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

// Ambil pesan dari sesi jika ada (dari redirect operasi sebelumnya)
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']); // Hapus pesan setelah ditampilkan
}

// Fungsi format Rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format(round($angka), 0, ',', '.');
}

// ----------------------------------------------------
// 1. LOGIKA HAPUS KAMAR
// ----------------------------------------------------
if (isset($_GET['delete_id'])) {
    // Sanitize ID
    $delete_id = filter_var($_GET['delete_id'], FILTER_VALIDATE_INT);
    
    if ($delete_id === false || $delete_id <= 0) {
        $_SESSION['message'] = ['error' => "ID kamar tidak valid."];
    } else {
        // Cek apakah kamar ini memiliki reservasi terkait
        $stmt_check = $koneksi->prepare("SELECT COUNT(*) FROM reservasi WHERE id_kamar = ?");
        $stmt_check->bind_param("i", $delete_id);
        $stmt_check->execute();
        $count = $stmt_check->get_result()->fetch_row()[0];
        $stmt_check->close();

        if ($count > 0) {
            $_SESSION['message'] = ['error' => "Gagal menghapus kamar. Kamar ini memiliki **{$count}** reservasi terkait. Harap hapus reservasi terlebih dahulu."];
        } else {
            $stmt = $koneksi->prepare("DELETE FROM kamar WHERE id_kamar = ?");
            $stmt->bind_param("i", $delete_id);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = ['success' => "Kamar dengan ID #{$delete_id} berhasil dihapus."];
            } else {
                $_SESSION['message'] = ['error' => "Gagal menghapus kamar. Error: " . $stmt->error];
            }
            $stmt->close();
        }
    }
    
    // Redirect untuk menghilangkan parameter GET (Penting)
    header("Location: manajemen_kamar.php");
    exit;
}

// ----------------------------------------------------
// 2. LOGIKA TAMBAH/EDIT KAMAR
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize dan Trim Input
    $nomor_kamar = trim($_POST['nomor_kamar'] ?? '');
    $id_tipe_kamar = filter_var($_POST['id_tipe_kamar'] ?? null, FILTER_VALIDATE_INT);
    $status_kamar = trim($_POST['status_kamar'] ?? '');
    $id_kamar = filter_var($_POST['id_kamar'] ?? null, FILTER_VALIDATE_INT);

    $is_edit = $id_kamar !== null;
    $errors = [];

    // Validasi Dasar
    if (empty($nomor_kamar) || $id_tipe_kamar === false || empty($status_kamar)) {
        $errors[] = "Semua kolom wajib diisi.";
    }

    // Cek Duplikasi Nomor Kamar (Penting!)
    if (empty($errors)) {
        $sql_check_duplicate = "SELECT id_kamar FROM kamar WHERE nomor_kamar = ?";
        if ($is_edit) {
            $sql_check_duplicate .= " AND id_kamar != ?";
        }

        $stmt_check = $koneksi->prepare($sql_check_duplicate);
        if ($is_edit) {
             $stmt_check->bind_param("si", $nomor_kamar, $id_kamar);
        } else {
             $stmt_check->bind_param("s", $nomor_kamar);
        }
        $stmt_check->execute();
        $duplicate_row = $stmt_check->get_result()->fetch_assoc();
        $stmt_check->close();

        if ($duplicate_row) {
             $errors[] = "Nomor Kamar **{$nomor_kamar}** sudah digunakan. Harap gunakan nomor lain.";
        }
    }


    if (!empty($errors)) {
        // Terdapat ERROR!
        $message = ['error' => implode('<br>', $errors)];
        
        // --- PERBAIKAN KRUSIAL: ISI KEMBALI $edit_data JIKA ADA ERROR ---
        // Ini memastikan input POST yang gagal tetap ditampilkan di form.
        $edit_data = [
            'id_kamar' => $id_kamar,
            'nomor_kamar' => $nomor_kamar,
            'id_tipe_kamar' => $id_tipe_kamar,
            'status_kamar' => $status_kamar
        ];
        
    } else {
        // Lanjutkan SIMPAN/UPDATE
        
        if ($id_kamar) {
            // Mode EDIT
            $stmt = $koneksi->prepare("UPDATE kamar SET nomor_kamar = ?, id_tipe_kamar = ?, status_kamar = ? WHERE id_kamar = ?");
            $stmt->bind_param("sisi", $nomor_kamar, $id_tipe_kamar, $status_kamar, $id_kamar);
            $action_message = 'diperbarui';
        } else {
            // Mode TAMBAH
            $stmt = $koneksi->prepare("INSERT INTO kamar (nomor_kamar, id_tipe_kamar, status_kamar) VALUES (?, ?, ?)");
            $stmt->bind_param("sis", $nomor_kamar, $id_tipe_kamar, $status_kamar);
            $action_message = 'ditambahkan';
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = ['success' => "Data kamar **{$nomor_kamar}** berhasil {$action_message}."];
            // Redirect sukses
            header("Location: manajemen_kamar.php");
            exit;
        } else {
            // Jika error database
            $message = ['error' => "Gagal {$action_message} data kamar. Error: " . $stmt->error];
            
            // Isi kembali $edit_data jika ini mode edit dan ada error DB
            $edit_data = [
                'id_kamar' => $id_kamar,
                'nomor_kamar' => $nomor_kamar,
                'id_tipe_kamar' => $id_tipe_kamar,
                'status_kamar' => $status_kamar
            ];
        }
        $stmt->close();
    }
}

// ----------------------------------------------------
// 3. AMBIL DATA TIPE KAMAR (untuk form)
// ----------------------------------------------------
$sql_tipe = "SELECT id_tipe, nama_tipe FROM tipe_kamar ORDER BY nama_tipe ASC";
$result_tipe = $koneksi->query($sql_tipe);
$tipe_kamar_data = [];
if ($result_tipe) {
    while ($row = $result_tipe->fetch_assoc()) {
        $tipe_kamar_data[] = $row;
    }
}


// ----------------------------------------------------
// 4. AMBIL DATA KAMAR (untuk tabel)
// ----------------------------------------------------
$sql_kamar = "
    SELECT 
        k.id_kamar, k.nomor_kamar, k.status_kamar, k.id_tipe_kamar,
        tk.nama_tipe, tk.harga_per_malam
    FROM kamar k
    JOIN tipe_kamar tk ON k.id_tipe_kamar = tk.id_tipe 
    ORDER BY k.nomor_kamar ASC
";

$result_kamar = $koneksi->query($sql_kamar);
if (!$result_kamar) {
    die("Query Error: Pastikan tabel 'kamar' dan 'tipe_kamar' ada. Error MySQL: " . $koneksi->error);
}

// ----------------------------------------------------
// 5. DATA UNTUK MODE EDIT (Pre-fill form dari GET)
// ----------------------------------------------------
// Cek jika $edit_data masih null (bukan dari POST error) dan ada GET
if ($edit_data === null && isset($_GET['edit_id'])) {
    $edit_id = filter_var($_GET['edit_id'], FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $koneksi->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $edit_data_get = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($edit_data_get) {
            $edit_data = $edit_data_get;
        } else {
             $_SESSION['message'] = ['error' => "ID kamar untuk edit tidak ditemukan."];
             header("Location: manajemen_kamar.php");
             exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Kamar | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* CSS Tambahan untuk konsistensi */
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
            color: #7f8c8d; /* Warna ikon abu-abu netral */
            transition: color 0.2s;
        }
        .action-btn:hover {
            color: #34495e; /* Warna gelap saat di-hover */
        }

        .btn-submit { background-color: #2ecc77; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px;}
        .btn-cancel { background-color: #95a5a6; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px; text-decoration: none; }
        
        /* CSS yang dipakai oleh Form dan Tabel */
        .form-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }
        .form-area { border-right: 1px solid #ddd; padding-right: 30px; }
        .form-group label { font-weight: 600; display: block; margin-bottom: 5px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; } /* Tambah box-sizing */
        
        /* CSS untuk Status Badge */
        .status-badge { padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 0.85em; }
        .status-Available { background-color: #2ecc71; color: white; }
        .status-Occupied { background-color: #e74c3c; color: white; }
        .status-Reserved { background-color: #f39c12; color: white; }
        .status-Cleaning { background-color: #3498db; color: white; }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-bed"></i> Manajemen Data Kamar</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Kelola daftar kamar, tipe, dan statusnya. (Akses Admin/Manager)</p>

        <?php if ($message): ?>
            <div class="message <?php echo key($message); ?>">
                <?php echo reset($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-area card-base">
                <h2><?php echo $edit_data ? 'Edit Kamar #' . htmlspecialchars($edit_data['id_kamar']) : 'Tambah Kamar Baru'; ?></h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id_kamar" value="<?php echo htmlspecialchars($edit_data['id_kamar']); ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="nomor_kamar">Nomor Kamar</label>
                        <input type="text" id="nomor_kamar" name="nomor_kamar" required 
                            value="<?php echo htmlspecialchars($edit_data['nomor_kamar'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="id_tipe_kamar">Tipe Kamar</label>
                        <select id="id_tipe_kamar" name="id_tipe_kamar" required>
                            <option value="">-- Pilih Tipe --</option>
                            <?php 
                                // Ambil nilai yang sedang diedit atau yang terakhir di POST
                                $current_tipe_id = $edit_data['id_tipe_kamar'] ?? null;
                            ?>
                            <?php foreach ($tipe_kamar_data as $tipe): ?>
                                <option 
                                    value="<?php echo htmlspecialchars($tipe['id_tipe']); ?>"
                                    <?php echo ($current_tipe_id == $tipe['id_tipe']) ? 'selected' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($tipe['nama_tipe']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status_kamar">Status Kamar</label>
                        <select id="status_kamar" name="status_kamar" required>
                            <?php
                            // Ambil nilai yang sedang diedit atau yang terakhir di POST
                            $current_status = $edit_data['status_kamar'] ?? null;
                            $statuses = ['Available', 'Occupied', 'Reserved', 'Cleaning'];
                            foreach ($statuses as $status) {
                                $selected = ($current_status == $status) ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($status) . "' {$selected}>" . htmlspecialchars($status) . "</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-submit"><i class="fa fa-save"></i> Simpan Data Kamar</button>
                    <?php if ($edit_data): ?>
                        <a href="manajemen_kamar.php" class="btn-cancel" style="margin-left: 10px;">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-area">
                <div class="card-base" style="overflow-x: auto;">
                    <h2>Daftar Kamar Saat Ini</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nomor Kamar</th>
                                <th>Tipe</th>
                                <th>Harga/Malam</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result_kamar->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id_kamar']); ?></td>
                                <td>**<?php echo htmlspecialchars($row['nomor_kamar']); ?>**</td>
                                <td><?php echo htmlspecialchars($row['nama_tipe']); ?></td>
                                <td><?php echo formatRupiah($row['harga_per_malam']); ?></td>
                                <td><span class="status-badge status-<?php echo htmlspecialchars($row['status_kamar']); ?>"><?php echo htmlspecialchars($row['status_kamar']); ?></span></td>
                                <td>
                                    <a href="?edit_id=<?php echo htmlspecialchars($row['id_kamar']); ?>" class="action-btn" title="Edit Data"><i class="fa fa-pencil"></i></a>
                                    
                                    <a href="?delete_id=<?php echo htmlspecialchars($row['id_kamar']); ?>" class="action-btn" title="Hapus Data"
                                        onclick="return confirm('Yakin ingin menghapus Kamar <?php echo htmlspecialchars($row['nomor_kamar']); ?>? Ini tidak dapat dilakukan jika ada reservasi terkait.');">
                                         <i class="fa fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($result_kamar->num_rows == 0): ?>
                                <tr><td colspan="6" style="text-align: center;">Belum ada data kamar yang dimasukkan.</td></tr>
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