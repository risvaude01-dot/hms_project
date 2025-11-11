<?php
// File: hms_project/booking_public/pemesanan_proses.php (FINAL JALUR MUTLAK DAN FUNGSI)

// 1. Koneksi dan Konfigurasi
@include '../hms_aplikasi/koneksi.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$error_redirect = 'index.php'; 

// --- KOREKSI JALUR REDIRECT KE JALUR MUTLAK/ABSOLUT ---
// Target: http://localhost/hms_project/hms_aplikasi/pages/reservasi/daftar_reservasi.php
$success_redirect = '/hms_project/hms_aplikasi/pages/reservasi/daftar_reservasi.php'; 
// -----------------------------------------------------------

// Cek koneksi
if (!isset($koneksi) || !$koneksi) {
    $_SESSION['pesan_booking'] = "Koneksi database gagal. Silakan hubungi admin.";
    $_SESSION['pesan_booking_tipe'] = 'error';
    header("Location: {$error_redirect}");
    exit;
}

// Cek apakah request menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['pesan_booking'] = "Akses tidak valid.";
    $_SESSION['pesan_booking_tipe'] = 'error';
    header("Location: {$error_redirect}"); 
    exit;
}

// ----------------------------------------------------
// 1. Ambil & Sanitasi Data Input (Disesuaikan dengan Struktur DB 'tamu' & 'booking')
// ----------------------------------------------------
$nama_lengkap = $koneksi->real_escape_string(trim($_POST['nama_lengkap'] ?? ''));
$email = $koneksi->real_escape_string(trim($_POST['email'] ?? ''));

$telepon = $koneksi->real_escape_string(trim($_POST['no_hp'] ?? '')); 
$id_card = $koneksi->real_escape_string(trim($_POST['no_identitas'] ?? '')); 
$alamat = $koneksi->real_escape_string(trim($_POST['alamat'] ?? ''));

$tgl_check_in = $_POST['tgl_check_in'] ?? null;
$tgl_check_out = $_POST['tgl_check_out'] ?? null;
$id_tipe_kamar = (int)($_POST['id_tipe_kamar'] ?? 0);
$jumlah_kamar = (int)($_POST['jumlah_kamar'] ?? 0);
$total_harga = (float)($_POST['total_harga'] ?? 0.00); 

// Hitung Lama Menginap (untuk dimasukkan ke tabel booking)
$durasi = 0;
if ($tgl_check_in && $tgl_check_out) {
    $date_ci = new DateTime($tgl_check_in);
    $date_co = new DateTime($tgl_check_out);
    $interval = $date_ci->diff($date_co);
    $durasi = $interval->days;
}

// Data default untuk tabel 'booking'
$status_booking = 'Pending';
$subtotal = $total_harga; 
$ppn_amount = 0.00; 
$jumlah_tamu = (int)($jumlah_kamar ?? 1) * 2; 
$id_user_admin = 1; 
$catatan_booking = "Online Booking via Website"; 

// Validasi wajib (minimal)
if (empty($nama_lengkap) || empty($email) || empty($tgl_check_in) || empty($tgl_check_out) || $id_tipe_kamar <= 0 || $jumlah_kamar <= 0 || $total_harga <= 0) {
    $_SESSION['pesan_booking'] = "Data pemesanan tidak lengkap/invalid. Pastikan semua kolom wajib diisi dan total harga lebih dari nol.";
    $_SESSION['pesan_booking_tipe'] = 'error';
    header("Location: {$error_redirect}");
    exit;
}
if ($durasi <= 0) {
     $_SESSION['pesan_booking'] = "Tanggal check-out harus setelah tanggal check-in.";
    $_SESSION['pesan_booking_tipe'] = 'error';
    header("Location: {$error_redirect}");
    exit;
}

// ----------------------------------------------------
// 2. LOGIKA TRANSAKSI UTAMA
// ----------------------------------------------------
$koneksi->begin_transaction();
$msg = "Pemesanan Anda berhasil!";

try {
    // A. Simpan Data Tamu
    $id_tamu = 0;
    if ($stmt_check = $koneksi->prepare("SELECT id_tamu FROM tamu WHERE email = ? OR id_card = ? LIMIT 1")) {
        $stmt_check->bind_param("ss", $email, $id_card);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();
        
        if ($res_check->num_rows > 0) {
            $tamu_existing = $res_check->fetch_assoc();
            $id_tamu = $tamu_existing['id_tamu'];
        }
        $stmt_check->close();
    } else {
        throw new Exception("SQL Error (Check Tamu): " . $koneksi->error);
    }
    
    // Jika tamu belum ada, masukkan data baru
    if ($id_tamu === 0) {
        $sql_tamu = "INSERT INTO tamu (nama_lengkap, email, telepon, id_card, alamat) VALUES (?, ?, ?, ?, ?)";
        if ($stmt_tamu = $koneksi->prepare($sql_tamu)) {
            $stmt_tamu->bind_param("sssss", $nama_lengkap, $email, $telepon, $id_card, $alamat);
            if (!$stmt_tamu->execute()) {
                throw new Exception("Gagal menyimpan data tamu: " . $stmt_tamu->error);
            }
            $id_tamu = $koneksi->insert_id;
            $stmt_tamu->close();
        } else {
            throw new Exception("Gagal menyiapkan statement tamu: " . $koneksi->error);
        }
    }

    // B. Simpan Data Booking (Reservasi)
    $kode_booking = 'RSV' . date('Ymd') . rand(100, 999); 

    $sql_booking = "INSERT INTO booking (kode_booking, id_tamu, id_tipe_kamar, tgl_check_in, tgl_check_out, subtotal, ppn_amount, lama_menginap, jumlah_kamar, total_harga, jumlah_tamu, status_booking, tanggal_booking, catatan_booking, id_user) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)";
    
    if ($stmt_booking = $koneksi->prepare($sql_booking)) {
        $stmt_booking->bind_param("siissdidiidssi", 
            $kode_booking, $id_tamu, $id_tipe_kamar, $tgl_check_in, $tgl_check_out, 
            $subtotal, $ppn_amount, $durasi, $jumlah_kamar, $total_harga, $jumlah_tamu, 
            $status_booking, $catatan_booking, $id_user_admin
        );
        
        if (!$stmt_booking->execute()) {
            throw new Exception("Gagal menyimpan data booking: " . $stmt_booking->error);
        }
        $stmt_booking->close();
    } else {
        throw new Exception("Gagal menyiapkan statement booking: " . $koneksi->error);
    }

    // Commit transaksi jika semua berhasil
    $koneksi->commit();
    $msg = "Pemesanan Anda berhasil! Kode Booking: {$kode_booking}. Silakan cek di daftar reservasi.";

} catch (Exception $e) {
    $koneksi->rollback();
    error_log("Reservation Error: " . $e->getMessage()); 
    $msg = "Terjadi kesalahan sistem saat pemesanan. Coba lagi. (Error: " . $e->getMessage() . ")";
    
    $_SESSION['pesan_booking'] = $msg;
    $_SESSION['pesan_booking_tipe'] = 'error';
    header("Location: {$error_redirect}");
    exit;
}

// ----------------------------------------------------
// 3. Redirect ke Halaman Daftar Reservasi (SUKSES)
// ----------------------------------------------------
$msg_url = urlencode($msg); 
header("Location: {$success_redirect}?status=success&msg={$msg_url}");
exit;
?>