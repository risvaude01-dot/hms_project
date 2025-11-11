<?php
// pages/master_data/manajemen_user.php (FINAL CLEAN CODE & AMAN)

session_start(); // HARUS DI BARIS PERTAMA
include '../../koneksi.php'; 

// Pastikan BASE_URL sudah didefinisikan (diperbaiki agar sesuai dengan path Anda: /hms_project/hms_aplikasi/)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); // Menggunakan path yang sudah disepakati
}

// Guardrail: Hanya Manager yang bisa mengakses halaman ini
// CATATAN: Pastikan di database, jabatan Manager ditulis dengan huruf besar 'M'
if (!isset($_SESSION['jabatan']) || ($_SESSION['jabatan'] !== 'Manager' && $_SESSION['jabatan'] !== 'Admin')) {
    // Redirect ke login.php jika tidak memiliki akses
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

$message = null;

// Ambil pesan dari sesi jika ada (dari redirect operasi sebelumnya)
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']); // Hapus pesan setelah ditampilkan
}

// ----------------------------------------------------
// 1. LOGIKA HAPUS USER
// ----------------------------------------------------
if (isset($_GET['delete_id'])) {
    // Sanitize dan Validate ID
    $delete_id = filter_var($_GET['delete_id'], FILTER_VALIDATE_INT);
    
    if ($delete_id === false || $delete_id <= 0) {
        $_SESSION['message'] = ['error' => "ID user tidak valid."];
    } elseif ($delete_id == ($_SESSION['id_user'] ?? null)) {
        // Menggunakan null coalescing operator untuk menghindari undefined index
        $_SESSION['message'] = ['error' => "Aksi ditolak. Anda tidak bisa menghapus akun yang sedang digunakan."];
    } else {
        $stmt = $koneksi->prepare("DELETE FROM user WHERE id_user = ?");
        $stmt->bind_param("i", $delete_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = ['success' => "Akun user ID #{$delete_id} berhasil dihapus."];
        } else {
            $_SESSION['message'] = ['error' => "Gagal menghapus user. Error: " . $stmt->error];
        }
        $stmt->close();
    }
    
    // Redirect untuk menghilangkan parameter GET (Penting)
    header("Location: manajemen_user.php");
    exit;
}

