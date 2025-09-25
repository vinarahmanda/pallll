<?php
include "koneksi.php";
include 'navbar.php';

// Ambil data transaksi siswa yang login
$username = $_SESSION['username'];
$siswa_data = $koneksi->query("SELECT * FROM siswa WHERE nis='$username'")->fetch_assoc();
$id_siswa = $siswa_data['id_siswa'];

// Ambil statistik transaksi siswa
$total_transaksi_siswa = $koneksi->query("SELECT COUNT(*) as total FROM tran WHERE id_siswa='$id_siswa'")->fetch_assoc()['total'];
$lunas_siswa = $koneksi->query("SELECT COUNT(*) as total FROM tran WHERE id_siswa='$id_siswa' AND status='Lunas'")->fetch_assoc()['total'];
$belum_lunas_siswa = $koneksi->query("SELECT COUNT(*) as total FROM tran WHERE id_siswa='$id_siswa' AND status!='Lunas'")->fetch_assoc()['total'];
$total_dibayar_siswa = $koneksi->query("SELECT SUM(dibayar) as total FROM tran WHERE id_siswa='$id_siswa'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Siswa</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;600&family=Inter:wght@400;500;600;700&display=swap');

:root {
  --primary-blue: #3B82F6;
  --light-blue: #93C5FD;
  --white: #FFFFFF;
  --text-primary: #1E293B;
  --text-secondary: #64748B;
  --gradient-main: linear-gradient(135deg, #3B82F6, #93C5FD);
}

/* Reset & base */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Space Grotesk', sans-serif;
  min-height: 100vh;
  color: var(--text-primary);
  overflow-x: hidden;
  position: relative;
  background: linear-gradient(120deg, #dff6ff, #ffffff, #cdefff, #e6f7ff);
  background-size: 300% 300%;
  animation: gradientShift 12s ease infinite;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 1rem 1.5rem;
  z-index: 1;
}

/* Animated background particles */
body::before {
  content: '';
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: radial-gradient(circle at 25% 25%, rgba(59,130,246,0.15) 0%, transparent 50%),
              radial-gradient(circle at 75% 75%, rgba(147,197,253,0.1) 0%, transparent 50%);
  pointer-events: none;
  z-index: 0;
  animation: float 20s ease-in-out infinite;
}

/* Animations */
@keyframes gradientShift {
  0% {background-position: 0% 50%;}
  50% {background-position: 100% 50%;}
  100% {background-position: 0% 50%;}
}

@keyframes float {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  25% { transform: translateY(-20px) rotate(1deg); }
  50% { transform: translateY(-10px) rotate(-1deg); }
  75% { transform: translateY(-15px) rotate(0.5deg); }
}

@keyframes fadeInUp {
  0% {
    opacity: 0;
    transform: translateY(40px);
  }
  100% {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Container */
.container {
  max-width: 1280px;
  width: 100%;
  margin: auto;
  position: relative;
  z-index: 1;
}

/* Header */
header {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.5rem 2rem;
  background: var(--white);
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(59,130,246,0.15);
  margin-bottom: 2rem;
  flex-wrap: nowrap;
  position: relative;
  overflow: hidden;
}

.logo-container {
  width: 56px;
  height: 56px;
  background: var(--light-blue);
  border-radius: 12px;
  padding: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.logo-container img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 12px;
}

header h2 {
  font-weight: 700;
  font-size: 1.5rem;
  line-height: 1.2;
  color: var(--text-primary);
}

/* Student Welcome Section */
.student-welcome {
  background: rgba(255,255,255,0.9);
  border-radius: 20px;
  padding: 2rem;
  box-shadow: 0 10px 30px rgba(59,130,246,0.12);
  margin-bottom: 2rem;
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: nowrap;
  animation: fadeInUp 1s ease forwards;
}

.student-avatar {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: var(--gradient-main);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 600;
  font-size: 1.2rem;
  flex-shrink: 0;
}

.student-welcome > div h3 {
  font-weight: 600;
  font-size: 1.25rem;
  margin-bottom: 0.25rem;
  color: var(--text-primary);
}

.student-welcome > div p {
  color: var(--text-secondary);
  font-size: 1rem;
}

/* Action Button */
.action-button {
  display: inline-block;
  margin-top: 1rem;
  background: var(--gradient-main);
  color: var(--white);
  padding: 0.75rem 1.5rem;
  border-radius: 12px;
  text-decoration: none;
  font-weight: 500;
  box-shadow: 0 6px 20px rgba(59,130,246,0.25);
  transition: all 0.3s ease;
  text-align: center;
  user-select: none;
}

.action-button:hover,
.action-button:focus {
  transform: translateY(-2px);
  outline: none;
}

/* Student Stats Cards */
.student-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.card {
  background: rgba(255,255,255,0.9);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 6px 20px rgba(59,130,246,0.12);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
  backdrop-filter: blur(6px);
  cursor: default;
  animation: fadeInUp 1s ease forwards;
}

.card:hover,
.card:focus-within {
  transform: translateY(-4px);
}

.card-icon {
  width: 50px;
  height: 50px;
  margin: 0 auto 15px;
  background: var(--gradient-main);
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  color: white;
  box-shadow: 0 8px 16px rgba(59,130,246,0.3);
}

.card h3 {
  font-size: 1.8rem;
  font-weight: 700;
  margin: 0 0 10px;
  color: var(--text-primary);
}

.card p {
  font-weight: 600;
  font-size: 0.95rem;
  color: var(--text-secondary);
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

/* Info Panel */
.info-panel {
  background: rgba(255,255,255,0.9);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 6px 20px rgba(59,130,246,0.12);
  margin-top: 2rem;
  backdrop-filter: blur(6px);
  position: relative;
  overflow: hidden;
  animation: fadeInUp 1.2s ease forwards;
}

.info-title {
  color: var(--text-primary);
  font-size: 1.2rem;
  font-weight: 700;
  margin-bottom: 15px;
  text-align: center;
}

.info-text {
  color: var(--text-secondary);
  font-size: 1rem;
  line-height: 1.6;
  text-align: center;
}

/* Responsive */
@media (max-width: 992px) {
  .student-stats {
    grid-template-columns: 1fr;
  }
  .student-welcome {
    flex-direction: column;
    text-align: center;
    gap: 0.5rem;
  }
  .student-avatar {
    width: 50px;
    height: 50px;
    font-size: 1rem;
  }
  .student-welcome > div h3 {
    font-size: 1.1rem;
  }
  .action-button {
    width: 100%;
    padding: 0.75rem 0;
    font-size: 1rem;
  }
}

@media (max-width: 600px) {
  header {
    flex-direction: column;
    text-align: center;
    padding: 1rem 1rem;
    gap: 0.75rem;
  }
  .logo-container {
    width: 48px;
    height: 48px;
  }
  header h2 {
    font-size: 1.25rem;
  }
  .student-welcome {
    padding: 1.5rem 1rem;
  }
  .student-avatar {
    width: 44px;
    height: 44px;
    font-size: 0.9rem;
  }
  .student-welcome > div h3 {
    font-size: 1rem;
  }
  .card h3 {
    font-size: 1.5rem;
  }
  .card p {
    font-size: 0.85rem;
  }
}

@media (max-width: 360px) {
  header h2 {
    font-size: 1.1rem;
  }
  .student-avatar {
    width: 40px;
    height: 40px;
    font-size: 0.85rem;
  }
  .student-welcome > div h3 {
    font-size: 0.9rem;
  }
  .card h3 {
    font-size: 1.3rem;
  }
}

/* Canvas untuk partikel glow */
#trailCanvas {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  pointer-events: none;
  z-index: 0;
}
</style>
</head>
<body>
    <!-- Floating background shapes -->
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="main-content">
        <header>
            <div class="logo-container">
                <img src="images/logo.png" alt="Logo Sekolah" />
            </div>
            <h2>Selamat datang, <?= htmlspecialchars($_SESSION['nama_lengkap']); ?></h2>
        </header>

        <!-- Dashboard Khusus Siswa -->
        <div class="student-welcome">
            <div class="welcome-icon">🎓</div>
            <h1 class="welcome-title">Selamat Datang di Aplikasi</h1>
            <p class="welcome-subtitle">Sistem Manajemen Pembayaran Seragam Siswa<br>Disini kamu bisa melihat semua transaksi pembayaran seragam kamu</p>
            <a href="index.php?page=transaksi_siswa" class="action-button">
                <i class="fas fa-eye"></i>
                Lihat Transaksi Saya
            </a>
        </div>

        <div class="student-stats">
            <div class="card" style="animation-delay: 0.1s;">
                <div class="card-icon">📊</div>
                <h3><?= number_format($total_transaksi_siswa); ?></h3>
                <p>Total Transaksi</p>
            </div>
            <div class="card" style="animation-delay: 0.2s;">
                <div class="card-icon">✅</div>
                <h3><?= number_format($lunas_siswa); ?></h3>
                <p>Transaksi Lunas</p>
            </div>
            <div class="card" style="animation-delay: 0.3s;">
                <div class="card-icon">⏳</div>
                <h3><?= number_format($belum_lunas_siswa); ?></h3>
                <p>Belum Lunas</p>
            </div>
            <div class="card" style="animation-delay: 0.4s;">
                <div class="card-icon">💳</div>
                <h3>Rp <?= number_format($total_dibayar_siswa,0,',','.'); ?></h3>
                <p>Total Pembayaran</p>
            </div>
        </div>

        <div class="info-panel">
            <h4 class="info-title">📌 Informasi Penting</h4>
            <p class="info-text">Pastikan untuk selalu memeriksa status pembayaran seragam kamu. Jika ada yang belum lunas, segera lakukan pembayaran agar tidak terlambat.</p>
        </div>
    </div>

    

<script>
// Partikel glow futuristik (sama seperti di dashboard.php)



const canvas = document.getElementById('trailCanvas');
const ctx = canvas.getContext('2d');
let W = canvas.width = window.innerWidth;
let H = canvas.height = window.innerHeight;
const particles = [];
for (let i = 0; i < 60; i++) {
  particles.push({
    x: Math.random() * W,
    y: Math.random() * H,
    vx: (Math.random() - 0.5) * 0.5,
    vy: (Math.random() - 0.5) * 0.5,
    size: 16 + Math.random() * 24,
    icon: icons[Math.floor(Math.random() * icons.length)],
    alpha: 0.2 + Math.random() * 0.5
  });
}
function animate() {
  ctx.clearRect(0, 0, W, H);
  particles.forEach(p => {
    ctx.globalAlpha = p.alpha;
    ctx.font = `${p.size}px Arial`;
    const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.size);
    grad.addColorStop(0, 'rgba(59,130,246,0.6)');
    grad.addColorStop(0.5, 'rgba(147,197,253,0.3)');
    grad.addColorStop(1, 'rgba(59,130,246,0)');
    ctx.fillStyle = grad;
    ctx.shadowColor = '#3B82F6';
    ctx.shadowBlur = 20;
    ctx.fillText(p.icon, p.x, p.y);
    p.x += p.vx;
    p.y += p.vy;
    if (p.x > W) p.x = 0;
    if (p.x < 0) p.x = W;
    if (p.y > H) p.y = 0;
    if (p.y < 0) p.y = H;
  });
  requestAnimationFrame(animate);
}
animate();
window.addEventListener('resize', () => {
  W = canvas.width = window.innerWidth;
  H = canvas.height = window.innerHeight;
});
</script>

</body>
</html>