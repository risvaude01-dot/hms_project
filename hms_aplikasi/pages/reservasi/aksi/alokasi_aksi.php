<?php
// File: hms_aplikasi/pages/reservasi/aksi/alokasi_aksi.php

ob_start(); 
session_start();

// FIX PATH: Mundur 3 tingkat dari /aksi/reservasi/pages/ ke /hms_aplikasi/
include '../../../koneksi.php'; 

if (isset($_POST['alokasi_kamar'])) {
    
    $id_booking = $_POST['id_booking'] ?? null;
    // id_kamar adalah kamar yang dipilih di form alokasi_kamar.php
    $id_kamar = $_POST['id_kamar'] ?? null; 
    
    if (empty($id_booking) || empty($id_kamar)) {
        $_SESSION['pesan'] = ['danger', 'Data reservasi atau kamar tidak lengkap. Harap pilih kamar.'];
        header("Location: ../alokasi_kamar.php?id=" . $id_booking);
        exit;
    }

    $koneksi->begin_transaction(); // Mulai transaksi untuk keamanan data

    try {
        
        // 1. UPDATE STATUS KAMAR menjadi 'Occupied'
        // Menggunakan huruf besar 'Occupied' sesuai ENUM di DB Anda.
        $sql_kamar = "UPDATE kamar SET status_kamar = 'Occupied' WHERE id_kamar = ?";
        $stmt_kamar = $koneksi->prepare($sql_kamar);
        $stmt_kamar->bind_param("i", $id_kamar);
        
        if (!$stmt_kamar->execute()) {
            throw new Exception("Gagal update status kamar.");
        }
        
        // 2. UPDATE STATUS BOOKING menjadi 'occupied' dan set id_kamar (kolom baru id_kamar_alokasi)
        // Jika kolom Anda di tabel booking adalah id_kamar, gunakan id_kamar.
        // Berdasarkan struktur tabel booking yang Anda berikan, kolom yang ada adalah id_kamar (kolom 5).
        
        // Asumsi: Kolom yang digunakan untuk menyimpan kamar alokasi adalah id_kamar (kolom 5) di tabel booking.
        $sql_booking = "UPDATE booking SET status_booking = 'occupied', id_kamar = ? WHERE id_booking = ?";
        $stmt_booking = $koneksi->prepare($sql_booking);
        $stmt_booking->bind_param("ii", $id_kamar, $id_booking);

        if (!$stmt_booking->execute()) {
            throw new Exception("Gagal update status booking dan alokasi kamar.");
        }
        
        // Commit transaksi jika semua berhasil
        $koneksi->commit();
        
        $_SESSION['pesan'] = ['success', 'Alokasi kamar berhasil! Kamar #' . $id_kamar . ' telah dialokasikan untuk Reservasi #' . $id_booking . '. Status telah diperbarui.'];
        header("Location: ../detail_booking.php?id=" . $id_booking);
        exit;

    } catch (Exception $e) {
        // Rollback transaksi jika ada kegagalan
        $koneksi->rollback();
        $_SESSION['pesan'] = ['danger', 'Alokasi kamar gagal: ' . $e->getMessage()];
        header("Location: ../alokasi_kamar.php?id=" . $id_booking);
        exit;
    }

} else {
    // Jika diakses tanpa submit
    header("Location: ../daftar_reservasi.php");
    exit;
}

ob_end_flush();
?>