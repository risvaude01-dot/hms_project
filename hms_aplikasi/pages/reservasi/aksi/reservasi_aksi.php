<?php
// File: hms_aplikasi/pages/reservasi/aksi/reservasi_aksi.php
// FIX TERAKHIR: Menambahkan logika generate kode_booking (NOT NULL)

session_start();
// Pastikan path koneksi benar dan BASE_URL sudah didefinisikan
include '../../../koneksi.php'; 

// ----------------------------------------------------
// FUNGSI UNTUK GENERATE KODE BOOKING UNIK
// ----------------------------------------------------
function generateKodeBooking($koneksi) {
    $prefix = "H" . date('Ym'); // Contoh: H202511
    $kode = '';
    
    do {
        // Generate 4 digit angka acak
        $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $kode = $prefix . $random;
        
        // Cek ke database apakah kode sudah ada
        $stmt = $koneksi->prepare("SELECT kode_booking FROM booking WHERE kode_booking = ?");
        $stmt->bind_param("s", $kode);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
    } while ($result->num_rows > 0);
    
    return $kode;
}
// ----------------------------------------------------


// Cek autentikasi (sesuaikan dengan role yang diizinkan)
if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// Cek apakah data dikirim melalui POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ----------------------------------------------------
    // 1. AMBIL DATA DARI FORM (Menggunakan nama kolom yang benar)
    // ----------------------------------------------------
    
    // Data Tamu
    $nama_lengkap = $koneksi->real_escape_string($_POST['nama_lengkap'] ?? '');
    $email = $koneksi->real_escape_string($_POST['email'] ?? '');
    $telepon = $koneksi->real_escape_string($_POST['telepon'] ?? ''); 
    $alamat = $koneksi->real_escape_string($_POST['alamat'] ?? NULL);
    $id_card = $koneksi->real_escape_string($_POST['id_card'] ?? ''); 
    $is_vip = (int)($_POST['is_vip'] ?? 0); 

    // Data Reservasi
    $id_tipe_kamar = (int)($_POST['id_tipe_kamar'] ?? 0); 
    $lama_menginap = (int)($_POST['lama_menginap'] ?? 1); 
    $jumlah_kamar = (int)($_POST['jumlah_kamar'] ?? 1); 
    $id_kamar = (int)($_POST['id_kamar'] ?? 0); 
    
    $tgl_check_in = $koneksi->real_escape_string($_POST['tgl_check_in'] ?? '');
    $tgl_check_out = $koneksi->real_escape_string($_POST['tgl_check_out'] ?? '');
    
    $subtotal = (float)($_POST['subtotal'] ?? 0); 
    $ppn_amount = (float)($_POST['ppn_amount'] ?? 0); 
    $total_harga = (float)($_POST['total_harga'] ?? 0); 
    
    $jumlah_tamu = (int)($_POST['jumlah_tamu'] ?? 1); 
    
    $catatan_booking = $koneksi->real_escape_string($_POST['catatan_booking'] ?? 'Online Booking'); 
    $permintaan_khusus = $koneksi->real_escape_string($_POST['permintaan_khusus'] ?? NULL); 
    
    // Status awal
    $status_booking = 'pending'; 

    // VALIDASI FIELD WAJIB
    if (empty($nama_lengkap) || empty($id_card) || empty($tgl_check_in) || empty($tgl_check_out) || $total_harga <= 0) {
        // Pastikan variabel $id_card terisi dari form 'buat_reservasi.php'!
        $error_message = "Field wajib (Nama, ID Card, Tanggal, Harga) harus diisi. Cek juga form Anda.";
        goto error_handling;
    }
    
    // Inisialisasi ID Tamu
    $id_tamu = 0;
    
    // ----------------------------------------------------
    // 2. LOGIKA TAMU (Cek Duplikasi Email & Insert Tamu)
    // ----------------------------------------------------
    
    $stmt_check = $koneksi->prepare("SELECT id_tamu FROM tamu WHERE email = ?");
    $stmt_check->bind_param("s", $email);
    
    if (!$stmt_check->execute()) {
        $error_message = "Eksekusi cek tamu gagal: " . $stmt_check->error;
        $stmt_check->close();
        goto error_handling;
    }
    
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        $row = $result_check->fetch_assoc();
        $id_tamu = $row['id_tamu'];
        $stmt_check->close();
    } else {
        $stmt_check->close();

        // QUERY INSERT TAMU BARU 
        $stmt_tamu = $koneksi->prepare("INSERT INTO tamu (nama_lengkap, email, telepon, alamat, id_card, is_vip) VALUES (?, ?, ?, ?, ?, ?)");
        
        if (!$stmt_tamu) {
            $error_message = "Prepare insert tamu gagal: " . $koneksi->error;
            goto error_handling;
        }
        
        // Bind parameter: s, s, s, s, s, i (6 parameter)
        $stmt_tamu->bind_param("sssssi", 
            $nama_lengkap, 
            $email, 
            $telepon, 
            $alamat, 
            $id_card, 
            $is_vip
        );
        
        if ($stmt_tamu->execute()) {
            $id_tamu = $koneksi->insert_id;
            $stmt_tamu->close();
        } else {
            $error_message = "Insert tamu gagal: " . $stmt_tamu->error;
            goto error_handling;
        }
    }
    
    if ($id_tamu == 0) {
        $error_message = "Terjadi kesalahan internal: ID Tamu tidak dapat ditentukan.";
        goto error_handling;
    }


    // ----------------------------------------------------
    // 3. INSERT DATA RESERVASI (BOOKING)
    // ----------------------------------------------------
    
    // Generate Kode Booking sebelum insert
    $kode_booking = generateKodeBooking($koneksi);

    // Query sudah disinkronkan. Tambahkan kode_booking
    $stmt_reservasi = $koneksi->prepare("
        INSERT INTO booking (
            kode_booking, /* KOLOM BARU YANG DIPERLUKAN */
            id_tamu, 
            id_tipe_kamar,
            id_kamar, 
            tgl_check_in, 
            tgl_check_out, 
            subtotal, 
            ppn_amount, 
            lama_menginap,
            jumlah_kamar,
            total_harga, 
            jumlah_tamu,
            status_booking,
            tanggal_booking, 
            catatan_booking,
            permintaan_khusus
        ) VALUES (
            ?, /* TANDA TANYA BARU UNTUK KODE BOOKING */
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?
        )
    ");
    
    if (!$stmt_reservasi) {
        $error_message = "Prepare insert reservasi gagal: " . $koneksi->error;
        goto error_handling;
    }

    // Format tanggal ke format database
    $tgl_ci_db = date('Y-m-d', strtotime($tgl_check_in)); 
    $tgl_co_db = date('Y-m-d', strtotime($tgl_check_out)); 

    // Bind parameter (Total 15 parameter)
    // FIX: Tambahkan 's' di awal untuk kode_booking
    // String binding: "s iiissddiidsiss" (s, i, i, i, s, s, d, d, i, i, d, i, s, s, s)
    $stmt_reservasi->bind_param(
        "siiissddiidsiss", 
        $kode_booking,      // s (kode_booking)
        $id_tamu,           // i 
        $id_tipe_kamar,     // i 
        $id_kamar,          // i 
        $tgl_ci_db,         // s 
        $tgl_co_db,         // s 
        $subtotal,          // d 
        $ppn_amount,        // d 
        $lama_menginap,     // i 
        $jumlah_kamar,      // i 
        $total_harga,       // d 
        $jumlah_tamu,       // i 
        $status_booking,    // s 
        $catatan_booking,   // s 
        $permintaan_khusus  // s 
    );
    
    if ($stmt_reservasi->execute()) {
        $id_booking_baru = $koneksi->insert_id;
        $stmt_reservasi->close();
        
        // ----------------------------------------------------
        // 4. UPDATE STATUS KAMAR 
        // ----------------------------------------------------
        
        if ($id_kamar > 0 && ($status_booking == 'checkedin' || $status_booking == 'occupied')) {
            $stmt_kamar_update = $koneksi->prepare("UPDATE kamar SET status_kamar = 'occupied' WHERE id_kamar = ?");
            $stmt_kamar_update->bind_param("i", $id_kamar);
            $stmt_kamar_update->execute();
            $stmt_kamar_update->close();
        }

        // Redirect berhasil
        header("Location: " . BASE_URL . "pages/reservasi/daftar_reservasi.php?status=success&msg=" . urlencode("Reservasi berhasil dibuat dengan Kode: " . $kode_booking));
        exit;
        
    } else {
        $error_message = "Insert reservasi gagal: " . $stmt_reservasi->error;
        $stmt_reservasi->close();
        goto error_handling;
    }

    
} else {
    // Jika diakses tanpa POST
    $error_message = "Metode request tidak diizinkan.";
    goto error_handling;
}


// --- PENGENDALIAN ERROR ---
error_handling:
// Redirect ke halaman sebelumnya dengan pesan error
header("Location: " . BASE_URL . "pages/reservasi/buat_reservasi.php?status=error&msg=" . urlencode($error_message));
exit;

?>