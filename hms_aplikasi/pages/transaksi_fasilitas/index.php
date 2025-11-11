<?php
// File: index.php
// LOKASI: hms_project/hms_aplikasi/pages/transaksi_fasilitas/index.php

// PERBAIKAN JALUR: Keluar dari 'transaksi_fasilitas', keluar dari 'pages', lalu ke 'koneksi.php'
include '../../koneksi.php'; 

// --- Cek status koneksi di awal ---
if (!$koneksi) {
    die("❌ ERROR FATAL: Gagal Terhubung ke Database.");
}
// --------------------------------------------------

$message = '';
if (isset($_GET['msg'])) {
    // Menampilkan pesan error dari proses.php
    $message = htmlspecialchars($_GET['msg']); 
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Transaksi Fasilitas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>

    <div class="container my-5">
        <h2 class="mb-4 pb-2 border-bottom">📝 Manajemen Transaksi Fasilitas</h2>

        <?php 
        // Perbaikan: Tampilkan pesan dengan warna yang sesuai (jika proses.php mengirimkan error)
        if ($message): 
            $alert_class = (strpos($message, 'Gagal') !== false || strpos($message, 'Error') !== false || strpos($message, 'fatal') !== false) ? 'alert-danger' : 'alert-success';
        ?>
            <div class="alert <?php echo $alert_class; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <?php
            // --- INISIALISASI VARIABEL FORM ---
            $is_edit = false;
            $id_transaksi = '';
            $id_tamu = ''; // ID Tamu yang akan diisi
            $id_fasilitas = '';
            $tgl_sewa = date('Y-m-d\TH:i'); // Default ke waktu sekarang
            $durasi_satuan = ''; 
            $total_harga = ''; 
            $status_transaksi = 'Pending'; // Default status
            $form_title = "Tambah Transaksi Baru";

            if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
                $is_edit = true;
                $id_transaksi = (int)$_GET['id'];
                $form_title = "Edit Transaksi ID: " . $id_transaksi;

                // Query SELECT dari transaksi_fasilitas
                $query_edit = mysqli_query($koneksi, "SELECT * FROM transaksi_fasilitas WHERE id_transaksi='$id_transaksi'");
                $data = mysqli_fetch_assoc($query_edit);

                if ($data) {
                    $id_tamu = $data['id_tamu'];
                    $id_fasilitas = $data['id_fasilitas'];
                    $tgl_sewa = date('Y-m-d\TH:i', strtotime($data['tgl_sewa'])); 
                    $durasi_satuan = $data['durasi_satuan'];
                    $total_harga = $data['total_harga'];
                    $status_transaksi = $data['status_transaksi'];
                } else {
                    echo "<div class='alert alert-danger'>Data transaksi tidak ditemukan!</div>";
                    $is_edit = false; 
                }
            }
            ?>
            <div class="card-header bg-primary text-white">
                <h3 class="h5 mb-0"><?php echo $form_title; ?></h3>
            </div>
            <div class="card-body">
                <form action="proses.php" method="POST">
                    <?php if ($is_edit): ?>
                        <input type="hidden" name="id_transaksi" value="<?php echo $id_transaksi; ?>">
                        <input type="hidden" name="action" value="update">
                    <?php else: ?>
                        <input type="hidden" name="action" value="insert">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="id_tamu" class="form-label">Tamu (Wajib Pilih!):</label>
                            <select id="id_tamu" name="id_tamu" class="form-select" required>
                                <option value="" disabled <?php echo empty($id_tamu) ? 'selected' : ''; ?>>-- Pilih Tamu --</option>
                                <?php 
                                // Ambil daftar tamu (atau hanya tamu yang sedang checked-in jika Anda punya tabel status)
                                // Query JOIN Tamu dan Booking (opsional, jika Anda ingin membatasi ke Checked-in saja)
                                $tamu_q = mysqli_query($koneksi, "SELECT id_tamu, nama_lengkap, id_card FROM tamu ORDER BY nama_lengkap");
                                
                                if ($tamu_q) { 
                                    while($t = mysqli_fetch_assoc($tamu_q)) {
                                        $selected = ($id_tamu == $t['id_tamu']) ? 'selected' : '';
                                        echo "<option value='{$t['id_tamu']}' {$selected}>#{$t['id_tamu']} - {$t['nama_lengkap']} ({$t['id_card']})</option>";
                                    }
                                } else {
                                    echo "<option value=''>!! Error: Tabel Tamu tidak ditemukan !!</option>";
                                }
                                ?>
                            </select>
                            <div class="form-text text-danger">Pilih tamu yang valid agar transaksi fasilitas dapat tersimpan.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="id_fasilitas" class="form-label">Fasilitas:</label>
                            <select id="id_fasilitas" name="id_fasilitas" class="form-select" required>
                                <option value="" disabled <?php echo empty($id_fasilitas) ? 'selected' : ''; ?>>-- Pilih Fasilitas --</option>
                                <?php 
                                $fasilitas_q = mysqli_query($koneksi, "SELECT id_fasilitas, nama_fasilitas, harga_per_satuan, satuan_sewa FROM fasilitas ORDER BY nama_fasilitas");
                                if ($fasilitas_q) { 
                                    while($f = mysqli_fetch_assoc($fasilitas_q)) {
                                        $selected = ($id_fasilitas == $f['id_fasilitas']) ? 'selected' : '';
                                        echo "<option value='{$f['id_fasilitas']}' data-harga='{$f['harga_per_satuan']}' data-satuan='{$f['satuan_sewa']}' {$selected}>{$f['nama_fasilitas']} (Rp ".number_format($f['harga_per_satuan'], 0, ',', '.')." / {$f['satuan_sewa']})</option>";
                                    }
                                } else {
                                    echo "<option value=''>!! Error: Tabel Fasilitas tidak ditemukan !!</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tgl_sewa" class="form-label">Tanggal & Waktu Sewa:</label>
                            <input type="datetime-local" id="tgl_sewa" name="tgl_sewa" value="<?php echo $tgl_sewa; ?>" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="durasi_satuan" class="form-label">Durasi Sewa (Angka):</label>
                            <input type="number" id="durasi_satuan" name="durasi_satuan" value="<?php echo $durasi_satuan; ?>" class="form-control" required min="1">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="total_harga" class="form-label">Total Harga:</label>
                            <input type="number" step="0.01" id="total_harga" name="total_harga" value="<?php echo $total_harga; ?>" class="form-control" required readonly>
                            <div class="form-text">Harga dihitung otomatis berdasarkan Durasi dan Fasilitas yang dipilih.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status_transaksi" class="form-label">Status Transaksi:</label>
                            <select id="status_transaksi" name="status_transaksi" class="form-select" required>
                                <option value="Pending" <?php echo ($status_transaksi == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="Paid" <?php echo ($status_transaksi == 'Paid') ? 'selected' : ''; ?>>Paid</option>
                                <option value="Cancelled" <?php echo ($status_transaksi == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success mt-3 me-2">
                        <?php echo $is_edit ? 'Simpan Perubahan' : 'Tambah Transaksi'; ?>
                    </button>
                    <?php if ($is_edit): ?>
                        <a href="index.php" class="btn btn-secondary mt-3">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <h3 class="mt-5 mb-3">📊 Data Transaksi Fasilitas</h3>
        
        <table class="table table-striped table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>ID Transaksi</th>
                    <th>ID Tamu</th>
                    <th>Nama Fasilitas</th>
                    <th>Tgl Sewa</th>
                    <th>Durasi</th>
                    <th>Total Harga (Rp)</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                // Query JOIN yang sudah diperbaiki
                $query = "
                    SELECT 
                        tf.*, 
                        f.nama_fasilitas, 
                        f.satuan_sewa,
                        t.nama_lengkap AS nama_tamu
                    FROM 
                        transaksi_fasilitas tf  
                    INNER JOIN 
                        fasilitas f ON tf.id_fasilitas = f.id_fasilitas 
                    INNER JOIN
                        tamu t ON tf.id_tamu = t.id_tamu
                    ORDER BY 
                        tf.tgl_sewa DESC
                ";
                $result = mysqli_query($koneksi, $query);

                if (!$result || mysqli_num_rows($result) == 0) {
                    echo "<tr><td colspan='9' class='text-center text-danger'>Tidak ada data transaksi atau Error Query: " . mysqli_error($koneksi) . "</td></tr>";
                } else {
                    while ($data = mysqli_fetch_assoc($result)) {
                ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo $data['id_transaksi']; ?></td>
                    <td><span title="<?php echo htmlspecialchars($data['nama_tamu']); ?>">#<?php echo $data['id_tamu']; ?></span></td>
                    <td><?php echo $data['nama_fasilitas']; ?></td>
                    <td><?php echo date('d-m-Y H:i', strtotime($data['tgl_sewa'])); ?></td>
                    <td><?php echo $data['durasi_satuan'] . ' ' . $data['satuan_sewa']; ?></td>
                    <td><?php echo number_format($data['total_harga'], 2, ',', '.'); ?></td>
                    <td><span class="badge bg-<?php echo ($data['status_transaksi'] == 'Paid' ? 'success' : ($data['status_transaksi'] == 'Pending' ? 'warning text-dark' : 'danger')); ?>"><?php echo $data['status_transaksi']; ?></span></td>
                    <td>
                        <a href="index.php?action=edit&id=<?php echo $data['id_transaksi']; ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="proses.php?action=delete&id=<?php echo $data['id_transaksi']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini?');">Hapus</a>
                    </td>
                </tr>
                <?php } 
                }?>
            </tbody>
        </table>

    </div> 
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const idFasilitas = document.getElementById('id_fasilitas');
            const durasiSatuan = document.getElementById('durasi_satuan');
            const totalHarga = document.getElementById('total_harga');

            function calculateTotal() {
                const selectedOption = idFasilitas.options[idFasilitas.selectedIndex];
                const hargaPerSatuan = parseFloat(selectedOption.getAttribute('data-harga')) || 0;
                const durasi = parseFloat(durasiSatuan.value) || 0;
                
                let total = hargaPerSatuan * durasi;
                
                // Set total harga (hanya 2 desimal)
                totalHarga.value = total.toFixed(2);
            }

            idFasilitas.addEventListener('change', calculateTotal);
            durasiSatuan.addEventListener('input', calculateTotal);

            // Hitung saat halaman dimuat (untuk mode Edit)
            if (idFasilitas.value) {
                 calculateTotal();
            }
        });
    </script>
</body>
</html>