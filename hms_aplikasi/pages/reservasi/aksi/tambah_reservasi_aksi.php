<?php
// File: hms_aplikasi/pages/reservasi/aksi/tambah_reservasi_aksi.php (FINAL FIX)

session_start(); // ⬅️ KRITIS: Mulai sesi untuk menggunakan $_SESSION

// 1. PATH KONEKSI DIPERBAIKI (naik 3 tingkat)
include '../../../../koneksi.php'; 

// Cek autentikasi
if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 🛑 2. START TRANSACTION
    $koneksi->begin_transaction();
    $id_tamu_baru = null;
    $success = false;
    $message_text = "Proses gagal.";
    $redirect_url = '../tambah_reservasi.php'; // Kembali ke form jika gagal
    
    try {
        // 1. Ambil Data Tamu dari Form
        $nama_lengkap = $_POST['nama_lengkap'] ?? '';
        $email = $_POST['email'] ?? '';
        $no_telp = $_POST['no_telp'] ?? '';
        $alamat = $_POST['alamat'] ?? '';

        // 2. Ambil Data Reservasi dari Form
        $id_kamar = (int)($_POST['id_kamar'] ?? 0);
        $tgl_check_in = $_POST['tgl_check_in'] ?? '';
        $tgl_check_out = $_POST['tgl_check_out'] ?? '';
        $total_harga = (float)($_POST['total_harga'] ?? 0); 
        $id_admin = (int)($_SESSION['id_admin'] ?? 1); // ID Admin dari session
        $status_reservasi = 'Booked'; // Ganti status_booking menjadi status_reservasi

        // Validasi dasar
        if (empty($nama_lengkap) || $id_kamar === 0 || $total_harga <= 0) {
             throw new Exception("Data tamu, kamar, atau harga tidak valid.");
        }
        
        // --- 3. INSERT DATA TAMU ---
        $stmt_tamu = $koneksi->prepare("INSERT INTO tamu (nama_lengkap, email, no_telp, alamat) VALUES (?, ?, ?, ?)");
        $stmt_tamu->bind_param("ssss", $nama_lengkap, $email, $no_telp, $alamat);

        if (!$stmt_tamu->execute()) {
            throw new Exception("Gagal mendaftarkan tamu: " . $stmt_tamu->error);
        }
        
        $id_tamu_baru = $koneksi->insert_id; 
        $stmt_tamu->close();
        
        // --- 4. INSERT DATA RESERVASI ---
        // ASUMSI: Nama tabel adalah 'reservasi' (bukan 'booking')
        $stmt_reservasi = $koneksi->prepare("
            INSERT INTO reservasi (id_tamu, id_admin, id_kamar, tgl_reservasi, tgl_check_in, tgl_check_out, status_reservasi, total_harga) 
            VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)
        ");
        
        // i=int, i=int, i=int, s=string, s=string, s=string, d=double
        $stmt_reservasi->bind_param("iiisssd", 
            $id_tamu_baru, 
            $id_admin, 
            $id_kamar, 
            $tgl_check_in, 
            $tgl_check_out, 
            $status_reservasi, 
            $total_harga
        );
        
        if (!$stmt_reservasi->execute()) {
            throw new Exception("Gagal membuat reservasi. Cek Foreign Key: " . $stmt_reservasi->error);
        }
        $stmt_reservasi->close();

        // --- 5. UPDATE STATUS KAMAR (KRITIS) ---
        $stmt_kamar_update = $koneksi->prepare("UPDATE kamar SET status_kamar = 'Reserved' WHERE id_kamar = ?");
        $stmt_kamar_update->bind_param("i", $id_kamar);
        
        if (!$stmt_kamar_update->execute()) {
            throw new Exception("Gagal update status kamar.");
        }
        $stmt_kamar_update->close();

        // 🛑 6. COMMIT TRANSACTION
        $koneksi->commit();
        $success = true;
        $message_text = "Reservasi berhasil dibuat!";
        $redirect_url = '../daftar_reservasi.php'; // Redirect ke daftar reservasi

    } catch (Exception $e) {
        // 🛑 7. ROLLBACK DAN HAPUS TAMU JIKA GAGAL
        $koneksi->rollback();
        $message_text = "Gagal membuat reservasi: " . $e->getMessage();
        if ($id_tamu_baru) {
             $koneksi->query("DELETE FROM tamu WHERE id_tamu = $id_tamu_baru");
        }
        // Redirect ke form tambah reservasi jika gagal
        $redirect_url = '../tambah_reservasi.php'; 
    }
    
    // Set pesan sesi
    $_SESSION['pesan'] = [
        'type' => $success ? 'success' : 'error',
        'text' => $message_text
    ];

    // Redirect ke halaman yang sesuai
    header("Location: " . $redirect_url . "?status=" . ($success ? 'success' : 'error'));
    exit;
}

// Redirect default jika diakses tanpa POST
header("Location: ../tambah_reservasi.php");
exit;
?>