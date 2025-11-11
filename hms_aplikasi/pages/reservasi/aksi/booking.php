<?php
// booking_tamu.php (Client-Side Booking Interface)
include 'koneksi.php'; // Pastikan koneksi.php ada di root atau sesuaikan path

// Query untuk menampilkan data yang dibutuhkan
$q_tipe = $koneksi->query("SELECT * FROM tipe_kamar ORDER BY harga_per_malam ASC");
$q_layanan = $koneksi->query("SELECT * FROM layanan ORDER BY harga_layanan ASC LIMIT 4");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Premier Hotel - Book Your Stay</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* BASE & RESPONSIVE CSS */
        body { font-family: 'Arial', sans-serif; margin: 0; background-color: #f4f4f4; color: #333; }
        .header { background-color: #2c3e50; color: white; padding: 20px 4%; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 1.8em; }
        .nav a { color: white; text-decoration: none; margin-left: 20px; font-weight: 600; }

        .container { width: 92%; max-width: 1200px; margin: auto; padding: 20px 0; }
        .section { padding: 40px 0; border-bottom: 1px solid #ddd; }
        .section h2 { text-align: center; color: #f39c12; margin-bottom: 30px; font-size: 2em; }
        
        /* ROOM CARDS */
        .room-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; }
        .room-card { background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .room-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
        .room-card img { width: 100%; height: 200px; object-fit: cover; }
        .card-body { padding: 15px; }
        .card-body h3 { margin-top: 0; color: #2c3e50; }
        .price { font-size: 1.3em; font-weight: bold; color: #16a085; margin: 10px 0; }
        .price span { font-size: 0.8em; font-weight: normal; color: #7f8c8d; }

        /* FACILITIES & SERVICES */
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; text-align: center; }
        .grid-3 i { font-size: 2.5em; color: #3498db; margin-bottom: 10px; }
        
        /* CONTACT & ABOUT */
        .contact-info { text-align: center; }
        .contact-info p { margin: 10px 0; }
        .review-box { max-width: 600px; margin: 20px auto; padding: 20px; background: #fff8e1; border-left: 5px solid #f39c12; border-radius: 4px; font-style: italic; }
        
        /* BOOKING FORM */
        #book-now { background-color: #ecf0f1; padding-top: 50px; }
        .booking-form { max-width: 700px; margin: auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .booking-form label { display: block; margin: 10px 0 5px; font-weight: 600; color: #2c3e50; }
        .booking-form input, .booking-form select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box; /* Penting untuk responsif */
        }
        .btn-submit {
            background-color: #16a085;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1.1em;
            width: 100%;
            transition: background-color 0.2s;
        }
        .btn-submit:hover { background-color: #1abc9c; }
        
        /* Mobile Adjustments */
        @media (max-width: 768px) {
            .header { padding: 15px 4%; flex-direction: column; text-align: center; }
            .header h1 { margin-bottom: 10px; }
            .nav a { margin: 0 10px; }
            .section h2 { font-size: 1.8em; }
        }
        @media (max-width: 480px) {
            .nav a { display: block; margin: 5px 0; }
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>THE PREMIER HOTEL</h1>
        <div class="nav">
            <a href="#about">Tentang</a>
            <a href="#rooms">Kamar</a>
            <a href="#services">Layanan</a>
            <a href="#contact">Kontak</a>
            <a href="#book-now" style="color: #f39c12;">Book Now</a>
        </div>
    </div>

    <div class="container section" id="about">
        <h2>Tentang Kami</h2>
        <div class="review-box">
            <i class="fa fa-quote-left"></i>
            <p>**[PROMPT TEXT MARKERTING (1) Akan diisi di bawah]**</p>
            <i class="fa fa-quote-right" style="float: right;"></i>
        </div>
        <p style="text-align: center; max-width: 800px; margin: auto; line-height: 1.6;">
            The Premier Hotel berlokasi strategis di jantung kota, menawarkan perpaduan sempurna antara kemewahan modern dan kenyamanan istirahat. Kami berkomitmen memberikan pelayanan terbaik untuk membuat kunjungan Anda tak terlupakan.
        </p>
    </div>

    <div class="container section" id="rooms">
        <h2>Pilihan Kamar</h2>
        <div class="room-grid">
            <?php while($tipe = $q_tipe->fetch_assoc()): ?>
            <div class="room-card">
                <img src="assets/images/room_<?php echo strtolower(str_replace(' ', '_', $tipe['nama_tipe'])); ?>.jpg" alt="<?php echo htmlspecialchars($tipe['nama_tipe']); ?>" onerror="this.src='https://via.placeholder.com/400x200?text=Kamar+<?php echo $tipe['nama_tipe']; ?>'">
                <div class="card-body">
                    <h3><?php echo htmlspecialchars($tipe['nama_tipe']); ?></h3>
                    <p>Fasilitas: <?php echo htmlspecialchars($tipe['fasilitas_tipe']); ?></p>
                    <p class="price">Rp <?php echo number_format($tipe['harga_per_malam'], 0, ',', '.'); ?> <span>/ Malam</span></p>
                    <a href="#book-now" class="btn-submit" style="background-color: #3498db; display: block; text-align: center; text-decoration: none;">Pesan Tipe Ini</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="container section" id="services">
        <h2>Fasilitas Utama & Layanan Populer</h2>
        <div class="grid-3">
            <div><i class="fa fa-wifi"></i> <h4>Free Wi-Fi Kecepatan Tinggi</h4></div>
            <div><i class="fa fa-car"></i> <h4>Parkir Valet Gratis</h4></div>
            <div><i class="fa fa-cutlery"></i> <h4>Restoran & Bar Premium</h4></div>
            <div><i class="fa fa-cogs"></i> <h4>**Layanan Populer Lain:**</h4></div>
        </div>
        
        <div class="grid-3" style="margin-top: 20px;">
            <?php while($layanan = $q_layanan->fetch_assoc()): ?>
            <div style="padding: 15px; border: 1px dashed #ccc; border-radius: 4px;">
                <i class="fa fa-coffee" style="font-size: 1.5em; color: #7f8c8d;"></i>
                <p>
                    **<?php echo htmlspecialchars($layanan['nama_layanan']); ?>**<br>
                    <span style="font-size: 0.9em; color: #16a085;">Rp <?php echo number_format($layanan['harga_layanan'], 0, ',', '.'); ?></span>
                </p>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="section" id="book-now">
        <div class="container">
            <h2>Pesan Kamar Sekarang</h2>
            <form action="aksi/booking_tamu_aksi.php" method="POST" class="booking-form">
                <?php if (isset($_SESSION['pesan_booking'])): ?>
                    <div style="padding: 15px; margin-bottom: 20px; border-radius: 4px; background-color: #d4edda; color: #155724;">
                        <?php echo $_SESSION['pesan_booking']; unset($_SESSION['pesan_booking']); ?>
                    </div>
                <?php endif; ?>

                <label for="tgl_check_in">Tanggal Check-in:</label>
                <input type="date" name="tgl_check_in" required min="<?php echo date('Y-m-d'); ?>">

                <label for="tgl_check_out">Tanggal Check-out:</label>
                <input type="date" name="tgl_check_out" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">

                <label for="id_tipe_kamar">Pilih Tipe Kamar:</label>
                <select name="id_tipe_kamar" required>
                    <?php 
                    $q_tipe->data_seek(0); // Reset pointer
                    while($tipe = $q_tipe->fetch_assoc()): ?>
                        <option value="<?php echo $tipe['id_tipe']; ?>">
                            <?php echo htmlspecialchars($tipe['nama_tipe']); ?> (Rp <?php echo number_format($tipe['harga_per_malam'], 0, ',', '.'); ?> / Malam)
                        </option>
                    <?php endwhile; ?>
                </select>

                <label for="jumlah_tamu">Jumlah Tamu:</label>
                <input type="number" name="jumlah_tamu" min="1" max="4" required>
                
                <hr style="margin: 20px 0; border-top: 1px solid #eee;">
                
                <h4 style="color: #2c3e50;">Data Tamu (Untuk Konfirmasi)</h4>
                <label for="nama_lengkap">Nama Lengkap:</label>
                <input type="text" name="nama_lengkap" required>

                <label for="email">Email:</label>
                <input type="email" name="email" required>

                <label for="no_telp">Nomor Telepon:</label>
                <input type="tel" name="no_telp" required>

                <button type="submit" class="btn-submit"><i class="fa fa-calendar-check-o"></i> Konfirmasi Booking Saya</button>
                <p style="text-align: center; font-size: 0.9em; color: #7f8c8d; margin-top: 15px;">*Reservasi akan berstatus **Pending** hingga Resepsionis mengalokasikan kamar.</p>
            </form>
        </div>
    </div>

    <div class="container section" id="contact">
        <h2>Kontak Kami</h2>
        <div class="contact-info">
            <p><i class="fa fa-map-marker"></i> Jl. Hotel Premier No. 123, Jakarta, Indonesia</p>
            <p><i class="fa fa-phone"></i> **Telepon:** (021) 123-4567</p>
            <p><i class="fa fa-envelope"></i> **Email:** info@premierhotel.com</p>
        </div>
    </div>
    
    <footer style="background-color: #2c3e50; color: #ccc; text-align: center; padding: 20px;">
        &copy; <?php echo date('Y'); ?> The Premier Hotel. All rights reserved.
    </footer>
</body>
</html>