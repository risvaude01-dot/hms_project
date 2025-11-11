<?php
// File: proses.php
// LOKASI: hms_project/hms_aplikasi/pages/transaksi_fasilitas/proses.php

// === Wajib: Output Buffering untuk mengatasi masalah redirect/header ===
ob_start(); 

// PERBAIKAN JALUR: Keluar dari 'transaksi_fasilitas', keluar dari 'pages', lalu ke 'koneksi.php'
include '../../koneksi.php'; 

// Pastikan koneksi berhasil
if (!$koneksi) {
    header("Location: index.php?msg=Error: Koneksi database gagal!");
    exit();
}

// Pastikan ada aksi yang dikirim
$action = isset($_POST['action']) ? $_POST['action'] : ($_GET['action'] ?? null);

if (!$action) {
    header("Location: index.php?msg=Aksi tidak valid.");
    exit();
}

// =========================================================
// PRE-PROCESSING DATA (Hanya untuk Insert/Update)
// =========================================================
if ($action == 'insert' || $action == 'update') {
    // Ambil dan konversi tipe data
    $id_transaksi = isset($_POST['id_transaksi']) ? (int)$_POST['id_transaksi'] : 0;
    
    // id_tamu harus divalidasi sebagai INT dan TIDAK BOLEH KOSONG untuk Foreign Key
    $id_tamu = (int)$_POST['id_tamu']; 
    $id_fasilitas = (int)$_POST['id_fasilitas'];
    $tgl_sewa = date('Y-m-d H:i:s', strtotime($_POST['tgl_sewa']));
    $durasi_satuan = (int)$_POST['durasi_satuan'];
    $total_harga = (float)$_POST['total_harga'];
    $status_transaksi = $_POST['status_transaksi']; // Tidak perlu mysqli_real_escape_string jika pakai prepared statement
    
    // Validasi KRUSIAL: Memastikan id_tamu tidak kosong (ini penyebab Foreign Key Error!)
    if (empty($id_tamu) || empty($id_fasilitas) || empty($tgl_sewa) || empty($durasi_satuan) || empty($total_harga) || empty($status_transaksi)) {
        header("Location: index.php?msg=Semua field harus diisi! (ID Tamu wajib ada)");
        exit();
    }

    $status_lama = '';
    if ($action == 'update' && $id_transaksi > 0) {
        // Ambil status lama SEBELUM update (tanpa transaksi, karena hanya SELECT)
        $q_old = mysqli_query($koneksi, "SELECT status_transaksi FROM transaksi_fasilitas WHERE id_transaksi='$id_transaksi'");
        if ($r_old = mysqli_fetch_assoc($q_old)) {
            $status_lama = $r_old['status_transaksi'];
        }
    }
    
    // Memulai Transaksi Database
    $koneksi->begin_transaction(); 
}

