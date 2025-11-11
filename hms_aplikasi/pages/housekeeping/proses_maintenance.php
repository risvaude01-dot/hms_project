<?php
// File: pages/housekeeping/proses_maintenance.php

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

// Mulai session dan koneksi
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

$nomor_kamar = trim($_POST['no_kamar_maintenance'] ?? '');
$action = trim($_POST['action'] ?? '');

if (empty($nomor_kamar) || empty($action)) {
    safe_redirect('error', "Aksi atau Nomor Kamar tidak valid.");
}

// Tentukan status 'status_kamar' yang baru
$new_status_kamar = '';
$success_msg = '';

if ($action == 'set_ooo') {
    $new_status_kamar = 'Maintenance';
    $success_msg = "Kamar **$nomor_kamar** berhasil diset **Maintenance** (Out of Order).";
} elseif ($action == 'release_ooo') {
    $new_status_kamar = 'Cleaning'; // Setelah rilis OOO, kamar harus dibersihkan/diinspeksi
    $success_msg = "Kamar **$nomor_kamar** berhasil dirilis, status diubah menjadi **Cleaning**.";
} else {
    safe_redirect('error', "Aksi tidak dikenal.");
}

// Menggunakan kolom 'status_kamar' dan 'nomor_kamar' sesuai struktur DB Anda
$query = "UPDATE kamar SET status_kamar = ? WHERE nomor_kamar = ?"; 
$stmt = $koneksi->prepare($query);

if ($stmt === false) {
    safe_redirect('error', "Gagal menyiapkan query: " . $koneksi->error);
}

$stmt->bind_param("ss", $new_status_kamar, $nomor_kamar);

if ($stmt->execute()) {
    $rows_affected = $stmt->affected_rows;
    if ($rows_affected > 0) {
        safe_redirect('success', $success_msg);
    } else {
         safe_redirect('error', "Gagal update. Kamar $nomor_kamar tidak ditemukan.");
    }
} else {
    safe_redirect('error', "Gagal mengupdate status maintenance: " . $stmt->error);
}

$stmt->close();
$koneksi->close();
?>