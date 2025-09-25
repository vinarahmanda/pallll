<?php
include "koneksi.php";
session_start();

// contoh: ambil role dari session
$role = $_SESSION['role'] ?? 'Admin TU';

// === PROSES UPDATE ===
if (isset($_POST['update'])) {
    $id_supplier = (int) $_POST['id_supplier'];
    $nama_supplier = $_POST['nama_supplier'];
    $alamat = $_POST['alamat'];
    $no_telp = $_POST['no_telp'];

    $update = $koneksi->query("UPDATE supplier 
                               SET nama_supplier='$nama_supplier', alamat='$alamat', no_telp='$no_telp' 
                               WHERE id_supplier=$id_supplier");

    if ($update) {
        $_SESSION['message'] = "✅ Data berhasil diperbarui!";
    } else {
        $_SESSION['message'] = "❌ SQL Error: " . $koneksi->error;
    }
    header("Location: supplier.php");
    exit;
}

// === PROSES NONAKTIFKAN (Soft Delete) ===
if (isset($_POST['delete'])) {
    $id_supplier = (int) $_POST['id_supplier'];
    $hapus = $koneksi->query("UPDATE supplier SET status='nonaktif' WHERE id_supplier=$id_supplier");

    if ($hapus) {
        $_SESSION['message'] = "✅ Supplier berhasil dinonaktifkan!";
    } else {
        $_SESSION['message'] = "❌ SQL Error: " . $koneksi->error;
    }
    header("Location: supplier.php");
    exit;
}

// === PROSES AKTIFKAN ULANG ===
if (isset($_POST['activate'])) {
    $id_supplier = (int) $_POST['id_supplier'];
    $aktifkan = $koneksi->query("UPDATE supplier SET status='aktif' WHERE id_supplier=$id_supplier");

    if ($aktifkan) {
        $_SESSION['message'] = "✅ Supplier berhasil diaktifkan kembali!";
    } else {
        $_SESSION['message'] = "❌ SQL Error: " . $koneksi->error;
    }
    header("Location: supplier.php");
    exit;
}


// === PAGINATION SETUP ===
$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Hitung total data
$total_result = $koneksi->query("SELECT COUNT(*) as total FROM supplier");
$total_row = $total_result->fetch_assoc();
$total_data = $total_row['total'];
$total_pages = ceil($total_data / $limit);

// Ambil data sesuai halaman
$suppliers = $koneksi->query("SELECT * FROM supplier ORDER BY id_supplier DESC LIMIT $limit OFFSET $offset");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Manajemen Supplier</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: #eaf4ff; /* biru muda */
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
      background: linear-gradient(180deg, #ffffff 0%, #dbeafe 100%);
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

    .menu-icon {
      width: 20px;
      height: 20px;
      fill: #3b82f6;
      flex-shrink: 0;
    }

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
      padding: 30px;
      transition: filter 0.3s ease;
      margin-left: 0;
    }
    .content.blur { filter: blur(2px); }

    .table th {
      background: #0d6efd;
      color: white;
    }
    .btn-edit {
      background: #0d6efd;
      color: white;
      border-radius: 10px;
      transition: 0.3s;
    }
    .btn-edit:hover {
      background: #0b5ed7;
    }
    .btn-delete {
      background: #ef4444;
      color: white;
      border-radius: 10px;
      transition: 0.3s;
    }
    .btn-delete:hover {
      background: #dc2626;
    }
  </style>
</head>
<body>
  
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
<div class="container bg-white rounded-4 shadow p-4 mt-4">
  <h2 class="text-center mb-4 fw-bold text-primary">Manajemen Supplier</h2>

  <!-- Notifikasi -->
  <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
      <?= $_SESSION['message']; unset($_SESSION['message']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle text-center">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama Supplier</th>
          <th>Alamat</th>
          <th>No. Telepon</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $suppliers->fetch_assoc()) { ?>
        <tr>
          <td><?= $row['id_supplier'] ?></td>
          <td><?= $row['nama_supplier'] ?></td>
          <td><?= $row['alamat'] ?></td>
          <td><?= $row['no_telp'] ?></td>
          <td>
            <span class="badge <?= $row['status'] === 'aktif' ? 'bg-success' : 'bg-secondary' ?>">
              <?= ucfirst($row['status']) ?>
            </span>
          </td>
          <td class="d-flex justify-content-center gap-2">
            <!-- Tombol Edit -->
            <button class="btn btn-edit btn-sm" 
                    data-bs-toggle="modal" 
                    data-bs-target="#editModal<?= $row['id_supplier'] ?>">Edit</button>

            <?php if ($row['status'] === 'aktif'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="id_supplier" value="<?= $row['id_supplier'] ?>">
                <button type="submit" name="delete" class="btn btn-danger btn-sm">Nonaktifkan</button>
              </form>
            <?php else: ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="id_supplier" value="<?= $row['id_supplier'] ?>">
                <button type="submit" name="activate" class="btn btn-success btn-sm">Aktifkan</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>

        <!-- Modal Edit -->
        <div class="modal fade" id="editModal<?= $row['id_supplier'] ?>" tabindex="-1">
          <div class="modal-dialog">
            <div class="modal-content rounded-4">
              <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Edit Supplier</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
              </div>
              <form method="post">
                <div class="modal-body">
                  <input type="hidden" name="id_supplier" value="<?= $row['id_supplier'] ?>">
                  <div class="mb-3">
                    <label class="form-label">Nama Supplier</label>
                    <input type="text" name="nama_supplier" class="form-control" value="<?= $row['nama_supplier'] ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3" required><?= $row['alamat'] ?></textarea>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">No. Telepon</label>
                    <input type="text" name="no_telp" class="form-control" value="<?= $row['no_telp'] ?>" required>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="submit" name="update" class="btn btn-success">Simpan</button>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php } ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <nav>
    <ul class="pagination justify-content-center">
      <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
        <a class="page-link" href="supplier.php?page=<?= max(1, $page-1) ?>">Sebelumnya</a>
      </li>

      <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
          <a class="page-link" href="supplier.php?page=<?= $i ?>"><?= $i ?></a>
        </li>
      <?php } ?>

      <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
        <a class="page-link" href="supplier.php?page=<?= min($total_pages, $page+1) ?>">Berikutnya</a>
      </li>
    </ul>
  </nav>
</div>
<div class="mt-3">
  <center>
                <a href="index.php?page=pembelian" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
      </center>              
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
  document.getElementById("sidebar").classList.toggle("open");
  document.getElementById("overlay").classList.toggle("show");
  document.getElementById("hamburger").classList.toggle("active");
}
</script>
</body>
</html>
