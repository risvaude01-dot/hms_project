<?php
// ajax/get_tamu.php (Mencari data tamu berdasarkan ID Card)

include '../koneksi.php';

header('Content-Type: application/json');

if (!isset($_GET['id_card']) || empty($_GET['id_card'])) {
    echo json_encode(['success' => false, 'message' => 'ID Card tidak valid.']);
    exit;
}

$id_card = $_GET['id_card'];

$query = "SELECT nama_lengkap, email, telepon FROM tamu WHERE id_card = ?";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("s", $id_card);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Tamu tidak ditemukan.']);
}

$koneksi->close();
?>