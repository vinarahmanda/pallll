<?php
include "koneksi.php";

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$kelas  = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';

// Ambil daftar kelas untuk dropdown filter
$qKelas = $koneksi->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC");

// Base query
$sqlBase = "
    FROM tran t
    JOIN siswa s ON t.id_siswa = s.id_siswa
    LEFT JOIN tran_detail td ON t.id_transaksi = td.id_transaksi
    WHERE t.status = 'Lunas'
";

// Filter nama
if ($search !== '') {
    $esc = $koneksi->real_escape_string(strtolower($search));
    $sqlBase .= " AND LOWER(s.nama_siswa) LIKE '%$esc%'";
}

// Filter kelas
if ($kelas !== '') {
    $sqlBase .= " AND s.kelas = '" . $koneksi->real_escape_string($kelas) . "'";
}

// --- Pagination setup ---
$perPage = 5; // jumlah data per halaman
$page = isset($_GET['hal']) ? (int)$_GET['hal'] : 1;
if ($page < 1) $page = 1;

// Hitung total data
$sqlCount = "SELECT COUNT(DISTINCT t.id_transaksi) as total " . $sqlBase;
$resCount = $koneksi->query($sqlCount);
$rowCount = $resCount->fetch_assoc();
$totalData = $rowCount['total'] ?? 0;

// Hitung total halaman
$totalPages = ceil($totalData / $perPage);
if ($totalPages < 1) $totalPages = 1; // biar tetap ada 1 halaman walau data kosong

// Tentukan offset
$offset = ($page - 1) * $perPage;


// Query data
$sql = "
    SELECT t.id_transaksi, t.kode_transaksi, t.tanggal,
           s.nis, s.nama_siswa, s.kelas, s.no_telp,
           t.dibayar, t.kurang, t.metode, t.status,
           COALESCE(SUM(td.subtotal),0) AS total_subtotal
    " . $sqlBase . "
    GROUP BY t.id_transaksi
    ORDER BY t.tanggal DESC
    LIMIT $perPage OFFSET $offset
";
$result = $koneksi->query($sql);

