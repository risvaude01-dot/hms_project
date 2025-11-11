<?php
// pages/master_data/manajemen_karyawan.php (FINAL, AMAN, TERINTEGRASI KONTRAK & FOTO)

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// FIX: Tambahkan ob_start() untuk mengatasi error header/redirect setelah upload file
ob_start(); 

date_default_timezone_set('Asia/Jakarta');
include '../../koneksi.php'; 

// Pastikan BASE_URL sudah didefinisikan (fallback jika belum)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// ----------------------------------------------------
// KONSTANTA & INISIALISASI FOTO
// ----------------------------------------------------
$UPLOAD_DIR = '../../uploads/foto_karyawan/'; 
if (!is_dir($UPLOAD_DIR)) {
    // Pastikan folder upload ada dan memiliki izin tulis 0777
    if (!mkdir($UPLOAD_DIR, 0777, true)) {
        // Jika mkdir gagal, set pesan error (namun tidak menghentikan script)
        $_SESSION['message'] = ['error' => "Gagal membuat folder upload: {$UPLOAD_DIR}. Periksa izin server."];
    }
}
$DEFAULT_PHOTO = BASE_URL . "assets/images/default_user.png";

$edit_data = null; 
$message = null;

// INISIALISASI VARIABEL FORM (Fallback untuk error POST)
$nama_lengkap = '';
$email = '';
$jabatan = '';
$telepon = '';
$status_kontrak = '';
$durasi_kontrak = ''; 

// ----------------------------------------------------
// VALIDASI AKSES & SESI (GUARDRAIL)
// ----------------------------------------------------
$jabatan_user = strtolower($_SESSION['jabatan'] ?? 'guest');
$id_user = $_SESSION['id_karyawan'] ?? null; // ID User yang sedang login

if ($jabatan_user === 'guest') {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

if ($jabatan_user !== 'admin' && $jabatan_user !== 'manager') {
    header("Location: " . BASE_URL . "dashboard.php"); 
    exit;
}

// Ambil pesan dari sesi
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']); 
}

$jabatan_list = ['admin', 'manager', 'resepsionis', 'housekeeping', 'finance', 'fnb', 'security', 'staff'];
$kontrak_list = ['Tetap', 'Kontrak', 'Percobaan', 'Magang'];

function capitalizeJabatan($jabatan) {
    return ucwords(str_replace('_', ' ', $jabatan));
}

// --- Fungsi Penanganan Upload Foto (Ditingkatkan dengan Diagnosa Error) ---
function handle_photo_upload($koneksi, $user_id, $current_photo) {
    global $UPLOAD_DIR;
    $new_photo_name = $current_photo;
    $error = null;

    if (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] === UPLOAD_ERR_NO_FILE) {
        // Tidak ada file yang diupload atau input file tidak ditemukan
        return ['file_name' => $new_photo_name, 'error' => null];
    }
    
    $file = $_FILES['foto_profil'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        // Gagal karena batas ukuran, partially uploaded, dll.
        $error_code = $file['error'];
        $php_errors = [
            UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi batas PHP (**upload_max_filesize**).',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas form HTML.',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk (Izin / temporary folder penuh).',
            UPLOAD_ERR_EXTENSION => 'Ekstensi PHP menghentikan upload.',
        ];
        $error_msg = $php_errors[$error_code] ?? 'Kesalahan upload tidak teridentifikasi. Kode: ' . $error_code;
        return ['file_name' => $new_photo_name, 'error' => "Gagal upload file: " . $error_msg . " Silakan cek konfigurasi `php.ini` Anda."];
    }
    
    // Jika UPLOAD_ERR_OK
    $file_tmp_name = $file['tmp_name'];
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = "karyawan_" . $user_id . "_" . time() . "." . $file_extension;
    $file_path = $UPLOAD_DIR . $file_name;

    if (move_uploaded_file($file_tmp_name, $file_path)) {
        // Hapus foto lama jika ada
        if ($current_photo && file_exists($UPLOAD_DIR . $current_photo)) {
            @unlink($UPLOAD_DIR . $current_photo); 
        }
        $new_photo_name = $file_name;
    } else {
        // Gagal memindahkan file, 99% disebabkan oleh permission folder
        $error = "Gagal memindahkan file upload. **Ini biasanya karena izin tulis (write permission)** folder `uploads/foto_karyawan/` tidak diberikan pada server Anda (XAMPP/Lainnya).";
    }
    
    return ['file_name' => $new_photo_name, 'error' => $error];
}


