<?php
include 'koneksi.php';  // include koneksi

// pagination setup
$limit = 5; // jumlah data per halaman
$page = isset($_GET['hal']) ? (int)$_GET['hal'] : 1;
$offset = ($page - 1) * $limit;

// Ambil total data
$totalQuery = $koneksi->query("SELECT COUNT(*) as total FROM pembelian");
$totalRow = $totalQuery->fetch_assoc();
$totalData = $totalRow['total'];
$totalPages = ceil($totalData / $limit);

// Ambil data dengan limit & offset
$result = $koneksi->query("SELECT * FROM pembelian ORDER BY tanggal DESC LIMIT $limit OFFSET $offset");

// jika ada submit bayar hutang
if(isset($_POST['bayar_hutang'])){
    $id = intval($_POST['id_pembelian']);
    $bayar = floatval($_POST['bayar']);
    $nota_file = '';

    // upload file nota
    if(isset($_FILES['nota_file']) && $_FILES['nota_file']['error']==0){
        $ext = strtolower(pathinfo($_FILES['nota_file']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg','jpeg'])){
            $nota_file = 'nota_'.time().'_'.rand(1000,9999).'.'.$ext;
            move_uploaded_file($_FILES['nota_file']['tmp_name'], 'uploads/'.$nota_file);
        } else {
            echo "<script>alert('Hanya JPG/JPEG yang diperbolehkan');</script>";
        }
    }

    // ambil sisa_hutang lama
    $res = $koneksi->query("SELECT sisa_hutang FROM pembelian WHERE id_pembelian=$id");
    if($res && $row = $res->fetch_assoc()){
      $sisa_baru = max(0, (float)($row['sisa_hutang'] ?? 0) - $bayar);

        $sql = "UPDATE pembelian SET sisa_hutang=$sisa_baru";
        if($nota_file) $sql .= ", nota_file='$nota_file'";
        $sql .= " WHERE id_pembelian=$id";

        $koneksi->query($sql);
        echo "<script>alert('Hutang berhasil dibayar');</script>";
    }
}

$offset = ($page - 1) * $limit;

$result = $koneksi->query("
    SELECT p.id_pembelian, s.nama_supplier, p.tanggal, p.sisa_hutang, p.total, p.nota_file
    FROM pembelian p
    JOIN supplier s ON p.id_supplier = s.id_supplier
    WHERE p.sisa_hutang > 0
    ORDER BY p.tanggal DESC
    LIMIT $limit OFFSET $offset
");

$totalQuery = $koneksi->query("SELECT COUNT(*) as total 
                               FROM pembelian p
                               JOIN supplier s ON p.id_supplier = s.id_supplier
                               WHERE p.sisa_hutang > 0");
$totalRow = $totalQuery->fetch_assoc();
$totalData = $totalRow['total'];
$totalPages = ceil($totalData / $limit);

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Hutang</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Hutang</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <script src="https://kit.fontawesome.com/4b2348f6a2.js" crossorigin="anonymous"></script>
  <style>
/* ---------- Background gradasi blur + efek cahaya ---------- */
body {
    min-height: 100vh;
    margin: 0;
    padding: 20px;
    font-family: 'Segoe UI', Arial, sans-serif;
    background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(173,216,230,0.9));
    backdrop-filter: blur(10px);
    position: relative;
    overflow-x: hidden;
}

/* Efek cahaya bulat */
body::before, body::after {
    content: "";
    position: absolute;
    width: 380px;
    height: 380px;
    border-radius: 50%;
    filter: blur(140px);
    z-index: -1;
}
body::before {
    top: -100px;
    left: -100px;
    background: rgba(0, 123, 255, 0.35);
}
body::after {
    bottom: -120px;
    right: -120px;
    background: rgba(0, 180, 255, 0.3);
}

/* ---------- Card Modern ---------- */
.card-custom {
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    margin-bottom: 20px;
}
.card-custom:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.12);
}

/* ---------- Card Header ---------- */
.card-header-custom {
    background: linear-gradient(90deg, rgba(13,110,253,0.15), rgba(13,110,253,0.05));
    color: #0d6efd;
    font-weight: 600;
    font-size: 1.1rem;
    padding: 15px 20px;
    border-radius: 16px 16px 0 0;
}

