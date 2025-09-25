<?php
ob_start();
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$role = $_SESSION['role'];

// aturan akses per role
$akses = [
    'Siswa' => ['dashboard', 'detail_siswa'],
    'Kepala Sekolah' => ['dashboard', 'laporan'],
    'Admin TU' => ['dashboard', 'transaksi', 'siswa', 'seragam', 'kredit', 'tunai', 'laporan', 'kelola_user', 'pembelian','hutang']
];

// kalau halaman tidak ada di daftar role → tolak
// Pastikan role ada di array akses
if (!isset($akses[$role])) {
  echo "<script>alert('Role tidak dikenali, hubungi admin'); window.location='logout.php';</script>";
  exit;
}

// Baru cek apakah halaman ada di dalam akses role tsb
if (!in_array($page, $akses[$role])) {
  echo "<script>alert('Anda tidak memiliki akses ke halaman ini'); window.location='index.php?page=dashboard';</script>";
  exit;
}

?>
<style>
  body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: #f0f7ff;
    overflow-x: hidden;
  }

  .overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.3);
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 900;
  }
  .overlay.show {
    opacity: 1;
    visibility: visible;
  }

  .sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: 240px;
    background: linear-gradient(180deg, #ffffff 0%, #e3f2fd 100%);
    border-radius: 0 25px 25px 0;
    box-shadow: 6px 0 18px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    padding: 20px 15px;
    z-index: 1000;
    transform: translateX(-100%);
    transition: transform 0.4s cubic-bezier(.68,-0.55,.27,1.55);
  }
  .sidebar.open { transform: translateX(0); }

  .sidebar .logo-area {
    text-align: center;
    margin-bottom: 25px;
  }
  .sidebar .logo-area img {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    border: 3px solid #bbdefb;
  }

  .sidebar .menu {
    list-style: none;
    padding: 0;
    margin: 0;
    flex: 1;
  }
  .sidebar .menu li {
    margin: 14px 0;
  }
  .sidebar .menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 15px;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.95rem;
    color: #374151;
    transition: all 0.3s ease;
  }
  .sidebar .menu a:hover {
    background: #dbeafe;
    transform: translateX(5px) rotate(-1deg);
  }
  .sidebar .menu a.active {
    background: #93c5fd;
    color: #1e3a8a;
    font-weight: 600;
    box-shadow: 0 3px 10px rgba(147,197,253,0.5);
  }
  .sidebar .menu a.logout {
    color: #ef4444;
  }
  .sidebar .menu a.logout:hover {
    background: #fee2e2;
    color: #b91c1c;
  }

  /* ikon SVG biar senada */
  .menu-icon {
    width: 20px;
    height: 20px;
    fill: #3b82f6; /* biru soft */
    flex-shrink: 0;
  }

  /* Tombol Hamburger */
  .hamburger {
    position: fixed;
    top: 15px;
    left: 15px;
    width: 45px;
    height: 45px;
    background: #93c5fd;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    z-index: 1100;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(147,197,253,0.6);
  }
  .hamburger span {
    position: absolute;
    width: 22px;
    height: 3px;
    background: #1e3a8a;
    border-radius: 5px;
    transition: all 0.4s ease;
  }
  .hamburger span:nth-child(1) { transform: translateY(-7px); }
  .hamburger span:nth-child(3) { transform: translateY(7px); }
  .hamburger.active span:nth-child(1) { transform: rotate(45deg); }
  .hamburger.active span:nth-child(2) { opacity: 0; }
  .hamburger.active span:nth-child(3) { transform: rotate(-45deg); }

  .content {
    padding: 20px;
    transition: filter 0.3s ease;
  }
  .content.blur { filter: blur(2px); }
</style>

<!-- Hamburger -->
<button class="hamburger" onclick="toggleSidebar()" id="hamburger">
  <span></span>
  <span></span>
  <span></span>
</button>

