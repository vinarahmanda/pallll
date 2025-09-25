<?php
include "koneksi.php";

// Ambil data ringkasan untuk non-siswa
$total_siswa = $koneksi->query("SELECT COUNT(*) as total FROM siswa")->fetch_assoc()['total'];
$total_transaksi = $koneksi->query("SELECT COUNT(*) as total FROM tran")->fetch_assoc()['total'];
$total_pendapatan = $koneksi->query("SELECT SUM(dibayar) as total FROM tran")->fetch_assoc()['total'] ?? 0;
$lunas = $koneksi->query("SELECT COUNT(*) as total FROM tran WHERE status='Lunas'")->fetch_assoc()['total'];
$belum_lunas = $koneksi->query("SELECT COUNT(*) as total FROM tran WHERE status!='Lunas'")->fetch_assoc()['total'];

// Data transaksi per bulan (6 bulan terakhir)
$bulan_labels = [];
$pendapatan_per_bulan = [];
for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i month"));
    $bulan_labels[] = date('M Y', strtotime("-$i month"));
    $res = $koneksi->query("SELECT SUM(dibayar) as total FROM tran WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'");
    $row = $res->fetch_assoc();
    $pendapatan_per_bulan[] = (float) $row['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
<title>SIPSS Dashboard Futuristik Glow</title>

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

/* Reset dan body */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}
body {
  font-family: 'Inter', sans-serif;
  min-height: 100vh;
  color: var(--text-primary);
  overflow-x: hidden;
  position: relative;
  background: linear-gradient(120deg, #dff6ff, #ffffff, #cdefff, #e6f7ff);
  background-size: 300% 300%;
  animation: gradientShift 12s ease infinite;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
}
@keyframes gradientShift {
  0% {background-position: 0% 50%;}
  50% {background-position: 100% 50%;}
  100% {background-position: 0% 50%;}
}

.chart-card canvas {
  width: 100% !important;
  height: auto !important;
  max-height: 300px;
  display: block;
  margin: 0 auto;
}

@media (max-width: 600px) {
  .chart-card canvas {
    max-height: 220px;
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

/* Container */
.container {
  max-width: 1280px;
  margin: auto;
  padding: 1rem 1.5rem;
  position: relative;
  z-index: 1;
}

/* HEADER */
.header {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.5rem 2rem;
  background: var(--white);
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(59,130,246,0.15);
  margin-bottom: 2rem;
  flex-wrap: nowrap;
}
.logo-container img {
  width: 56px;
  height: 56px;
  object-fit: contain;
  border-radius: 12px;
  background: var(--light-blue);
  padding: 6px;
}
.header-title {
  font-size: 1.5rem;
  font-weight: 700;
  line-height: 1.2;
}
.header-subtitle {
  font-size: 0.95rem;
  color: var(--text-secondary);
  margin-top: 0.25rem;
}

/* STUDENT DASHBOARD */
.student-dashboard {
  background: rgba(255,255,255,0.9);
  border-radius: 20px;
  padding: 2rem;
  box-shadow: 0 10px 30px rgba(59,130,246,0.12);
  margin-bottom: 2rem;
  backdrop-filter: blur(8px);
}
.student-welcome {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
  flex-wrap: nowrap;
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
}
.cta-button {
  display: inline-block;
  margin-top: 1rem;
  background: var(--gradient-main);
  color: white;
  padding: 0.75rem 1.5rem;
  border-radius: 12px;
  text-decoration: none;
  font-weight: 500;
  box-shadow: 0 6px 20px rgba(59,130,246,0.25);
  transition: all 0.3s ease;
  text-align: center;
  user-select: none;
}
.cta-button:hover,
.cta-button:focus {
  transform: translateY(-2px);
  outline: none;
}

/* STATS GRID */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}
.stat-card {
  background: rgba(255,255,255,0.9);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 6px 20px rgba(59,130,246,0.12);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
  backdrop-filter: blur(6px);
  cursor: default;
}
.stat-card:hover,
.stat-card:focus-within {
  transform: translateY(-4px);
}
.stat-title {
  font-size: 1rem;
  color: var(--text-secondary);
  font-weight: 600;
}
.stat-value {
  font-size: 1.8rem;
  font-weight: 700;
  margin-top: 0.5rem;
  line-height: 1.2;
  word-wrap: break-word;
}

/* CHARTS */
.charts-section {
  display: grid;
  grid-template-columns: 1.3fr 0.7fr;
  gap: 1.5rem;
}
.chart-card {
  background: rgba(255,255,255,0.9);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 6px 20px rgba(59,130,246,0.12);
  backdrop-filter: blur(6px);
}
.chart-title {
  font-weight: 600;
  margin-bottom: 1rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.1rem;
}

/* Responsive */

/* Medium devices (tablets, 600px and up) */
@media (max-width: 992px) {
  .charts-section {
    grid-template-columns: 1fr;
  }
}

/* Small devices (phones, less than 600px) */
@media (max-width: 600px) {
  .header {
    flex-direction: column;
    text-align: center;
    padding: 1rem 1rem;
    gap: 0.75rem;
  }
  .logo-container img {
    width: 48px;
    height: 48px;
  }
  .header-title {
    font-size: 1.25rem;
  }
  .header-subtitle {
    font-size: 0.85rem;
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
  .student-dashboard {
    padding: 1.5rem 1rem;
  }
  .cta-button {
    width: 100%;
    padding: 0.75rem 0;
    font-size: 1rem;
  }
  .stats-grid {
    grid-template-columns: 1fr;
  }
  .stat-card {
    padding: 1rem 1rem;
  }
  .stat-title {
    font-size: 0.9rem;
  }
  .stat-value {
    font-size: 1.5rem;
  }
  .charts-section {
    gap: 1rem;
  }
  .chart-card {
    padding: 1rem 1rem;
  }
  .chart-title {
    font-size: 1rem;
  }
}

/* Extra small devices (very small phones) */
@media (max-width: 360px) {
  .header-title {
    font-size: 1.1rem;
  }
  .header-subtitle {
    font-size: 0.8rem;
  }
  .student-avatar {
    width: 44px;
    height: 44px;
    font-size: 0.9rem;
  }
  .student-welcome > div h3 {
    font-size: 1rem;
  }
  .cta-button {
    font-size: 0.95rem;
  }
}
</style>
</head>
<body>

<canvas id="trailCanvas"></canvas>

<div class="container">
  <!-- HEADER -->
  <header class="header">
    <div class="logo-container">
      <img src="images/logo.png" alt="Logo SIPSS" />
    </div>
    <div>
      <h1 class="header-title">💳 SIPSS Dashboard</h1>
      <p class="header-subtitle">Sistem Informasi Pembayaran Seragam Siswa - <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Guest') ?></p>
    </div>
  </header>

  <?php if ($_SESSION['role'] == 'Siswa'): ?>
    <section class="student-dashboard">
      <div class="student-welcome">
        <div class="student-avatar"><?= strtoupper(substr($_SESSION['nama_lengkap'],0,2)) ?></div>
        <div>
          <h3>Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']); ?> 👋</h3>
          <p>Dashboard pribadi untuk memonitor status pembayaran seragam sekolah kamu.</p>
        </div>
      </div>
      <a href="index.php?page=detail_siswa" class="cta-button" role="button" tabindex="0">📊 Lihat Riwayat Transaksi</a>
    </section>
  <?php else: ?>
    <section class="stats-grid" aria-label="Statistik pembayaran dan siswa">
      <div class="stat-card" tabindex="0">
        <div class="stat-title">Total Siswa</div>
        <div class="stat-value"><?= number_format($total_siswa); ?></div>
      </div>
      <div class="stat-card" tabindex="0">
        <div class="stat-title">Total Transaksi</div>
        <div class="stat-value"><?= number_format($total_transaksi); ?></div>
      </div>
     
      <div class="stat-card" tabindex="0">
        <div class="stat-title">Status Pembayaran</div>
        <div class="stat-value">Lunas: <?= $lunas; ?> <br>Belum Lunas: <?= $belum_lunas; ?></div>
      </div>
    </section>

    <section class="charts-section" aria-label="Grafik pendapatan dan status pembayaran">
      <div class="chart-card">
        <div class="chart-title">📈 Tren Pendapatan</div>
        <canvas id="pendapatanChart" aria-label="Grafik tren pendapatan" role="img"></canvas>
      </div>
      <div class="chart-card">
        <div class="chart-title">📊 Status Pembayaran</div>
        <canvas id="statusChart" aria-label="Grafik status pembayaran" role="img"></canvas>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php if ($_SESSION['role'] != 'Siswa'): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
Chart.defaults.font.family = "'Inter', sans-serif";
new Chart(document.getElementById('pendapatanChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($bulan_labels); ?>,
    datasets: [{
      label: 'Pendapatan',
      data: <?= json_encode($pendapatan_per_bulan); ?>,
      borderColor: '#3B82F6',
      backgroundColor: 'rgba(59,130,246,0.15)',
      fill: true,
      tension: 0.4,
      borderWidth: 3,
      pointBackgroundColor: '#3B82F6',
      pointBorderColor: '#fff',
      pointRadius: 5
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { display: false }
    },
    scales: {
      y: {
        ticks: {
          callback: val => 'Rp ' + new Intl.NumberFormat('id-ID').format(val)
        }
      }
    }
  }
});
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: ['Lunas', 'Belum Lunas'],
    datasets: [{
      data: [<?= $lunas; ?>, <?= $belum_lunas; ?>],
      backgroundColor: ['#3B82F6', '#93C5FD'],
      borderWidth: 2,
      borderColor: '#fff'
    }]
  },
  options: {
    responsive: true,
    cutout: '65%',
    plugins: {
      legend: {
        position: 'bottom',
        labels: { usePointStyle: true }
      }
    }
  }
});
</script>
<?php endif; ?>

<script>
// Partikel glow futuristik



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