// ----------------------------------------------------
// 1. LOGIKA HAPUS KARYAWAN (TERMASUK HAPUS FOTO)
// ----------------------------------------------------
if (isset($_GET['delete_id'])) {
    $delete_id = filter_var($_GET['delete_id'], FILTER_VALIDATE_INT);
    
    if ($delete_id === false || $delete_id <= 0) {
        $_SESSION['message'] = ['error' => "ID karyawan tidak valid."];
    } elseif ($delete_id == $id_user) {
        $_SESSION['message'] = ['error' => "Anda tidak dapat menghapus akun Anda sendiri."];
    } else {
        // Ambil nama foto profil
        $stmt_f = $koneksi->prepare("SELECT foto_profil FROM karyawan WHERE id_karyawan = ?");
        $stmt_f->bind_param("i", $delete_id);
        $stmt_f->execute();
        $foto_data = $stmt_f->get_result()->fetch_assoc();
        $stmt_f->close();

        // Lakukan Penghapusan
        $stmt = $koneksi->prepare("DELETE FROM karyawan WHERE id_karyawan = ?");
        $stmt->bind_param("i", $delete_id);
        
        if ($stmt->execute()) {
            // Hapus file foto dari server
            if ($foto_data && $foto_data['foto_profil'] && file_exists($UPLOAD_DIR . $foto_data['foto_profil'])) {
                unlink($UPLOAD_DIR . $foto_data['foto_profil']);
            }
            $_SESSION['message'] = ['success' => "Karyawan ID #{$delete_id} berhasil dihapus."];
        } else {
            $_SESSION['message'] = ['error' => "Gagal menghapus Karyawan. Error: " . $stmt->error];
        }
        $stmt->close();
    }
    @ob_end_clean();
    header("Location: manajemen_karyawan.php");
    exit;
}

