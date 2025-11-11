<?php
// includes/auth_check.php

// 1. Cek Otentikasi (Otentikasi Global)
// Periksa apakah user sudah login. Jika belum, redirect ke halaman login.
if (!isset($_SESSION['jabatan'])) {
    // Diasumsikan file ini dipanggil dari subfolder (misalnya pages/reservasi), 
    // jadi kita redirect ke root folder (index.php)
    header("Location: ../../index.php"); 
    exit;
}

/**
 * Fungsi untuk memeriksa Otorisasi (Hak Akses Role)
 * @param array $allowed_roles Daftar role (jabatan) yang diizinkan (e.g., ['Manager', 'Resepsionis'])
 * @param string $redirect_url URL untuk dialihkan jika akses ditolak
 */
function check_access($allowed_roles, $redirect_url = 'dashboard.php') {
    // Cek apakah jabatan user yang login ada di dalam daftar role yang diizinkan
    if (!in_array($_SESSION['jabatan'], $allowed_roles)) {
        
        // Redirect ke dashboard (atau halaman lain) jika user tidak punya izin
        // Perlu penyesuaian path agar bisa kembali ke root
        $redirect_path = (strpos($redirect_url, '/') === false) ? '../' . $redirect_url : $redirect_url;
        
        die("Akses ditolak. Jabatan Anda ({$_SESSION['jabatan']}) tidak diizinkan.");
        // Atau gunakan redirect: header("Location: " . $redirect_path); exit;
    }
}
?>