<?php
// File: hms_aplikasi/pages/reservasi/alokasi_kamar.php
session_start();
include '../../koneksi.php'; 

// === Wajib: Output Buffering untuk mengatasi masalah redirect ===
ob_start(); 

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php"); 
    exit;
}

$id_res = $_GET['id'] ?? die("ID Reservasi tidak ditemukan.");

// 1. Ambil detail reservasi, Tamu, DAN NAMA TIPE KAMAR
// Menggunakan LEFT JOIN agar nama tipe tetap terbaca meskipun kamar tersedia 0
$sql_res = "SELECT 
                b.id_tipe_kamar, 
                b.jumlah_kamar, 
                t.nama_lengkap,
                tk.nama_tipe as nama_tipe_dipesan
            FROM booking b
            JOIN tamu t ON b.id_tamu = t.id_tamu
            LEFT JOIN tipe_kamar tk ON b.id_tipe_kamar = tk.id_tipe
            WHERE b.id_booking = ?";
$stmt_res = $koneksi->prepare($sql_res);
$stmt_res->bind_param("i", $id_res);
$stmt_res->execute();
$result_res = $stmt_res->get_result();

if ($result_res->num_rows === 0) {
    $_SESSION['pesan'] = ['danger', 'Reservasi tidak ditemukan.'];
    header("Location: daftar_reservasi.php"); 
    exit;
}
$res_data = $result_res->fetch_assoc();
$tipe_kamar_id = $res_data['id_tipe_kamar'];
$jumlah_kamar_perlu = $res_data['jumlah_kamar'];
$nama_tamu = $res_data['nama_lengkap'];

// Set nama tipe dari hasil LEFT JOIN (Jika NULL, set N/A)
$nama_tipe = $res_data['nama_tipe_dipesan'] ?? "Tipe Kamar N/A"; 

// 2. Ambil Kamar yang tersedia berdasarkan Tipe Kamar
$daftar_kamar_tersedia = []; // Array untuk menyimpan semua data kamar
$jumlah_kamar_tersedia = 0;