// ----------------------------------------------------
// 2. LOGIKA TAMBAH/EDIT KARYAWAN (DENGAN KONTRAK & FOTO)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize dan Validate Input
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $jabatan = trim($_POST['jabatan'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $status_kontrak = trim($_POST['status_kontrak'] ?? ''); 
    $durasi_kontrak = trim($_POST['durasi_kontrak'] ?? ''); 
    
    $id_karyawan = filter_var($_POST['id_karyawan'] ?? null, FILTER_VALIDATE_INT);
    $current_foto_profil = trim($_POST['current_foto_profil'] ?? ''); 
    
    $is_edit = $id_karyawan !== null;
    $errors = [];

    // Validasi Dasar (termasuk kontrak baru)
    if (empty($nama_lengkap) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($jabatan) || empty($telepon) || !in_array(strtolower($jabatan), $jabatan_list) || empty($status_kontrak) || empty($durasi_kontrak)) {
        $errors[] = "Semua field (termasuk Status & Durasi Kontrak) wajib diisi dengan format yang benar.";
    }
    
    if (!$is_edit && empty($password)) {
        $errors[] = "Password wajib diisi saat membuat akun baru.";
    }

    // Cek duplikasi Email (Sama seperti kode awal)
    $sql_check_duplicate = "SELECT id_karyawan FROM karyawan WHERE email = ?";
    if ($is_edit) {
        $sql_check_duplicate .= " AND id_karyawan != ?";
    }

    $stmt_check = $koneksi->prepare($sql_check_duplicate);
    if ($is_edit) {
        $stmt_check->bind_param("si", $email, $id_karyawan);
    } else {
        $stmt_check->bind_param("s", $email);
    }
    $stmt_check->execute();
    $duplicate_row = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();

    if ($duplicate_row) {
        $errors[] = "Email **{$email}** sudah terdaftar pada karyawan lain.";
    }


    if (!empty($errors)) {
        $message = ['error' => implode('<br>', $errors)];
        
        // Isi ulang semua variabel form dari POST saat ada error
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $telepon = trim($_POST['telepon'] ?? '');
        $status_kontrak = trim($_POST['status_kontrak'] ?? '');
        $durasi_kontrak = trim($_POST['durasi_kontrak'] ?? '');
        
        // Khusus mode edit, kita pastikan $edit_data juga terisi ulang
        if ($is_edit) {
             $edit_data = array_merge($_POST, ['id_karyawan' => $id_karyawan, 'foto_profil' => $current_foto_profil]);
        }
    } else {
        // Lanjutkan SIMPAN/UPDATE
        
        $hashed_password = null;
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        }
        
        $action_message = '';
        $new_id = $id_karyawan; 

        if ($is_edit) {
            // Mode EDIT
            $upload_result = handle_photo_upload($koneksi, $id_karyawan, $current_foto_profil);
            if ($upload_result['error']) {
                $errors[] = $upload_result['error'];
            }
            $new_foto_profil = $upload_result['file_name'];
            
            if (!empty($hashed_password)) {
                // UPDATE dengan password baru
                $sql = "UPDATE karyawan SET nama_lengkap = ?, email = ?, password = ?, jabatan = ?, telepon = ?, status_kontrak = ?, durasi_kontrak = ?, foto_profil = ? WHERE id_karyawan = ?";
                $stmt = $koneksi->prepare($sql);
                $stmt->bind_param("ssssssssi", $nama_lengkap, $email, $hashed_password, $jabatan, $telepon, $status_kontrak, $durasi_kontrak, $new_foto_profil, $id_karyawan);
            } else {
                // UPDATE tanpa mengubah password
                $sql = "UPDATE karyawan SET nama_lengkap = ?, email = ?, jabatan = ?, telepon = ?, status_kontrak = ?, durasi_kontrak = ?, foto_profil = ? WHERE id_karyawan = ?";
                $stmt = $koneksi->prepare($sql);
                $stmt->bind_param("sssssssi", $nama_lengkap, $email, $jabatan, $telepon, $status_kontrak, $durasi_kontrak, $new_foto_profil, $id_karyawan);
            }
            $action_message = 'diperbarui';
            
            if (!$stmt->execute()) {
                 $errors[] = "Gagal memperbarui data karyawan. Error: " . $stmt->error;
            }
            $stmt->close();

        } else {
            // Mode TAMBAH (Password wajib ada)
            $new_foto_profil = ''; 
            
            // 1. INSERT data teks dulu
            $sql = "INSERT INTO karyawan (nama_lengkap, email, password, jabatan, telepon, status_kontrak, durasi_kontrak, foto_profil) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param("ssssssss", $nama_lengkap, $email, $hashed_password, $jabatan, $telepon, $status_kontrak, $durasi_kontrak, $new_foto_profil);
            
            if ($stmt->execute()) {
                $new_id = $koneksi->insert_id;
                $action_message = 'ditambahkan';
                $stmt->close();
                
                // 2. Handle Upload Foto dengan ID baru
                $upload_result = handle_photo_upload($koneksi, $new_id, ''); 
                if ($upload_result['error']) {
                    $errors[] = $upload_result['error'];
                }
                $new_foto_profil = $upload_result['file_name'];

                // 3. Update kolom foto_profil
                $q_update_foto = "UPDATE karyawan SET foto_profil = ? WHERE id_karyawan = ?";
                $stmt_foto = $koneksi->prepare($q_update_foto);
                $stmt_foto->bind_param("si", $new_foto_profil, $new_id);
                
                if (!$stmt_foto->execute()) {
                    $errors[] = "Gagal menyimpan nama file foto ke database. Error: " . $stmt_foto->error;
                }
                $stmt_foto->close();

                // Lanjut ke pesan sukses di luar blok ini
            } else {
                $errors[] = "Gagal menambahkan data karyawan. Error: " . $stmt->error;
                $stmt->close();
            }
        }
        
        // Cek hasil akhir dan redirect
        if (empty($errors)) {
             $_SESSION['message'] = ['success' => "Karyawan **{$nama_lengkap}** berhasil {$action_message}."];
             @ob_end_clean(); // Bersihkan buffer sebelum redirect
             header("Location: manajemen_karyawan.php");
             exit;
        } else {
             $_SESSION['message'] = ['error' => implode('<br>', $errors)];
             // Gunakan variabel POST untuk mengisi ulang form jika terjadi error
             // Tapi kita tidak redirect, cukup set $message
             $message = $_SESSION['message'];
        }
    }
}

