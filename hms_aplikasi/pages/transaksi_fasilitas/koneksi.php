<?php
// File: koneksi.php
// LOKASI ASUMSI: hms_project/hms_aplikasi/includes/koneksi.php

$host = "localhost"; 
$user = "root";      // Ganti jika username database Anda berbeda
$pass = "";          // Ganti jika ada password
$db = "db_hms";      // Pastikan nama database ini benar

$koneksi = mysqli_connect($host, $user, $pass, $db);

// Jika koneksi gagal, hentikan eksekusi dan berikan pesan error eksplisit
if (mysqli_connect_errno()){
	// Menggunakan die() agar file PHP lain tidak menjalankan query tanpa koneksi
	die("Koneksi database GAGAL: " . mysqli_connect_error());
}
?>