// ----------------------------------------------------
// 2. LOGIKA TAMBAH/EDIT USER
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize dan Trim Input
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? ''); 
    $username = trim($_POST['username'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $id_user = filter_var($_POST['id_user'] ?? null, FILTER_VALIDATE_INT);
    $password_input = $_POST['password'] ?? null;
    
    // Sesuaikan OPSI JABATAN di sini jika di database Anda ada jabatan lain seperti 'Admin' atau 'Finance'
    // Saya tambahkan Admin untuk memastikan Admin bisa muncul di list (walaupun guardrail di atas hanya Manager)
    $jabatan_options = ['Admin', 'Manager', 'Receptionist', 'Housekeeping', 'Finance']; 

    // Validasi Dasar
    if (empty($nama_lengkap) || empty($username) || !in_array($jabatan, $jabatan_options)) {
         // Pesan error ini harusnya ditampilkan langsung karena ini POST request
         $message = ['error' => "Semua kolom wajib diisi dengan data yang valid."];
    } else {
        
        // Cek Duplikasi Username
        $sql_check_duplicate = "SELECT id_user FROM user WHERE username = ?";
        if ($id_user) {
            $sql_check_duplicate .= " AND id_user != ?";
        }

        $stmt_check = $koneksi->prepare($sql_check_duplicate);
        if ($id_user) {
             $stmt_check->bind_param("si", $username, $id_user);
        } else {
             $stmt_check->bind_param("s", $username);
        }

        $stmt_check->execute();
        $duplicate_row = $stmt_check->get_result()->fetch_assoc();
        $stmt_check->close();

        if ($duplicate_row) {
            $message = ['error' => "Username **{$username}** sudah digunakan. Harap gunakan username lain."];
        } else {
            // Lanjutkan SIMPAN/UPDATE
            
            if ($id_user) {
                // Mode EDIT
                $action_message = 'diperbarui';
                if (!empty($password_input)) {
                    $password_hash = password_hash($password_input, PASSWORD_DEFAULT); 
                    $stmt = $koneksi->prepare("UPDATE user SET nama_lengkap = ?, username = ?, jabatan = ?, password = ? WHERE id_user = ?");
                    $stmt->bind_param("ssssi", $nama_lengkap, $username, $jabatan, $password_hash, $id_user);
                } else {
                    $stmt = $koneksi->prepare("UPDATE user SET nama_lengkap = ?, username = ?, jabatan = ? WHERE id_user = ?");
                    $stmt->bind_param("sssi", $nama_lengkap, $username, $jabatan, $id_user);
                }
            } else {
                // Mode TAMBAH
                $action_message = 'ditambahkan';
                if (empty($password_input)) {
                     $message = ['error' => "Gagal menambahkan user. Password wajib diisi untuk akun baru."];
                } else {
                    $password_hash = password_hash($password_input, PASSWORD_DEFAULT); 
                    $stmt = $koneksi->prepare("INSERT INTO user (nama_lengkap, username, jabatan, password) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $nama_lengkap, $username, $jabatan, $password_hash);
                }
            }

            if (isset($stmt) && $stmt->execute()) {
                $_SESSION['message'] = ['success' => "Akun **{$nama_lengkap}** berhasil {$action_message}."];
                $stmt->close();
                // Redirect on success
                header("Location: manajemen_user.php");
                exit;
            } elseif (isset($stmt)) {
                $message = ['error' => "Gagal {$action_message} data user. Error: " . $stmt->error];
                $stmt->close();
            }
        }
    }
    
    // Jika ada error (duplikasi, validasi, atau SQL error) dari proses POST, 
    // kita set pesan ke sesi dan redirect.
    // Pengecualian: Jika message sudah di set error di atas, kita biarkan di variable $message 
    // agar form data tidak hilang (khusus error validasi).
}

// ----------------------------------------------------
// 3. AMBIL DATA USER (untuk tabel)
// ----------------------------------------------------
$sql_user = "SELECT id_user, nama_lengkap, username, jabatan FROM user ORDER BY id_user ASC";
$result_user = $koneksi->query($sql_user);
if (!$result_user) {
     die("Query Error Data User: " . $koneksi->error);
}

// ----------------------------------------------------
// 4. DATA UNTUK MODE EDIT (Pre-fill form)
// ----------------------------------------------------
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $edit_id = filter_var($_GET['edit_id'], FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $koneksi->prepare("SELECT id_user, nama_lengkap, username, jabatan FROM user WHERE id_user = ?");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $edit_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$edit_data) {
             $_SESSION['message'] = ['error' => "ID user untuk edit tidak ditemukan."];
             header("Location: manajemen_user.php");
             exit;
        }
    }
}

