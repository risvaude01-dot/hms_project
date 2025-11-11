<?php
// pages/manajemen_karyawan/user_management.php (CRUD Karyawan)

session_start();
include '../../koneksi.php'; 

// Hanya Manager yang boleh akses
if (!isset($_SESSION['jabatan']) || $_SESSION['jabatan'] != 'Manager') {
    header("Location: " . BASE_URL . "dashboard.php");
    exit;
}

$message = '';
$message_type = '';
$edit_data = null; 

// --- LOGIKA GET (AMBIL DATA UNTUK EDIT) ---
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $id_user = (int)$_GET['id'];
    $stmt_edit = $koneksi->prepare("SELECT id_user, nama_lengkap, username, jabatan, is_active FROM user WHERE id_user = ?");
    $stmt_edit->bind_param("i", $id_user);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();
    if ($result_edit->num_rows > 0) {
        $edit_data = $result_edit->fetch_assoc();
    }
}

// --- LOGIKA POST (TAMBAH / UPDATE USER) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['tambah_user']) || isset($_POST['update_user']))) {
    $nama_lengkap = $_POST['nama_lengkap'];
    $username = $_POST['username'];
    $jabatan = $_POST['jabatan'];
    $is_active = $_POST['is_active'] ?? 'Y';
    $password = $_POST['password'] ?? null;
    $action_message = '';

    // Validasi Dasar
    if (empty($nama_lengkap) || empty($username) || empty($jabatan)) {
        $message = "Nama, Username, dan Jabatan harus diisi.";
        $message_type = 'error';
    } else {
        if (isset($_POST['tambah_user'])) {
            // Logika TAMBAH USER BARU
            if (empty($password)) {
                $message = "Password harus diisi untuk user baru.";
                $message_type = 'error';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO user (nama_lengkap, username, password, jabatan, is_active) VALUES (?, ?, ?, ?, ?)";
                $stmt = $koneksi->prepare($query);
                $stmt->bind_param("sssss", $nama_lengkap, $username, $hashed_password, $jabatan, $is_active);
                $action_message = "ditambahkan";
            }
        } else {
            // Logika UPDATE USER
            $id_user = (int)$_POST['id_user'];
            
            // Query hanya mengupdate data non-password
            $query = "UPDATE user SET nama_lengkap = ?, username = ?, jabatan = ?, is_active = ? WHERE id_user = ?";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("ssssi", $nama_lengkap, $username, $jabatan, $is_active, $id_user);
            $action_message = "diperbarui";
        }

        if ($message_type != 'error') {
            if ($stmt->execute()) {
                $message = "User **" . htmlspecialchars($nama_lengkap) . "** berhasil **{$action_message}**!";
                $message_type = 'success';
                header("Location: user_management.php?status=success&msg=" . urlencode($message));
                exit;
            } else {
                 // Cek jika error karena username duplikat
                if ($koneksi->errno == 1062) {
                    $message = "Gagal. Username **{$username}** sudah digunakan.";
                } else {
                    $message = "Gagal {$action_message} user: " . $stmt->error;
                }
                $message_type = 'error';
            }
        }
    }
}

// --- LOGIKA POST (GANTI PASSWORD USER LAIN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password_user'])) {
    $id_user = (int)$_POST['id_user_pass'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password != $confirm_password) {
        $message = "Password baru dan konfirmasi tidak cocok.";
        $message_type = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = "Password minimal 6 karakter.";
        $message_type = 'error';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt_pass = $koneksi->prepare("UPDATE user SET password = ? WHERE id_user = ?");
        $stmt_pass->bind_param("si", $hashed_password, $id_user);

        if ($stmt_pass->execute()) {
            $message = "Password user ID #{$id_user} berhasil diubah!";
            $message_type = 'success';
            header("Location: user_management.php?status=success&msg=" . urlencode($message));
            exit;
        } else {
            $message = "Gagal mengubah password: " . $stmt_pass->error;
            $message_type = 'error';
        }
    }
}

// Menampilkan pesan setelah redirect
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $message_type = $_GET['status'];
    $message = $_GET['msg'];
}

