<?php
// File: hms_aplikasi/pages/reservasi/aksi/booking_aksi.php (Terkoreksi - Menggunakan Transaksi)

// === Wajib: Output Buffering untuk mengatasi masalah redirect ===
ob_start(); 

session_start();
// Path ke koneksi.php adalah 2 tingkat di atas folder 'aksi'
include '../../../koneksi.php'; 

// Pastikan user adalah staf yang berwenang
if (!isset($_SESSION['jabatan'])) {
    // Gunakan jalur mutlak jika BASE_URL didefinisikan
    header("Location: " . (defined('BASE_URL') ? BASE_URL : '../../') . "login.php"); 
    exit;
}

$action = strtolower($_GET['action'] ?? '');
$id_res = $_GET['id'] ?? null;
$redirect_url_error = "../detail_booking.php?id=" . $id_res; 
$redirect_url_success = "../daftar_reservasi.php?status=pending"; // Default success

if (!$action || !$id_res) {
    $_SESSION['pesan'] = ['danger', 'Aksi atau ID Reservasi tidak valid.'];
    header("Location: " . $redirect_url_success); // Redirect ke daftar
    exit;
}

$koneksi->begin_transaction(); // <<< Mulai Transaksi Database

try {
    // Ambil ID kamar yang dialokasikan (diperlukan untuk Check-in/Cancel)
    $sql_check = "SELECT id_kamar FROM booking WHERE id_booking = ?";
    $stmt_check = $koneksi->prepare($sql_check);
    $stmt_check->bind_param("i", $id_res);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $data_check = $result_check->fetch_assoc();
    $id_kamar_dialokasikan = $data_check['id_kamar'] ?? null;
    $stmt_check->close();

    // =========================================================
    // AKSI CHECK-IN
    // =========================================================
    if ($action == 'checkin') {
        if (!$id_kamar_dialokasikan) {
            throw new Exception("Kamar belum dialokasikan. Harap alokasikan kamar terlebih dahulu.");
        }

        // 1. Update Status Reservasi dan catat tgl_checkin_real
        // Asumsi kolom tgl_checkin_real ada di tabel booking
        $sql_update_res = "UPDATE booking SET status_booking = 'checkedin', tgl_checkin_real = NOW() WHERE id_booking = ?";
        $stmt_res = $koneksi->prepare($sql_update_res);
        $stmt_res->bind_param("i", $id_res);
        if (!$stmt_res->execute()) {
             throw new Exception("Gagal update status booking: " . $stmt_res->error);
        }
        $stmt_res->close();

        // 2. Update Status Kamar (Set ke 'Occupied')
        $status_kamar = 'Occupied';
        $sql_update_kamar = "UPDATE kamar SET status_kamar = ? WHERE id_kamar = ?";
        $stmt_kamar = $koneksi->prepare($sql_update_kamar);
        $stmt_kamar->bind_param("si", $status_kamar, $id_kamar_dialokasikan);
        if (!$stmt_kamar->execute()) {
             throw new Exception("Gagal update status kamar: " . $stmt_kamar->error);
        }
        $stmt_kamar->close();
        
        $koneksi->commit(); // <<< COMMIT TRANSAKSI
        $_SESSION['pesan'] = ['success', 'Check-in berhasil! Tamu #'.$id_res.' sudah menempati kamar.'];
        $redirect_url_success = "../daftar_reservasi.php?status=checkedin"; // Redirect ke daftar Checked-in

    } 
    
    // =========================================================
    // AKSI CANCEL
    // =========================================================
    elseif ($action == 'cancel') {
        
        // 1. Update Status Reservasi dan kosongkan id_kamar
        $sql_update_res = "UPDATE booking SET status_booking = 'cancelled', id_kamar = NULL WHERE id_booking = ?";
        $stmt_res = $koneksi->prepare($sql_update_res);
        $stmt_res->bind_param("i", $id_res);
        if (!$stmt_res->execute()) {
            throw new Exception("Gagal membatalkan reservasi: " . $stmt_res->error);
        }
        $stmt_res->close();

        // 2. Jika kamar sudah dialokasikan, kembalikan statusnya ke 'available'
        if ($id_kamar_dialokasikan) {
            // Kamar yang dibatalkan harusnya kembali ke status 'available'
            $status_kembali = 'available'; 
            $sql_update_kamar = "UPDATE kamar SET status_kamar = ? WHERE id_kamar = ?";
            $stmt_kamar = $koneksi->prepare($sql_update_kamar);
            $stmt_kamar->bind_param("si", $status_kembali, $id_kamar_dialokasikan);
            if (!$stmt_kamar->execute()) {
                throw new Exception("Gagal mereset status kamar: " . $stmt_kamar->error);
            }
            $stmt_kamar->close();
        }

        $koneksi->commit(); // <<< COMMIT TRANSAKSI
        $_SESSION['pesan'] = ['success', 'Reservasi #'.$id_res.' berhasil dibatalkan. Kamar dikosongkan.'];
        $redirect_url_success = "../daftar_reservasi.php?status=cancelled"; // Redirect ke daftar Cancelled
    } 
    
    // =========================================================
    // AKSI TIDAK DIKENAL
    // =========================================================
    else {
         throw new Exception("Aksi tidak dikenal: {$action}");
    }

} catch (Exception $e) {
    $koneksi->rollback(); // <<< ROLLBACK TRANSAKSI jika ada error
    $_SESSION['pesan'] = ['danger', 'Gagal memproses aksi. Error: ' . $e->getMessage()];
    header("Location: " . $redirect_url_error); // Redirect ke detail booking jika gagal
    exit;
}

// =========================================================
// REDIRECT FINAL (SUKSES)
// =========================================================
header("Location: " . $redirect_url_success);
exit; 

ob_end_flush(); 
?>