<?php
// File: hms_aplikasi/proses_login.php (FINAL & PRODUCTION READY)

session_start();
// Pastikan path ke koneksi.php benar
include 'koneksi.php'; 

// Definisikan BASE_URL jika belum ada
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Gunakan trim() pada input
    $email_or_username = trim($_POST['username']); 
    $password = trim($_POST['password']); 
    $login_success = FALSE;
    $user = null;

    // Pengecekan input kosong
    if (empty($email_or_username) || empty($password)) {
        $_SESSION['login_message'] = ['error' => 'Username/Email dan Password wajib diisi.'];
        header("Location: " . BASE_URL . "index.php"); 
        exit;
    }
    
    // Prepared Statement untuk keamanan
    $stmt_php = $koneksi->prepare("SELECT id_karyawan, email, username, password, nama_lengkap, jabatan FROM karyawan WHERE email = ? OR username = ?");
    
    if (!$stmt_php) {
        $_SESSION['login_message'] = ['error' => 'Error sistem: Gagal menyiapkan query database.'];
        header("Location: " . BASE_URL . "index.php"); 
        exit;
    }

    $stmt_php->bind_param("ss", $email_or_username, $email_or_username);
    $stmt_php->execute();
    $result_php = $stmt_php->get_result();

    if ($result_php->num_rows === 1) {
        $temp_user = $result_php->fetch_assoc();
        
        // Verifikasi password (menggunakan hash)
        if (password_verify($password, $temp_user['password'])) {
            $user = $temp_user;
            $login_success = TRUE;
        }
    }
    
    $stmt_php->close(); 

    // --- Langkah 2: Finalisasi Login ---
    if ($login_success) {
        // Login Berhasil! Set variabel sesi
        $_SESSION['login'] = TRUE;
        
        // 🔥 KRITIS: GUNAKAN id_user UNTUK KONSISTENSI PADA SEMUA HALAMAN
        $_SESSION['id_user'] = $user['id_karyawan']; 
        
        $_SESSION['username'] = $user['username']; // Gunakan username/email untuk sesi
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['jabatan'] = $user['jabatan']; 

        // Hapus pesan login error jika ada
        if (isset($_SESSION['login_message'])) {
            unset($_SESSION['login_message']);
        }
        
        header("Location: " . BASE_URL . "dashboard.php"); 
        exit;

    } else {
        // Gagal Total
        $_SESSION['login_message'] = ['error' => 'Username/Email atau Password salah.'];
        header("Location: " . BASE_URL . "index.php"); 
        exit;
    }
}

// Redirect jika diakses tanpa POST
header("Location: " . BASE_URL . "index.php");
exit;
?>