// =========================================================
// AKSI UTAMA
// =========================================================
try {
    
    if ($action == 'insert') {
        // --- LOGIKA TAMBAH DATA (CREATE) ---
        $query_transaksi = "INSERT INTO transaksi_fasilitas (id_tamu, id_fasilitas, tgl_sewa, durasi_satuan, total_harga, status_transaksi) 
                            VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $koneksi->prepare($query_transaksi);
        // Tipe: i=integer, s=string, d=double/float
        $stmt->bind_param("iisiis", $id_tamu, $id_fasilitas, $tgl_sewa, $durasi_satuan, $total_harga, $status_transaksi); 
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal menambahkan data transaksi: " . $stmt->error);
        }
        $last_id = $koneksi->insert_id;
        $stmt->close();

        // --- INTEGRASI JURNAL: Jika status langsung Paid saat INSERT ---
        if ($status_transaksi == 'Paid') {
            $keterangan = "Pendapatan Sewa Fasilitas ID: " . $last_id . " (Tamu ID: " . $id_tamu . ")";
            $query_jurnal = "INSERT INTO jurnal_umum (tanggal, id_referensi, jenis_referensi, keterangan, debit, kredit)
                             VALUES (NOW(), ?, 'Fasilitas', ?, ?, 0)";
            $stmt_jurnal = $koneksi->prepare($query_jurnal);
            // i=id_referensi, s=keterangan, d=debit
            $stmt_jurnal->bind_param("isd", $last_id, $keterangan, $total_harga);
            if (!$stmt_jurnal->execute()) {
                 throw new Exception("Gagal insert jurnal: " . $stmt_jurnal->error);
            }
            $stmt_jurnal->close();
        }

        $koneksi->commit(); // Commit jika semua sukses
        header("Location: index.php?msg=Data transaksi fasilitas baru berhasil ditambahkan!");
        
    } elseif ($action == 'update') {
        // --- LOGIKA UBAH DATA (UPDATE) ---
        $query_transaksi = "UPDATE transaksi_fasilitas SET 
                              id_tamu=?, id_fasilitas=?, tgl_sewa=?, durasi_satuan=?, total_harga=?, status_transaksi=? 
                              WHERE id_transaksi=?";
        $stmt = $koneksi->prepare($query_transaksi);
        $stmt->bind_param("iisiisi", $id_tamu, $id_fasilitas, $tgl_sewa, $durasi_satuan, $total_harga, $status_transaksi, $id_transaksi);
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal mengupdate data transaksi: " . $stmt->error);
        }
        $stmt->close();
        
        // --- INTEGRASI JURNAL: Jika status berubah dari NON-PAID ke PAID ---
        if ($status_transaksi == 'Paid' && $status_lama != 'Paid') {
            // Hapus jurnal lama (jika ada)
            $koneksi->query("DELETE FROM jurnal_umum WHERE id_referensi='$id_transaksi' AND jenis_referensi='Fasilitas'");
            
            // Buat jurnal baru
            $keterangan = "Pendapatan Sewa Fasilitas ID: " . $id_transaksi . " (Tamu ID: " . $id_tamu . ")";
            $query_jurnal = "INSERT INTO jurnal_umum (tanggal, id_referensi, jenis_referensi, keterangan, debit, kredit)
                             VALUES (NOW(), ?, 'Fasilitas', ?, ?, 0)";
            $stmt_jurnal = $koneksi->prepare($query_jurnal);
            $stmt_jurnal->bind_param("isd", $id_transaksi, $keterangan, $total_harga);
            
            if (!$stmt_jurnal->execute()) {
                throw new Exception("Gagal insert jurnal pada update: " . $stmt_jurnal->error);
            }
            $stmt_jurnal->close();
        }
        // Opsional: Hapus jurnal jika status diubah dari Paid ke Cancelled/Pending
        else if ($status_transaksi != 'Paid' && $status_lama == 'Paid') {
            $koneksi->query("DELETE FROM jurnal_umum WHERE id_referensi='$id_transaksi' AND jenis_referensi='Fasilitas'");
        }

        $koneksi->commit(); // Commit jika semua sukses
        header("Location: index.php?msg=Data transaksi fasilitas ID $id_transaksi berhasil diupdate!");
        
    } elseif ($action == 'delete') {
        // --- LOGIKA HAPUS DATA (DELETE) ---
        $id_transaksi = (int)$_GET['id'];
        
        $koneksi->begin_transaction(); // Mulai transaksi untuk DELETE
        
        // Hapus jurnal yang berkaitan dengan transaksi ini
        $query_delete_jurnal = "DELETE FROM jurnal_umum WHERE id_referensi=? AND jenis_referensi='Fasilitas'";
        $stmt_jurnal = $koneksi->prepare($query_delete_jurnal);
        $stmt_jurnal->bind_param("i", $id_transaksi);
        if (!$stmt_jurnal->execute()) {
            throw new Exception("Gagal menghapus jurnal: " . $stmt_jurnal->error);
        }
        $stmt_jurnal->close();
        
        // Hapus transaksi fasilitas
        $query_delete = "DELETE FROM transaksi_fasilitas WHERE id_transaksi=?";
        $stmt = $koneksi->prepare($query_delete);
        $stmt->bind_param("i", $id_transaksi);
        if (!$stmt->execute()) {
            throw new Exception("Gagal menghapus data transaksi: " . $stmt->error);
        }
        $stmt->close();
        
        $koneksi->commit(); // Commit jika semua sukses
        header("Location: index.php?msg=Data transaksi fasilitas ID $id_transaksi berhasil dihapus!");

    } else {
        header("Location: index.php?msg=Aksi tidak dikenali.");
    }

} catch (Exception $e) {
    // Rollback jika terjadi kesalahan di blok try
    if (isset($koneksi) && $koneksi->in_transaction) {
        $koneksi->rollback();
    }
    error_log("Fasilitas Aksi Error: " . $e->getMessage());
    header("Location: index.php?msg=Gagal memproses data: " . $e->getMessage());
}

mysqli_close($koneksi);
ob_end_flush();
?>