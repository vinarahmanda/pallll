<?php
include "koneksi.php";

// === Proses Update Nama & Ukuran ===
if (isset($_POST['update'])) {
  $id = (int)$_POST['id_seragam'];
  $nama = $koneksi->real_escape_string($_POST['nama_seragam']);
  $ukuran = $koneksi->real_escape_string($_POST['ukuran']);
  $koneksi->query("UPDATE seragam SET nama_seragam='$nama', ukuran='$ukuran' WHERE id_seragam=$id");
  header("Location: index.php?page=seragam&p=" . ($_GET['p'] ?? 1));
  exit;
}

// === Proses Ubah Status Aktif/Nonaktif ===
if (isset($_GET['toggle'])) {
  $id = (int)$_GET['toggle'];
  $get = $koneksi->query("SELECT status FROM seragam WHERE id_seragam=$id")->fetch_assoc();
  $newStatus = ($get['status'] == 'aktif') ? 'nonaktif' : 'aktif';
  $koneksi->query("UPDATE seragam SET status='$newStatus' WHERE id_seragam=$id");
  header("Location: index.php?page=seragam&p=" . ($_GET['p'] ?? 1));
  exit;
}

// === Pagination ===
$limit = 5;
$page_num = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page_num < 1) $page_num = 1;
$offset = ($page_num - 1) * $limit;

$result = $koneksi->query("SELECT COUNT(*) AS total FROM seragam");
$total_data = $result->fetch_assoc()['total'];
$total_pages = ceil($total_data / $limit);

// === Pencarian berdasarkan nama seragam ===
$search = '';
$where = '';
if (isset($_GET['search']) && $_GET['search'] !== '') {
    $search = $koneksi->real_escape_string($_GET['search']);
    // LIKE agar pencarian sebagian kata tetap ditemukan
    $where = "WHERE nama_seragam LIKE '%$search%'";
}

// Hitung total data sesuai pencarian
$result = $koneksi->query("SELECT COUNT(*) AS total FROM seragam $where");
$total_data = $result->fetch_assoc()['total'];
$total_pages = ceil($total_data / $limit);

