<?php
// includes/auth_check.php

// Pastikan sesi sudah dimulai di awal script yang memanggil file ini
// session_start(); 

// 1. Cek Otentikasi (Apakah user sudah login?)
if (!isset($_SESSION['jabatan'])) {
    // Redirect user ke halaman login
    header("Location: index.php");
    exit;
}

/**
 * Fungsi untuk memeriksa Otorisasi (Hak Akses)
 * @param array $allowed_roles Daftar role (jabatan) yang diizinkan
 * @param string $redirect_url URL untuk dialihkan jika akses ditolak
 */
function check_access($allowed_roles, $redirect_url = 'dashboard.php') {
    if (!in_array($_SESSION['jabatan'], $allowed_roles)) {
        // Akses ditolak
        
        // Pilihan 1: Tampilkan pesan error dan hentikan eksekusi
        // die("Akses ditolak. Jabatan Anda ({$_SESSION['jabatan']}) tidak diizinkan mengakses halaman ini.");
        
        // Pilihan 2: Redirect ke halaman lain
        header("Location: " . $redirect_url);
        exit;
    }
    // Jika role ada dalam daftar, biarkan script berlanjut
}
?>