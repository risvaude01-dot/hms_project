<?php
// File: reset_password_one_time.php
// Skrip ini hanya dijalankan SATU KALI untuk memperbaiki hash password

include 'koneksi.php'; 

// Password yang ingin kita gunakan untuk semua akun default
$default_password = 'password123';

// 1. Generate HASH BARU yang pasti berfungsi di PHP Anda
$new_hash = password_hash($default_password, PASSWORD_DEFAULT);

// Daftar email yang ingin direset (Admin dan Manager)
$emails_to_reset = [
    'raihan.admin@hms.com', // Ganti jika email admin Anda berbeda
    'siti.manager@hms.com'  // Ganti jika email manager Anda berbeda
];

$reset_count = 0;

echo "<h1>🛠️ Reset Password Otomatis</h1>";
echo "<p>Password baru untuk akun yang terdaftar akan disetel ke: <strong>{$default_password}</strong></p>";
echo "<p>Hash yang baru dibuat: <code>{$new_hash}</code></p>";

foreach ($emails_to_reset as $email) {
    // 2. Lakukan UPDATE ke database
    $stmt = $koneksi->prepare("UPDATE karyawan SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $new_hash, $email);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo "<p style='color: green;'>✅ BERHASIL mereset password untuk: <strong>{$email}</strong></p>";
            $reset_count++;
        } else {
            echo "<p style='color: orange;'>⚠️ GAGAL mereset: User <strong>{$email}</strong> tidak ditemukan di database!</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ ERROR SQL saat update: " . $koneksi->error . "</p>";
    }
    $stmt->close();
}

echo "<h2>TOTAL {$reset_count} akun berhasil direset.</h2>";
echo "<h3>SEKARANG, HAPUS FILE INI!</h3>";

// Tutup koneksi
$koneksi->close();
?>