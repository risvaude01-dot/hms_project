<?php
// File: hms_aplikasi/pages/karyawan/aksi/karyawan_aksi.php
session_start();
include '../../../koneksi.php'; 
// Pastikan path ke koneksi.php sudah benar (naik tiga tingkat)

// Cek sesi login dan hak akses
if (!isset($_SESSION['jabatan']) || ($_SESSION['jabatan'] !== 'admin' && $_SESSION['jabatan'] !== 'manajer')) {
    $_SESSION['pesan'] = ['danger', 'Akses ditolak! Anda tidak memiliki izin untuk mengelola data karyawan.'];
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

// Tangkap aksi dari URL
$action = $_GET['action'] ?? '';
$redirect_to = '../daftar_karyawan.php';

switch ($action) {
    case 'add':
        // =======================================================
        // TAMBAH KARYAWAN BARU
        // =======================================================
        
        // Ambil data dari form
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $jabatan = $_POST['jabatan'] ?? '';
        $telepon = trim($_POST['telepon'] ?? '');

        // Validasi
        if (empty($nama_lengkap) || empty($email) || empty($password) || empty($jabatan)) {
            $_SESSION['pesan'] = ['danger', 'Semua kolom wajib (*) harus diisi.'];
            header("Location: ../tambah_karyawan.php"); 
            exit;
        }

        // Hash password sebelum disimpan (Wajib!)
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Siapkan query INSERT
        $sql = "INSERT INTO karyawan (nama_lengkap, email, password, jabatan, telepon) VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $koneksi->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("sssss", $nama_lengkap, $email, $hashed_password, $jabatan, $telepon);
            
            if ($stmt->execute()) {
                $_SESSION['pesan'] = ['success', 'Data Karyawan **' . htmlspecialchars($nama_lengkap) . '** berhasil ditambahkan.'];
            } else {
                // Cek jika error karena email duplikat (asumsi 'email' adalah UNIQUE)
                if ($koneksi->errno == 1062) {
                    $_SESSION['pesan'] = ['danger', 'Gagal: Email **' . htmlspecialchars($email) . '** sudah digunakan oleh karyawan lain.'];
                } else {
                    $_SESSION['pesan'] = ['danger', 'Gagal menambahkan data karyawan. Error: ' . $stmt->error];
                }
            }
            $stmt->close();
        } else {
            $_SESSION['pesan'] = ['danger', 'Gagal menyiapkan query: ' . $koneksi->error];
        }

        break;

    case 'edit':
        // =======================================================
        // UPDATE KARYAWAN
        // =======================================================
        $id_karyawan = $_POST['id_karyawan'] ?? 0;
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? ''; // Hanya diisi jika ingin diganti
        $jabatan = $_POST['jabatan'] ?? '';
        $telepon = trim($_POST['telepon'] ?? '');

        if (empty($id_karyawan) || empty($nama_lengkap) || empty($email) || empty($jabatan)) {
            $_SESSION['pesan'] = ['danger', 'ID atau kolom wajib (*) tidak valid.'];
            header("Location: ../edit_karyawan.php?id=" . $id_karyawan); 
            exit;
        }

        $sql_update = "UPDATE karyawan SET nama_lengkap=?, email=?, jabatan=?, telepon=?";
        $params = [$nama_lengkap, $email, $jabatan, $telepon];
        $types = "ssss";

        // Tambahkan password jika diisi
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql_update .= ", password=?";
            $params[] = $hashed_password;
            $types .= "s";
        }

        $sql_update .= " WHERE id_karyawan=?";
        $params[] = $id_karyawan;
        $types .= "i";

        $stmt = $koneksi->prepare($sql_update);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $_SESSION['pesan'] = ['success', 'Data Karyawan **' . htmlspecialchars($nama_lengkap) . '** berhasil diperbarui.'];
            } else {
                 if ($koneksi->errno == 1062) {
                    $_SESSION['pesan'] = ['danger', 'Gagal: Email **' . htmlspecialchars($email) . '** sudah digunakan oleh karyawan lain.'];
                } else {
                    $_SESSION['pesan'] = ['danger', 'Gagal memperbarui data karyawan. Error: ' . $stmt->error];
                }
            }
            $stmt->close();
        } else {
            $_SESSION['pesan'] = ['danger', 'Gagal menyiapkan query update: ' . $koneksi->error];
        }
        
        $redirect_to = '../edit_karyawan.php?id=' . $id_karyawan; // Arahkan kembali ke halaman edit

        break;

    case 'delete':
        // =======================================================
        // HAPUS KARYAWAN
        // =======================================================
        $id_karyawan = $_GET['id'] ?? 0;

        if ($id_karyawan == $_SESSION['id_karyawan']) {
            $_SESSION['pesan'] = ['danger', 'Anda tidak dapat menghapus akun Anda sendiri saat sedang login.'];
            break;
        }

        if (empty($id_karyawan)) {
            $_SESSION['pesan'] = ['danger', 'ID Karyawan tidak valid untuk dihapus.'];
            break;
        }

        $sql = "DELETE FROM karyawan WHERE id_karyawan = ?";
        $stmt = $koneksi->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("i", $id_karyawan);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['pesan'] = ['success', 'Data Karyawan berhasil dihapus.'];
                } else {
                    $_SESSION['pesan'] = ['warning', 'Data Karyawan tidak ditemukan.'];
                }
            } else {
                $_SESSION['pesan'] = ['danger', 'Gagal menghapus data karyawan. Error: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $_SESSION['pesan'] = ['danger', 'Gagal menyiapkan query delete: ' . $koneksi->error];
        }
        
        break;

    default:
        $_SESSION['pesan'] = ['danger', 'Aksi tidak dikenal.'];
        break;
}

$koneksi->close();

// Redirect kembali ke daftar karyawan
header("Location: " . $redirect_to);
exit;
?>