<!-- Overlay -->
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
  <div class="logo-area">
    <img src="images/logo.png" alt="Logo SMK BP">
  </div>
  <ul class="menu">
    <li><a href="index.php?page=dashboard" class="<?= ($_GET['page'] ?? '') === 'dashboard' ? 'active' : '' ?>">
      <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M3 9.75L12 3l9 6.75V21a.75.75 0 01-.75.75H3.75A.75.75 0 013 21V9.75z"/></svg>
      Dashboard
    </a></li>

    <?php if ($role == 'Admin TU'): ?>
      <li><a href="index.php?page=transaksi" class="<?= ($_GET['page'] ?? '') === 'transaksi' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 1.5l8.485 8.485-1.415 1.415L12 4.33 4.93 11.4 3.515 9.985z"/></svg>
        Transaksi
      </a></li>
      <li><a href="index.php?page=siswa" class="<?= ($_GET['page'] ?? '') === 'siswa' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 12a5 5 0 100-10 5 5 0 000 10zm-7 9a7 7 0 0114 0H5z"/></svg>
        Siswa
      </a></li>
      <li><a href="index.php?page=seragam" class="<?= ($_GET['page'] ?? '') === 'seragam' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M6 3h12l-1.5 18h-9z"/></svg>
        Seragam
      </a></li>
      <li><a href="index.php?page=pembelian" class="<?= ($_GET['page'] ?? '') === 'pembelian' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M3 3h18l-2 14H5z"/></svg>
        Pembelian
      </a></li>
      <li><a href="index.php?page=hutang" class="<?= ($_GET['page'] ?? '') === 'hutang' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M4 4h16v2H4zM4 9h10v2H4zM4 14h16v2H4zM4 19h10v2H4z"/></svg>
        Hutang
      </a></li>
      <li><a href="index.php?page=kredit" class="<?= ($_GET['page'] ?? '') === 'kredit' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M4 6h16v2H4zM4 10h10v2H4zM4 14h16v2H4z"/></svg>
        Kredit
      </a></li>
      <li><a href="index.php?page=tunai" class="<?= ($_GET['page'] ?? '') === 'tunai' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M5 12h14v7H5zM5 5h14v5H5z"/></svg>
        Lunas
      </a></li>
      <li><a href="index.php?page=laporan" class="<?= ($_GET['page'] ?? '') === 'laporan' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M4 4h16v2H4zM4 9h10v2H4zM4 14h16v2H4zM4 19h10v2H4z"/></svg>
        Laporan
      </a></li>
      <li><a href="index.php?page=kelola_user" class="<?= ($_GET['page'] ?? '') === 'kelola_user' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 12a5 5 0 100-10 5 5 0 000 10zm-7 9a7 7 0 0114 0H5z"/></svg>
        Manajemen Akun
      </a></li>
    <?php elseif ($role == 'Kepala Sekolah'): ?>
      <li><a href="index.php?page=laporan" class="<?= ($_GET['page'] ?? '') === 'laporan' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M4 4h16v2H4zM4 9h10v2H4zM4 14h16v2H4zM4 19h10v2H4z"/></svg>
        Laporan
      </a></li>
    <?php elseif ($role == 'Siswa'): ?>
      <li><a href="index.php?page=detail_siswa" class="<?= ($_GET['page'] ?? '') === 'detail_siswa' ? 'active' : '' ?>">
        <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 12a5 5 0 100-10 5 5 0 000 10zm-7 9a7 7 0 0114 0H5z"/></svg>
        Detail Siswa
      </a></li>
    <?php endif; ?>
    <li><a href="logout.php" class="logout">
      <svg class="menu-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M16 17l5-5-5-5v3H9v4h7v3zM4 4h7v2H6v12h5v2H4z"/></svg>
      Logout
    </a></li>
  </ul>
</nav>

    <div class="content">
        <?php
        if ($page == 'dashboard') {
            include "dashboard.php";
        } elseif ($page == 'transaksi') {
            include "transaksi.php";
        } elseif ($page == 'siswa') {
            include "siswa.php";
        } elseif ($page == 'seragam') {
            include "seragam.php";
        } elseif ($page == 'pembelian') {
            include "pembelian.php";
        } elseif ($page == 'kredit') {
            include "kredit.php";
        } elseif ($page == 'tunai') {
            include "tunai.php";
        } elseif ($page == 'laporan') {
            include "laporan.php";
        } elseif ($page == 'kelola_user') {
            include "kelola_user.php";
        } elseif ($page == 'detail_siswa') {
            include "detail_siswa.php";
        } elseif ($page == 'hutang') {
            include "hutang.php";
        } else {
            echo "<h3>Halaman tidak ditemukan</h3>";
        }
        ?>
    </div>
    <script>
  function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("open");
    document.getElementById("overlay").classList.toggle("show");
    document.getElementById("hamburger").classList.toggle("active");
    document.getElementById("content").classList.toggle("blur");
  }
</script>
</body>
</html>
<?php ob_end_flush(); ?>