// ----------------------------------------------------
// 3. AMBIL DATA KARYAWAN (untuk tabel)
// ----------------------------------------------------
$sql_karyawan = "SELECT id_karyawan, nama_lengkap, email, jabatan, telepon, status_kontrak, durasi_kontrak, foto_profil FROM karyawan ORDER BY id_karyawan ASC";
$result_karyawan = $koneksi->query($sql_karyawan);
if (!$result_karyawan) {
    die("Query Error Karyawan: " . $koneksi->error);
}

// ----------------------------------------------------
// 4. DATA UNTUK MODE EDIT (Pre-fill form dari GET)
// ----------------------------------------------------
if ($edit_data === null && isset($_GET['edit_id'])) { 
    $edit_id = filter_var($_GET['edit_id'], FILTER_VALIDATE_INT);
    if ($edit_id) {
        $sql = "SELECT id_karyawan, nama_lengkap, email, jabatan, telepon, status_kontrak, durasi_kontrak, foto_profil FROM karyawan WHERE id_karyawan = ?";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $edit_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$edit_data) {
             $_SESSION['message'] = ['error' => "ID karyawan untuk edit tidak ditemukan."];
             @ob_end_clean();
             header("Location: manajemen_karyawan.php");
             exit;
        }
    }
}

// Setelah semua logic selesai, kita bisa bersihkan buffer jika belum terisi, agar aman (good practice)
if (ob_get_length() > 0) {
    ob_end_flush();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Karyawan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .form-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .form-area { border-right: 1px solid #ddd; padding-right: 30px; }
        .form-group label { font-weight: 600; display: block; margin-bottom: 5px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; } 
        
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
        .action-btn:hover { color: #34495e; }

        .btn-submit { background-color: #2ecc77; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px;}
        .btn-cancel { background-color: #95a5a6; color: white; border: none; cursor: pointer; padding: 10px 15px; border-radius: 4px; text-decoration: none; }

        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; font-weight: bold; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        /* Style Tambahan untuk Foto */
        .foto-preview { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 3px solid #3498db; display: block; margin-bottom: 10px;}
        .table-area img { width: 40px; height: 40px; border-radius: 50%; }
        .foto-group { text-align: center; border: 1px dashed #ccc; padding: 10px; border-radius: 4px; margin-bottom: 15px;}
        .foto-group input[type="file"] { margin-top: 5px; font-size: 0.9em; border: none; padding: 0;}
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-users"></i> Manajemen Karyawan</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Tambah, edit, atau hapus data karyawan hotel, atur jabatan, kontrak, dan foto.</p>

        <?php if ($message): ?>
            <div class="message <?php echo key($message); ?>">
                <?php echo reset($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-area card-base">
                <h2><?php echo $edit_data ? 'Edit Karyawan #' . htmlspecialchars($edit_data['id_karyawan']) : 'Tambah Karyawan Baru'; ?></h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" enctype="multipart/form-data">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id_karyawan" value="<?php echo htmlspecialchars($edit_data['id_karyawan']); ?>">
                        <input type="hidden" name="current_foto_profil" value="<?php echo htmlspecialchars($edit_data['foto_profil'] ?? ''); ?>">
                    <?php endif; ?>

                    <div class="form-group foto-group">
                        <label for="foto_profil">Foto Profil</label>
                        <?php 
                        // --- Perbaikan FOTO: Prioritas 1: Data Edit/DB, Prioritas 2: Data POST hidden field ---
                        $foto_profil_name = $edit_data['foto_profil'] ?? ($_POST['current_foto_profil'] ?? ''); 
                        $foto_url = $foto_profil_name ? BASE_URL . "uploads/foto_karyawan/" . $foto_profil_name : $DEFAULT_PHOTO;
                        ?>
                        <img src="<?php echo htmlspecialchars($foto_url); ?>" class="foto-preview" alt="Foto Profil">
                        <input type="file" id="foto_profil" name="foto_profil" accept="image/*">
                        <small style="color: #95a5a6;">Maks: 2MB. Hanya ganti jika diperlukan.</small>
                    </div>

                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" required 
                            value="<?php echo htmlspecialchars($edit_data['nama_lengkap'] ?? $nama_lengkap ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email (Username Login)</label>
                        <input type="email" id="email" name="email" required 
                            value="<?php echo htmlspecialchars($edit_data['email'] ?? $email ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="telepon">Nomor Telepon</label>
                        <input type="text" id="telepon" name="telepon" required 
                            value="<?php echo htmlspecialchars($edit_data['telepon'] ?? $telepon ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="jabatan">Jabatan/Peran</label>
                        <select id="jabatan" name="jabatan" required>
                            <option value="">-- Pilih Jabatan --</option>
                            <?php 
                            $current_jabatan = $edit_data['jabatan'] ?? $jabatan ?? '';
                            foreach ($jabatan_list as $jab): 
                                $selected = (strtolower($current_jabatan) == $jab) ? 'selected' : '';
                            ?>
                                <option value="<?php echo htmlspecialchars($jab); ?>" <?php echo $selected; ?>>
                                    <?php echo capitalizeJabatan($jab); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status_kontrak">Status Kontrak</label>
                        <select id="status_kontrak" name="status_kontrak" required>
                            <option value="">-- Pilih Status Kontrak --</option>
                            <?php 
                            $current_kontrak_status = $edit_data['status_kontrak'] ?? $status_kontrak ?? '';
                            foreach ($kontrak_list as $kontrak): 
                                $selected = (strtolower($current_kontrak_status) == strtolower($kontrak)) ? 'selected' : '';
                            ?>
                                <option value="<?php echo htmlspecialchars($kontrak); ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($kontrak); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="durasi_kontrak">Durasi Kontrak</label>
                        <input type="text" id="durasi_kontrak" name="durasi_kontrak" required 
                            value="<?php echo htmlspecialchars($edit_data['durasi_kontrak'] ?? $durasi_kontrak ?? ''); ?>" 
                            placeholder="Misal: 1 Tahun / 6 Bulan / N/A">
                    </div>
                    
                    <div class="form-group">
                        <label for="password"><?php echo $edit_data ? 'Password (Kosongkan jika tidak diubah)' : 'Password (Wajib)'; ?></label>
                        <input type="password" id="password" name="password">
                        <?php if ($edit_data): ?>
                            <small style="color: #e74c3c;">*Kosongkan field ini jika Anda tidak ingin mengubah password.</small>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn-submit"><i class="fa fa-save"></i> Simpan Karyawan</button>
                    <?php if ($edit_data): ?>
                        <a href="manajemen_karyawan.php" class="btn-cancel" style="margin-left: 10px;">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-area">
                <div class="card-base" style="overflow-x: auto;">
                    <h2>Daftar Karyawan</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Foto</th> <th>ID</th>
                                <th>Nama Lengkap</th>
                                <th>Jabatan</th>
                                <th>Kontrak</th> <th>Durasi</th> <th>Email</th>
                                <th style="min-width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result_karyawan->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php 
                                    $foto_url_table = $row['foto_profil'] ? BASE_URL . "uploads/foto_karyawan/" . $row['foto_profil'] : $DEFAULT_PHOTO;
                                    ?>
                                    <img src="<?php echo htmlspecialchars($foto_url_table); ?>" alt="Foto" class="foto-preview">
                                </td>
                                <td><?php echo htmlspecialchars($row['id_karyawan']); ?></td>
                                <td>**<?php echo htmlspecialchars($row['nama_lengkap']); ?>**</td>
                                <td>**<?php echo capitalizeJabatan($row['jabatan']); ?>**</td>
                                <td><?php echo htmlspecialchars($row['status_kontrak']); ?></td> 
                                <td><?php echo htmlspecialchars($row['durasi_kontrak']); ?></td> 
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td>
                                    <a href="?edit_id=<?php echo htmlspecialchars($row['id_karyawan']); ?>" class="action-btn" title="Edit Data">
                                        <i class="fa fa-pencil"></i> 
                                    </a>
                                    
                                    <?php 
                                    $can_delete = $id_user && $row['id_karyawan'] != $id_user;
                                    if ($can_delete): ?>
                                        <a href="?delete_id=<?php echo htmlspecialchars($row['id_karyawan']); ?>" class="action-btn" title="Hapus Data"
                                            onclick="return confirm('Yakin ingin menghapus Karyawan <?php echo htmlspecialchars($row['nama_lengkap']); ?>?');">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($result_karyawan->num_rows == 0): ?>
                                <tr><td colspan="8" style="text-align: center;">Belum ada data karyawan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php 
    // include '../../includes/footer.php'; 
    ?>
</body>
</html>