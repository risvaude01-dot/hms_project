<?php
// File: hms_aplikasi/koneksi.php

// Pastikan tidak ada spasi di baris ini

$host = "localhost";
$user = "root"; // Sesuai dengan username DB Anda (default XAMPP)
$password = ""; // Sesuai dengan password DB Anda (default XAMPP)
$database = "db_hms"; // <-- NAMA DATABASE YANG BENAR!

// Baris 10: Koneksi ke database
$koneksi = new mysqli($host, $user, $password, $database);

if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Definisikan BASE_URL (penting untuk redirect)
define('BASE_URL', '/hms_project/hms_aplikasi/'); // Menggunakan relative path
// JANGAN gunakan tag penutup ?> di file ini untuk menghindari masalah session/header.