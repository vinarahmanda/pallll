<?php
include "koneksi.php";
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$kelas = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';
// Pagination
$limit = 5 ; // jumlah data per halaman
$page = isset($_GET['hal']) ? (int)$_GET['hal'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Hitung total baris untuk pagination
$sql_count = "
    SELECT COUNT(DISTINCT t.id_transaksi) AS jml
    FROM tran t
    JOIN siswa s ON t.id_siswa = s.id_siswa
    LEFT JOIN tran_detail td ON t.id_transaksi = td.id_transaksi
    WHERE t.metode = 'Kredit' AND t.kurang > 0
";
if (!empty($search)) {
    $esc = $koneksi->real_escape_string(strtolower($search));
    $sql_count .= " AND LOWER(s.nama_siswa) LIKE '%$esc%'";
}
if (!empty($kelas)) {
    $sql_count .= " AND s.kelas = '" . $koneksi->real_escape_string($kelas) . "'";
}
$qCount = $koneksi->query($sql_count);
$totalRows = ($qCount) ? (int)$qCount->fetch_assoc()['jml'] : 0;
$totalPages = ceil($totalRows / $limit);


// ambil daftar kelas untuk dropdown
$qKelas = $koneksi->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC");

// Query utama: ambil transaksi + siswa + total subtotal dari detail
$sql = "
    SELECT t.id_transaksi, t.kode_transaksi, t.tanggal,
           s.nis, s.nama_siswa, s.kelas, s.no_telp,
           t.dibayar, t.kurang, t.metode, t.status,
           COALESCE(SUM(td.subtotal),0) AS total_subtotal
    FROM tran t
    JOIN siswa s ON t.id_siswa = s.id_siswa
    LEFT JOIN tran_detail td ON t.id_transaksi = td.id_transaksi
    WHERE t.metode = 'Kredit' AND t.kurang > 0
";


// filter nama
if (!empty($search)) {
    $esc = $koneksi->real_escape_string(strtolower($search));
    $sql .= " AND LOWER(s.nama_siswa) LIKE '%$esc%'";
}

// filter kelas
if (!empty($kelas)) {
    $sql .= " AND s.kelas = '" . $koneksi->real_escape_string($kelas) . "'";
}

$sql .= " GROUP BY t.id_transaksi ORDER BY t.tanggal DESC";

$result = $koneksi->query($sql);

date_default_timezone_set('Asia/Jakarta');

/* ---------------- Simpan Pembayaran ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_bayar'])) {
    $id_transaksi = (int) $_POST['id_transaksi'];
    $bayar = (float) $_POST['bayar'];

    if ($bayar <= 0) {
        echo "<script>alert('Jumlah bayar harus lebih dari 0'); location.href='index.php?page=kredit';</script>";
        exit;
    }

    $q = mysqli_query($koneksi, "SELECT dibayar, kurang, status, metode 
                                 FROM tran 
                                 WHERE id_transaksi={$id_transaksi}");
    if (!$q) {
        $err = mysqli_error($koneksi);
        echo "<script>alert('Query gagal: ".addslashes($err)."'); location.href='index.php?page=kredit';</script>";
        exit;
    }
    $tran = mysqli_fetch_assoc($q);

    if ($tran) {
        $dibayar_baru = $tran['dibayar'] + $bayar;
        $sisa = $tran['kurang'] - $bayar;
        if ($sisa < 0) $sisa = 0;

        $status_baru = ($sisa == 0) ? 'Lunas' : 'Belum Lunas';
        // ⚡ perbaikan: metode tetap "Kredit", tidak diubah jadi "Tunai"
        $metode_baru = 'Kredit';

        // Update tran
        $sql_update = "UPDATE tran 
                       SET dibayar = {$dibayar_baru}, 
                           kurang = {$sisa}, 
                           status = '".mysqli_real_escape_string($koneksi, $status_baru)."',
                           metode = '".mysqli_real_escape_string($koneksi, $metode_baru)."',
                           tanggal = NOW()
                       WHERE id_transaksi = {$id_transaksi}";
        $res = mysqli_query($koneksi, $sql_update);
        if (!$res) {
            $err = mysqli_error($koneksi);
            echo "<script>alert('Gagal update transaksi: ".addslashes($err)."'); location.href='index.php?page=kredit';</script>";
            exit;
        }

        // Insert ke pembayaran (riwayat)
        $now = date('Y-m-d H:i:s');
        $sql_insert = "INSERT INTO pembayaran (id_transaksi, tanggal, jumlah_bayar, sisa, status)
                       VALUES ({$id_transaksi}, '{$now}', {$bayar}, {$sisa}, '".mysqli_real_escape_string($koneksi, $status_baru)."')";
        if (!mysqli_query($koneksi, $sql_insert)) {
            $err = mysqli_error($koneksi);
            echo "<script>alert('Gagal simpan histori pembayaran: ".addslashes($err)."'); location.href='index.php?page=kredit';</script>";
            exit;
        }

        echo "<script>alert('Pembayaran berhasil dicatat'); location.href='index.php?page=kredit';</script>";
        exit;
    } else {
        echo "<script>alert('Data transaksi tidak ditemukan'); location.href='index.php?page=kredit';</script>";
        exit;
    }
}

/* ---------------- Cek & Insert Pembayaran Pertama Otomatis ---------------- */
$cek_tran = mysqli_query($koneksi, "
    SELECT t.id_transaksi, t.dibayar, t.kurang, t.status, t.metode
    FROM tran t
    LEFT JOIN pembayaran p ON t.id_transaksi = p.id_transaksi
    WHERE TRIM(t.metode) = 'Kredit' AND p.id_pembayaran IS NULL
");
if ($cek_tran && mysqli_num_rows($cek_tran) > 0) {
    while($t = mysqli_fetch_assoc($cek_tran)) {
        $now = date('Y-m-d H:i:s');
        $status = ($t['kurang'] == 0) ? 'Lunas' : 'Belum Lunas';
        $sisa = $t['kurang'];
        if ($sisa < 0) $sisa = 0;

        // ⚡ metode tetap "Kredit"
        $metode_baru = 'Kredit';

        mysqli_query($koneksi, "UPDATE tran 
                                SET status='".mysqli_real_escape_string($koneksi, $status)."',
                                    metode='".mysqli_real_escape_string($koneksi, $metode_baru)."',
                                    kurang={$sisa}
                                WHERE id_transaksi={$t['id_transaksi']}");

        mysqli_query($koneksi, "INSERT INTO pembayaran (id_transaksi, tanggal, jumlah_bayar, sisa, status)
                                VALUES ({$t['id_transaksi']}, '{$now}', {$t['dibayar']}, {$sisa}, '".mysqli_real_escape_string($koneksi, $status)."')");
    }
}

/* ---------------- Ambil Data Transaksi Kredit ---------------- */
$hasil = $result;

$modals = [];
$sql .= " GROUP BY t.id_transaksi ORDER BY t.tanggal DESC LIMIT $limit OFFSET $offset";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Transaksi Kredit</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
    * { 
        box-sizing: border-box; 
        margin: 0; 
        padding: 0; 
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 20px;
        color: #2c3e50;
        position: relative;
        overflow-x: hidden;

        /* 🎨 Background gradasi biru muda + putih dengan animasi */
        background: linear-gradient(120deg, #dff6ff, #ffffff, #cdefff, #e6f7ff);
        background-size: 300% 300%;
        animation: gradientShift 12s ease infinite;
    }

    /* Animasi background */
    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .container {
        width: 100% !important;   /* full ke samping */
        max-width: 100% !important;
        padding-left: 30px;
        padding-right: 30px;
    }

.card {
    width: 100% !important;   /* kartu ikut melebar */
}


    h3 {
        font-weight: bold;
    }

    .table th, .table td {
        vertical-align: middle;
    }

    /* 🎨 Modal header biru muda */
    .modal-header.bg-primary {
        background-color: #66b3ff !important;
    }
    .modal-header.bg-info {
        background-color: #99ccff !important;
    }

    /* 🎨 Badge warning, teks tetap hitam */
    .badge.bg-warning.text-dark {
        color: #000000 !important;
    }
</style>

</head>
<body>

<div class="container mt-4">
    <div class="card shadow-lg">
        <div class="card-body">
            <h3 class="mb-4 text-center text-primary"><i class="bi bi-credit-card"></i> Daftar Transaksi Kredit</h3>
            <form method="GET" class="row g-2 mb-4">
    <!-- tambahin ini biar page tetap ke kredit -->
    <input type="hidden" name="page" value="kredit">

    <div class="col-md-4">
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
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
                <div class="col-md-2 d-grid">
                    <a href="index.php?page=kredit" class="btn btn-secondary">Reset</a>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                <thead style="background-color:#99ccff; color:white;">
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>No. Telp</th>
                            <th>Total Harga</th>
                            <th>Dibayar</th>
                            <th>Sisa</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if ($hasil && mysqli_num_rows($hasil) > 0) {
                            while ($r = mysqli_fetch_assoc($hasil)) {
                                echo "<tr>
                                        <td>{$no}</td>
                                        <td>".htmlspecialchars($r['nama_siswa'])."</td>
                                        <td>".htmlspecialchars($r['kelas'])."</td>
                                        <td>".htmlspecialchars($r['no_telp'])."</td>
                                        <td class='text-end'>Rp".number_format($r['total_subtotal'],0,',','.')."</td>
                                        <td class='text-end'>Rp".number_format($r['dibayar'],0,',','.')."</td>
                                        <td class='text-end'>Rp".number_format($r['kurang'],0,',','.')."</td>
                                        <td><span class='badge bg-".($r['status']=='Lunas'?'success':'warning')." text-dark'>{$r['status']}</span></td>
                                        <td>
                                            <button class='btn btn-primary btn-sm' data-bs-toggle='modal' data-bs-target='#modalBayar{$r['id_transaksi']}'>Bayar</button>
                                            <button class='btn btn-info btn-sm' data-bs-toggle='modal' data-bs-target='#modalDetail{$r['id_transaksi']}'>Detail</button>
                                        </td>
                                      </tr>";

                                /* ------------ Modal Bayar ------------ */
                                $modals[] = "
                                <div class='modal fade' id='modalBayar{$r['id_transaksi']}' tabindex='-1'>
                                  <div class='modal-dialog'>
                                    <div class='modal-content'>
                                      <div class='modal-header bg-primary text-white'>
                                        <h5 class='modal-title'>Bayar Cicilan</h5>
                                        <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                                      </div>
                                      <form method='post'>
                                        <div class='modal-body'>
                                          <input type='hidden' name='id_transaksi' value='{$r['id_transaksi']}'>
                                          <div class='mb-3'>
                                            <label class='form-label'>Jumlah Bayar</label>
                                            <input type='number' name='bayar' class='form-control' min='1' required>
                                          </div>
                                        </div>
                                        <div class='modal-footer'>
                                          <button type='submit' name='submit_bayar' class='btn btn-success'>Bayar</button>
                                          <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Tutup</button>
                                        </div>
                                      </form>
                                    </div>
                                  </div>
                                </div>";

                                /* ------------ Modal Detail ------------ */
                                // Ambil detail seragam per transaksi
                                $detail_q = mysqli_query($koneksi, "
                                    SELECT sr.nama_seragam, td.harga, td.jumlah, td.subtotal
                                    FROM tran_detail td
                                    JOIN seragam sr ON td.id_seragam = sr.id_seragam
                                    WHERE td.id_transaksi = {$r['id_transaksi']}
                                ");
                                $riwayat = "";
                                if ($detail_q && mysqli_num_rows($detail_q) > 0) {
                                    while($d = mysqli_fetch_assoc($detail_q)) {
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

                                // Ambil riwayat pembayaran
                                $qbayar = mysqli_query($koneksi, "SELECT * FROM pembayaran WHERE id_transaksi={$r['id_transaksi']} ORDER BY tanggal ASC");
                                $riwayat_bayar = "";
                                if ($qbayar && mysqli_num_rows($qbayar) > 0) {
                                    while($pb = mysqli_fetch_assoc($qbayar)) {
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
                                <div class='modal fade' id='modalDetail{$r['id_transaksi']}' tabindex='-1'>
                                  <div class='modal-dialog modal-lg'>
                                    <div class='modal-content'>
                                      <div class='modal-header bg-info text-white'>
                                        <h5 class='modal-title'>Detail Transaksi</h5>
                                        <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                                      </div>
                                      <div class='modal-body'>
                                        <p><strong>Nama:</strong> ".htmlspecialchars($r['nama_siswa'])." (".htmlspecialchars($r['kelas']).")</p>
                                        <p><strong>Status:</strong> ".htmlspecialchars($r['status'])."</p>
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
                                          <tbody>
                                            {$riwayat}
                                          </tbody>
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
                                          <tbody>
                                            {$riwayat_bayar}
                                          </tbody>
                                        </table>
                                      </div>
                                      <div class='modal-footer'>
                                        <button type='button' class='btn btn-outline-primary' onclick=\"printNota({$r['id_transaksi']})\"><i class='bi bi-printer'></i> Cetak Nota</button>
                                        <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Tutup</button>
                                      </div>
                                    </div>
                                  </div>
                                </div>";
                                $no++;
                            }
                        } else {
                            echo "<tr><td colspan='9' class='text-center text-muted'>Tidak ada transaksi kredit</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
                <?php if ($totalPages >= 1): ?>
                <nav>
                  <ul class="pagination justify-content-center">
                    <!-- Tombol Previous -->
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                      <a class="page-link" href="?page=kredit&hal=<?= $page-1 ?>&search=<?= urlencode($search) ?>&kelas=<?= urlencode($kelas) ?>">Previous</a>
                    </li>

                    <!-- Nomor Halaman -->
                    <?php for($i=1; $i<=$totalPages; $i++): ?>
                      <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                        <a class="page-link" href="?page=kredit&hal=<?= $i ?>&search=<?= urlencode($search) ?>&kelas=<?= urlencode($kelas) ?>">
                          <?= $i ?>
                        </a>
                      </li>
                    <?php endfor; ?>

                    <!-- Tombol Next -->
                    <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                      <a class="page-link" href="?page=kredit&hal=<?= $page+1 ?>&search=<?= urlencode($search) ?>&kelas=<?= urlencode($kelas) ?>">Next</a>
                    </li>
                  </ul>
                </nav>
<?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script>
function printNota(id) {
    window.open('cetak_nota.php?id_transaksi=' + id, '_blank');
}
</script>

<?php
foreach ($modals as $m) echo $m;
?>
<!-- Bootstrap Bundle JS (sudah termasuk Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

