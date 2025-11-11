<?php
// pages/reservasi/buat_reservasi.php (FINAL FIX: TANPA ID_USER, FIX HARGA KAMAR & TAMPILAN LANDSCAPE)

session_start();
// Pastikan path koneksi benar
include '../../koneksi.php'; 

// Cek apakah BASE_URL sudah didefinisikan (penting untuk redirect)
if (!defined('BASE_URL')) {
    // Jika belum didefinisikan, beri nilai default (sesuaikan jika perlu)
    define('BASE_URL', '/'); 
}

if (!isset($_SESSION['jabatan'])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$active_page = 'buat_reservasi.php';
$message = '';
$message_type = '';
$PPN_RATE = 0.11; // PPN 11%

// ----------------------------------------------------
// FUNGSI UNTUK GENERATE KODE BOOKING UNIK
// ----------------------------------------------------
function generateKodeBooking($koneksi) {
    $prefix = "H" . date('Ym'); // Contoh: H202511
    $kode = '';
    
    do {
        $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $kode = $prefix . $random;
        
        $stmt = $koneksi->prepare("SELECT kode_booking FROM booking WHERE kode_booking = ?");
        $stmt->bind_param("s", $kode);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
    } while ($result->num_rows > 0);
    
    return $kode;
}
// ----------------------------------------------------


// --- LOGIKA POST (INSERT TAMU LENGKAP & RESERVASI) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Ambil Data Tamu dari Form
    $nama_lengkap = $_POST['nama_lengkap'] ?? '';
    $email = $_POST['email'] ?? '';
    $telepon = $_POST['telepon'] ?? '';
    $alamat = $_POST['alamat'] ?? null;
    $id_card = $_POST['id_card'] ?? '';
    
    // 2. Ambil Data Reservasi dari Form
    $tgl_check_in = $_POST['tgl_check_in'] ?? '';
    $tgl_check_out = $_POST['tgl_check_out'] ?? '';
    $id_kamar = (int)($_POST['id_kamar'] ?? 0);
    
    // Data Kalkulasi dari Hidden Input
    $subtotal_post = (float)($_POST['subtotal_final'] ?? 0);
    $ppn_amount_post = (float)($_POST['ppn_amount_final'] ?? 0);
    $total_harga_final = (float)($_POST['total_harga_final'] ?? 0); 
    
    // Default values
    $jumlah_kamar = 1; 
    $jumlah_tamu = 1; 
    $catatan_booking = 'Reservasi via Front Desk';
    $permintaan_khusus = NULL; 
    $status_booking = 'Dikonfirmasi';

    // --- VALIDASI FIELD WAJIB ---
    if (empty($nama_lengkap) || empty($id_card) || empty($tgl_check_in) || empty($tgl_check_out) || $total_harga_final <= 0 || $id_kamar == 0) {
        $message = "Field wajib (Nama, ID Card, Tanggal Check, Kamar, Total Harga) harus diisi lengkap. Pastikan Anda sudah memilih kamar dan tanggal check-in/out sehingga Total Harga terisi.";
        $message_type = 'error';
        goto skip_process;
    }
    
    // Validasi Tanggal
    $in = new DateTime($tgl_check_in);
    $out = new DateTime($tgl_check_out);
    $diff = $out->diff($in)->days;
    
    if ($diff <= 0) {
        $message = "Tanggal Check-Out harus setelah Tanggal Check-In.";
        $message_type = 'error';
    } else {
        $lama_menginap = $diff;
        $koneksi->begin_transaction(); 
        $id_tamu = 0;

        try {
            // A. Cek dan/atau INSERT Tamu Baru
            $query_tamu_check = "SELECT id_tamu FROM tamu WHERE id_card = ?";
            $stmt_tamu_check = $koneksi->prepare($query_tamu_check);
            $stmt_tamu_check->bind_param("s", $id_card);
            $stmt_tamu_check->execute();
            $result_tamu_check = $stmt_tamu_check->get_result();

            if ($result_tamu_check->num_rows > 0) {
                $id_tamu = $result_tamu_check->fetch_assoc()['id_tamu'];
                $stmt_tamu_check->close();
            } else {
                $stmt_tamu_check->close();
                $query_tamu_insert = "INSERT INTO tamu (nama_lengkap, email, telepon, alamat, id_card) VALUES (?, ?, ?, ?, ?)";
                $stmt_tamu_insert = $koneksi->prepare($query_tamu_insert);
                $stmt_tamu_insert->bind_param("sssss", $nama_lengkap, $email, $telepon, $alamat, $id_card);
                if (!$stmt_tamu_insert->execute()) {
                    throw new Exception("Gagal menyimpan data tamu: " . $stmt_tamu_insert->error);
                }
                $id_tamu = $koneksi->insert_id;
                $stmt_tamu_insert->close();
            }
            
            if ($id_tamu == 0) {
                 throw new Exception("ID Tamu tidak ditemukan/gagal dibuat.");
            }

            // B. Proses Booking
            $kode_booking = generateKodeBooking($koneksi);

            // Dapatkan id_tipe_kamar dari tabel kamar
            $query_tipe = "SELECT id_tipe_kamar FROM kamar WHERE id_kamar = ?";
            $stmt_tipe = $koneksi->prepare($query_tipe);
            $stmt_tipe->bind_param("i", $id_kamar);
            $stmt_tipe->execute();
            $result_tipe = $stmt_tipe->get_result()->fetch_assoc();
            $id_tipe_kamar = $result_tipe['id_tipe_kamar'] ?? 0;
            $stmt_tipe->close();
            
            // QUERY INSERT TANPA id_user
            $query_insert = "
                INSERT INTO booking (
                    kode_booking, id_tamu, id_tipe_kamar, id_kamar, 
                    tgl_check_in, tgl_check_out, 
                    subtotal, ppn_amount, 
                    lama_menginap, jumlah_kamar, total_harga, jumlah_tamu, 
                    status_booking, tanggal_booking, catatan_booking, permintaan_khusus
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?
                )
            ";
            
            $stmt_insert = $koneksi->prepare($query_insert);
            $stmt_insert->bind_param(
                "siiissddiidisss", 
                $kode_booking, 
                $id_tamu, 
                $id_tipe_kamar, 
                $id_kamar, 
                $tgl_check_in, 
                $tgl_check_out, 
                $subtotal_post,      
                $ppn_amount_post,    
                $lama_menginap,
                $jumlah_kamar,
                $total_harga_final,  
                $jumlah_tamu,
                $status_booking,
                $catatan_booking,
                $permintaan_khusus 
            );
            
            if (!$stmt_insert->execute()) {
                throw new Exception("Gagal menyimpan data booking. Error: " . $stmt_insert->error);
            }
            $stmt_insert->close();
            
            // C. Update status kamar menjadi 'Dipesan'
            $query_update_kamar = "UPDATE kamar SET status = 'Dipesan' WHERE id_kamar = ?";
            $stmt_kamar = $koneksi->prepare($query_update_kamar);
            $stmt_kamar->bind_param("i", $id_kamar);
            $stmt_kamar->execute();
            $stmt_kamar->close();
            
            $koneksi->commit();
            $message = "Reservasi berhasil dibuat! Kode: **" . $kode_booking . "** | Total Akhir: Rp " . number_format($total_harga_final, 0, ',', '.');
            
            // Redirect ke halaman daftar reservasi setelah sukses
            header("Location: daftar_reservasi.php?status=success&msg=" . urlencode($message));
            exit;

        } catch (Exception $e) {
            $koneksi->rollback();
            $message = "Operasi Gagal: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}

skip_process:

// --- DATA UNTUK FORM (FIX JOIN: Menggunakan t.id_tipe) ---
$query_kamar = "
    SELECT k.id_kamar, k.nomor_kamar, t.nama_tipe as tipe_kamar, t.harga_per_malam, k.status 
    FROM kamar k 
    JOIN tipe_kamar t ON k.id_tipe_kamar = t.id_tipe 
    WHERE k.status IN ('Kosong', 'Dibersihkan')
";
$data_kamar = $koneksi->query($query_kamar);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>2. Buat Reservasi | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* ======================================= */
        /* == CSS Styling Landscape A4/Letter == */
        /* ======================================= */
        
        /* Layout Utama */
        .main-content {
            padding: 20px;
            background-color: #f4f7f6; 
        }
        
        .form-container {
            display: grid; 
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            /* Max-width dilebarkan untuk tampilan landscape */
            max-width: 1200px; 
            margin: 20px auto;
        }

        .form-column {
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1); 
            background-color: #ffffff; 
            border: 1px solid #e0e0e0;
        }
        
        /* Judul Kolom */
        .form-column h2 {
            color: #007bff; 
            border-bottom: 3px solid #007bff;
            padding-bottom: 12px;
            margin-bottom: 30px;
            font-size: 1.8em;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: #343a40;
            font-size: 1em;
        }

        /* Input dan Select */
        input[type="text"], input[type="email"], input[type="date"], textarea, select {
            width: 100%;
            padding: 14px 12px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color 0.3s, box-shadow 0.3s;
            font-size: 1em;
            background-color: #f8f9fa;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.25);
            outline: none;
            background-color: #ffffff;
        }
        
        /* Input Readonly (Perhitungan) */
        input[readonly] {
            background-color: #e9ecef !important;
            border: 1px solid #dee2e6 !important;
            color: #495057;
            cursor: default;
            font-weight: bold;
        }

        /* Bagian Rincian Biaya */
        .form-column h3 {
            color: #28a745; 
            font-size: 1.4em;
            margin-top: 40px;
            margin-bottom: 20px;
            border-left: 5px solid #28a745;
            padding-left: 15px;
            font-weight: 600;
        }

        #total_harga_display {
            background-color: #28a745 !important; 
            color: white !important;
            font-size: 1.8em !important;
            padding: 20px 15px !important;
            text-align: right;
            border: none !important;
            font-weight: 800;
            letter-spacing: 1px;
            border-radius: 8px;
        }

        /* Tombol Submit */
        .btn-submit {
            width: 100%;
            padding: 20px;
            font-size: 1.3em;
            font-weight: 700;
            background-color: #dc3545; 
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 35px;
            transition: background-color 0.3s, transform 0.1s;
            box-shadow: 0 6px 15px rgba(220, 53, 69, 0.3);
            /* Pastikan tombol submit penuh di bawah kontainer form */
            grid-column: 1 / -1; 
        }

        .btn-submit:hover {
            background-color: #c82333;
            transform: translateY(-3px);
        }
        
        /* Style untuk Pesan */
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-weight: 500;
            max-width: 1200px;
            margin: 0px auto 25px auto;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-weight: 500;
            max-width: 1200px;
            margin: 0px auto 25px auto;
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>🗓️ Buat Reservasi Baru</h1>
        
        <?php 
        // Logika untuk menampilkan pesan
        if (isset($_GET['msg'])): ?>
            <div class="message <?php echo htmlspecialchars($_GET['status'] ?? 'info'); ?>">
                <?php echo htmlspecialchars(urldecode($_GET['msg'])); ?>
            </div>
        <?php elseif ($message): ?>
             <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-container">
                
                <div class="form-column">
                    <h2>Guest Details 👤</h2>
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap Tamu *</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="form-group">
                        <label for="id_card">Nomor ID (KTP/Passport) *</label>
                        <input type="text" id="id_card" name="id_card" placeholder="Contoh: 327xxxxxxxxx" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Tamu *</label>
                        <input type="email" id="email" name="email" placeholder="Contoh: nama@email.com" required>
                    </div>
                    <div class="form-group">
                        <label for="telepon">Telepon Tamu *</label>
                        <input type="text" id="telepon" name="telepon" placeholder="Contoh: 0812xxxxxx" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="alamat">Alamat Tinggal</label>
                        <textarea id="alamat" name="alamat" rows="3" placeholder="Alamat lengkap tamu"></textarea>
                    </div>
                </div>

                <div class="form-column">
                    <h2>Reservation & Payment 💳</h2>
                    
                    <div class="form-group">
                        <label for="id_kamar">Pilih Kamar *</label>
                        <select id="id_kamar" name="id_kamar" required>
                            <option value="" data-harga="0">-- Pilih Kamar Tersedia --</option>
                            <?php if ($data_kamar && $data_kamar->num_rows > 0): ?>
                                <?php while($row = $data_kamar->fetch_assoc()): ?>
                                    <option value="<?php echo $row['id_kamar']; ?>" data-harga="<?php echo $row['harga_per_malam']; ?>">
                                        <?php echo htmlspecialchars($row['nomor_kamar'] . ' (' . $row['tipe_kamar'] . ') - Rp ' . number_format($row['harga_per_malam'], 0, ',', '.')); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="harga_pokok">Harga Pokok Per Malam</label>
                        <input type="text" id="harga_pokok" readonly placeholder="Otomatis terisi">
                    </div>

                    <div class="form-group">
                        <label for="tgl_check_in">Tanggal Check-In *</label>
                        <input type="date" id="tgl_check_in" name="tgl_check_in" required>
                    </div>

                    <div class="form-group">
                        <label for="tgl_check_out">Tanggal Check-Out *</label>
                        <input type="date" id="tgl_check_out" name="tgl_check_out" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="lama_menginap">Lama Menginap (Malam)</label>
                        <input type="number" id="lama_menginap" readonly placeholder="0">
                    </div>

                    <h3>Rincian Biaya (PPN 11%)</h3>
                    <div class="form-group">
                        <label for="subtotal_display">Subtotal (Harga Kamar x Malam)</label>
                        <input type="text" id="subtotal_display" readonly placeholder="Rp 0">
                        <input type="hidden" id="subtotal_final" name="subtotal_final">
                    </div>
                    <div class="form-group">
                        <label for="ppn_amount_display">PPN (11%)</label>
                        <input type="text" id="ppn_amount_display" readonly placeholder="Rp 0">
                        <input type="hidden" id="ppn_amount_final" name="ppn_amount_final">
                    </div>
                    
                    <div class="form-group">
                        <label for="total_harga_display">TOTAL TAGIHAN AKHIR</label>
                        <input type="hidden" id="total_harga_final" name="total_harga_final"> 
                        <input type="text" id="total_harga_display" readonly placeholder="Rp 0">
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">✅ PROSES BOOKING & KONFIRMASI PEMBAYARAN</button>
            </div>
        </form>
    </div>

    <script>
        const PPN_RATE = <?php echo $PPN_RATE; ?>;

        function formatRupiah(number) {
            const formatted = number.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return "Rp " + formatted;
        }

        function hitungTotal() {
            const hargaPokok = parseFloat($('#id_kamar option:selected').data('harga') || 0);
            const checkInDate = $('#tgl_check_in').val();
            const checkOutDate = $('#tgl_check_out').val();

            if (!hargaPokok || !checkInDate || !checkOutDate) {
                // Reset semua kolom jika data tidak lengkap
                $('#harga_pokok, #subtotal_display, #ppn_amount_display, #total_harga_display').val('');
                $('#lama_menginap').val(0);
                $('#subtotal_final, #ppn_amount_final, #total_harga_final').val(0);
                return;
            }

            const dateIn = new Date(checkInDate);
            const dateOut = new Date(checkOutDate);
            
            if (isNaN(dateIn) || isNaN(dateOut)) return;

            const diffTime = dateOut.getTime() - dateIn.getTime();
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            const lamaMenginap = (diffDays > 0) ? diffDays : 0;

            $('#lama_menginap').val(lamaMenginap);
            $('#harga_pokok').val(formatRupiah(hargaPokok));

            if (lamaMenginap <= 0) {
                $('#subtotal_display, #ppn_amount_display, #total_harga_display').val('');
                $('#subtotal_final, #ppn_amount_final, #total_harga_final').val(0);
                return;
            }

            // Kalkulasi Biaya
            const subtotal = hargaPokok * lamaMenginap;
            const ppnAmount = subtotal * PPN_RATE;
            const totalFinal = subtotal + ppnAmount;
            
            // Update Display Input
            $('#subtotal_display').val(formatRupiah(subtotal));
            $('#ppn_amount_display').val(formatRupiah(ppnAmount));
            $('#total_harga_display').val(formatRupiah(totalFinal));
            
            // Set input hidden untuk PHP (format decimal 2 angka untuk database)
            $('#subtotal_final').val(subtotal.toFixed(2)); 
            $('#ppn_amount_final').val(ppnAmount.toFixed(2)); 
            $('#total_harga_final').val(totalFinal.toFixed(2)); 
        }

        // Event Listener untuk memicu kalkulasi
        $('#id_kamar, #tgl_check_in, #tgl_check_out').on('change', hitungTotal);
        
        // Panggil saat load untuk inisialisasi
        hitungTotal(); 
    </script>
</body>
</html>