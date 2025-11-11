<?php
// logout.php

// 1. Memulai session agar bisa diakses
session_start();

// 2. Hancurkan semua data yang tersimpan di session
$_SESSION = array(); // Kosongkan array $_SESSION

// 3. Hapus session cookie
// Jika menggunakan cookie session, hapus cookie-nya juga
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Hancurkan session
session_destroy();

// 5. Redirect ke halaman login
header("Location: index.php");
exit;
?>