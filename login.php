<?php
session_start();
include "koneksi.php";

$error = "";

// Kalau tombol login diklik
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // cek user di database
    $sql  = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username' LIMIT 1");
    $data = mysqli_fetch_assoc($sql);

    if ($data) {
        // cek password pakai password_verify
        if (password_verify($password, $data['password'])) {
            $_SESSION['id_user'] = $data['id_user'];
            $_SESSION['role']    = $data['role'];
            $_SESSION['nama_lengkap'] = $data['nama_lengkap'];

            // simpan juga id_siswa kalau role nya siswa
            if ($data['role'] == 'Siswa') {
                $_SESSION['id_siswa'] = $data['id_siswa'];
            }

            header("Location: index.php?page=dashboard");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Portal - SMK Bhakti Putra</title>
    
    <!-- External Resources -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --blue-soft: #4da6ff;
            --blue-medium: #1e90ff;
            --blue-strong: #1565c0;
            --white: #ffffff;
            --glass-bg: rgba(255, 255, 255, 0.9);
            --glass-border: rgba(30, 144, 255, 0.3);
            --shadow-light: 0 10px 25px rgba(21, 101, 192, 0.15);
            --shadow-heavy: 0 20px 40px rgba(21, 101, 192, 0.25);
            --gradient-bg: linear-gradient(135deg, #e6f7ff, #cceeff, #b3e0ff, #99d6ff);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--gradient-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
        }

        /* Floating shapes for modern feel */
        .floating-shapes {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 1;
            pointer-events: none;
        }
        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(77,166,255,0.2);
            animation: float 12s ease-in-out infinite;
        }
        .shape:nth-child(1){ width:80px;height:80px;top:15%;left:10%; }
        .shape:nth-child(2){ width:120px;height:120px;top:25%;right:15%;animation-delay:2s; }
        .shape:nth-child(3){ width:60px;height:60px;bottom:30%;left:20%;animation-delay:4s; }
        .shape:nth-child(4){ width:100px;height:100px;bottom:20%;right:25%;animation-delay:6s; }

        @keyframes float {
            0%,100%{ transform:translateY(0); }
            50%{ transform:translateY(-25px); }
        }

        /* Container */
        .login-portal {
            z-index: 10;
            width: 100%;
            max-width: 440px;
        }
        .glass-container {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: var(--shadow-heavy);
            position: relative;
        }

        /* Logo + animation */
        .logo-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo {
            width: 90px;
            height: 90px;
            border-radius: 18px;
            background: var(--white);
            animation: pulseRotate 6s infinite ease-in-out;
        }
        @keyframes pulseRotate {
            0%{ transform:rotate(0deg) scale(1);}
            50%{ transform:rotate(5deg) scale(1.05);}
            100%{ transform:rotate(0deg) scale(1);}
        }

        .school-name {
            font-size: 1.8rem;
            font-weight: 800;
            text-align: center;
            color: var(--blue-strong);
            margin-top: 10px;
        }
        .app-subtitle {
            text-align: center;
            color: var(--blue-medium);
            font-size: 1rem;
            margin-bottom: 15px;
        }
        .welcome-title {
            text-align: center;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--blue-soft);
            margin-bottom: 25px;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        .form-control {
            border-radius: 12px;
            height: 52px;
            border: 2px solid var(--glass-border);
            padding-right: 40px;
            font-size: 1rem;
        }
        .form-control:focus {
            border-color: var(--blue-medium);
            box-shadow: 0 0 0 0.2rem rgba(77,166,255,0.25);
        }
        .form-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--blue-medium);
        }
        .toggle-password {
            cursor: pointer;
        }

        /* Button */
        .login-btn {
            width: 100%;
            height: 52px;
            border-radius: 12px;
            border: none;
            background: linear-gradient(135deg, var(--blue-medium), var(--blue-strong));
            color: var(--white);
            font-size: 1.05rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .login-btn:hover {
            background: linear-gradient(135deg, var(--blue-strong), var(--blue-medium));
            transform: translateY(-2px);
            box-shadow: var(--shadow-light);
        }

        /* Alert */
        .alert {
            border-radius: 12px;
            font-size: 0.95rem;
        }

        /* Info panel */
        .info-panel {
            margin-top: 25px;
            padding: 20px;
            border-radius: 16px;
            background: rgba(77,166,255,0.1);
        }
        .info-title {
            text-align: center;
            font-weight: 700;
            color: var(--blue-strong);
            margin-bottom: 15px;
        }
        .credential-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 14px;
            border-radius: 10px;
            background: rgba(255,255,255,0.6);
            margin-bottom: 10px;
            flex-wrap: wrap; /* biar otomatis turun kalau nggak muat */
            gap: 5px;
        }

        .credential-role {
            font-weight: 600;
            color: var(--blue-strong);
            flex: 1 1 100%; /* full width di mobile */
        }

        .credential-pass {
            font-family: monospace;
            color: var(--blue-medium);
            flex: 1 1 100%; /* full width di mobile */
            text-align: right;
        }

        /* khusus layar kecil, biar lebih rapih ke bawah */
        @media (max-width: 480px) {
            .credential-item {
                flex-direction: column;
                align-items: flex-start;
            }
            .credential-pass {
                text-align: left;
            }
        }


        /* Responsive */
        @media(max-width:480px){
            .school-name{ font-size:1.4rem;}
            .welcome-title{ font-size:1.1rem;}
            .logo{ width:75px;height:75px;}
        }
    </style>
</head>

<body>
    <!-- Floating Shapes -->
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="login-portal">
        <div class="glass-container">
            <div class="logo-container">
                <img src="images/logo.png" alt="Logo SMK Bhakti Putra" class="logo">
            </div>
            <h1 class="school-name">SMK Bhakti Putra</h1>
            <p class="app-subtitle">Sistem Manajemen Pembayaran Seragam Siswa</p>
            <h2 class="welcome-title">Portal Masuk</h2>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="form-group">
                    <input type="text" name="username" class="form-control" id="username" placeholder="Masukkan Username" required>
                    <i class="fas fa-user form-icon"></i>
                </div>
                <div class="form-group">
                    <input type="password" name="password" class="form-control" id="password" placeholder="Masukkan Password" required>
                    <i class="fas fa-eye toggle-password form-icon" id="togglePassword"></i>
                </div>
                <button type="submit" name="login" class="login-btn">
                    <i class="fas fa-sign-in-alt me-2"></i>Masuk
                </button>
            </form>

            <div class="info-panel">
                <div class="info-title"><i class="fas fa-info-circle me-2"></i>Akun Demo</div>
                <div class="credential-item"><span class="credential-role">Administrator</span><span class="credential-pass">admin : 12345</span></div>
                <div class="credential-item"><span class="credential-role">Kepala Sekolah</span><span class="credential-pass">kepsek : 54321</span></div>
                <div class="credential-item"><span class="credential-role">Siswa</span><span class="credential-pass">siswa : [NIS]</span></div>
            </div>
        </div>
    </div>

    <script>
        // Toggle password
        const togglePassword = document.querySelector("#togglePassword");
        const password = document.querySelector("#password");
        togglePassword.addEventListener("click", function(){
            const type = password.type === "password" ? "text" : "password";
            password.type = type;
            this.classList.toggle("fa-eye");
            this.classList.toggle("fa-eye-slash");
        });
    </script>
</body>
</html>
