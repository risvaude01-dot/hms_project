<?php
// File: pages/profil/profil.php (FINAL & AMAN)

// 1. TUJUAN: MEMULAI SESI (Wajib di semua file yang butuh login)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Pastikan path ke koneksi.php benar
include '../../koneksi.php'; 

// Pengecekan BASE_URL (Pastikan sesuai)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// ----------------------------------------------------
// 2. TUJUAN UTAMA LOGIN: VALIDASI AKSES
// Pengecekan KONSISTEN dengan $_SESSION['id_user']
// ----------------------------------------------------
if (!isset($_SESSION['id_user']) || empty($_SESSION['id_user'])) {
    header("Location: " . BASE_URL . "index.php"); // Kembali ke halaman login
    exit;
}

$id_user = $_SESSION['id_user'];
$user_data = [];
$message = '';
$error = '';

// ----------------------------------------------------
// 3. MENGAMBIL DATA PROFIL (TANPA PASSWORD HASH)
// ----------------------------------------------------
$query_user = "SELECT id_karyawan AS id_user, nama_lengkap, username, jabatan, email, telepon FROM karyawan WHERE id_karyawan = ?";
$stmt_user = $koneksi->prepare($query_user);

if ($stmt_user) {
    $stmt_user->bind_param("i", $id_user);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    
    if ($result_user->num_rows > 0) {
        $user_data = $result_user->fetch_assoc();
    } else {
        $error = "Data pengguna tidak ditemukan.";
    }
    $stmt_user->close();
} else {
    $error = "Gagal menyiapkan query data user: " . $koneksi->error;
}


// ----------------------------------------------------
// 4. PROSES UPDATE PASSWORD
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    
    if (empty($user_data)) {
         $error = "Akses ditolak. Silakan login ulang.";
    } else {
        $password_lama = $_POST['password_lama'] ?? '';
        $password_baru = $_POST['password_baru'] ?? '';
        $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

        // Validasi input
        if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
            $error = "Semua kolom password harus diisi.";
        } elseif ($password_baru !== $konfirmasi_password) {
            $error = "Konfirmasi password baru tidak cocok.";
        } elseif (strlen($password_baru) < 6) {
            $error = "Password baru minimal 6 karakter.";
        } else {
            // Ambil hash password lama DARI DB
            $query_check = "SELECT password FROM karyawan WHERE id_karyawan = ?";
            $stmt_check = $koneksi->prepare($query_check);
            
            if ($stmt_check) {
                $stmt_check->bind_param("i", $id_user);
                $stmt_check->execute();
                $result_check = $stmt_check->get_result();
                
                if ($result_check->num_rows > 0) {
                    $old_password_hash = $result_check->fetch_assoc()['password'];
                    $stmt_check->close();

                    // Verifikasi password lama
                    if (password_verify($password_lama, $old_password_hash)) {
                        // Update password baru
                        $new_password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
                        $query_update = "UPDATE karyawan SET password = ? WHERE id_karyawan = ?";
                        $stmt_update = $koneksi->prepare($query_update);

                        if ($stmt_update) {
                            $stmt_update->bind_param("si", $new_password_hash, $id_user);
                            if ($stmt_update->execute()) {
                                $message = "Kata sandi berhasil diperbarui! Anda mungkin perlu login ulang setelah sesi berakhir.";
                            } else {
                                $error = "Gagal memperbarui kata sandi: " . $stmt_update->error;
                            }
                            $stmt_update->close();
                        } else {
                            $error = "Gagal menyiapkan query update password: " . $koneksi->error;
                        }
                    } else {
                        $error = "Kata sandi lama salah atau tidak valid.";
                    }
                } else {
                    $error = "Data pengguna tidak ditemukan saat pengecekan password.";
                    $stmt_check->close();
                }
            } else {
                $error = "Gagal menyiapkan query check password: " . $koneksi->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Saya | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .form-group label {
            font-weight: bold;
        }
        /* Tambahkan style untuk pesan */
        .alert-success { 
            background-color: #d4edda; 
            color: #155724; 
            padding: 15px; 
            border-radius: 4px; 
            margin-bottom: 20px;
        }
        .alert-error {
            background-color: #f8d7da; 
            color: #721c24; 
            padding: 15px; 
            border-radius: 4px; 
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-user-circle"></i> Profil Pengguna</h1>
        <p style="margin-bottom: 25px; color: #7f8c8d;">Lihat dan kelola informasi akun serta kata sandi Anda.</p>
        
        <?php if (!empty($message)): ?>
            <div class="alert-success">
                <i class="fa fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert-error">
                <i class="fa fa-exclamation-triangle"></i> **ERROR:** <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="card-base" style="display: flex; gap: 30px;">
            
            <div style="flex: 1;">
                <h2>Informasi Akun</h2>
                <hr>
                <?php if (!empty($user_data)): ?>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 30%; padding: 10px 0;">**ID Pengguna**</td>
                            <td style="width: 70%; padding: 10px 0;"><?php echo htmlspecialchars($user_data['id_user']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0;">**Nama Lengkap**</td>
                            <td style="padding: 10px 0;"><?php echo htmlspecialchars($user_data['nama_lengkap']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0;">**Jabatan**</td>
                            <td style="padding: 10px 0;"><span style="font-weight: bold; color: #f39c12;"><?php echo htmlspecialchars(ucwords($user_data['jabatan'])); ?></span></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0;">**Username**</td>
                            <td style="padding: 10px 0;"><?php echo htmlspecialchars($user_data['username']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0;">**Email**</td>
                            <td style="padding: 10px 0;"><?php echo htmlspecialchars($user_data['email'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0;">**Telepon**</td>
                            <td style="padding: 10px 0;"><?php echo htmlspecialchars($user_data['telepon'] ?? '-'); ?></td>
                        </tr>
                    </table>
                    <p style="margin-top: 20px; font-size: 0.9em; color: #7f8c8d;">Untuk mengubah Nama atau Jabatan, hubungi Administrator.</p>
                <?php else: ?>
                    <p>Tidak dapat memuat data profil.</p>
                <?php endif; ?>
            </div>
            
            <div style="flex: 1;">
                <h2>Ubah Kata Sandi</h2>
                <hr>
                <form method="POST" action="">
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label for="password_lama" style="display: block; margin-bottom: 5px;">Password Lama</label>
                        <input type="password" id="password_lama" name="password_lama" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label for="password_baru" style="display: block; margin-bottom: 5px;">Password Baru</label>
                        <input type="password" id="password_baru" name="password_baru" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="konfirmasi_password" style="display: block; margin-bottom: 5px;">Konfirmasi Password Baru</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                    </div>
                    
                    <button type="submit" name="update_password" class="btn-primary" style="background-color: #2ecc71; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
                        <i class="fa fa-key"></i> Ganti Password
                    </button>
                </form>
            </div>
        </div>
        
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>