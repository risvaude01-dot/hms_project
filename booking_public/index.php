<?php
// File: hms_project/booking_public/index.php (Halaman Web Tamu - FINAL RAPI DENGAN GALERI & PENJELASAN LENGKAP)

// FIX PATH KONEKSI: Naik satu level, lalu masuk ke folder 'hms_aplikasi'
@include '../hms_aplikasi/koneksi.php'; // Pakai @ untuk mencegah error fatal jika koneksi gagal

// --- SESI & PESAN TOAST ---
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$pesan = $_SESSION['pesan_booking'] ?? null;
$pesan_tipe = $_SESSION['pesan_booking_tipe'] ?? 'success'; 
unset($_SESSION['pesan_booking']);
unset($_SESSION['pesan_booking_tipe']); 


// --- INHALASI DATA KAMAR & LAYANAN (Default Data) ---
$tipe_data = [
    ['id_tipe' => 1, 'nama_tipe' => 'Standard Room', 'harga_per_malam' => 900000, 'deskripsi' => 'Kenyamanan dasar dengan pemandangan kota.'],
    ['id_tipe' => 2, 'nama_tipe' => 'Deluxe Room', 'harga_per_malam' => 1800000, 'deskripsi' => 'Ruangan luas, kasur King, dan akses lounge.'],
    ['id_tipe' => 3, 'nama_tipe' => 'Executive Suite', 'harga_per_malam' => 3500000, 'deskripsi' => 'Suite mewah dengan ruang tamu terpisah.'],
];
$layanan_data = [
    ['id_layanan' => 1, 'nama_layanan' => 'Mini Bar Snack', 'harga_layanan' => 45000],
    ['id_layanan' => 2, 'nama_layanan' => 'Laundry Reguler (per item)', 'harga_layanan' => 25000],
    ['id_layanan' => 3, 'nama_layanan' => 'Room Service Dinner', 'harga_layanan' => 150000],
    ['id_layanan' => 4, 'nama_layanan' => 'Full Day Spa', 'harga_layanan' => 500000],
    ['id_layanan' => 5, 'nama_layanan' => 'Airport Transfer', 'harga_layanan' => 300000],
    ['id_layanan' => 6, 'nama_layanan' => 'Extra Bed', 'harga_layanan' => 200000],
];

if (isset($koneksi) && $koneksi) {
    // 1. Ambil Data Tipe Kamar
    if ($stmt_tipe = $koneksi->prepare("SELECT id_tipe, nama_tipe, harga_per_malam, deskripsi FROM tipe_kamar ORDER BY harga_per_malam ASC")) {
        $stmt_tipe->execute();
        $q_tipe = $stmt_tipe->get_result();
        if ($q_tipe) {
            $tipe_data_db = $q_tipe->fetch_all(MYSQLI_ASSOC);
            if (!empty($tipe_data_db)) $tipe_data = $tipe_data_db;
        }
        $stmt_tipe->close();
    }
    
    // 2. Ambil Data Layanan
    if ($stmt_layanan = $koneksi->prepare("SELECT id_layanan, nama_layanan, harga_layanan FROM layanan ORDER BY harga_layanan ASC LIMIT 6")) {
        $stmt_layanan->execute();
        $q_layanan = $stmt_layanan->get_result();
        if ($q_layanan) {
            $layanan_data_db = $q_layanan->fetch_all(MYSQLI_ASSOC);
            if (!empty($layanan_data_db)) $layanan_data = $layanan_data_db;
        }
        $stmt_layanan->close();
    }
}

// Data untuk Hero Section & Layanan
$hero_bg_image = 'images/suite.png'; 
$facilities_image = 'images/fasilitas_kolam.jpg'; 

// Map gambar kamar & fasilitas
$fasilitas_map = [
    'Restoran Gourmet' => 'images/Restoran Gourmet.jpg', 
    'Kolam Renang Infinity' => 'images/Kolam Renang Infinity.jpg', 
    'The Premier Spa' => 'images/The Premier Spa.jpg',
    'Fitness Center 24 Jam' => 'images/Fitness Center 24 Jam.jpg',
    'Meeting & Ballrooms' => 'images/Meeting & Ballrooms.jpg',
    'Layanan Concierge' => 'images/Layanan Concierge.jpg',
];
$fasilitas_data = [
    ['nama' => 'Restoran Gourmet', 'deskripsi' => 'Cicipi hidangan kelas dunia dengan pemandangan kota yang menakjubkan.'],
    ['nama' => 'Kolam Renang Infinity', 'deskripsi' => 'Relaksasi maksimal di tepi kolam dengan layanan *poolside* yang premium.'],
    ['nama' => 'The Premier Spa', 'deskripsi' => 'Perawatan mewah dan *massage* profesional untuk memulihkan energi.'],
    ['nama' => 'Fitness Center 24 Jam', 'deskripsi' => 'Alat-alat terbaru untuk menjaga rutinitas kebugaran Anda kapan saja.'],
    ['nama' => 'Meeting & Ballrooms', 'deskripsi' => 'Ruangan konferensi canggih untuk event bisnis yang sukses.'],
    ['nama' => 'Layanan Concierge', 'deskripsi' => 'Bantuan personal untuk semua kebutuhan perjalanan dan reservasi Anda.'],
];

// Data untuk mapping gambar kamar (untuk Room Grid)
$image_map = [
    'Standard Room' => 'images/standar.png', 
    'Deluxe Room' => 'images/deluxe.png', 
    'Executive Suite' => 'images/suite.png',
    'Presidential Room Suite' => 'images/president.png',
];