$modals = [];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Pembayaran Tunai</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(120deg, #dff6ff, #ffffff, #cdefff, #e6f7ff);
      background-size: 300% 300%;
      animation: gradientShift 12s ease infinite;
      font-family: "Segoe UI", sans-serif;
    }
    @keyframes gradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    .card { border-radius: 15px; }
    .table th, .table td { vertical-align: middle; }
    thead { background-color:#66b3ff; color:white; }
  </style>
</head>
<body>

<div class="container mt-4">
  <div class="card shadow-lg p-4">
    <h2 class="text-center text-primary mb-4">Daftar Pembayaran Tunai</h2>

    <!-- Form Filter -->
    <form method="GET" class="row g-3 mb-4">
      <input type="hidden" name="page" value="tunai">

      <div class="col-md-5">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Cari nama siswa...">
      </div>
      <div class="col-md-4">
        <select name="kelas" class="form-select">
          <option value="">-- Pilih Kelas --</option>
          <?php while($rk = $qKelas->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($rk['kelas']) ?>" <?= ($kelas == $rk['kelas']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($rk['kelas']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-1 d-grid">
        <button type="submit" class="btn btn-primary">Filter</button>
      </div>
      <div class="col-md-2 d-grid">
        <a href="index.php?page=tunai" class="btn btn-secondary">Reset</a>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle text-center">
        <thead>
          <tr>
            <th>No</th>
            <th>Kode Transaksi</th>
            <th>NIS</th>
            <th>Nama</th>
            <th>Kelas</th>
            <th>No. Telp</th>
            <th>Total Harga</th>
            <th>Dibayar</th>
            <th>Kurang</th>
            <th>Metode</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $no = 1;
          if ($result && $result->num_rows > 0):
            while($row = $result->fetch_assoc()):
          ?>
          <tr>
            <td><?= $no ?></td>
            <td><?= htmlspecialchars($row['kode_transaksi']); ?></td>
            <td><?= htmlspecialchars($row['nis']); ?></td>
            <td><?= htmlspecialchars($row['nama_siswa']); ?></td>
            <td><?= htmlspecialchars($row['kelas']); ?></td>
            <td><?= htmlspecialchars($row['no_telp']); ?></td>
            <td class="text-end">Rp <?= number_format($row['total_subtotal'],0,',','.'); ?></td>
            <td class="text-end">Rp <?= number_format($row['dibayar'],0,',','.'); ?></td>
            <td class="text-end">Rp <?= number_format($row['kurang'],0,',','.'); ?></td>
            <td>
              <span class="badge bg-info text-white"><?= htmlspecialchars($row['metode']); ?></span>
            </td>
            <td>
              <?php if($row['status'] == 'Lunas'): ?>
                <span class="badge bg-success">Lunas</span>
              <?php else: ?>
                <span class="badge bg-warning text-dark">Belum Lunas</span>
              <?php endif; ?>
            </td>
            <td>
              <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#modalDetail<?= $row['id_transaksi'] ?>">Detail</button>
            </td>
          </tr>
          <?php
            // bikin modalnya
            $detail_q = $koneksi->query("
              SELECT sr.nama_seragam, td.harga, td.jumlah, td.subtotal
              FROM tran_detail td
              JOIN seragam sr ON td.id_seragam = sr.id_seragam
              WHERE td.id_transaksi = {$row['id_transaksi']}
            ");
            $riwayat = "";
            if ($detail_q && $detail_q->num_rows > 0) {
              while($d = $detail_q->fetch_assoc()) {
                $riwayat .= "<tr>
                  <td>".htmlspecialchars($d['nama_seragam'])."</td>
                  <td class='text-end'>Rp".number_format($d['harga'],0,',','.')."</td>
                  <td class='text-end'>".htmlspecialchars($d['jumlah'])."</td>
                  <td class='text-end'>Rp".number_format($d['subtotal'],0,',','.')."</td>
                </tr>";
              }
            } else {
              $riwayat = "<tr><td colspan='4' class='text-center text-muted'>Tidak ada detail seragam</td></tr>";
            }

            $qbayar = $koneksi->query("SELECT * FROM pembayaran WHERE id_transaksi={$row['id_transaksi']} ORDER BY tanggal ASC");
            $riwayat_bayar = "";
            if ($qbayar && $qbayar->num_rows > 0) {
              while($pb = $qbayar->fetch_assoc()) {
                $riwayat_bayar .= "<tr>
                  <td>".date('d-m-Y H:i', strtotime($pb['tanggal']))."</td>
                  <td class='text-end'>Rp".number_format($pb['jumlah_bayar'],0,',','.')."</td>
                  <td class='text-end'>Rp".number_format($pb['sisa'],0,',','.')."</td>
                  <td>".htmlspecialchars($pb['status'])."</td>
                </tr>";
              }
            } else {
              $riwayat_bayar = "<tr><td colspan='4' class='text-center text-muted'>Belum ada pembayaran</td></tr>";
            }

            $modals[] = "
            <div class='modal fade' id='modalDetail{$row['id_transaksi']}' tabindex='-1'>
              <div class='modal-dialog modal-lg'>
                <div class='modal-content'>
                  <div class='modal-header bg-info text-white'>
                    <h5 class='modal-title'>Detail Transaksi</h5>
                    <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                  </div>
                  <div class='modal-body'>
                    <p><strong>Nama:</strong> ".htmlspecialchars($row['nama_siswa'])." (".htmlspecialchars($row['kelas']).")</p>
                    <p><strong>Status:</strong> ".htmlspecialchars($row['status'])."</p>
                    <hr>
                    <h6 class='text-secondary'>Detail Seragam</h6>
                    <table class='table table-bordered'>
                      <thead class='table-light'>
                        <tr>
                          <th>Seragam</th>
                          <th class='text-end'>Harga</th>
                          <th class='text-end'>Jumlah</th>
                          <th class='text-end'>Subtotal</th>
                        </tr>
                      </thead>
                      <tbody>{$riwayat}</tbody>
                    </table>
                    <hr>
                    <h6 class='text-secondary'>Riwayat Pembayaran</h6>
                    <table class='table table-bordered'>
                      <thead class='table-light'>
                        <tr>
                          <th>Tanggal</th>
                          <th class='text-end'>Dibayar</th>
                          <th class='text-end'>Sisa</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>{$riwayat_bayar}</tbody>
                    </table>
                  </div>
                  <div class='modal-footer'>
                    <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Tutup</button>
                  </div>
                </div>
              </div>
            </div>";
            $no++;
            endwhile;
          else: ?>
          <tr>
            <td colspan="12" class="text-center">Tidak ada transaksi tunai</td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
      <!-- Pagination -->
        <?php if ($totalPages >= 1): ?>
        <nav>
        <ul class="pagination justify-content-center">
            <!-- Tombol Previous -->
            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=tunai&hal=<?= $page-1 ?>&search=<?= urlencode($search) ?>&kelas=<?= urlencode($kelas) ?>">Previous</a>
            </li>

            <!-- Nomor halaman -->
            <?php for($i=1; $i<=$totalPages; $i++): ?>
            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                <a class="page-link" href="?page=tunai&hal=<?= $i ?>&search=<?= urlencode($search) ?>&kelas=<?= urlencode($kelas) ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>

            <!-- Tombol Next -->
            <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=tunai&hal=<?= $page+1 ?>&search=<?= urlencode($search) ?>&kelas=<?= urlencode($kelas) ?>">Next</a>
            </li>
        </ul>
        </nav>
        <?php endif; ?>

    </div>
  </div>
</div>

<?php foreach ($modals as $m) echo $m; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
