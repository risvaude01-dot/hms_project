<?php
// File: hms_aplikasi/pages/reservasi/aksi/checkout_aksi.php
// FIX: Menggunakan kolom 'id_reservasi' di tabel pembayaran.

session_start();
// Pastikan path koneksi ke database sudah benar
include '../../../koneksi.php'; 

if (!isset($_POST['checkout'])) {
    header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php");
    exit;
}

// id_reservasi yang dikirim dari form adalah nilai dari booking.id_booking
$id_reservasi = $_POST['id_reservasi'] ?? null;
$jumlah_bayar_akhir = $_POST['jumlah_bayar_akhir'] ?? 0;

if (!$id_reservasi) {
    $_SESSION['pesan'] = ['danger', 'ID Reservasi tidak valid.'];
    header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php");
    exit;
}

// =======================================================
// MULAI TRANSAKSI
// =======================================================
$koneksi->begin_transaction();
$berhasil = true;
$pesan_error = '';

try {
    // ---------------------------------------------------
    // A. INSERT PEMBAYARAN AKHIR (Jika ada sisa tagihan > 0)
    // ---------------------------------------------------
    $jumlah_bayar_akhir = (float)$jumlah_bayar_akhir;
    
    if ($jumlah_bayar_akhir > 0) {
        // Kolom 'id_reservasi' di tabel pembayaran merujuk ke id_booking
        $sql_insert_pembayaran = "INSERT INTO pembayaran 
            (id_reservasi, tanggal_bayar, jumlah, metode_pembayaran, jenis) 
            VALUES (?, NOW(), ?, 'Cash/Checkout', 'Pelunasan')";

        $stmt_pembayaran = $koneksi->prepare($sql_insert_pembayaran);

        if (!$stmt_pembayaran) {
            $berhasil = false;
            $pesan_error = 'Gagal prepare insert pembayaran. Error: ' . $koneksi->error;
        } else {
            // Bind: i (integer) untuk id_reservasi, d (double/decimal) untuk jumlah
            $stmt_pembayaran->bind_param("id", $id_reservasi, $jumlah_bayar_akhir); 
            if (!$stmt_pembayaran->execute()) {
                $berhasil = false;
                $pesan_error = 'Gagal eksekusi insert pembayaran. Error: ' . $stmt_pembayaran->error;
            }
            $stmt_pembayaran->close();
        }
    }

    // ---------------------------------------------------
    // B. UPDATE STATUS BOOKING
    // ---------------------------------------------------
    if ($berhasil) {
        $sql_update_booking = "UPDATE booking SET status_booking = 'checkedout' WHERE id_booking = ?";
        
        $stmt_booking = $koneksi->prepare($sql_update_booking);
        
        if (!$stmt_booking) {
            $berhasil = false;
            $pesan_error = 'Gagal prepare update booking. Error: ' . $koneksi->error;
        } else {
            // Kolom di booking adalah id_booking
            $stmt_booking->bind_param("i", $id_reservasi); 
            if (!$stmt_booking->execute()) {
                $berhasil = false;
                $pesan_error = 'Gagal eksekusi update booking. Error: ' . $stmt_booking->error;
            }
            $stmt_booking->close();
        }

        // ---------------------------------------------------
        // C. UPDATE STATUS KAMAR
        // ---------------------------------------------------
        if ($berhasil) {
            $sql_get_kamar = "SELECT id_kamar FROM booking WHERE id_booking = ?";
            $stmt_get_kamar = $koneksi->prepare($sql_get_kamar);
            $stmt_get_kamar->bind_param("i", $id_reservasi);
            $stmt_get_kamar->execute();
            $result_kamar = $stmt_get_kamar->get_result();
            $data_kamar = $result_kamar->fetch_assoc();
            $stmt_get_kamar->close();
            
            if ($data_kamar && $data_kamar['id_kamar']) {
                $id_kamar = $data_kamar['id_kamar'];
                // Status kamar diubah menjadi Cleaning setelah Check-out
                $sql_update_kamar = "UPDATE kamar SET status_kamar = 'Cleaning', status = 'Kosong' WHERE id_kamar = ?";
                $stmt_update_kamar = $koneksi->prepare($sql_update_kamar);
                $stmt_update_kamar->bind_param("i", $id_kamar);
                $stmt_update_kamar->execute();
                $stmt_update_kamar->close();
            }
        }
    }

    // ---------------------------------------------------
    // D. COMMIT/ROLLBACK
    // ---------------------------------------------------
    if ($berhasil) {
        $koneksi->commit();
        $_SESSION['pesan'] = ['success', 'Check-out Reservasi **#' . $id_reservasi . '** berhasil diproses. Kamar siap dibersihkan.'];
    } else {
        $koneksi->rollback();
        $_SESSION['pesan'] = ['danger', 'Gagal memproses Check-out. Error: ' . $pesan_error];
    }
    
} catch (Exception $e) {
    $koneksi->rollback();
    $_SESSION['pesan'] = ['danger', 'Terjadi kesalahan sistem saat Check-out. Error: ' . $e->getMessage()];
}

// Redirect ke halaman daftar reservasi setelah selesai
header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php?status=checkedout");
exit;