// Data icon layanan untuk section Services
$service_icons = [
    1 => 'fa fa-beer', 2 => 'fa fa-shirtsinbulk', 3 => 'fa fa-cutlery', 
    4 => 'fa fa-leaf', 5 => 'fa fa-plane', 6 => 'fa fa-bed'
];

// Tanggal hari ini dan besok untuk validasi form
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Premier Hotel - World of Luxury</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <style>
        /* [000] PALET WARNA BINTANG 5 */
        :root {
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Poppins', sans-serif;
            
            --color-bg: #FFFFFF; /* Latar belakang putih bersih */
            --color-bg-soft: #f9f8f6; /* Latar belakang alternatif (beige sangat pucat) */
            
            --color-text-dark: #222222; /* Teks utama (abu-abu gelap) */
            --color-text-light: #777777; /* Teks sekunder (abu-abu muda) */
            
            --color-accent: #a98f70; /* Emas pucat / Taupe */
            --color-accent-dark: #8c735a; /* Aksen lebih gelap untuk hover */
        }
        
        /* [001] BASE CSS & TYPOGRAPHY */
        html { scroll-behavior: smooth; }
        body { 
            font-family: var(--font-sans); 
            margin: 0; 
            background-color: var(--color-bg); 
            color: var(--color-text-dark); 
            line-height: 1.7; 
            font-size: 16px; 
            -webkit-font-smoothing: antialiased;
        }
        .container { width: 90%; max-width: 1300px; margin: auto; padding: 25px 0; }
        .section { padding: 100px 0; }
        
        /* Judul H2 (Serif Mewah) */
        .section h2 { 
            font-family: var(--font-serif);
            text-align: center; 
            color: var(--color-text-dark); 
            font-size: 3.2em; 
            font-weight: 700; 
            margin-bottom: 20px; 
            letter-spacing: 0.5px;
        }
        /* Sub-Judul H3 (Rapi) */
        .section h3 { 
            text-align: center; 
            color: var(--color-text-light); 
            font-weight: 400; 
            font-size: 1.1em; 
            margin-bottom: 60px; 
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* TOAST MESSAGE (ALERT) */
        .toast-message {
            position: fixed; top: 100px; right: 20px; z-index: 10000; padding: 15px 30px; border-radius: 8px;
            color: white; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.2); opacity: 0; 
            transform: translateX(100%); transition: all 0.5s ease-in-out; max-width: 350px; font-size: 1em;
        }
        .toast-message.show { opacity: 1; transform: translateX(0); }
        .toast-success { background-color: #28a745; }
        .toast-error { background-color: #dc3545; }

        /* [002] HEADER (Gaya InterContinental) */
        .header { 
            background-color: transparent; 
            padding: 20px 5%; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000; 
            transition: background-color 0.4s ease, box-shadow 0.4s ease, padding 0.4s ease; 
        }
        .hotel-brand { display: flex; align-items: center; }
        .hotel-brand h1 { margin: 0; font-size: 1.6em; font-weight: 800; color: white; transition: color 0.4s ease; font-family: var(--font-serif);}
        .hotel-brand img { height: 40px; margin-right: 15px; filter: brightness(0) invert(1); transition: filter 0.4s ease; } 
        
        .nav { display: flex; align-items: center; }
        .nav a { 
            font-family: var(--font-sans);
            color: white; 
            text-decoration: none; 
            margin-left: 35px; 
            font-weight: 500; 
            transition: color 0.3s; 
            font-size: 0.9em; 
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .nav a:hover { color: var(--color-accent); }
        
        /* Tombol "BOOK NOW" di Header */
        .btn-book-now {
            background-color: var(--color-accent); 
            color: white !important; 
            padding: 10px 22px;
            font-size: 0.9em; 
            font-weight: 600;
            margin-left: 35px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: background-color 0.3s;
        }
        .btn-book-now:hover { background-color: var(--color-accent-dark); }
        
        /* Header saat di-scroll */
        .header.scrolled { 
            background-color: var(--color-bg); 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            padding-top: 15px;
            padding-bottom: 15px;
        }
        .header.scrolled .hotel-brand h1 { color: var(--color-text-dark); }
        .header.scrolled .nav a { color: var(--color-text-dark); }
        .header.scrolled .hotel-brand img { filter: none; } /* Kembali ke logo asli */
        .header.scrolled .nav a:hover { color: var(--color-accent); }

        /* [003] HERO SECTION */
        .hero {
            background-image: url('<?php echo $hero_bg_image; ?>');
            background-size: cover; background-position: center; height: 90vh; 
            display: flex; align-items: center; justify-content: center; text-align: center;
            color: white; position: relative;
        }
        .hero::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.4); 
        }
        .hero-content {
            z-index: 10; max-width: 900px; padding-top: 80px; /* Jarak dari header fixed */
        }
        .hero-content h2 {
            font-family: var(--font-serif);
            font-size: 5.5em; font-weight: 700; margin-bottom: 20px; color: white;
            text-shadow: 0 4px 15px rgba(0,0,0,0.5); line-height: 1.1;
        }
        .hero-content p {
            font-size: 1.5em; margin-bottom: 50px; font-weight: 300; letter-spacing: 1px;
        }
        .btn-hero.main-hero {
            background-color: var(--color-accent);
            padding: 18px 50px; font-size: 1.1em; 
            border-radius: 5px; color: white !important; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        .btn-hero.main-hero:hover {
            transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.3);
            background-color: var(--color-accent-dark);
        }
        
        /* [004] PROMO CARDS & GRID STYLES (Gaya InterContinental: 3 Kolom) */
        .promo-grid {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px;
        }
        .room-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px;
        }
        .promo-card, .room-card {
            background-color: var(--color-bg); 
            border-radius: 8px; overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.05); /* Shadow lebih halus */
            border: 1px solid #eee;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .promo-card:hover, .room-card:hover {
            transform: translateY(-8px); box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }
        .promo-card img, .room-card img { 
            width: 100%; height: 280px; object-fit: cover; display: block;
        } 
        .promo-content, .card-body { padding: 30px; }
        .promo-content h3 { 
            font-family: var(--font-serif);
            font-size: 1.6em; margin-bottom: 10px; color: var(--color-text-dark); text-align: left;
        }
        .promo-content p, .card-body p {
            font-size: 1em; color: var(--color-text-light); text-align: left;
        }
        .btn-view-more { 
            background-color: transparent; color: var(--color-accent); border: 1px solid var(--color-accent);
            text-decoration: none; padding: 10px 20px; border-radius: 5px; font-weight: 600; 
            font-size: 0.9em; transition: all 0.3s; text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-view-more:hover { background-color: var(--color-accent); color: white; }

        /* [005] ROOM GRID & BUTTONS */
        .card-body h3 { text-align: left; font-size: 1.7em; margin-bottom: 10px; font-family: var(--font-serif); }
        .price { font-size: 1.6em; font-weight: 700; color: var(--color-accent); margin-bottom: 25px;}
        .price span { font-weight: 400; color: var(--color-text-light); font-size: 0.7em;}
        .btn-submit {
            background-color: var(--color-accent-dark); 
            color: white; padding: 15px 20px;
            font-weight: 600; border-radius: 5px; font-size: 1em; 
            transition: background-color 0.3s; text-transform: uppercase; letter-spacing: 1px;
            border: none; width: 100%; cursor: pointer;
        }
        .btn-submit:hover { background-color: var(--color-accent); }
        
        /* [006] FACILITIES LAYOUT */
        .facilities-section { background-color: var(--color-bg-soft); }
        .facilities-layout {
            display: grid; grid-template-columns: 1fr 2fr; gap: 40px; align-items: start;
        }
        .facilities-text { padding-right: 30px; }
        .facilities-text h4 { font-size: 2em; color: var(--color-text-dark); border-bottom: 3px solid var(--color-accent); padding-bottom: 15px; margin-bottom: 20px; font-family: var(--font-serif);}
        .facilities-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px;
        }
        .facility-item-card {
            background-color: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden; transition: box-shadow 0.3s;
        }
        .facility-item-card img { width: 100%; height: 200px; object-fit: cover; }
        .facility-card-body { padding: 25px; }
        .facility-card-body h4 { font-size: 1.3em; margin-top: 0; margin-bottom: 8px; color: var(--color-text-dark); font-family: var(--font-serif);}
        .facility-card-body p { font-size: 0.95em; color: var(--color-text-light); margin-bottom: 0; line-height: 1.5; }
        
        /* [007] SERVICES SECTION */
        .service-item { 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 30px; text-align: center; 
            background-color: white; border-radius: 10px; transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid #eee;
        }
        .service-item:hover {
            transform: translateY(-5px); box-shadow: 0 10px 25px rgba(169, 143, 112, 0.2);
        }
        .service-item i { font-size: 2.2em; color: var(--color-accent); }
        .service-item h4 { margin-top: 15px; font-size: 1.3em; color: var(--color-text-dark); font-family: var(--font-serif);}
        .service-item span { font-size: 1.4em; color: var(--color-text-dark); font-weight: 700; display: block; margin-top: 10px; }
        
        /* [008] GALLERY SECTION (NEW) */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
        }
        .gallery-item {
            overflow: hidden;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: relative;
        }
        .gallery-item img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        .gallery-item:hover img {
            transform: scale(1.05);
        }


        /* [009] FORM & INPUTS (RAPI) */
        .booking-form { max-width: 900px; margin: 0 auto; background-color: white; padding: 50px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.1);}
        .booking-form input, .booking-form select, .booking-form textarea {
            width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 8px;
            font-size: 1em; box-sizing: border-box; transition: border-color 0.3s, box-shadow 0.3s;
            font-family: var(--font-sans); background-color: #fcfcfc;
        }
        .booking-form input[type="checkbox"] { width: auto; margin-right: 10px; }
        .booking-form input:focus, .booking-form select:focus, .booking-form textarea:focus {
            border-color: var(--color-accent); 
            box-shadow: 0 0 0 0.2rem rgba(169, 143, 112, 0.25);
            outline: none;
        }
        .booking-form label { display: block; font-weight: 600; color: var(--color-text-dark); margin-bottom: 8px; font-size: 0.95em;}
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .form-group { margin-bottom: 25px; }

        /* Review Box dan Footer */
        .review-box {
            background-color: var(--color-bg-soft); color: var(--color-text-dark); padding: 40px; border-radius: 15px;
            text-align: center; max-width: 800px; margin: 50px auto; border: 1px solid #eee;
        }
        .review-box i { font-size: 2.5em; margin-bottom: 20px; display: block; color: var(--color-accent);}
        .review-box p { font-size: 1.2em; font-weight: 500; font-family: var(--font-serif); }

        .footer {
            background-color: #222222; /* Footer gelap */
            color: #aaa; 
            text-align: center; padding: 50px 0;
            border-top: 5px solid var(--color-accent);
        }
        .footer h4 { color: white; margin-bottom: 20px; font-weight: 700; font-size: 1.5em; font-family: var(--font-serif);}
        .footer p { margin: 5px 0; font-size: 0.95em; }
        .social-links a {
            color: white; font-size: 1.8em; margin: 0 15px; transition: color 0.3s; text-decoration: none;
        }
        .social-links a:hover { color: var(--color-accent); }
        .desktop-only { display: block; }
        .mobile-only { display: none; }


        /* FADE-IN ANIMATION */
        .fade-in-element {
            opacity: 0; transform: translateY(30px); 
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }
        .fade-in-element.is-visible {
            opacity: 1; transform: translateY(0);
        }
        
        /* [011] REVIEW SECTION STYLES (NEW) */
        .reviews-section { background-color: var(--color-bg-soft); }
        .reviews-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px;
        }
        .review-card {
            background-color: white; padding: 30px; border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-left: 5px solid var(--color-accent);
            transition: transform 0.3s;
        }
        .review-card:hover { transform: translateY(-5px); }
        .review-card .stars { color: #f39c12; font-size: 1.1em; margin-bottom: 10px; }
        .review-card p { font-style: italic; color: var(--color-text-dark); margin: 15px 0; line-height: 1.6;}
        .review-card h5 { 
            margin: 0; font-size: 1.1em; font-weight: 600; color: var(--color-accent-dark);
            border-top: 1px solid #eee; padding-top: 10px; 
        }
        .review-card span { font-size: 0.9em; color: var(--color-text-light); display: block; }

        /* ================================================= */
        /* [010] RESPONSIVE (MEDIA QUERY) - MOBILE STYLE */
        /* ================================================= */
        @media (max-width: 768px) {
            
            /* Global Adjustments */
            .desktop-only { display: none !important; }
            .mobile-only { display: block !important; }
            .section { padding: 40px 15px; } 
            .section h2 { font-size: 2.2em; margin-bottom: 10px; }
            .section h3 { margin-bottom: 25px; font-size: 1.1em;}
            .container { padding: 0px 20px; width: auto; } /* Padding di mobile container */
            .promo-grid, .room-grid { grid-template-columns: 1fr; gap: 25px; }
            .promo-card, .room-card, .facility-item-card { margin-bottom: 0px; }
            
            /* 1. Header Minimalis Mobile */
            .header { 
                flex-direction: row; padding: 12px 15px; position: static; 
                background-color: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .hotel-brand h1 { color: var(--color-text-dark); font-size: 1.4em; } 
            .hotel-brand img { filter: none; height: 30px; margin-right: 10px;}
            .nav { width: auto; display: flex; align-items: center; }
            .nav a:not(.btn-book-now) { display: none !important; } 
            .btn-book-now {
                display: inline-block; margin: 0; padding: 8px 18px;
                font-size: 0.95em; background-color: var(--color-accent); color: white !important;
            }
            
            /* 2. Hero Section Compact */
            .hero { height: 45vh; background-position: center bottom; }
            .hero-content { padding-top: 0; }
            .hero-content h2 { font-size: 2.4em; margin-bottom: 10px; line-height: 1.2;}
            .hero-content p { font-size: 1.1em; margin-bottom: 15px; max-width: 90%; margin-left: auto; margin-right: auto;}
            .btn-hero.main-hero { display: none !important; } 

            /* 3. SEARCH BAR MOBILE (Floating & Eye-catching) */
            .search-bar-mobile {
                background-color: var(--color-accent); 
                padding: 20px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); 
                transform: translateY(-30px); position: relative; z-index: 50;
                border-radius: 15px; margin: 0 20px; 
            }
            .search-bar-mobile .input-group {
                background: white; border-radius: 8px; padding: 12px 15px;
                margin-bottom: 12px; 
            }
            .search-bar-mobile input {
                border: none; padding: 0; width: 100%; font-size: 1em; 
                box-sizing: border-box; background: transparent; color: var(--color-text-dark);
            }
            .search-bar-mobile input::placeholder { color: var(--color-text-light); }
            .search-bar-mobile label { 
                color: var(--color-text-dark); font-size: 0.9em; font-weight: 600; 
                display: block; margin-bottom: 5px;
            }
            .search-bar-mobile button {
                padding: 15px; border-radius: 10px; font-weight: 700;
                font-size: 1.1em; background-color: var(--color-text-dark); color: white; 
                width: 100%; border: none; cursor: pointer;
            }
            .section:first-of-type { padding-top: 10px; }

            /* Card Styling (Promo, Rooms, Facilities) */
            .promo-grid { grid-template-columns: 1fr; }
            .promo-card img, .room-card img { height: 220px; border-radius: 10px 10px 0 0;} 
            .promo-content, .card-body { padding: 25px; } 
            .promo-content h3, .card-body h3 { font-size: 1.5em; margin-bottom: 8px;}
            .promo-content p, .card-body p { font-size: 0.95em; }
            .price { font-size: 1.6em; margin-bottom: 20px; }
            .promo-actions { margin-top: 20px; gap: 10px;}
            .btn-book, .btn-view-more { padding: 10px 15px; font-size: 0.9em; flex-grow: 1; text-align: center;}
            .btn-explore { display: none; }


            /* Facilities Section Mobile */
            .facilities-layout { grid-template-columns: 1fr; gap: 20px; display: block; }
            .facilities-text { min-width: 100%; margin-bottom: 20px; padding: 0; } 
            .facilities-text h4 { font-size: 1.8em; border-bottom: 2px solid var(--color-accent); padding-bottom: 8px;}
            .facilities-text img { height: 250px; border-radius: 10px; margin-top: 20px; }
            .facilities-grid { margin-top: 15px; gap: 15px; grid-template-columns: 1fr 1fr;} 
            .facility-item-card img { height: 130px; } 
            .facility-card-body { padding: 15px; }
            .facility-card-body h4 { font-size: 1.1em; }
            .facility-card-body p { display: none; } /* Sembunyikan deskripsi di mobile agar rapi */

            /* Services Section */
            .service-item { padding: 20px; }
            .service-item h4 { font-size: 1.2em; }
            .service-item span { font-size: 1.2em; }
            
            /* Gallery Section */
            .gallery-grid { grid-template-columns: 1fr 1fr; gap: 10px;}
            .gallery-item img { height: 150px; }


            /* Review Box */
            .review-box { margin: 20px auto; padding: 25px; font-size: 1em; }
            .review-box i { font-size: 2em; margin-bottom: 10px; }
            .review-box p { font-size: 1em; }

            /* Form Booking Lengkap */
            .booking-form { padding: 30px 20px; margin: 0 15px;}
            .form-row { grid-template-columns: 1fr; gap: 0; } 
            .booking-form input, .booking-form select { padding: 14px; font-size: 1em; margin-bottom: 20px; }
            .booking-form .btn-submit { padding: 15px; }

            /* Footer */
            .footer { padding: 40px 0; }
            .footer h4 { font-size: 1.2em; }
            .footer p { font-size: 0.85em; }
            .social-links a { font-size: 1.8em; margin: 0 10px; }
        }
    </style>
</head>
<body>
    
    <?php if ($pesan): ?>
    <div id="toast" class="toast-message toast-<?php echo htmlspecialchars($pesan_tipe); ?>">
        <?php echo htmlspecialchars($pesan); ?>
    </div>
    <?php endif; ?>

    <div class="header desktop-only">
        <div class="hotel-brand">
            <img src="images/logo.png" alt="The Premier Hotel Logo">
            <h1>PREMIER HOTEL</h1>
        </div>
        <div class="nav">
            <a href="#about">Tentang</a>
            <a href="#rooms">Kamar</a>
            <a href="#services">Layanan</a>
            <a href="#offers" style="color: #f39c12;">Offers</a> 
            <a href="#facilities">Fasilitas</a>
            <a href="#reviews">Review</a> <a href="#gallery">Galeri</a> <a href="#contact">Kontak</a>
            <a href="#book-now" class="btn-book-now">Book Now</a>
        </div>
    </div>
    
    <div class="header mobile-only">
        <div class="hotel-brand">
            <img src="images/logo.png" alt="The Premier Hotel Logo">
            <h1>PREMIER HOTEL</h1>
        </div>
        <div class="nav">
            <a href="#mobile-search-form" class="btn-book-now">Book</a>
        </div>
    </div>


    <div class="hero" id="home">
        <div class="hero-content">
            <h2>Luxury Redefined, Experience Premier. </h2>
            <p>Temukan ketenangan dan kemewahan yang tak tertandingi.</p>
            <a href="#book-now" class="btn-hero main-hero desktop-only" style="display: inline-block;">Pesan Sekarang & Cek Harga</a>
        </div>
    </div>
    
    <div class="search-bar-mobile mobile-only" id="mobile-search-form">
        <form action="#book-now" method="GET">
            <div class="input-group">
                <label for="tgl_check_in_mobile">Check-in</label>
                <input type="date" name="tgl_check_in_mobile" id="tgl_check_in_mobile" required min="<?php echo $today; ?>">
            </div>
            <div class="input-group">
                <label for="tgl_check_out_mobile">Check-out</label>
                <input type="date" name="tgl_check_out_mobile" id="tgl_check_out_mobile" required min="<?php echo $tomorrow; ?>">
            </div>
            <div class="input-group">
                <label for="jumlah_kamar_mobile">Jml Kamar</label> <input type="number" name="jumlah_kamar_mobile" id="jumlah_kamar_mobile" placeholder="Jumlah Kamar (Max 5)" min="1" max="5" value="1" required> </div>
            <button type="submit">Cek Harga</button> </form>
    </div>
    
    <div class="container section fade-in-element" id="offers" style="padding-top: 40px;">
        <h2>WORLD OF OFFERS</h2>
        <h3>PROMOTIONS AND EXCLUSIVE PACKAGES</h3>
        <div class="promo-grid">
            <div class="promo-card fade-in-element">
                <img src="images/promo_whoosh.jpg" alt="Stay and Dine Promo">
                <div class="promo-content">
                    <h3>STAY & DINE WITH WHOOSH</h3>
                    <p>Nikmati menginap mewah dan dapatkan **voucher makan malam eksklusif**. Tunjukkan tiket Whoosh Anda saat check-in.</p>
                    <div class="promo-actions">
                        <a href="#book-now" class="btn-view-more">Book Now</a>
                    </div>
            </div>
            </div>
            <div class="promo-card fade-in-element">
                <img src="images/promo_family.jpg" alt="Family Getaway Promo">
                <div class="promo-content">
                    <h3>FAMILY GETAWAY</h3>
                    <p>Dapatkan jaminan **Gratis Upgrade Kamar** dan perpanjangan waktu **Late Check-out hingga jam 3 sore** tanpa biaya tambahan.</p>
                    <div class="promo-actions">
                        <a href="#book-now" class="btn-view-more">Book Now</a>
                    </div>
                </div>
            </div>
            <div class="promo-card fade-in-element">
                <img src="images/promo_dinner.jpg" alt="Dinner Bed Breakfast Promo">
                <div class="promo-content">
                    <h3>DINNER, BED, & BREAKFAST</h3>
                    <p>Paket tarif fleksibel ini sudah termasuk **Sarapan** dan **Makan Malam Three-Course Set Menu** untuk dua orang dewasa.</p>
                    <div class="promo-actions">
                        <a href="#book-now" class="btn-view-more">Book Now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <hr style="border: 0; border-top: 1px solid #eee; margin: 0 5%;"/>

    <div class="container section fade-in-element" id="about">
        <h2>The Premier Experience</h2>
        <h3>Menyambut Anda dengan Kehangatan dan Kelas Dunia</h3>
        
        <div style="max-width: 900px; margin: 0px auto 40px; line-height: 1.8; color: #555; font-size: 1.05em; text-align: left;">
            <p style="font-weight: 600; color: var(--color-accent-dark); text-align: center; margin-bottom: 25px;">
                <i class="fa fa-map-marker"></i> Lokasi Strategis di Jantung Kota | <i class="fa fa-trophy"></i> Pemenang Best Luxury Hotel 2025
            </p>
            <p style="margin-bottom: 20px;">
                Didirikan pada tahun 2018, The Premier Hotel dibangun di atas filosofi keunggulan dan keramahan personal. Kami menyadari bahwa setiap perjalanan adalah unik, dan kami berdedikasi untuk memberikan pengalaman menginap yang tak terlupakan. Desain arsitektur kami memadukan elemen modern dan tradisional, menciptakan suasana elegan namun hangat.
            </p>
            <p>
                Komitmen kami adalah untuk menjaga standar layanan bintang lima dalam setiap interaksi, mulai dari sambutan di lobi hingga kualitas masakan di restoran gourmet kami. Kami bukan hanya sebuah hotel, kami adalah destinasi untuk relaksasi dan inspirasi.
            </p>
        </div>
        <div class="review-box fade-in-element">
            <i class="fa fa-quote-left"></i>
            <p>"Di Premier Hotel, kami mendefinisikan ulang makna ketenangan. Rasakan tidur nyenyak di kamar mewah dan nikmati layanan personal."</p>
        </div>
        <p style="text-align: center; max-width: 900px; margin: 0px auto; line-height: 1.8; color: #555; font-size: 1.05em;" class="fade-in-element">
            The Premier Hotel berlokasi strategis di jantung kota, menawarkan perpaduan sempurna antara kemewahan modern, keramahan personal, dan kenyamanan istirahat yang tidak tertandingi. Setiap detail telah dirancang untuk melebihi ekspektasi Anda.
        </p>
    </div>

    <div class="container section facilities-section fade-in-element" id="facilities">
        <h2>Fasilitas Eksklusif</h2>
        <h3>Segala kebutuhan Anda terpenuhi dalam kemewahan</h3>
        
        <div class="facilities-layout">
            <div class="facilities-text fade-in-element">
                <h4>Gaya Hidup Premier</h4>
                <p>Kami menyediakan fasilitas lengkap untuk menjaga kesehatan, bisnis, dan relaksasi Anda selama menginap. Mulai dari sesi bisnis yang produktif hingga *me time* di spa.</p>
                <img src="<?php echo $facilities_image; ?>" alt="default_facility.jpg" style="width: 100%; height: 350px; object-fit: cover; border-radius: 10px; margin-top: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            </div>
            
            <div class="facilities-grid">
                <?php foreach ($fasilitas_data as $f): 
                    $img_path = $fasilitas_map[$f['nama']] ?? 'images/default_facility.jpg'; 
                ?>
                <div class="facility-item-card fade-in-element">
                    <img src="<?php echo htmlspecialchars($img_path); ?>" alt="Gambar <?php echo htmlspecialchars($f['nama']); ?>">
                    <div class="facility-card-body">
                        <h4><?php echo htmlspecialchars($f['nama']); ?></h4>
                        <p class="desktop-only"><?php echo htmlspecialchars($f['deskripsi']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            </div>
    </div>

    <div class="container section fade-in-element" id="services">
        <h2>Layanan Istimewa</h2>
        <h3>Pilihan tambahan untuk menyempurnakan pengalaman menginap Anda</h3>
        <div class="promo-grid"> 
            <?php 
            foreach ($layanan_data as $i => $layanan): 
                // Menggunakan ID layanan untuk memetakan icon
                $icon = $service_icons[$layanan['id_layanan']] ?? 'fa fa-star';
            ?>
            <div class="service-item fade-in-element">
                <i class="<?php echo $icon; ?>"></i>
                <h4><?php echo htmlspecialchars($layanan['nama_layanan']); ?></h4>
                <span>Rp <?php echo number_format($layanan['harga_layanan'], 0, ',', '.'); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="container section reviews-section fade-in-element" id="reviews">
        <h2>Apa Kata Tamu Kami</h2>
        <h3>Ulasan Jujur dari Pengalaman Menginap Terbaik</h3>
        
        <div class="reviews-grid">
            
            <div class="review-card fade-in-element">
                <div class="stars">
                    <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i>
                </div>
                <p>"Pelayanan kamar paling cepat yang pernah saya alami. Kamarnya bersih, dan sarapannya luar biasa. Nilai 10/10 untuk Premier Hotel!"</p>
                <h5>Rizky A.</h5>
                <span>Bisnis, Jakarta</span>
            </div>
            
            <div class="review-card fade-in-element">
                <div class="stars">
                    <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star-half-o"></i>
                </div>
                <p>"Kolam renang *infinity*-nya menakjubkan di sore hari. Staf Concierge sangat membantu mengurus tiket *tour* kami."</p>
                <h5>Monica S.</h5>
                <span>Liburan Keluarga, Bandung</span>
            </div>
            
            <div class="review-card fade-in-element desktop-only">
                <div class="stars">
                    <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i>
                </div>
                <p>"Meeting Ballroom-nya modern dan canggih. Acara kantor kami berjalan sukses berkat dukungan tim *Event* Hotel."</p>
                <h5>Mr. Alex C.</h5>
                <span>Event Perusahaan, Singapore</span>
            </div>
            
        </div>
    </div>
    <div class="container section fade-in-element" id="rooms">
        <h2>Pilihan Akomodasi</h2>
        <h3>Temukan kamar yang paling sesuai dengan gaya perjalanan Anda</h3>
        <div class="room-grid">
            <?php foreach ($tipe_data as $tipe): 
    // 1. Bersihkan string dari database menggunakan trim()
    $tipe_nama_bersih = trim($tipe['nama_tipe']); 
    
    // 2. Gunakan nama yang sudah bersih untuk mapping
    $img_path = $image_map[$tipe_nama_bersih] ?? 'images/suite.png';
?>
            <div class="room-card fade-in-element">
                <img src="<?php echo htmlspecialchars($img_path); ?>" alt="Gambar <?php echo htmlspecialchars($tipe['nama_tipe']); ?>">
                <div class="card-body">
                    <h3><?php echo htmlspecialchars($tipe['nama_tipe']); ?></h3>
                    <p class="price" data-id-tipe="<?php echo htmlspecialchars($tipe['id_tipe']); ?>" data-harga="<?php echo htmlspecialchars($tipe['harga_per_malam']); ?>">
                        Rp <?php echo number_format($tipe['harga_per_malam'], 0, ',', '.'); ?><span> / malam</span>
                    </p>
                    <p><?php echo htmlspecialchars($tipe['deskripsi']); ?></p>
                    <a href="#book-now" class="btn-submit btn-select-room" data-id-tipe="<?php echo htmlspecialchars($tipe['id_tipe']); ?>" style="margin-top: 20px;">Pilih Kamar Ini</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <hr style="border: 0; border-top: 1px solid #eee; margin: 0 5%;"/>

    <div class="container section fade-in-element" id="gallery">
        <h2>Photo Gallery</h2>
        <h3>Momen Eksklusif di Premier Hotel</h3>
        <div class="gallery-grid">
            <div class="gallery-item fade-in-element"><img src="images/gallery_1.jpg" alt="Gallery Image 1"></div>
            <div class="gallery-item fade-in-element"><img src="images/gallery_2.jpg" alt="Gallery Image 2"></div>
            <div class="gallery-item fade-in-element"><img src="images/gallery_3.jpg" alt="Gallery Image 3"></div>
            <div class="gallery-item fade-in-element"><img src="images/gallery_4.jpg" alt="Gallery Image 4"></div>
            <div class="gallery-item fade-in-element"><img src="images/gallery_5.jpg" alt="Gallery Image 5"></div>
            <div class="gallery-item fade-in-element"><img src="images/gallery_6.jpg" alt="Gallery Image 6"></div>
        </div>
        <p style="text-align: center; margin-top: 40px; color: var(--color-text-light); font-size: 0.9em;">Di balik bingkai digital ini, kemewahan sesungguhnya menanti. Harap unggah citra asli hotel Anda untuk menyajikan realita Premier</p>
    </div>
    <div class="container section fade-in-element" id="book-now" style="background-color: var(--color-bg-soft); border-radius: 15px;">
        <h2>FORM RESERVASI</h2>
        <h3>Lengkapi detail Anda untuk konfirmasi pemesanan</h3>
        <form action="pemesanan_proses.php" method="POST" class="booking-form fade-in-element">

            <h4 style="font-family: var(--font-serif); margin-bottom: 30px; border-bottom: 1px solid #ddd; padding-bottom: 15px; text-align: left; font-size: 1.8em; color: var(--color-accent-dark);">Data Pemesan</h4>

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap *</label>
                <input type="text" name="nama_lengkap" id="nama_lengkap" placeholder="Contoh: Rendi Sudrajat" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" name="email" id="email" placeholder="contoh@email.com" required>
                </div>
                <div class="form-group">
                    <label for="no_hp">Nomor HP *</label>
                    <input type="tel" name="no_hp" id="no_hp" placeholder="Contoh: 081234567890" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="jenis_identitas">Jenis Identitas *</label>
                    <select name="jenis_identitas" id="jenis_identitas" required>
                        <option value="">-- Pilih Jenis Identitas --</option>
                        <option value="KTP">KTP (WNI)</option>
                        <option value="PASPOR">PASPOR (WNA)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="no_identitas">Nomor Identitas *</label>
                    <input type="text" name="no_identitas" id="no_identitas" placeholder="Masukkan Nomor KTP/Paspor" required>
                </div>
            </div>

            <div class="form-group">
                <label for="alamat">Alamat Lengkap</label>
                <textarea name="alamat" id="alamat" rows="3" placeholder="Alamat sesuai KTP/Paspor"></textarea>
            </div>

            <h4 style="font-family: var(--font-serif); margin-top: 40px; margin-bottom: 30px; border-bottom: 1px solid #ddd; padding-bottom: 15px; text-align: left; font-size: 1.8em; color: var(--color-accent-dark);">Detail Pemesanan</h4>

            <div class="form-row">
                <div class="form-group">
                    <label for="tgl_check_in">Tanggal Check-in *</label>
                    <input type="date" name="tgl_check_in" id="tgl_check_in" required min="<?php echo $today; ?>" value="<?php echo $_GET['tgl_check_in_mobile'] ?? $today; ?>">
                </div>
                <div class="form-group">
                    <label for="tgl_check_out">Tanggal Check-out *</label>
                    <input type="date" name="tgl_check_out" id="tgl_check_out" required min="<?php echo $tomorrow; ?>" value="<?php echo $_GET['tgl_check_out_mobile'] ?? $tomorrow; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="id_tipe_kamar">Tipe Kamar *</label>
                    <select name="id_tipe_kamar" id="id_tipe_kamar" required>
                        <option value="">-- Pilih Tipe Kamar --</option>
                        <?php foreach ($tipe_data as $tipe): ?>
                        <option value="<?php echo htmlspecialchars($tipe['id_tipe']); ?>" data-harga="<?php echo htmlspecialchars($tipe['harga_per_malam']); ?>">
                            <?php echo htmlspecialchars($tipe['nama_tipe']); ?> (Rp <?php echo number_format($tipe['harga_per_malam'], 0, ',', '.'); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="jumlah_kamar">Jumlah Kamar *</label>
                    <input type="number" name="jumlah_kamar" id="jumlah_kamar" required min="1" max="5" value="<?php echo $_GET['jumlah_kamar_mobile'] ?? 1; ?>"> </div>
            </div>

            <input type="hidden" name="total_harga" id="total_harga" value="0">

            <div class="form-group" style="border-top: 1px solid #ddd; margin-top: 30px; padding-top: 20px;">
                <label style="font-size: 1.2em; color: var(--color-text-dark);">Total Biaya Estimasi:</label>
                <h3 id="display_total_harga" style="text-align: left; margin: 5px 0 20px 0; font-size: 2.2em; color: var(--color-accent-dark); font-weight: 700; font-family: var(--font-sans);">Rp 0</h3>
            </div>

            <button type="submit" class="btn-submit">Selesaikan Pemesanan (Bayar di Tempat)</button>
        </form>
    </div>

    <div class="footer fade-in-element" id="contact">
        <div class="container">
            <h4>THE PREMIER HOTEL</h4>
            <p>Jl. Jendral Sudirman No. 100, Jakarta</p>
            <p>+62 21 555 9000 | reservation@premierhotel.com</p>
            <div class="social-links" style="margin-top: 25px;">
                <a href="#" target="_blank"><i class="fa fa-facebook"></i></a>
                <a href="#" target="_blank"><i class="fa fa-twitter"></i></a>
                <a href="#" target="_blank"><i class="fa fa-instagram"></i></a>
            </div>
            <p style="margin-top: 30px; font-size: 0.8em; color: #888;">&copy; <?php echo date('Y'); ?> The Premier Hotel. All rights reserved.</p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // [1] Header Scroll Effect
            const header = document.querySelector('.header.desktop-only');
            if (header) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 50) {
                        header.classList.add('scrolled');
                    } else {
                        header.classList.remove('scrolled');
                    }
                });
            }

            // [2] Fade-in Animation Observer (Sama)
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target); 
                    }
                });
            }, { threshold: 0.1 }); 

            document.querySelectorAll('.fade-in-element').forEach(el => {
                observer.observe(el);
            });
            
            // [3] Toast Message Logic (Sama)
            const toast = document.getElementById('toast');
            if (toast) {
                setTimeout(() => {
                    toast.classList.add('show');
                }, 100); 
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 6000); 
            }

            // [4] Perhitungan Harga Dinamis
            const checkIn = document.getElementById('tgl_check_in');
            const checkOut = document.getElementById('tgl_check_out');
            const tipeKamar = document.getElementById('id_tipe_kamar');
            const jumlahKamar = document.getElementById('jumlah_kamar');
            const totalHargaInput = document.getElementById('total_harga');
            const displayTotalHarga = document.getElementById('display_total_harga');
            const today = "<?php echo $today; ?>";

            function hitungDurasi(tglCI, tglCO) {
                if (!tglCI || !tglCO) return 0;
                const dateCI = new Date(tglCI);
                const dateCO = new Date(tglCO);
                const diffTime = dateCO.getTime() - dateCI.getTime();
                const durasi = Math.floor(diffTime / (1000 * 60 * 60 * 24));
                return durasi > 0 ? durasi : 0;
            }

            function hitungTotalHarga() {
                const tglCI = checkIn.value;
                const tglCO = checkOut.value;
                const jmlKamar = parseInt(jumlahKamar.value) || 0;
                
                let hargaPerMalam = 0;
                if (tipeKamar.value) {
                    const selectedOption = tipeKamar.options[tipeKamar.selectedIndex];
                    hargaPerMalam = parseFloat(selectedOption.getAttribute('data-harga')) || 0;
                }

                const durasi = hitungDurasi(tglCI, tglCO);
                let total = hargaPerMalam * jmlKamar * durasi;

                // Validasi Cek Out
                if (durasi === 0 && tglCI && tglCO) {
                    displayTotalHarga.textContent = 'Rp 0 (Min. 1 malam)';
                    totalHargaInput.value = 0;
                    return;
                }

                // Update Input Hidden dan Display
                totalHargaInput.value = total;
                displayTotalHarga.textContent = 'Rp ' + total.toLocaleString('id-ID');
            }

            // Event listeners untuk perhitungan harga
            checkIn.addEventListener('change', hitungTotalHarga);
            checkOut.addEventListener('change', hitungTotalHarga);
            tipeKamar.addEventListener('change', hitungTotalHarga);
            jumlahKamar.addEventListener('input', hitungTotalHarga);

            // Logic Tombol "Pilih Kamar Ini"
            document.querySelectorAll('.btn-select-room').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const idTipe = this.getAttribute('data-id-tipe');
                    tipeKamar.value = idTipe;
                    hitungTotalHarga(); // Recalculate immediately
                    // Scroll ke form
                    document.getElementById('book-now').scrollIntoView({ behavior: 'smooth' });
                });
            });

            // Inisiasi perhitungan saat halaman dimuat
            hitungTotalHarga();
        });
    </script>
    
  <script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src='https://embed.tawk.to/690d399043ae26195bde436a/1j9dqhn8u';
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
    </body>
</html>