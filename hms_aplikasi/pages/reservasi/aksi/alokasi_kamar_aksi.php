<?php
// File: hms_aplikasi/pages/reservasi/aksi/alokasi_aksi.php
ob_start(); 
session_start();
include '../../../koneksi.php'; 

if (isset($_POST['alokasi_kamar'])) {
    
    $id_booking = $_POST['id_booking'] ?? null;
    $id_kamar = $_POST['id_kamar'] ?? null; 
    
    if (empty($id_booking) || empty($id_kamar)) {
        $_SESSION['pesan'] = ['danger', 'Data reservasi atau kamar tidak lengkap.'];
        header("Location: ../alokasi_kamar.php?id=" . $id_booking);
        exit;
    }

    $koneksi->begin_transaction(); // Mulai transaksi

    try {
        
        // 1. UPDATE STATUS KAMAR menjadi 'Occupied'
        $sql_kamar = "UPDATE kamar SET status_kamar = 'Occupied' WHERE id_kamar = ?";
        $stmt_kamar = $koneksi->prepare($sql_kamar);
        $stmt_kamar->bind_param("i", $id_kamar);
        
        if (!$stmt_kamar->execute()) {
            throw new Exception("Gagal update status kamar.");
        }
        
        // 2. UPDATE STATUS BOOKING menjadi 'occupied' (dan alokasikan ID kamar)
        $sql_booking = "UPDATE booking SET status_booking = 'occupied', id_kamar_alokasi = ? WHERE id_booking = ?";
        $stmt_booking = $koneksi->prepare($sql_booking);
        
        // Jika Anda belum punya kolom 'id_kamar_alokasi' di tabel 'booking', 
        // Anda harus menambahkannya terlebih dahulu!
        $stmt_booking->bind_param("ii", $id_kamar, $id_booking);

        if (!$stmt_booking->execute()) {
            throw new Exception("Gagal update status booking.");
        }
        
        // Commit transaksi jika semua berhasil
        $koneksi->commit();
        
        $_SESSION['pesan'] = ['success', 'Alokasi kamar berhasil! Kamar #' . $id_kamar . ' telah dialokasikan untuk Reservasi #' . $id_booking . '.'];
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