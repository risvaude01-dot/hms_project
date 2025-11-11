<?php
// File: pages/absensi/proses_absensi.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../../koneksi.php';

// Pastikan BASE_URL sudah didefinisikan
if (!defined('BASE_URL')) {
    define('BASE_URL', '/hms_project/hms_aplikasi/'); 
}

// Cek Sesi
if (!isset($_SESSION['id_user'])) {
    header("Location: " . BASE_URL . "login.php?msg=Akses Ditolak!"); 
    exit;
}

$id_user = $_SESSION['id_user'];
$today = date('Y-m-d');
$now_time = date('H:i:s'); // Jam saat ini
$cut_off_time = '08:00:00'; // Batas jam masuk

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'masuk') {
        // --- PROSES ABSEN MASUK ---
        
        // 1. Cek apakah sudah ada absensi hari ini (Mencegah double entry)
        $query_check = "SELECT id_absensi, jam_masuk FROM absensi WHERE id_user = ? AND tanggal = ?";
        $stmt_check = $koneksi->prepare($query_check);
        $stmt_check->bind_param("is", $id_user, $today);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $data_absensi = $result_check->fetch_assoc();
            if (!empty($data_absensi['jam_masuk'])) {
                 header("Location: index.php?status=error&msg=" . urlencode("Anda sudah melakukan Absen Masuk hari ini pada pukul " . $data_absensi['jam_masuk']));
                 exit;
            }
            // Jika ada entry tapi jam_masuk kosong (misal: Alpha default), kita update.
            $absensi_id = $data_absensi['id_absensi'];
            $is_update = true;
        } else {
            // Belum ada entry hari ini, kita INSERT baru.
            $is_update = false;
        }

        // Tentukan Status: Masuk atau Telat
        $status_absensi = ($now_time > $cut_off_time) ? 'Telat' : 'Masuk';
        
        if ($is_update) {
            // UPDATE: Jika sudah ada entry (misal: Alpha), kita timpa.
            $query = "UPDATE absensi SET jam_masuk = ?, status = ? WHERE id_absensi = ?";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("ssi", $now_time, $status_absensi, $absensi_id);
        } else {
            // INSERT: Entry baru
            $query = "INSERT INTO absensi (id_user, tanggal, jam_masuk, status) VALUES (?, ?, ?, ?)";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("isss", $id_user, $today, $now_time, $status_absensi);
        }

        if ($stmt->execute()) {
            $msg = ($status_absensi === 'Telat') 
                ? "Absen Masuk **Telat** berhasil dicatat pada {$now_time}." 
                : "Absen Masuk berhasil dicatat pada {$now_time}.";
            header("Location: index.php?status=success&msg=" . urlencode($msg));
        } else {
            header("Location: index.php?status=error&msg=" . urlencode("Gagal mencatat Absen Masuk: " . $stmt->error));
        }
        exit;

    } elseif ($action === 'pulang') {
        // --- PROSES ABSEN PULANG ---

        // 1. Cek apakah Absen Masuk sudah dilakukan
        $query_check = "SELECT id_absensi, jam_pulang FROM absensi WHERE id_user = ? AND tanggal = ? AND jam_masuk IS NOT NULL";
        $stmt_check = $koneksi->prepare($query_check);
        $stmt_check->bind_param("is", $id_user, $today);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows === 0) {
            header("Location: index.php?status=error&msg=" . urlencode("Absen Pulang Gagal! Anda belum Absen Masuk hari ini."));
            exit;
        }

        $data_absensi = $result_check->fetch_assoc();
        if (!empty($data_absensi['jam_pulang'])) {
            header("Location: index.php?status=error&msg=" . urlencode("Anda sudah Absen Pulang hari ini pada pukul " . $data_absensi['jam_pulang']));
            exit;
        }

        // 2. Lakukan Update Absen Pulang
        $absensi_id = $data_absensi['id_absensi'];
        $status_pulang = 'Pulang'; 

        $query = "UPDATE absensi SET jam_pulang = ?, status = ? WHERE id_absensi = ?";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("ssi", $now_time, $status_pulang, $absensi_id);

        if ($stmt->execute()) {
            header("Location: index.php?status=success&msg=" . urlencode("Absen Pulang berhasil dicatat pada {$now_time}. Hati-hati di jalan!"));
        } else {
            header("Location: index.php?status=error&msg=" . urlencode("Gagal mencatat Absen Pulang: " . $stmt->error));
        }
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>