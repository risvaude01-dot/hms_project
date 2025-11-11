<?php
// aksi/booking_tamu_aksi.php

session_start();
include '../koneksi.php'; 

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "booking_tamu.php");
    exit;
}

// Ambil data dari form
$tgl_in = $_POST['tgl_check_in'];
$tgl_out = $_POST['tgl_check_out'];
$id_tipe_kamar = (int)$_POST['id_tipe_kamar'];
$jumlah_tamu = (int)$_POST['jumlah_tamu'];
$nama = $_POST['nama_lengkap'];
$email = $_POST['email'];
$no_telp = $_POST['no_telp'];

// Ambil Harga Per Malam dari Tipe Kamar
$q_harga = $koneksi->prepare("SELECT harga_per_malam FROM tipe_kamar WHERE id_tipe = ?");
$q_harga->bind_param("i", $id_tipe_kamar);
$q_harga->execute();
$harga_malam = $q_harga->get_result()->fetch_assoc()['harga_per_malam'] ?? 0;
$q_harga->close();

if ($harga_malam == 0) {
    $_SESSION['pesan_booking'] = '❌ Gagal: Tipe kamar tidak valid.';
    header("Location: " . BASE_URL . "booking_tamu.php#book-now");
    exit;
}

// Hitung Durasi Malam
$datetime1 = new DateTime($tgl_in);
$datetime2 = new DateTime($tgl_out);
$interval = $datetime1->diff($datetime2);
$durasi_malam = $interval->days;

$total_harga_sementara = $harga_malam * $durasi_malam;

// ----------------------------------------------------
// 1. CEK/INSERT TAMU
// ----------------------------------------------------
// Cek apakah tamu sudah ada berdasarkan email
$q_tamu_check = $koneksi->prepare("SELECT id_tamu FROM tamu WHERE email = ?");
$q_tamu_check->bind_param("s", $email);
$q_tamu_check->execute();
$res_tamu = $q_tamu_check->get_result();

if ($res_tamu->num_rows > 0) {
    $id_tamu = $res_tamu->fetch_assoc()['id_tamu'];
} else {
    // Tamu baru, insert data
    $q_tamu_insert = $koneksi->prepare("INSERT INTO tamu (nama_lengkap, no_telp, email) VALUES (?, ?, ?)");
    $q_tamu_insert->bind_param("sss", $nama, $no_telp, $email);
    $q_tamu_insert->execute();
    $id_tamu = $koneksi->insert_id;
    $q_tamu_insert->close();
}
$q_tamu_check->close();


// ----------------------------------------------------
// 2. INSERT RESERVASI
// ----------------------------------------------------
// Catatan: id_kamar diisi 0/NULL dulu, diisi Resepsionis saat alokasi
$status = 'Pending';
$q_reservasi_insert = $koneksi->prepare("
    INSERT INTO reservasi (id_tamu, id_kamar, tgl_reservasi, tgl_check_in, tgl_check_out, jumlah_tamu, total_harga, status_reservasi)
    VALUES (?, 0, NOW(), ?, ?, ?, ?, ?)
");

// Asumsi: id_kamar = 0, tgl_reservasi = NOW()
$q_reservasi_insert->bind_param("issdis", $id_tamu, $tgl_in, $tgl_out, $jumlah_tamu, $total_harga_sementara, $status);

if ($q_reservasi_insert->execute()) {
    $id_res = $koneksi->insert_id;
    $_SESSION['pesan_booking'] = "✅ Sukses! Booking Anda dengan ID **#{$id_res}** berhasil dicatat. Silakan tunggu konfirmasi dari Resepsionis kami.";
} else {
    $_SESSION['pesan_booking'] = '❌ Gagal mencatat reservasi. Mohon coba lagi.';
}

$q_reservasi_insert->close();
header("Location: " . BASE_URL . "booking_tamu.php#book-now");
exit;
?>