// Opsi Jabatan yang digunakan untuk Dropdown
$jabatan_options = ['Admin', 'Manager', 'Receptionist', 'Housekeeping', 'Finance', 'Front Office', 'Security', 'F&B', 'Staff']; 
// CATATAN: Pastikan ini sesuai dengan data di database Anda.

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen User | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* Tambahan style untuk konsistensi */
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; font-weight: bold; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .action-btn { margin-right: 5px; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 0.9em; display: inline-block; color: white; }
        .btn-edit { background-color: #3498db; }
        .btn-delete { background-color: #e74c3c; }
        .btn-submit { background-color: #2ecc77; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px;}
        .btn-cancel { background-color: #95a5a6; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px; text-decoration: none; }
        /* Style utama */
        .form-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }
        .form-area { border-right: 1px solid #ddd; padding-right: 30px; }
        .form-group label { font-weight: 600; display: block; margin-bottom: 5px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .jabatan-badge { padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 0.85em; color: white; }
        /* Badge Colors (Tambahkan jika jabatan lain ada) */
        .Admin { background-color: #e74c3c; }
        .Manager { background-color: #2c3e50; }
        .Receptionist, .Front.Office { background-color: #3498db; }
        .Housekeeping { background-color: #1abc9c; }
        .Finance { background-color: #f39c12; }
        .Security { background-color: #9b59b6; }
        .F\&B { background-color: #2ecc71; }
        .Staff { background-color: #95a5a6; }

    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-users"></i> Manajemen User</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Kelola akun karyawan yang dapat mengakses sistem.</p>

        <?php if ($message): ?>
            <div class="message <?php echo key($message); ?>">
                <?php echo reset($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-area card-base">
                <h2><?php echo $edit_data ? 'Edit Akun #' . htmlspecialchars($edit_data['id_user']) : 'Tambah Akun Baru'; ?></h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id_user" value="<?php echo htmlspecialchars($edit_data['id_user']); ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" required 
                                value="<?php echo htmlspecialchars($edit_data['nama_lengkap'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required 
                                value="<?php echo htmlspecialchars($edit_data['username'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="jabatan">Jabatan</label>
                        <select id="jabatan" name="jabatan" required>
                            <option value="">-- Pilih Jabatan --</option>
                            <?php foreach ($jabatan_options as $job): ?>
                                <option 
                                    value="<?php echo htmlspecialchars($job); ?>"
                                    <?php 
                                    if ($edit_data && $edit_data['jabatan'] == $job) {
                                        echo 'selected';
                                    } elseif (!$edit_data && (isset($_POST['jabatan']) && $_POST['jabatan'] == $job)) {
                                        // Mempertahankan pilihan jika POST gagal (mode tambah)
                                        echo 'selected';
                                    }
                                    ?>
                                >
                                    <?php echo htmlspecialchars($job); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="password">Password <?php echo $edit_data ? '(Kosongkan jika tidak diubah)' : ''; ?></label>
                        <input type="password" id="password" name="password" 
                                <?php echo $edit_data ? '' : 'required'; ?>>
                    </div>

                    <button type="submit" class="btn-submit"><i class="fa fa-save"></i> Simpan User</button>
                    <?php if ($edit_data): ?>
                        <a href="manajemen_user.php" class="btn-cancel" style="margin-left: 10px;">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-area">
                <div class="card-base" style="overflow-x: auto;">
                    <h2>Daftar Akun Pengguna</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Jabatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result_user->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id_user']); ?></td>
                                <td>**<?php echo htmlspecialchars($row['nama_lengkap']); ?>**</td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                                                <td><span class="jabatan-badge <?php echo htmlspecialchars(str_replace(' ', '.', $row['jabatan'])); ?>"><?php echo htmlspecialchars($row['jabatan']); ?></span></td>
                                <td>
                                    <?php 
                                    // Guardrail untuk menghapus diri sendiri
                                    $can_delete = $row['id_user'] != ($_SESSION['id_user'] ?? null);
                                    ?>
                                    <a href="?edit_id=<?php echo htmlspecialchars($row['id_user']); ?>" class="action-btn btn-edit"><i class="fa fa-edit"></i> Edit</a>
                                    <a href="?delete_id=<?php echo htmlspecialchars($row['id_user']); ?>" 
                                        class="action-btn btn-delete" 
                                        onclick="return confirm('Yakin ingin menghapus Akun <?php echo htmlspecialchars($row['username']); ?>?');"
                                        style="<?php echo $can_delete ? '' : 'pointer-events: none; opacity: 0.5;'; ?>"
                                        title="<?php echo $can_delete ? 'Hapus Akun' : 'Tidak dapat menghapus akun yang sedang digunakan.'; ?>"
                                    >
                                         <i class="fa fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($result_user->num_rows == 0): ?>
                                <tr><td colspan="5" style="text-align: center;">Belum ada data user.</td></tr>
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