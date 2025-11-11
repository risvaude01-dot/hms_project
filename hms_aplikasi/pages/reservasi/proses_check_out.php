<?php
// pages/reservasi/proses_check_out.php

session_start();
include '../../koneksi.php'; 

// Guardrail: Hanya Receptionist dan Manager yang boleh akses
if (!isset($_SESSION['jabatan']) || ($_SESSION['jabatan'] != 'Receptionist' && $_SESSION['jabatan'] != 'Manager')) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

// Cek apakah ada ID Reservasi yang dikirim
if (!isset($_GET['id'])) {
    header("Location: daftar_reservasi.php?status=error&msg=" . urlencode("ID Reservasi tidak ditemukan."));
    exit;
}

$id_reservasi = $_GET['id'];

// ----------------------------------------------------
// 1. Ambil Data Reservasi dan Kamar
// ----------------------------------------------------
$query_reservasi = "SELECT id_kamar, status_reservasi FROM reservasi WHERE id_reservasi = ?";
$stmt_r = $koneksi->prepare($query_reservasi);
$stmt_r->bind_param("i", $id_reservasi);
$stmt_r->execute();
$result_reservasi = $stmt_r->get_result();
$data_reservasi = $result_reservasi->fetch_assoc();
$stmt_r->close();

if (!$data_reservasi) {
    header("Location: daftar_reservasi.php?status=error&msg=" . urlencode("Reservasi tidak ditemukan."));
    exit;
}

$id_kamar = $data_reservasi['id_kamar'];
$status_reservasi_sebelumnya = $data_reservasi['status_reservasi'];

// Cek status, hanya bisa check out jika Pending atau Check-In
if ($status_reservasi_sebelumnya != 'Pending' && $status_reservasi_sebelumnya != 'Check-In') {
    header("Location: daftar_reservasi.php?status=error&msg=" . urlencode("Reservasi sudah berstatus: {$status_reservasi_sebelumnya}. Tidak perlu Check Out lagi."));
    exit;
}


// ----------------------------------------------------
// 2. Transaksi Database
// ----------------------------------------------------
$koneksi->begin_transaction();
$success = true;

try {
    // A. UPDATE STATUS RESERVASI menjadi Check-Out
    $query_update_r = "UPDATE reservasi SET status_reservasi = 'Check-Out' WHERE id_reservasi = ?";
    $stmt_update_r = $koneksi->prepare($query_update_r);
    $stmt_update_r->bind_param("i", $id_reservasi);
    if (!$stmt_update_r->execute()) {
        $success = false;
        throw new Exception("Gagal update status reservasi.");
    }

    // B. UPDATE STATUS KAMAR menjadi Cleaning (Asumsi setelah Check-Out, kamar perlu dibersihkan)
    $query_update_k = "UPDATE kamar SET status_kamar = 'Cleaning' WHERE id_kamar = ?";
    $stmt_update_k = $koneksi->prepare($query_update_k);
    $stmt_update_k->bind_param("i", $id_kamar);
    if (!$stmt_update_k->execute()) {
        $success = false;
        throw new Exception("Gagal update status kamar.");
    }

    // C. Jika sukses semua, commit
    if ($success) {
        $koneksi->commit();
        $message = "Check Out berhasil! Status Kamar {$id_kamar} diubah menjadi Cleaning.";
        header("Location: daftar_reservasi.php?status=success&msg=" . urlencode($message));
    }

} catch (Exception $e) {
    // Jika ada error, rollback
    $koneksi->rollback();
    $message = "Proses Check Out Gagal: " . $e->getMessage();
    header("Location: daftar_reservasi.php?status=error&msg=" . urlencode($message));
}

exit;
?>