// --- MENGAMBIL DAFTAR USER ---
$query_user = "SELECT id_user, nama_lengkap, username, jabatan, is_active FROM user ORDER BY id_user ASC";
$data_user = $koneksi->query($query_user);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen User Karyawan | HMS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .user-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .user-table th, .user-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            font-size: 0.9em;
        }
        .user-table th {
            background-color: #e67e22; 
            color: white;
            font-weight: 600;
        }
        .form-container {
            max-width: 600px;
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #f9f9f9;
        }
        .form-container h2 {
            border-bottom: 2px solid #e67e22;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .badge-active { background-color: #2ecc71; }
        .badge-inactive { background-color: #e74c3c; }
        .password-form {
            max-width: 400px;
            margin: 15px auto;
            padding: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #fff;
            display: none; /* Default hidden */
        }
    </style>
</head>
<body>
    <?php include '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1>👤 Manajemen User Karyawan</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>" style="padding: 10px; margin-bottom: 20px; border: 1px solid; background: <?php echo ($message_type == 'success' ? '#d4edda; color: #155724; border-color: #c3e6cb;' : '#f8d7da; color: #721c24; border-color: #f5c6cb;'); ?>">
                <?php echo htmlspecialchars(urldecode($message)); ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <h2><?php echo $edit_data ? '✍️ Edit Data User' : '➕ Tambah User Baru'; ?></h2>
            <form method="POST" action="user_management.php">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_user" value="<?php echo $edit_data['id_user']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" 
                           value="<?php echo htmlspecialchars($edit_data['nama_lengkap'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="username">Username (Login)</label>
                    <input type="text" id="username" name="username" 
                           value="<?php echo htmlspecialchars($edit_data['username'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="jabatan">Jabatan</label>
                    <select id="jabatan" name="jabatan" required>
                        <option value="Front Office" <?php echo ($edit_data && $edit_data['jabatan'] == 'Front Office') ? 'selected' : ''; ?>>Front Office</option>
                        <option value="Housekeeping" <?php echo ($edit_data && $edit_data['jabatan'] == 'Housekeeping') ? 'selected' : ''; ?>>Housekeeping</option>
                        <option value="Manager" <?php echo ($edit_data && $edit_data['jabatan'] == 'Manager') ? 'selected' : ''; ?>>Manager</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="is_active">Status Akun</label>
                    <select id="is_active" name="is_active" required>
                        <option value="Y" <?php echo ($edit_data && $edit_data['is_active'] == 'Y') ? 'selected' : ''; ?>>Aktif</option>
                        <option value="N" <?php echo ($edit_data && $edit_data['is_active'] == 'N') ? 'selected' : ''; ?>>Non-Aktif</option>
                    </select>
                </div>

                <div class="form-group" style="<?php echo $edit_data ? 'display: none;' : ''; ?>">
                    <label for="password">Password (Wajib untuk user baru)</label>
                    <input type="password" id="password" name="password" minlength="6" <?php echo $edit_data ? '' : 'required'; ?>>
                </div>
                
                <button type="submit" name="<?php echo $edit_data ? 'update_user' : 'tambah_user'; ?>" class="btn-submit" style="background-color: #e67e22;">
                    <?php echo $edit_data ? 'Simpan Perubahan' : 'Tambah User'; ?>
                </button>
                
                <?php if ($edit_data): ?>
                    <a href="user_management.php" class="btn-action" style="background-color: #95a5a6; margin-left: 10px;">Batal Edit</a>
                <?php endif; ?>
            </form>
        </div>

        <h2>Daftar Akun Karyawan</h2>
        <?php if ($data_user->num_rows > 0): ?>
            <table class="user-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Jabatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $data_user->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id_user']; ?></td>
                            <td>**<?php echo htmlspecialchars($row['nama_lengkap']); ?>**</td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['jabatan']); ?></td>
                            <td>
                                <span class="badge-active" style="padding: 4px 8px; border-radius: 4px; color: white;">
                                    <?php echo ($row['is_active'] == 'Y') ? 'AKTIF' : 'NON-AKTIF'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="user_management.php?action=edit&id=<?php echo $row['id_user']; ?>" 
                                   class="btn-action" style="background-color: #3498db;">
                                    Edit Data
                                </a>
                                <button onclick="togglePasswordForm(<?php echo $row['id_user']; ?>)" 
                                        class="btn-action" style="background-color: #e74c3c;">
                                    Reset Pass
                                </button>
                                
                                <div id="pass-form-<?php echo $row['id_user']; ?>" class="password-form">
                                    <h4>Reset Password untuk <?php echo htmlspecialchars($row['nama_lengkap']); ?></h4>
                                    <form method="POST" action="user_management.php">
                                        <input type="hidden" name="id_user_pass" value="<?php echo $row['id_user']; ?>">
                                        
                                        <div class="form-group">
                                            <label for="new_password_<?php echo $row['id_user']; ?>">Password Baru</label>
                                            <input type="password" id="new_password_<?php echo $row['id_user']; ?>" name="new_password" minlength="6" required>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="confirm_password_<?php echo $row['id_user']; ?>">Konfirmasi Password</label>
                                            <input type="password" id="confirm_password_<?php echo $row['id_user']; ?>" name="confirm_password" required>
                                        </div>
                                        
                                        <button type="submit" name="ganti_password_user" class="btn-submit" style="background-color: #e74c3c; width: 100%;">
                                            Ganti Password
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message error">Belum ada user yang terdaftar.</div>
        <?php endif; ?>
    </div>

    <script>
        function togglePasswordForm(id) {
            var form = document.getElementById('pass-form-' + id);
            if (form.style.display === 'none' || form.style.display === '') {
                // Sembunyikan semua form lain
                document.querySelectorAll('.password-form').forEach(f => f.style.display = 'none');
                form.style.display = 'block';
            } else {
                form.style.display = 'none';
            }
        }
    </script>
</body>
</html>