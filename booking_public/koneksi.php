<?php
// koneksi.php (FILE UTAMA DI hms_project/)

// ----------------------------------------------------
// KONFIGURASI DATABASE
// ----------------------------------------------------
$host = "localhost";
$user = "root";     
$pass = "";         
$db = "db_hms";     // Database Utama Lu

$koneksi = new mysqli($host, $user, $pass, $db);

if ($koneksi->connect_error) {
    die("Koneksi ke database GAGAL: " . $koneksi->connect_error);
}

// ----------------------------------------------------
// KONFIGURASI BASE_URL (URL UTAMA PROYEK)
// URL root project (misalnya: http://localhost/hms_project/)
// ----------------------------------------------------
define('BASE_URL_ROOT', 'http://localhost/hms_project/'); 
?>