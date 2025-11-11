<?php
// pages/manajemen_karyawan/change_password.php (Ganti Password Saya)

session_start();
include '../../koneksi.php'; 

// Pastikan user sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$message = '';
$message_type = '';

// --- LOGIKA POST (GANTI PASSWORD) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Validasi Password Baru
    if ($new_password != $confirm_password) {
        $message = "Password baru dan konfirmasi tidak cocok.";
        $message_type = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = "Password baru minimal harus 6 karakter.";
        $message_type = 'error';
    } else {
        // 2. Ambil Hash Password Lama dari Database
        $stmt_check = $koneksi->prepare("SELECT password FROM user WHERE id_user = ?");
        $stmt_check->bind_param("i", $id_user);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows == 1) {
            $user_data = $result_check->fetch_assoc();
            $hashed_password_db = $user_data['password'];

            // 3. Verifikasi Password Lama
            if (password_verify($old_password, $hashed_password_db)) {
                // 4. Update Password Baru
                $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_update = $koneksi->prepare("UPDATE user SET password = ? WHERE id_user = ?");
                $stmt_update->bind_param("si", $hashed_new_password, $id_user);

                if ($stmt_update->execute()) {
                    $message = "Password Anda berhasil diperbarui! Silakan gunakan password baru ini untuk login berikutnya.";
                    $message_type = 'success';
                } else {
                    $message = "Gagal memperbarui password: " . $stmt_update->error;
                    $message_type = 'error';
                }
            } else {
                $message = "Password lama yang Anda masukkan salah.";
                $message_type = 'error';
            }
        } else {
            $message = "User tidak ditemukan.";
            $message_type = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ganti Password Saya | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .password-container {
            max-width: 500px;
            margin-top: 30px;
            padding: 30px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f9f9f9;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
        .password-container h2 {
            border-bottom: 2px solid #e67e22;
            padding-bottom: 10px;
            margin-bottom: 25px;
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🔒 Ganti Password Akun Saya</h1>
        <p>Gunakan formulir di bawah ini untuk mengubah password akun Anda saat ini.</p>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>" style="padding: 10px; margin-bottom: 20px; border: 1px solid; background: <?php echo ($message_type == 'success' ? '#d4edda; color: #155724; border-color: #c3e6cb;' : '#f8d7da; color: #721c24; border-color: #f5c6cb;'); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="password-container">
            <h2>Formulir Penggantian Password</h2>
            <form method="POST" action="change_password.php">
                
                <div class="form-group">
                    <label for="old_password">Password Lama</label>
                    <input type="password" id="old_password" name="old_password" required>
                </div>
                
                <hr style="margin: 20px 0;">

                <div class="form-group">
                    <label for="new_password">Password Baru (Minimal 6 Karakter)</label>
                    <input type="password" id="new_password" name="new_password" minlength="6" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password Baru</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
                </div>
                
                <button type="submit" name="ganti_password" class="btn-submit" style="background-color: #e67e22;">
                    Ganti Password
                </button>
            </form>
        </div>
    </div>
</body>
</html>