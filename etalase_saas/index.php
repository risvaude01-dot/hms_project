<?php 
// index.php - Landing Page Marketing Sunyi

$app_name = "SOLUSI UKM MIKRO"; // Nama Etalase Anda

// --- PERBAIKAN: Link tujuan diarahkan ke halaman Pendaftaran Trial ---
// Asumsi: trial_signup.php berada di folder hms_aplikasi/ (satu level di atas etalase_saas/)
$trial_signup_url = "../hms_aplikasi/trial_signup.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $app_name; ?> - Aplikasi Bisnis Murah</title>
    <style>
        body { font-family: sans-serif; margin: 0; background-color: #f4f7f6; color: #333; }
        .header { background-color: #2c3e50; color: white; padding: 20px; text-align: center; }
        .container { max-width: 1100px; margin: 0 auto; padding: 20px; }
        .hero { text-align: center; padding: 60px 20px; background-color: white; margin-bottom: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.05); }
        .hero h1 { color: #2980b9; font-size: 2.5em; margin-bottom: 10px; }
        .hero p { font-size: 1.2em; color: #7f8c8d; }
        .product-list { display: flex; gap: 30px; justify-content: center; }
        .product-card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 45%; text-align: center; transition: transform 0.3s; }
        .product-card:hover { transform: translateY(-5px); }
        .product-card h3 { color: #e74c3c; margin-top: 0; }
        .product-card img { max-width: 100%; height: auto; margin-bottom: 15px; border-radius: 4px; border: 1px solid #ccc; }
        .btn-trial { 
            display: inline-block; padding: 10px 20px; margin-top: 15px; 
            background-color: #2ecc71; color: white; text-decoration: none; 
            border-radius: 5px; font-weight: bold; transition: background-color 0.3s;
        }
        .btn-trial:hover { background-color: #27ae60; }
        .footer { text-align: center; padding: 20px; color: #7f8c8d; font-size: 0.9em; border-top: 1px solid #ddd; margin-top: 40px; }
    </style>
</head>
<body>

    <div class="header">
        <h1><?php echo $app_name; ?></h1>
    </div>

    <div class="container">
        
        <div class="hero">
            <h1>Stop Ribet Pakai Kertas & Excel!</h1>
            <p>Solusi Aplikasi Online Super Murah untuk Bisnis Kecil dan UKM. Siap Pakai, Bayar Langganan Murah!</p>
        </div>

        <div class="product-list">
            
            <div class="product-card">
                <h3>ReservasiKu - Mesin Booking Otomatis</h3>
                <p>Khusus untuk Salon, Barbershop, Bengkel, atau Jasa. Biarkan pelanggan Anda booking sendiri 24 jam!</p>
                <div style="border: 1px solid #ccc; height: 150px; line-height: 150px; background-color: #ecf0f1;">[Mockup Form Booking Anda]</div>
                <a href="<?php echo $trial_signup_url; ?>" class="btn-trial">🔥 Coba Gratis 30 Hari!</a>
            </div>

            <div class="product-card">
                <h3>AbsenKilat - Rekap Absensi Kilat</h3>
                <p>Sistem Absensi Karyawan harian. Langsung rekap total jam kerja untuk gajian. Cocok untuk Toko & Warung.</p>
                <div style="border: 1px solid #ccc; height: 150px; line-height: 150px; background-color: #ecf0f1;">[Mockup Rekap Absensi]</div>
                <a href="<?php echo $trial_signup_url; ?>" class="btn-trial">🔥 Coba Gratis 30 Hari!</a>
            </div>

        </div>
        
    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> <?php echo $app_name; ?>. Dibuat oleh Developer Pemalu.
    </div>

</body>
</html>