<!-- navbar.php -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Navbar</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php?page=dashboard">Manajemen Keuangan</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" 
      data-bs-target="#navbarNav" aria-controls="navbarNav" 
      aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=dashboard">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=transaksi">Transaksi</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=siswa">Siswa</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=seragam">Seragam</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=kredit">Kredit</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=tunai">Lunas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=laporan">Laporan</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php?page=kelola_user">Manajemen Akun</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-warning fw-bold" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