// Ambil data sesuai pencarian + pagination
$data = $koneksi->query("SELECT * FROM seragam $where ORDER BY nama_seragam ASC LIMIT $limit OFFSET $offset");

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Data Seragam</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* Style sama seperti sebelumnya */
    body {margin:0;font-family:'Poppins',sans-serif;background:linear-gradient(120deg,#dff6ff,#ffffff,#cdefff,#e6f7ff);background-size:300% 300%;animation:gradientShift 12s ease infinite;color:#333;}
    @keyframes gradientShift{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
    h2{font-weight:800;color:#2a6fdb;text-shadow:0 2px 6px rgba(255,255,255,0.8);animation:fadeInDown 1s ease;}
    @keyframes fadeInDown{from{opacity:0;transform:translateY(-20px);}to{opacity:1;transform:translateY(0);}}
    .card{background:rgba(255,255,255,0.9);border:none;border-radius:24px;box-shadow:0 10px 25px rgba(0,140,255,0.15);overflow:hidden;animation:fadeInUp 1s ease;}
    @keyframes fadeInUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
    .card-header{background:linear-gradient(90deg,#56ccf2,#6ebdff,#2f80ed);font-weight:600;color:#fff;font-size:1.1rem;display:flex;align-items:center;gap:10px;position:relative;overflow:hidden;}
    .moving-icons{position:absolute;top:50%;left:0;width:200%;white-space:nowrap;animation:moveIcons 25s linear infinite;opacity:0.12;transform:translateY(-50%);font-size:1.3rem;color:#fff;}
    @keyframes moveIcons{0%{transform:translateX(0) translateY(-50%);}100%{transform:translateX(-50%) translateY(-50%);}}
    thead{background:#2f80ed;color:#fff;}
    tbody tr{transition:all 0.3s ease;opacity:0;transform:translateY(15px);}
    tbody tr.show{opacity:1;transform:translateY(0);}
    tbody tr:hover{background-color:#f0faff!important;transform:scale(1.01);}
    .table-responsive{border-radius:14px;overflow-x:auto;-webkit-overflow-scrolling:touch;}
    .pagination .page-link{color:#2f80ed;border-radius:10px;font-weight:500;}
    .pagination .page-link:hover{background-color:#6ebdff;color:#fff;}
    .pagination .active .page-link{background-color:#2f80ed;color:#fff;border:none;}
  </style>
</head>
<body>

<div class="container py-5">
  <h2 class="text-center mb-4"><i class="bi bi-shirt icon"></i> Daftar Seragam</h2>

  <div class="card">
    <div class="card-header">
      <i class="bi bi-collection-fill"></i> Data Seragam
      <div class="moving-icons"><i class="bi bi-shirt"></i> <i class="bi bi-shirt"></i> <i class="bi bi-shirt"></i></div>
    </div>
    <!-- 🔍 Form Pencarian -->
<form method="GET" class="d-flex mb-3" role="search">
  <input type="hidden" name="page" value="seragam">
  <input type="text" class="form-control me-2" name="search" placeholder="Cari seragam..." 
         value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
  <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
  <?php if (!empty($_GET['search'])): ?>
    <a href="index.php?page=seragam" class="btn btn-secondary ms-2"><i class="bi bi-arrow-clockwise"></i> Reset</a>
  <?php endif; ?>
</form>

    <div class="card-body table-responsive">
      <table class="table table-bordered table-hover text-center align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>Kode</th>
            <th>Nama</th>
            <th>Ukuran</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $data->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id_seragam'] ?></td>
            <td><?= $row['kode_seragam'] ?></td>
            <td><?= $row['nama_seragam'] ?></td>
            <td><?= $row['ukuran'] ?></td>
            <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
            <td><?= $row['stok'] ?></td>
            <td>
              <span class="badge bg-<?= $row['status'] == 'aktif' ? 'success' : 'secondary' ?>">
                <?= ucfirst($row['status']) ?>
              </span>
            </td>
            <td>
              <!-- Tombol Edit -->
              <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal"
                data-id="<?= $row['id_seragam'] ?>" data-nama="<?= $row['nama_seragam'] ?>" data-ukuran="<?= $row['ukuran'] ?>">
                <i class="bi bi-pencil-square"></i>
              </button>

              <!-- Tombol Aktif / Nonaktif -->
              <a href="?page=seragam&p=<?= $page_num ?>&toggle=<?= $row['id_seragam'] ?>"
                 class="btn btn-<?= $row['status'] == 'aktif' ? 'secondary' : 'success' ?> btn-sm"
                 onclick="return confirm('Yakin ingin <?= $row['status'] == 'aktif' ? 'menonaktifkan' : 'mengaktifkan' ?> seragam ini?')">
                <?= $row['status'] == 'aktif' ? '<i class="bi bi-x-circle"></i>' : '<i class="bi bi-check-circle"></i>' ?>
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>

      <!-- Pagination -->
      <nav>
        <ul class="pagination justify-content-center mt-3">
          <li class="page-item <?= ($page_num <= 1) ? 'disabled' : '' ?>">
            <a class="page-link" href="index.php?page=seragam&p=<?= $page_num-1 ?>">Prev</a>
          </li>
          <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <li class="page-item <?= ($i == $page_num) ? 'active' : '' ?>">
              <a class="page-link" href="index.php?page=seragam&p=<?= $i ?>"><?= $i ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= ($page_num >= $total_pages) ? 'disabled' : '' ?>">
            <a class="page-link" href="index.php?page=seragam&p=<?= $page_num+1 ?>">Next</a>
          </li>
        </ul>
      </nav>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Seragam</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id_seragam" id="edit-id">
        <div class="mb-3">
          <label class="form-label">Nama Seragam</label>
          <input type="text" class="form-control" name="nama_seragam" id="edit-nama" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Ukuran</label>
          <input type="text" class="form-control" name="ukuran" id="edit-ukuran" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Isi modal edit
  document.getElementById('editModal').addEventListener('show.bs.modal', event => {
    const btn = event.relatedTarget;
    document.getElementById('edit-id').value = btn.getAttribute('data-id');
    document.getElementById('edit-nama').value = btn.getAttribute('data-nama');
    document.getElementById('edit-ukuran').value = btn.getAttribute('data-ukuran');
  });

  // Animasi muncul tabel
  document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("tbody tr").forEach((row, i) => {
      setTimeout(() => row.classList.add("show"), i * 120);
    });
  });
</script>
</body>
</html>
