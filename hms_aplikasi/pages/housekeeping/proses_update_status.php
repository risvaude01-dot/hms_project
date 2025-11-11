<?php
// File: pages/housekeeping/proses_update_status.php

// 1. Tentukan BASE_URL lebih awal jika belum ada
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// 2. Fungsi untuk Redirect aman
function safe_redirect($status, $msg) {
    if (ob_get_length()) {
        ob_clean();
    }
    $msg_encoded = urlencode($msg);
    $location = "status_kamar.php?status=$status&msg=$msg_encoded";
    header("Location: " . $location);
    exit;
}

// Mulai session dan koneksi setelah fungsi redirect dibuat
session_start();
include '../../koneksi.php'; 

// ----------------------------------------------------
// VALIDASI AKSES
// ----------------------------------------------------
$user_jabatan = strtolower($_SESSION['jabatan'] ?? '');
if (!in_array($user_jabatan, ['housekeeping', 'admin', 'manager', 'manajer'])) {
    safe_redirect('error', "Akses ditolak.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    safe_redirect('error', "Metode request tidak diizinkan.");
}

$nomor_kamar = trim($_POST['nomor_kamar'] ?? ''); // Mengambil dari form/hidden input
$new_status_kamar = 'Available'; // Jika sudah dibersihkan, statusnya menjadi Available (bersih)

if (empty($nomor_kamar)) {
    safe_redirect('error', "Nomor kamar tidak valid.");
}

// Menggunakan kolom 'status_kamar' dan 'nomor_kamar' sesuai struktur DB Anda
$query = "UPDATE kamar SET status_kamar = ? WHERE nomor_kamar = ?"; 
$stmt = $koneksi->prepare($query);

if ($stmt === false) {
    safe_redirect('error', "Gagal menyiapkan query: " . $koneksi->error);
}

// Mengikat status baru dan nomor kamar
$stmt->bind_param("ss", $new_status_kamar, $nomor_kamar);

if ($stmt->execute()) {
    $rows_affected = $stmt->affected_rows;
    if ($rows_affected > 0) {
        safe_redirect('success', "Status kamar **$nomor_kamar** berhasil diubah menjadi **Available**.");
    } else {
        safe_redirect('error', "Gagal update. Kamar $nomor_kamar tidak ditemukan atau statusnya sudah **Available**.");
    }
} else {
    safe_redirect('error', "Gagal mengupdate status kamar: " . $stmt->error);
}

$stmt->close();
$koneksi->close();
?>