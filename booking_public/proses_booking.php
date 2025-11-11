<?php
// File: hms_project/booking_public/proses_booking.php
// VERSI FINAL DENGAN FIX NAMA KOLOM 'TELEPON'

session_start();
// Path: hms_project/booking_public/proses_booking.php
@include '../hms_aplikasi/koneksi.php'; 

// --- FUNGSI BANTUAN UNTUK REDIRECT ---
function redirect_with_error($message) {
    $_SESSION['pesan_booking'] = "Error: " . $message;
    $_SESSION['pesan_booking_tipe'] = "error";
    header('Location: index.php#book-now');
    exit;
}
function redirect_with_success($message) {
    $_SESSION['pesan_booking'] = "Sukses: " . $message;
    $_SESSION['pesan_booking_tipe'] = "success";
    header('Location: index.php#book-now');
    exit;
}
// --- AKHIR FUNGSI BANTUAN ---


if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    redirect_with_error("Aksi tidak valid.");
}

if (!isset($koneksi) || !$koneksi) {
    redirect_with_error("Koneksi ke database gagal. Silakan coba lagi nanti.");
}

// 3. Validasi Input Dasar (Input Wajib)
// Ganti 'no_hp' menjadi 'telepon' sesuai nama field di form index.php
$required_fields = [
    'id_tipe' => 'Tipe Kamar',
    'tgl_check_in' => 'Tanggal Check-in',
    'tgl_check_out' => 'Tanggal Check-out',
    'jumlah_kamar' => 'Jumlah Kamar',
    'jumlah_tamu' => 'Jumlah Tamu',
    'nama_pemesan' => 'Nama Lengkap',
    'email' => 'Email',           
    'telepon' => 'Nomor Telepon' // <<-- DISESUAIKAN DENGAN NAMA FIELD INPUT DI FORM
];

foreach ($required_fields as $field => $label) {
    if (empty($_POST[$field])) {
        if (in_array($field, ['id_tipe', 'tgl_check_in', 'tgl_check_out'])) {
            redirect_with_error("Harap lengkapi semua tanggal check-in, check-out, dan tipe kamar.");
        } else {
            redirect_with_error("Harap lengkapi '$label'. Kolom ini tidak boleh kosong.");
        }
    }
}

// 4. Ambil & Bersihkan Data (Sanitize)
$id_tipe = (int)$_POST['id_tipe'];
$tgl_check_in_str = $_POST['tgl_check_in'];
$tgl_check_out_str = $_POST['tgl_check_out'];
$jumlah_kamar = (int)$_POST['jumlah_kamar'];
$jumlah_tamu = (int)$_POST['jumlah_tamu'];
$nama_pemesan = $koneksi->real_escape_string($_POST['nama_pemesan']);
$email = $koneksi->real_escape_string($_POST['email']);
$telepon = $koneksi->real_escape_string($_POST['telepon']); // <<-- GANTI DARI NO_HP KE TELEPON
$layanan_tambahan = $_POST['layanan_tambahan'] ?? []; 

// 5. Validasi Logika Tanggal
$date_check_in = new DateTime($tgl_check_in_str);
$date_check_out = new DateTime($tgl_check_out_str);
$today = new DateTime(date('Y-m-d'));

if ($date_check_in < $today) {
    redirect_with_error("Tanggal check-in tidak boleh kurang dari hari ini.");
}
if ($date_check_out <= $date_check_in) {
    redirect_with_error("Tanggal check-out harus setidaknya satu hari setelah tanggal check-in.");
}
$durasi_interval = $date_check_in->diff($date_check_out);
$durasi_malam = $durasi_interval->days;

if ($durasi_malam <= 0) {
     redirect_with_error("Durasi menginap minimal 1 malam.");
}

// --- MULAI LOGIKA INSERT DATABASE ---

$koneksi->begin_transaction();

