<?php
// hash_generator.php - HANYA UNTUK MEMBUAT HASH PASSWORD

$password_plain = 'password123'; // 🚨 GANTI DENGAN PASSWORD YANG INGIN LO PAKAI
$password_hash = password_hash($password_plain, PASSWORD_DEFAULT);

echo "<h2>Password Plain: " . $password_plain . "</h2>";
echo "<h2>Password HASH Baru Anda:</h2>";
echo "<textarea rows='3' cols='80'>" . $password_hash . "</textarea>";
?>