if ($tipe_kamar_id) { // Pastikan ID tipe kamar valid sebelum query kamar
    $sql_kamar = "
        SELECT k.id_kamar, k.nomor_kamar, tk.nama_tipe 
        FROM kamar k
        JOIN tipe_kamar tk ON k.id_tipe_kamar = tk.id_tipe
        WHERE k.id_tipe_kamar = ? AND k.status_kamar = 'available' 
        ORDER BY k.nomor_kamar ASC
    ";
    $stmt_kamar = $koneksi->prepare($sql_kamar);
    $stmt_kamar->bind_param("i", $tipe_kamar_id);
    $stmt_kamar->execute();
    $result_kamar = $stmt_kamar->get_result();

    // Mengisi array kamar tersedia
    while ($kamar = $result_kamar->fetch_assoc()) {
        $daftar_kamar_tersedia[] = $kamar;
    }
    $jumlah_kamar_tersedia = count($daftar_kamar_tersedia);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Alokasi Kamar untuk Reservasi #<?php echo $id_res; ?> | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .main-content { padding-top: 20px; }
        .card-base { 
            background: white; 
            border-radius: 10px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.08); 
            padding: 30px;
            margin: 20px auto; 
        }

        /* Styling Grid Kamar */
        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); 
            gap: 15px;
            margin-top: 20px;
        }

        .room-box {
            background-color: #f8f9fa;
            border: 2px solid #ddd;
            border-radius: 8px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }

        .room-box.selected {
            background-color: #d4edda; 
            border-color: #28a745; 
            box-shadow: 0 0 10px rgba(40, 167, 69, 0.4);
        }

        .room-box:hover:not(.selected) {
            background-color: #e9ecef;
            border-color: #ccc;
        }
        
        .room-box .room-number {
            font-size: 1.5em;
            font-weight: 700;
            color: #34495e;
            display: block;
        }
        
        .room-box .room-status {
            font-size: 0.8em;
            color: #6c757d;
        }

        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #bee5eb;
        }
        
        .btn-primary { padding: 12px 30px; border: none; border-radius: 5px; color: white; cursor: pointer; font-weight: bold; }
        .btn-default { padding: 12px 30px; border: none; border-radius: 5px; text-decoration: none; color: white; display: inline-block; font-weight: bold; }
        
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fa fa-handshake-o"></i> Alokasi Kamar - Reservasi #<?php echo $id_res; ?></h1>
        
        <div class="card-base" style="max-width: 900px;">
            
            <div class="alert-info">
                Tamu: **<?php echo htmlspecialchars($nama_tamu); ?>**. Tipe dipesan: **<?php echo htmlspecialchars($nama_tipe); ?>**. <br>
                **Kebutuhan:** **<?php echo $jumlah_kamar_perlu; ?>** Kamar. | **Tersedia:** **<?php echo $jumlah_kamar_tersedia; ?>** Kamar.
            </div>

            <?php if ($tipe_kamar_id == null || $tipe_kamar_id == 0): ?>
                <div class="alert alert-danger">
                    **ERROR KRUSIAL:** Data reservasi ini tidak memiliki Tipe Kamar yang valid. Harap periksa data di tabel `booking` untuk ID #<?php echo $id_res; ?>.
                </div>
            <?php elseif ($jumlah_kamar_tersedia < $jumlah_kamar_perlu): ?>
                <div class="alert alert-danger">
                    **Peringatan:** Jumlah kamar tersedia (**<?php echo $jumlah_kamar_tersedia; ?>**) kurang dari jumlah kamar yang dipesan (**<?php echo $jumlah_kamar_perlu; ?>**).
                </div>
            <?php endif; ?>

            <form id="formAlokasi" action="aksi/alokasi_aksi.php" method="POST"> 
                <input type="hidden" name="id_booking" value="<?php echo $id_res; ?>">
                
                <input type="hidden" name="id_kamar" id="input_id_kamar" required> 
                
                <h3>Pilih Kamar yang Akan Dialokasikan:</h3>
                
                <?php if (!empty($daftar_kamar_tersedia)): ?>
                    
                    <div class="room-grid">
                        <?php foreach ($daftar_kamar_tersedia as $kamar): ?>
                            <div class="room-box" 
                                data-id="<?php echo $kamar['id_kamar']; ?>" 
                                onclick="pilihKamar(this, <?php echo $kamar['id_kamar']; ?>)">
                                <span class="room-number"><?php echo htmlspecialchars($kamar['nomor_kamar']); ?></span>
                                <span class="room-status"><?php echo htmlspecialchars($kamar['nama_tipe']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fa fa-exclamation-triangle"></i> Tidak ada kamar tipe **<?php echo htmlspecialchars($nama_tipe); ?>** yang tersedia saat ini, atau Tipe Kamar tidak valid.
                    </div>
                <?php endif; ?>

                <div style="margin-top: 30px; text-align: center;">
                    <button type="submit" name="alokasi_kamar" class="btn-primary" style="background-color: #3498db;" disabled id="btnSubmitAlokasi">
                        <i class="fa fa-check"></i> Konfirmasi Alokasi Kamar
                    </button>
                    <a href="detail_booking.php?id=<?php echo $id_res; ?>" class="btn-default" style="background-color: #7f8c8d;">Batal</a>
                </div>
            </form>
            
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>
    
    <script>
        function pilihKamar(element, id_kamar) {
            // Hapus kelas 'selected' dari semua kotak
            document.querySelectorAll('.room-box').forEach(box => {
                box.classList.remove('selected');
            });

            // Tambahkan kelas 'selected' ke kotak yang diklik
            element.classList.add('selected');

            // Set nilai input tersembunyi
            document.getElementById('input_id_kamar').value = id_kamar;
            
            // Aktifkan tombol submit
            document.getElementById('btnSubmitAlokasi').disabled = false;
        }
    </script>
    
<?php ob_end_flush(); // Akhiri Output Buffering ?>