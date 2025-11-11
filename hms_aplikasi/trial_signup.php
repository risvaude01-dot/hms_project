<?php
// trial_signup.php - Form Pendaftaran Trial ReservasiKu

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'koneksi.php'; // Pastikan koneksi.php sudah benar

$message = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup_trial'])) {
    
    // Ambil data dari form
    $nama_bisnis = $koneksi->real_escape_string(trim($_POST['nama_bisnis']));
    $email_admin = $koneksi->real_escape_string(trim($_POST['email_admin']));
    $raw_password = $_POST['password'];

    // Validasi sederhana
    if (empty($nama_bisnis) || empty($email_admin) || empty($raw_password)) {
        $message = "Semua kolom wajib diisi!";
    } elseif (!filter_var($email_admin, FILTER_VALIDATE_EMAIL)) {
        $message = "Format email tidak valid.";
    } else {
        // --- LOGIC UTAMA: BUAT USER ADMIN & CATAT TRIAL ---
        
        // 1. Hashing Password
        $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

        // 2. Cek apakah email sudah terdaftar
        $stmt_check = $koneksi->prepare("SELECT id_karyawan FROM karyawan WHERE email = ?");
        $stmt_check->bind_param("s", $email_admin);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $message = "Email ini sudah digunakan. Silakan gunakan email lain atau Login.";
        } else {
            // 3. Masukkan User Admin Trial ke tabel karyawan
            $jabatan_trial = "Trial_Admin"; // Role khusus untuk trial
            $status_kontrak_trial = "Trial 30 Hari";
            
            $sql_insert = "INSERT INTO karyawan (nama_lengkap, email, password, jabatan, status_kontrak) 
                           VALUES (?, ?, ?, ?, ?)";
            $stmt_insert = $koneksi->prepare($sql_insert);
            $stmt_insert->bind_param("sssss", $nama_bisnis, $email_admin, $hashed_password, $jabatan_trial, $status_kontrak_trial);

            if ($stmt_insert->execute()) {
                // 4. Trial Berhasil dibuat! Arahkan ke halaman login
                $message_success = urlencode("Pendaftaran Trial Berhasil! Silakan Login untuk memulai.");
                header("Location: login.php?success=" . $message_success);
                exit();
            } else {
                $message = "Gagal membuat akun: " . $koneksi->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Trial ReservasiKu</title>
    <style>
        body { font-family: sans-serif; background-color: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .form-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; color: #2980b9; margin-bottom: 25px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 0.9em; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-submit { width: 100%; padding: 12px; background-color: #2ecc71; border: none; border-radius: 5px; color: white; font-size: 1.1em; cursor: pointer; }
        .btn-submit:hover { background-color: #27ae60; }
        .alert-error { background-color: #f2dede; color: #a94442; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Daftar Trial ReservasiKu</h2>
        
        <?php if ($message): ?>
            <div class="alert-error"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            
            <div class="form-group">
                <label for="nama_bisnis">Nama Bisnis (Contoh: Salon Mamat)</label>
                <input type="text" id="nama_bisnis" name="nama_bisnis" required>
            </div>
            
            <div class="form-group">
                <label for="email_admin">Email Admin (Digunakan untuk Login)</label>
                <input type="email" id="email_admin" name="email_admin" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <button type="submit" name="signup_trial" class="btn-submit">Mulai Trial 30 Hari Gratis</button>
            </div>

            <div style="text-align: center; margin-top: 15px;">
                <a href="login.php">Sudah punya akun? Login di sini.</a>
            </div>

        </form>
    </div>
</body>
</html>