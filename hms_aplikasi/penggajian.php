<?php
// File: hms_project/hms_aplikasi/penggajian.php (Halaman Administrasi Penggajian)

// Pastikan koneksi dan sesi sudah diurus 
@include 'koneksi.php'; // Asumsi 'koneksi.php' berada di folder yang sama (hms_aplikasi)

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- SKEMA GAJI BERDASARKAN JABATAN (Gaji Dasar Bulanan) ---
$skema_gaji = [
    'Manager' => 13000000,
    'Staff' => 8000000,
    'Karyawan' => 6000000, // Jabatan umum/sekelas karyawan
];

// --- Data Karyawan (20 ENTRI SESUAI PERMINTAAN USER) ---
// Note: Dalam implementasi DB nyata, data ini akan diambil dari tabel karyawan
$karyawan_data = [
    // MANAGERS (3 ORANG)
    ['id' => 101, 'nama' => 'Rina Sasmita', 'jabatan' => 'Manager', 'gaji_pokok' => $skema_gaji['Manager'], 'tunjangan' => 0],
    ['id' => 105, 'nama' => 'Citra Dewi', 'jabatan' => 'Manager', 'gaji_pokok' => $skema_gaji['Manager'], 'tunjangan' => 0],
    ['id' => 110, 'nama' => 'Handoko Saputra', 'jabatan' => 'Manager', 'gaji_pokok' => $skema_gaji['Manager'], 'tunjangan' => 0],
    
    // STAFF (7 ORANG)
    ['id' => 102, 'nama' => 'Bambang Irawan', 'jabatan' => 'Staff', 'gaji_pokok' => $skema_gaji['Staff'], 'tunjangan' => 0],
    ['id' => 104, 'nama' => 'Agus Catur', 'jabatan' => 'Staff', 'gaji_pokok' => $skema_gaji['Staff'], 'tunjangan' => 0],
    ['id' => 106, 'nama' => 'Dini Lestari', 'jabatan' => 'Staff', 'gaji_pokok' => $skema_gaji['Staff'], 'tunjangan' => 0],
    ['id' => 108, 'nama' => 'Eko Prasetyo', 'jabatan' => 'Staff', 'gaji_pokok' => $skema_gaji['Staff'], 'tunjangan' => 0],
    ['id' => 112, 'nama' => 'Fajar Maulana', 'jabatan' => 'Staff', 'gaji_pokok' => $skema_gaji['Staff'], 'tunjangan' => 0],
    ['id' => 114, 'nama' => 'Galih Ramadhan', 'jabatan' => 'Staff', 'gaji_pokok' => $skema_gaji['Staff'], 'tunjangan' => 0],
    ['id' => 116, 'nama' => 'Husnul Khotimah', 'jabatan' => 'Staff', 'gaji_pokok' => $skema_gaji['Staff'], 'tunjangan' => 0],
    
    // KARYAWAN UMUM (10 ORANG)
    ['id' => 103, 'nama' => 'Susi Susanti', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 107, 'nama' => 'Jaya Kusuma', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 109, 'nama' => 'Indah Wati', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 111, 'nama' => 'Kirana Putri', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 113, 'nama' => 'Lutfi Adam', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 115, 'nama' => 'Maya Sari', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 117, 'nama' => 'Nanda Darmawan', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 118, 'nama' => 'Oki Ramadhan', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 119, 'nama' => 'Pandu Ganesha', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
    ['id' => 120, 'nama' => 'Qori Zulkifli', 'jabatan' => 'Karyawan', 'gaji_pokok' => $skema_gaji['Karyawan'], 'tunjangan' => 0],
]; // TOTAL: 20 Karyawan

// Inisialisasi variabel perhitungan
$gaji_karyawan_dipilih = null;
$nama_karyawan_dipilih = '';
$gaji_pokok = 0; // Gaji Pokok + Tunjangan (Nilai Dasar)
$tunjangan = 0;
$bonus = 0;
$potongan_manual = 0; // Potongan selain absensi (misal: pinjaman)
$hari_tidak_masuk = 0;
$potongan_absensi = 0;
$total_potongan = 0;
$gaji_bersih = 0;
$pesan_perhitungan = '';

// Fungsi untuk format mata uang Rupiah
function formatRupiah($angka) {
    // Pastikan input adalah angka
    if (!is_numeric($angka)) $angka = 0;
    return 'Rp ' . number_format($angka, 0, ',', '.');
}


// --- Logic Perhitungan Gaji (saat form disubmit) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hitung_gaji'])) {
    $id_karyawan = (int)$_POST['id_karyawan'];
    
    // 1. Ambil Input
    $bonus = (float)str_replace(['Rp ', '.', ','], '', $_POST['bonus']); 
    $potongan_manual = (float)str_replace(['Rp ', '.', ','], '', $_POST['potongan_manual']); 
    $hari_tidak_masuk = (int)$_POST['hari_tidak_masuk'];
    
    // Ambil data karyawan yang dipilih
    foreach ($karyawan_data as $k) {
        if ($k['id'] === $id_karyawan) {
            $gaji_karyawan_dipilih = $k;
            break;
        }
    }
    
    if ($gaji_karyawan_dipilih) {
        $nama_karyawan_dipilih = $gaji_karyawan_dipilih['nama'];
        $gaji_pokok_dasar = $gaji_karyawan_dipilih['gaji_pokok']; // Gaji Dasar (contoh: 13, 8, atau 6 juta)
        
        // 2. HITUNG POTONGAN ABSENSI (Asumsi 25 hari kerja efektif per bulan)
        $nilai_potongan_per_hari = round($gaji_pokok_dasar / 25);
        $potongan_absensi = $nilai_potongan_per_hari * $hari_tidak_masuk;

        // 3. HITUNG TOTAL POTONGAN
        $total_potongan = $potongan_absensi + $potongan_manual;
        
        // 4. HITUNG GAJI BERSIH
        // RUMUS GAJI BERSIH: Gaji Pokok Dasar + Bonus - Total Potongan
        $gaji_bersih = $gaji_pokok_dasar + $bonus - $total_potongan;
        
        // Set variabel untuk tampilan hasil
        $gaji_pokok = $gaji_pokok_dasar; 
        
        $pesan_perhitungan = "Perhitungan Gaji untuk **{$nama_karyawan_dipilih}** (ID: {$id_karyawan}) Selesai.";
    }
}


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Penggajian - Premier Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .card-header { background-color: #007bff; color: white; }
        .result-box { background-color: #e9ecef; border: 1px solid #ced4da; padding: 15px; border-radius: 5px; }
        .gaji-pokok-label { font-weight: bold; color: #198754; } 
    </style>
</head>
<body>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-lg border-0">
                <div class="card-header text-center">
                    <h2><i class="fas fa-calculator"></i> Sistem Penggajian Karyawan - Premier Hotel</h2>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($pesan_perhitungan): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Berhasil!</strong> <?= $pesan_perhitungan; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <h5 class="card-title mb-3"><i class="fas fa-file-invoice"></i> Hitung Gaji Bulanan</h5>
                    <form method="POST" action="">
                        <input type="hidden" name="hitung_gaji" value="1">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label for="id_karyawan" class="form-label">Pilih Karyawan</label>
                                <select class="form-select" id="id_karyawan" name="id_karyawan" required>
                                    <option value="">-- Pilih Karyawan --</option>
                                    <?php foreach ($karyawan_data as $k): ?>
                                        <option value="<?= $k['id']; ?>" <?= ($gaji_karyawan_dipilih['id'] ?? 0) == $k['id'] ? 'selected' : ''; ?>>
                                            <?= $k['nama'] . ' (' . $k['jabatan'] . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="hari_tidak_masuk" class="form-label">Hari Tidak Masuk (Alfa/Izin)</label>
                                <input type="number" class="form-control" id="hari_tidak_masuk" name="hari_tidak_masuk" value="<?= $hari_tidak_masuk; ?>" min="0" required>
                            </div>
                            <div class="col-md-3">
                                <label for="bonus" class="form-label">Bonus / Lembur (Rp)</label>
                                <input type="text" class="form-control input-rupiah" id="bonus" name="bonus" value="<?= formatRupiah($bonus); ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="potongan_manual" class="form-label">Potongan Lain (Rp)</label>
                                <input type="text" class="form-control input-rupiah" id="potongan_manual" name="potongan_manual" value="<?= formatRupiah($potongan_manual); ?>" required>
                            </div>
                        </div>
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-dollar-sign"></i> Hitung Gaji Bersih</button>
                        </div>
                    </form>

                    <hr class="my-4">
                    <h5 class="card-title mb-3"><i class="fas fa-hand-holding-usd"></i> Rincian Gaji</h5>
                    <div class="result-box">
                        <?php if ($gaji_bersih > 0): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Nama Karyawan:</strong> <?= $nama_karyawan_dipilih; ?></p>
                                    <p><strong>Jabatan:</strong> <?= $gaji_karyawan_dipilih['jabatan'] ?? '-'; ?></p>
                                    <p class="gaji-pokok-label"><strong>Gaji Pokok & Tunjangan:</strong> <?= formatRupiah($gaji_pokok); ?> (Gaji Dasar)</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Pemasukan Lain (Bonus):</strong> <span class="text-success">+ <?= formatRupiah($bonus); ?></span></p>
                                    
                                    <p class="text-danger mb-0"><strong>Potongan Absensi (<?= $hari_tidak_masuk; ?> Hari):</strong> - <?= formatRupiah($potongan_absensi); ?></p>
                                    <p class="text-danger"><strong>Potongan Lain (Manual):</strong> - <?= formatRupiah($potongan_manual); ?></p>
                                    
                                    <p class="mt-2 border-top pt-2"><strong>Total Potongan:</strong> <span class="text-danger"><?= formatRupiah($total_potongan); ?></span></p>
                                    <h4 class="mt-3">Gaji Bersih Diterima: <span class="text-primary"><?= formatRupiah($gaji_bersih); ?></span></h4>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-center text-muted">Silakan pilih karyawan dan masukkan data perhitungan.</p>
                        <?php endif; ?>
                    </div>

                    <hr class="my-4">
                    <h5 class="card-title mb-3"><i class="fas fa-users"></i> Data Gaji Dasar Karyawan (Total: <?= count($karyawan_data); ?> Orang)</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Jabatan</th>
                                    <th>Gaji Pokok & Tunjangan (Dasar)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($karyawan_data as $k): ?>
                                <tr>
                                    <td><?= $k['id']; ?></td>
                                    <td><?= $k['nama']; ?></td>
                                    <td><?= $k['jabatan']; ?></td>
                                    <td><span class="gaji-pokok-label"><?= formatRupiah($k['gaji_pokok']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Script untuk formatting input Rupiah secara otomatis (agar lebih mudah diisi)
    document.addEventListener('DOMContentLoaded', function() {
        const rupiahInputs = document.querySelectorAll('.input-rupiah');

        rupiahInputs.forEach(input => {
            function formatCurrency(e) {
                let value = e.target.value;
                value = value.replace(/[^0-9]/g, ''); 
                
                if (value) {
                    e.target.value = new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        minimumFractionDigits: 0
                    }).format(value).replace('IDR', 'Rp');
                } else {
                    e.target.value = 'Rp 0';
                }
            }

            formatCurrency({ target: input });

            input.addEventListener('keyup', formatCurrency);
            
            input.addEventListener('blur', (e) => {
                if(e.target.value.trim() === '' || e.target.value.trim() === 'Rp') {
                    e.target.value = 'Rp 0'; 
                }
            });
            
            // Saat form disubmit, hapus format Rupiah agar PHP bisa memproses angka
            input.closest('form').addEventListener('submit', function() {
                rupiahInputs.forEach(inputToClean => {
                    let rawValue = inputToClean.value.replace(/[^0-9]/g, '');
                    inputToClean.value = rawValue; 
                });
            });
        });
    });
</script>

</body>
</html>