<?php
// index.php / login.php 
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | HMS Premium</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css"> 
    
    <style>
        /* Tambahan: Styling untuk Pesan Error */
        .message.error {
            background: rgba(220, 53, 69, 0.8);
            padding: 12px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
        }
        
        /* ================================================= */
        /* CSS KHUSUS LOGIN BINTANG 5 */
        /* ================================================= */

        body.premium-login-body {
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Poppins', sans-serif;
            overflow: hidden; 
            background: #1a1a2e;
            color: #ecf0f1;
            position: relative;
        }

        /* --- BACKGROUND DINAMIS (Gradient Animasi) --- */
        .animated-gradient-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #1a1a2e, #16213e, #0f3460, #e94560);
            background-size: 400% 400%;
            animation: gradientAnimation 15s ease infinite;
            z-index: -2; 
        }

        @keyframes gradientAnimation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* --- OVERLAY GELAP UNTUK KETERBACAAN --- */
        .background-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4); 
            backdrop-filter: blur(5px); 
            z-index: -1; 
        }

        /* --- LOGIN CONTAINER ELEGAN --- */
        .premium-login-container {
            background: rgba(255, 255, 255, 0.1); 
            backdrop-filter: blur(10px); 
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 50px 40px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            width: 380px;
            text-align: center;
            position: relative;
            z-index: 1; 
            transition: all 0.3s ease-in-out;
            opacity: 0; 
            transform: translateY(20px);
            animation: fadeInSlideUp 0.8s ease-out forwards;
            animation-delay: 0.5s;
        }

        .premium-login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px 0 rgba(0, 0, 0, 0.4);
        }

        .premium-login-form h2 {
            font-size: 2.2em;
            color: #f0e68c; 
            margin-bottom: 35px;
            font-weight: 700;
            letter-spacing: 1px;
            text-shadow: 0 0 10px rgba(240, 230, 140, 0.5);
        }

        .premium-form-group {
            margin-bottom: 25px;
            text-align: left;
            position: relative; 
        }

        .premium-form-group input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05); 
            color: #ecf0f1;
            font-size: 1.05em;
            font-weight: 300;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        /* Ikon di dalam input */
        .premium-form-group .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.5);
            font-size: 1.1em;
        }

        /* --- EFEK GLOW SAAT FOCUS --- */
        .premium-form-group input:focus {
            border-color: #f0e68c; 
            outline: none;
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 15px rgba(240, 230, 140, 0.6), 0 0 5px rgba(240, 230, 140, 0.3); 
        }

        .premium-btn-login {
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, #f0e68c, #ffd700); 
            color: #1a1a2e; 
            border: none;
            border-radius: 10px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 25px;
            letter-spacing: 1px;
            box-shadow: 0 4px 15px rgba(240, 230, 140, 0.4);
        }

        .premium-btn-login:hover {
            background: linear-gradient(45deg, #ffd700, #f0e68c);
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 6px 20px rgba(240, 230, 140, 0.6);
        }

        /* Animasi */
        @keyframes fadeInSlideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

    </style>
</head>
<body class="premium-login-body">
    
<div class="animated-gradient-background"></div>
    
<div class="background-overlay"></div>

    <div class="premium-login-container">
        <form action="proses_login.php" method="POST" class="premium-login-form">
            <h2>SIGN IN</h2>
            
            <?php 
            // BARIS KRITIS (seharusnya ini baris 46)
            if (isset($_SESSION['login_message'])): 
                // Ambil pesan error
                $message_text = $_SESSION['login_message']['error'] ?? 'Terjadi kesalahan login.'; 
            ?>
            <div class="message error" style="margin-bottom: 25px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($message_text); ?>
            </div>
            <?php 
                unset($_SESSION['login_message']); // Hapus pesan setelah ditampilkan
            endif; 
            ?>
            
            <div class="premium-form-group">
                <span class="input-icon"><i class="fas fa-user"></i></span>
                <input type="text" id="username" name="username" placeholder="Username" required>
            </div>
            
            <div class="premium-form-group">
                <span class="input-icon"><i class="fas fa-lock"></i></span>
                <input type="password" id="password" name="password" placeholder="Password" required>
            </div>
            
            <button type="submit" class="premium-btn-login"><i class="fas fa-sign-in-alt"></i> MASUK</button>
        </form>
    </div>

    
<script>
        // Animasi agar container login muncul setelah halaman dimuat
        document.addEventListener('DOMContentLoaded', () => {
            const loginContainer = document.querySelector('.premium-login-container');
            // Menghilangkan gaya transisi yang diatur di CSS untuk animasi awal
            loginContainer.style.animation = 'none'; 
            // Tambahkan kembali animasi setelah 50ms untuk transisi yang mulus
            setTimeout(() => {
                loginContainer.style.animation = 'fadeInSlideUp 0.8s ease-out forwards';
            }, 50);
        });
    </script>
</body>
</html>