/* ---------- Table ---------- */
.table {
    width: 100%;
    table-layout: fixed;
    font-size: 0.95rem;
}
.table th, .table td {
    text-align: center;
    vertical-align: middle;
    padding: 12px;
}
.table thead {
    background: linear-gradient(90deg, rgba(13,110,253,0.15), rgba(13,110,253,0.05));
}
.table th {
    font-weight: 600;
    color: #0d6efd;
}
.table tbody tr {
    background: rgba(255,255,255,0.85);
    transition: 0.25s;
}
.table tbody tr:hover {
    background: #e3f2fd;
    transform: scale(1.01);
}

/* ---------- Responsive Table ---------- */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    padding-bottom: 10px;
}

/* ---------- Typography ---------- */
h2.page-title {
    text-align: center;        /* TENGAH */
    font-weight: 700;          /* BOLD */
    color: #004080;
    margin-bottom: 25px;
    text-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

/* ---------- Tombol ---------- */
.btn-modern {
    border-radius: 50px;
    font-weight: 600;
    padding: 5px 15px;
    transition: all 0.2s ease;
}
.btn-modern:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

/* ---------- Action Bar / Search Form ---------- */
.action-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}
.search-form {
    flex: 1;
    display: flex;
    gap: 8px;
}

/* ---------- Table warna biru ---------- */
.table tbody tr {
    background: rgba(173, 216, 230, 0.3); /* biru muda transparan */
    transition: 0.25s;
}
.table tbody tr:hover {
    background: rgba(13, 110, 253, 0.2); /* biru sedikit lebih gelap saat hover */
    transform: scale(1.01);
}

/* ---------- Pagination modern tengah ---------- */
.pagination {
    display: flex;
    justify-content: center; /* posisi tengah */
    align-items: center;
    gap: 4px;
    margin-top: 20px;
}
.pagination .page-item .page-link {
    border-radius: 5px;
    color: #0d6efd;
    border: 1px solid #ddd;
    padding: 6px 12px;
    min-width: 36px;
    text-align: center;
    cursor: pointer;
    background: #fff;
    transition: all 0.2s ease;
}
.pagination .page-item .page-link:hover {
    background: rgba(0,123,255,0.1);
}
.pagination .page-item.active .page-link {
    background-color: #0d6efd;
    color: #fff;
    border-color: #0d6efd;
}

/* ---------- Responsive ---------- */
@media (max-width: 768px) {
    .pagination .page-item .page-link {
        padding: 5px 8px;
        min-width: 30px;
    }
}

/* ===================== Responsive Mobile ===================== */
@media (max-width: 992px) {
    .modal-xl { max-width: 95vw; margin: 1.5rem auto; }
}
@media (max-width: 768px) {
    h2.page-title { font-size: 1.25rem; text-align: center; font-weight: 700; }
    .btn-modern { display: block; width: 100%; margin-bottom: 8px; }
    .action-bar { flex-direction: column; align-items: stretch; }
    .search-form { flex-direction: column !important; width: 100%; }
    .search-form input,
    .search-form button,
    .search-form a,
    .action-bar > .btn-modern { width: 100%; margin: 0 !important; }
    .search-form button,
    .search-form a { margin-top: 6px !important; }
    .table { font-size: 0.85rem; }
    .table th, .table td { white-space: nowrap; padding: 0.3rem 0.5rem; }
    .modal-body .row > [class*="col-"] { flex: 0 0 100% !important; max-width: 100% !important; }
    .input-group { width: 100%; }
}
@media (max-width: 480px) {
    body::before, body::after { width: 250px; height: 250px; filter: blur(100px); }
    h2.page-title { font-size: 1rem; font-weight: 700; text-align: center; }
    .table { font-size: 0.75rem; }
    .btn-modern { padding: 0.375rem 0.5rem; font-size: 0.85rem; }
    .modal-header .modal-title { font-size: 1.1rem; }
}
@media (max-width: 576px) {
    .modal-footer { flex-direction: column; gap: 8px; }
    .modal-footer button { width: 100%; }
}
</style>



