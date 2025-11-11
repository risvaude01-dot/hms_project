<?php
// File: hms_aplikasi/pages/reservasi/aksi/reservasi_tambah_aksi.php
// FIX: Memastikan variabel aman, insert berhasil, dan redirect ke daftar_reservasi.php.

session_start();
// Path ke koneksi.php sudah benar jika ditaruh di folder 'aksi'
include '../../../koneksi.php'; 

// Cek hak akses dan session
if (!isset($_SESSION['jabatan']) || ($_SESSION['jabatan'] != 'Resepsionis' && $_SESSION['jabatan'] != 'Admin')) {
    $_SESSION['pesan'] = ['danger', 'Anda tidak memiliki akses ke halaman ini.'];
    // Jika session hilang, redirect ke login
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// ----------------------------------------------------
// 1. AMBIL DATA FORM & INISIALISASI VARIABEL
// ----------------------------------------------------

// Data Tamu
$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? NULL);
$telepon = trim($_POST['telepon'] ?? NULL);
$alamat = trim($_POST['alamat'] ?? NULL);
$id_card = trim($_POST['identitas_nomor'] ?? ''); 
$is_vip = 0; // Default: Bukan VIP 

// Data Reservasi
$tgl_check_in = $_POST['tgl_check_in'] ?? '';
$tgl_check_out = $_POST['tgl_check_out'] ?? '';
$id_tipe_kamar = $_POST['id_tipe_kamar'] ?? NULL; 
$jumlah_kamar = $_POST['jumlah_kamar'] ?? 1;

// PENTING: Ambil total harga dari hidden input
$total_harga = floatval($_POST['total_harga'] ?? 0); 

$tanggal_booking = date("Y-m-d H:i:s");
$status_booking = 'pending'; 

// Cek kelengkapan data wajib
if (empty($nama_lengkap) || empty($id_card) || empty($tgl_check_in) || empty($tgl_check_out) || empty($id_tipe_kamar)) {
    $_SESSION['pesan'] = ['warning', 'Data wajib harus diisi.'];
    header("Location: " . BASE_URL . "pages/reservasi/tambah_reservasi.php");
    exit;
}

// ----------------------------------------------------
// 2. CEK & TAMBAH DATA TAMU 
// ----------------------------------------------------
$stmt_check = $koneksi->prepare("SELECT id_tamu FROM tamu WHERE id_card = ?");
$stmt_check->bind_param("s", $id_card);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

$id_tamu = NULL;

if ($result_check->num_rows > 0) {
    // Tamu Ditemukan (Existing Guest) - Update data
    $row = $result_check->fetch_assoc();
    $id_tamu = $row['id_tamu'];
    $stmt_update = $koneksi->prepare("UPDATE tamu SET nama_lengkap=?, email=?, telepon=?, alamat=?, is_vip=? WHERE id_tamu=?");
    $stmt_update->bind_param("ssssii", $nama_lengkap, $email, $telepon, $alamat, $is_vip, $id_tamu);
    $stmt_update->execute();
    $stmt_update->close();
    
} else {
    // Tamu Baru (New Guest) - Insert data
    $stmt_tamu = $koneksi->prepare("
        INSERT INTO tamu 
        (nama_lengkap, email, telepon, alamat, id_card, is_vip) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    if (!$stmt_tamu) {
        $_SESSION['pesan'] = ['danger', 'Gagal prepare query tamu: ' . $koneksi->error];
        header("Location: " . BASE_URL . "pages/reservasi/tambah_reservasi.php");
        exit;
    }
    
    $stmt_tamu->bind_param("sssssi", $nama_lengkap, $email, $telepon, $alamat, $id_card, $is_vip); 

    if (!$stmt_tamu->execute()) {
        $_SESSION['pesan'] = ['danger', 'Gagal menyimpan data tamu: ' . $stmt_tamu->error];
        header("Location: " . BASE_URL . "pages/reservasi/tambah_reservasi.php");
        exit;
    }

    $id_tamu = $koneksi->insert_id;
    $stmt_tamu->close();
}

$stmt_check->close();

// ----------------------------------------------------
// 3. TAMBAH DATA RESERVASI (BOOKING)
// ----------------------------------------------------

$stmt_booking = $koneksi->prepare("
    INSERT INTO booking 
    (id_tamu, tgl_check_in, tgl_check_out, id_tipe_kamar, jumlah_kamar, total_harga, tanggal_booking, status_booking) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

// Tipe data: i s s i i d s 
$stmt_booking->bind_param("issiisds", 
    $id_tamu, 
    $tgl_check_in, 
    $tgl_check_out, 
    $id_tipe_kamar, 
    $jumlah_kamar, 
    $total_harga, 
    $tanggal_booking, 
    $status_booking
);

if ($stmt_booking->execute()) {
    $new_booking_id = $koneksi->insert_id;
    
    // MENYIMPAN PESAN SUKSES DI SESSION
    $_SESSION['pesan'] = ['success', 'Reservasi berhasil ditambahkan dengan ID Booking: **#' . $new_booking_id . '**.<br>Silakan cek di bawah ini untuk Alokasi Kamar.'];
    
    // REDIRECT KE DAFTAR RESERVASI PENDING (INI PENTING!)
    header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php?status=pending"); 
    exit; // Pastikan exit dipanggil setelah header

} else {
    // Pesan error jika INSERT booking gagal
    $_SESSION['pesan'] = ['danger', 'Gagal menyimpan data reservasi. Error SQL: ' . $stmt_booking->error];
    header("Location: " . BASE_URL . "pages/reservasi/tambah_reservasi.php");
    exit;
}

$stmt_booking->close();
$koneksi->close();

?>