<?php
// pages/reservasi/catat_layanan.php (Pencatatan Layanan Tambahan ke Reservasi)

session_start();
include '../../koneksi.php'; 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$message = '';
$message_type = '';

// Format Rupiah
function formatRupiah($angka){
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// --- LOGIKA POST (TAMBAH TRANSAKSI LAYANAN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['catat_layanan'])) {
    $id_reservasi = (int)$_POST['id_reservasi'];
    $id_layanan = (int)$_POST['id_layanan'];
    $jumlah = (int)$_POST['jumlah'];
    $tanggal_transaksi = date('Y-m-d');

    if ($jumlah <= 0) {
        $message = "Jumlah harus minimal 1.";
        $message_type = 'error';
    } else {
        // 1. Ambil Harga Layanan dari tabel 'layanan'
        $stmt_harga = $koneksi->prepare("SELECT harga_layanan FROM layanan WHERE id_layanan = ?");
        $stmt_harga->bind_param("i", $id_layanan);
        $stmt_harga->execute();
        $result_harga = $stmt_harga->get_result();
        
        if ($result_harga->num_rows == 0) {
            $message = "Layanan tidak valid.";
            $message_type = 'error';
        } else {
            $harga_layanan = $result_harga->fetch_assoc()['harga_layanan'];
            $subtotal_layanan = $harga_layanan * $jumlah;
            
            $koneksi->begin_transaction();
            try {
                // 2. Simpan Transaksi Layanan
                $query_insert = "
                    INSERT INTO transaksi_layanan 
                    (id_reservasi, id_layanan, tanggal_transaksi, jumlah, harga_saat_transaksi, subtotal_layanan) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ";
                $stmt_insert = $koneksi->prepare($query_insert);
                $stmt_insert->bind_param("iisidd", 
                    $id_reservasi, $id_layanan, $tanggal_transaksi, $jumlah, $harga_layanan, $subtotal_layanan
                );
                
                if (!$stmt_insert->execute()) {
                    throw new Exception("Gagal menyimpan transaksi layanan.");
                }

                // 3. Update total harga di tabel 'reservasi'
                // Hanya tambahkan total layanan ke total_harga reservasi
                $query_update_total = "UPDATE reservasi SET total_harga = total_harga + ? WHERE id_reservasi = ?";
                $stmt_update_total = $koneksi->prepare($query_update_total);
                $stmt_update_total->bind_param("di", $subtotal_layanan, $id_reservasi);
                
                if (!$stmt_update_total->execute()) {
                    throw new Exception("Gagal mengupdate total harga reservasi.");
                }

                $koneksi->commit();
                $message = "Transaksi layanan berhasil dicatat! Biaya **" . formatRupiah($subtotal_layanan) . "** sudah ditambahkan ke tagihan.";
                $message_type = 'success';
                
                header("Location: catat_layanan.php?status=success&msg=" . urlencode($message));
                exit;

            } catch (Exception $e) {
                $koneksi->rollback();
                $message = "Operasi Gagal: " . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// --- MENGAMBIL DAFTAR TAMU IN-HOUSE & LAYANAN TERSEDIA ---
$reservasi_inhouse = $koneksi->query("
    SELECT 
        r.id_reservasi, t.nama_lengkap, k.nomor_kamar 
    FROM reservasi r
    JOIN tamu t ON r.id_tamu = t.id_tamu
    JOIN kamar k ON r.id_kamar = k.id_kamar
    WHERE r.status_reservasi = 'Check-in'
    ORDER BY k.nomor_kamar ASC
");

$layanan_list = $koneksi->query("SELECT id_layanan, nama_layanan, harga_layanan FROM layanan ORDER BY nama_layanan ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pencatatan Layanan Tamu | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .form-container {
            max-width: 700px;
            margin-bottom: 30px;
            padding: 25px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #f9f9f9;
        }
        .form-container h2 {
            border-bottom: 2px solid #2ecc71;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>💸 Catat Transaksi Layanan Tambahan</h1>
        <p>Pilih tamu dan layanan yang mereka ambil. Biaya akan otomatis ditambahkan ke total tagihan reservasi.</p>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>" style="padding: 10px; margin-bottom: 20px; border: 1px solid; background: <?php echo ($message_type == 'success' ? '#d4edda; color: #155724; border-color: #c3e6cb;' : '#f8d7da; color: #721c24; border-color: #f5c6cb;'); ?>">
                <?php echo htmlspecialchars(urldecode($message)); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2>Pilih Tamu & Layanan</h2>
            <form method="POST" action="">
                
                <div class="form-group">
                    <label for="id_reservasi">Pilih Tamu (Reservasi Status Check-in)</label>
                    <select id="id_reservasi" name="id_reservasi" required>
                        <option value="">-- Pilih Kamar / Tamu --</option>
                        <?php if ($reservasi_inhouse->num_rows > 0): ?>
                            <?php while($row = $reservasi_inhouse->fetch_assoc()): ?>
                                <option value="<?php echo $row['id_reservasi']; ?>">
                                    Kamar <?php echo htmlspecialchars($row['nomor_kamar']); ?> - <?php echo htmlspecialchars($row['nama_lengkap']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>-- TIDAK ADA TAMU SEDANG MENGINAP (CHECK-IN) --</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="id_layanan">Pilih Jenis Layanan</label>
                    <select id="id_layanan" name="id_layanan" required>
                        <option value="">-- Pilih Layanan Tambahan --</option>
                        <?php if ($layanan_list->num_rows > 0): ?>
                            <?php while($row = $layanan_list->fetch_assoc()): ?>
                                <option value="<?php echo $row['id_layanan']; ?>" 
                                        data-harga="<?php echo $row['harga_layanan']; ?>">
                                    <?php echo htmlspecialchars($row['nama_layanan']); ?> (<?php echo formatRupiah($row['harga_layanan']); ?>)
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>-- TIDAK ADA LAYANAN (Cek Layanan Master) --</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="jumlah">Jumlah (Unit/Porsi/Kilo)</label>
                    <input type="number" id="jumlah" name="jumlah" min="1" value="1" required>
                </div>
                
                <button type="submit" name="catat_layanan" class="btn-submit" style="background-color: #27ae60;">
                    Catat & Tambahkan ke Tagihan
                </button>
            </form>
        </div>
        
        </div>
</body>
</html>