</head>
<body>



<!-- Main Content -->
<div class="container-fluid main-content px-4">
    <div class="row">
        <div class="col-12">
        <h2 class="page-title">Daftar Hutang</h2>
            
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>#</th>
                                    <th>Supplier</th>
                                    <th>Tanggal</th>
                                    <th>Sisa Hutang</th>
                                    <th>Total Bayar</th>
                                    <th>Nota</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php $no=1; while($row=$result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['nama_supplier'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['tanggal'] ?? '-') ?></td>
                                <td><strong class="text-danger">Rp <?= number_format($row['sisa_hutang'] ?? 0) ?></strong></td>
                                <td><span class="text-success">Rp <?= number_format(($row['total'] ?? 0) - ($row['sisa_hutang'] ?? 0)) ?></span></td>
                                <td class="text-center">
                                    <?php if(!empty($row['nota_file'])): ?>
                                        <img src="uploads/<?= htmlspecialchars($row['nota_file']) ?>" 
                                            alt="Nota" 
                                            style="max-width:80px; max-height:80px; cursor:pointer;" 
                                            class="img-thumbnail"
                                            onclick="showNota('uploads/<?= htmlspecialchars($row['nota_file']) ?>')">
                                    <?php else: ?>
                                        <small class="text-muted">Tidak ada</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#bayarModal" data-id="<?= $row['id_pembelian'] ?>" data-sisa="<?= $row['sisa_hutang'] ?>">
                                        <i class="fas fa-money-bill"></i> Bayar Hutang
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>

                        </table>
                    </div>
                </div>
            </div>
<!-- Pagination -->
<nav>
        <ul class="pagination justify-content-center mt-3">
          <?php for($i=1; $i<=$totalPages; $i++): ?>
          <li class="page-item <?= ($i==$page)?'active':'' ?>">
            <a class="page-link" href="?page=hutang&hal=<?= $i ?>"><?= $i ?></a>
          </li>
          <?php endfor; ?>
        </ul>
      </nav>
    </div>
  </div>
           
            </div>
        </div>
    </div>
</div>

<!-- Modal Bayar Hutang -->
<div class="modal fade" id="bayarModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Bayar Hutang</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id_pembelian" id="modal_id_pembelian">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Sisa Hutang</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" id="modal_sisa" class="form-control" readonly>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jumlah Bayar</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" name="bayar" class="form-control" step="0.01" max="100000000" required placeholder="Masukkan jumlah bayar">
                        </div>
                        <div class="form-text">Masukkan jumlah yang akan dibayar</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Bukti Nota (JPG/JPEG)</label>
                        <input type="file" name="nota_file" accept=".jpg,.jpeg" class="form-control" required>
                        <div class="form-text">Upload bukti pembayaran dalam format JPG atau JPEG</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="bayar_hutang" class="btn btn-primary">
                        <i class="fas fa-check"></i> Bayar Sekarang
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Preview Nota -->
<div class="modal fade" id="notaModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-transparent border-0">
      <div class="modal-body text-center">
        <img id="notaPreview" src="" class="img-fluid rounded shadow" alt="Nota">
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showNota(src) {
  document.getElementById('notaPreview').src = src;
  new bootstrap.Modal(document.getElementById('notaModal')).show();
}

var bayarModal = document.getElementById('bayarModal');
bayarModal.addEventListener('show.bs.modal', function(event){
  var button = event.relatedTarget;
  var id = button.getAttribute('data-id');
  var sisa = button.getAttribute('data-sisa');
  document.getElementById('modal_id_pembelian').value = id;
  document.getElementById('modal_sisa').value = new Intl.NumberFormat('id-ID').format(sisa);
  document.querySelector('input[name="bayar"]').setAttribute('max', sisa);
});

document.querySelector('input[name="bayar"]').addEventListener('input', function(e){
  var max = parseFloat(e.target.getAttribute('max'));
  if(parseFloat(e.target.value) > max){
    e.target.value = max;
    alert('Jumlah bayar tidak boleh melebihi sisa hutang!');
  }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>