try {
    // 1. Ambil Harga Kamar & Layanan
    $harga_kamar_per_malam = 0;
    $stmt_harga_kamar = $koneksi->prepare("SELECT harga_per_malam FROM tipe_kamar WHERE id_tipe = ?");
    $stmt_harga_kamar->bind_param("i", $id_tipe);
    $stmt_harga_kamar->execute();
    $result_harga = $stmt_harga_kamar->get_result();
    if ($row_harga = $result_harga->fetch_assoc()) {
        $harga_kamar_per_malam = (float)$row_harga['harga_per_malam'];
    }
    $stmt_harga_kamar->close();
    if ($harga_kamar_per_malam == 0) {
        throw new Exception("Tipe kamar tidak valid.");
    }

    $total_harga_layanan = 0;
    if (!empty($layanan_tambahan)) {
        $placeholders = implode(',', array_fill(0, count($layanan_tambahan), '?'));
        $types = str_repeat('i', count($layanan_tambahan));
        
        $stmt_harga_layanan = $koneksi->prepare("SELECT SUM(harga_layanan) AS total FROM layanan WHERE id_layanan IN ($placeholders)");
        $stmt_harga_layanan->bind_param($types, ...$layanan_tambahan);
        $stmt_harga_layanan->execute();
        $result_layanan = $stmt_harga_layanan->get_result();
        if ($row_layanan = $result_layanan->fetch_assoc()) {
            $total_harga_layanan = (float)$row_layanan['total'];
        }
        $stmt_harga_layanan->close();
    }

    // 2. Hitung Total Harga
    $total_harga_kamar = $harga_kamar_per_malam * $durasi_malam * $jumlah_kamar;
    $grand_total = $total_harga_kamar + $total_harga_layanan;
    
    // 3. Insert/Update Data Tamu
    $id_tamu = null;
    $stmt_cek_tamu = $koneksi->prepare("SELECT id_tamu FROM tamu WHERE email = ?");
    $stmt_cek_tamu->bind_param("s", $email);
    $stmt_cek_tamu->execute();
    $result_tamu = $stmt_cek_tamu->get_result();
    if ($tamu_exist = $result_tamu->fetch_assoc()) {
        $id_tamu = $tamu_exist['id_tamu'];
        // UPDATE: Ganti kolom 'no_hp' menjadi 'telepon'
        $stmt_update_tamu = $koneksi->prepare("UPDATE tamu SET nama_lengkap = ?, telepon = ? WHERE id_tamu = ?");
        $stmt_update_tamu->bind_param("ssi", $nama_pemesan, $telepon, $id_tamu); // <<-- GANTI DARI NO_HP KE TELEPON
        $stmt_update_tamu->execute();
        $stmt_update_tamu->close();
    } else {
        // INSERT: Ganti kolom 'no_hp' menjadi 'telepon'
        $stmt_insert_tamu = $koneksi->prepare("INSERT INTO tamu (nama_lengkap, email, telepon) VALUES (?, ?, ?)");
        $stmt_insert_tamu->bind_param("sss", $nama_pemesan, $email, $telepon); // <<-- GANTI DARI NO_HP KE TELEPON
        $stmt_insert_tamu->execute();
        $id_tamu = $koneksi->insert_id; 
        $stmt_insert_tamu->close();
    }
    $stmt_cek_tamu->close();

    if (!$id_tamu) {
        throw new Exception("Gagal memproses data tamu.");
    }

    // 4. Insert Data Booking (Tidak ada perubahan di sini)
    $status_booking = 'pending'; 
    $tanggal_booking = date('Y-m-d H:i:s');
    
    $stmt_booking = $koneksi->prepare(
        "INSERT INTO booking (id_tamu, id_tipe_kamar, tgl_check_in, tgl_check_out, jumlah_kamar, jumlah_tamu, total_harga, status_booking, tanggal_booking) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt_booking->bind_param(
        "iisssisss", 
        $id_tamu, $id_tipe, $tgl_check_in_str, $tgl_check_out_str, $jumlah_kamar, $jumlah_tamu, $grand_total, $status_booking, $tanggal_booking
    );
    $stmt_booking->execute();
    $id_booking_baru = $koneksi->insert_id; 
    $stmt_booking->close();

    if (!$id_booking_baru) {
        throw new Exception("Gagal menyimpan data booking utama.");
    }

    // 5. Insert Layanan Tambahan (jika ada)
    if (!empty($layanan_tambahan)) {
        $stmt_layanan = $koneksi->prepare("INSERT INTO layanan_reservasi (id_reservasi, id_layanan) VALUES (?, ?)");
        foreach ($layanan_tambahan as $id_layanan) {
            $id_layanan_int = (int)$id_layanan;
            $stmt_layanan->bind_param("ii", $id_booking_baru, $id_layanan_int);
            $stmt_layanan->execute();
        }
        $stmt_layanan->close();
    }

    // 6. Commit
    $koneksi->commit();
    
    // Redirect Sukses
    redirect_with_success("Reservasi Anda (ID: #$id_booking_baru) telah diterima! Silakan tunggu konfirmasi kami.");

} catch (Exception $e) {
    // 7. Rollback
    $koneksi->rollback();
    redirect_with_error("Terjadi kesalahan sistem: " . $e->getMessage());
}

if (isset($koneksi) && $koneksi) {
    $koneksi->close();
}
?>