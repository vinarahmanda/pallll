<?php
include "koneksi.php";

// Pastikan siswa sudah login
if (!isset($_SESSION['id_siswa']) || $_SESSION['role'] != 'Siswa') {
    echo "<script>alert('Silakan login sebagai siswa'); window.location='login.php';</script>";
    exit;
}

$id_siswa = (int) $_SESSION['id_siswa'];

// Ambil data siswa
$q_siswa = $koneksi->query("SELECT * FROM siswa WHERE id_siswa = $id_siswa LIMIT 1");
$siswa = $q_siswa->fetch_assoc();

// Ambil transaksi siswa
$q_tran = $koneksi->query("
    SELECT t.*, COALESCE(SUM(td.subtotal),0) AS total_subtotal
    FROM tran t
    LEFT JOIN tran_detail td ON t.id_transaksi = td.id_transaksi
    WHERE t.id_siswa = $id_siswa
    GROUP BY t.id_transaksi
    ORDER BY t.tanggal DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Detail Transaksi Siswa</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* Background gradasi animasi */
body {
  margin: 0;
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(120deg, #e3f2fd, #ffffff, #bbdefb, #e1f5fe);
  background-size: 400% 400%;
  animation: gradientFlow 15s ease infinite;
  min-height: 100vh;
  color: #1565c0;
}

@keyframes gradientFlow {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}

/* Container */
.container {
  margin-top: 40px;
}

/* Card lucu glass effect */
.card {
  border-radius: 25px;
  box-shadow: 0 10px 25px rgba(0,0,0,0.1);
  background: rgba(255, 255, 255, 0.75);
  backdrop-filter: blur(15px);
  border: 2px solid rgba(255,255,255,0.4);
  transition: transform 0.3s ease;
}
.card:hover {
  transform: translateY(-5px);
}

/* Judul */
h2 {
  font-weight: 800;
  color: #1976d2;
  text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
}

/* Tabel modern */
.table {
  border-radius: 15px;
  overflow: hidden;
}
.table thead {
  background: #2196f3;
  color: white;
  font-size: 0.95rem;
  letter-spacing: 0.5px;
}
.table tbody tr {
  transition: 0.3s;
}
.table tbody tr:hover {
  background: rgba(144, 202, 249, 0.25);
  transform: scale(1.01);
}

/* Badge pastel */
.badge-status {
  font-size: 0.85em;
  padding: 6px 12px;
  border-radius: 20px;
}
.badge.bg-primary {
  background: linear-gradient(135deg, #42a5f5, #1e88e5);
}
.badge.bg-warning {
  background: linear-gradient(135deg, #ffeb3b, #ffc107);
}
.badge.bg-success {
  background: linear-gradient(135deg, #81c784, #4caf50);
}

/* Button lucu */
.btn {
  border-radius: 15px;
  transition: 0.3s;
  font-weight: 600;
}
.btn:hover {
  transform: scale(1.05) rotate(-1deg);
  opacity: 0.9;
}

/* Responsive table jadi kartu di mobile */
@media (max-width: 768px) {
  .table {
    border: none;
  }
  .table thead {
    display: none; /* header sembunyi */
  }
  .table tbody tr {
    display: block;
    margin-bottom: 1.2rem;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 15px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
  }
  .table tbody tr td {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border: none !important;
    padding: 8px 0;
    font-size: 0.95rem;
  }
  .table tbody tr td::before {
    content: attr(data-label);
    font-weight: 600;
    color: #1976d2;
    flex: 1;
    text-align: left;
  }
  .table tbody tr td span,
  .table tbody tr td button {
    flex: 1;
    text-align: right;
  }
}
/* Tabel dalam collapse (detail seragam & angsuran) */
.table-collapse {
  margin-top: 10px;
  border-radius: 12px;
  overflow: hidden;
  background: rgba(255, 255, 255, 0.9);
  box-shadow: 0 3px 8px rgba(0,0,0,0.08);
  font-size: 0.9rem;
}
.table-collapse thead {
  background: #64b5f6;
  color: #fff;
  font-size: 0.85rem;
}
.table-collapse tbody tr:hover {
  background: rgba(100, 181, 246, 0.15);
  transform: none;
}

/* Mobile view detail seragam & angsuran */
@media (max-width: 768px) {
  .table-collapse thead {
    display: none;
  }
  .table-collapse, 
  .table-collapse tbody, 
  .table-collapse tr, 
  .table-collapse td {
    display: block;
    width: 100%;
  }
  .table-collapse tr {
    margin-bottom: 0.8rem;
    background: #f9f9f9;
    border-radius: 10px;
    padding: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
  }
  .table-collapse td {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
    border: none !important;
  }
  .table-collapse td::before {
    content: attr(data-label);
    font-weight: 600;
    color: #1976d2;
    flex: 1;
    text-align: left;
  }
}

</style>


</head>
<body>
<div class="container">
    <div class="card p-4">
        <h2 class="text-center mb-4">Detail Transaksi <?= htmlspecialchars($siswa['nama_siswa']) ?></h2>
        <p><strong>NIS:</strong> <?= htmlspecialchars($siswa['nis']) ?> | <strong>Kelas:</strong> <?= htmlspecialchars($siswa['kelas']) ?></p>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle text-center">
                <thead>
                    <tr>
                        <th>Kode Transaksi</th>
                        <th>Tanggal</th>
                        <th>Total Harga</th>
                        <th>Dibayar</th>
                        <th>Kurang</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Detail Seragam</th>
                        <th>Detail Angsuran</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($q_tran->num_rows > 0): ?>
                    <?php while($t = $q_tran->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Kode Transaksi"><?= htmlspecialchars($t['kode_transaksi']) ?></td>
                            <td data-label="Tanggal"><?= htmlspecialchars($t['tanggal']) ?></td>
                            <td data-label="Total Harga">Rp <?= number_format($t['total_subtotal'],0,',','.') ?></td>
                            <td data-label="Dibayar">Rp <?= number_format($t['dibayar'],0,',','.') ?></td>
                            <td data-label="Kurang">Rp <?= number_format($t['kurang'],0,',','.') ?></td>
                            <td data-label="Metode"><span class="badge bg-success"><?= htmlspecialchars($t['metode']) ?></span></td>
                            <td data-label="Status">
                                <?php if($t['status'] == 'Lunas'): ?>
                                    <span class="badge bg-primary badge-status">Lunas</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark badge-status">Belum Lunas</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Detail Seragam">
    <button class="btn btn-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#seragam<?= $t['id_transaksi'] ?>">Lihat</button>
    <div class="collapse mt-2" id="seragam<?= $t['id_transaksi'] ?>">
        <table class="table table-sm table-bordered table-collapse">
            <thead>
                <tr>
                    <th>Nama Seragam</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $q_seragam = $koneksi->query("
                    SELECT td.*, s.nama_seragam 
                    FROM tran_detail td
                    JOIN seragam s ON td.id_seragam = s.id_seragam
                    WHERE td.id_transaksi = ".$t['id_transaksi']."
                ");
                if ($q_seragam->num_rows > 0) {
                    while($srg = $q_seragam->fetch_assoc()) {
                        echo "<tr>
                            <td data-label='Nama Seragam'>".htmlspecialchars($srg['nama_seragam'])."</td>
                            <td data-label='Jumlah'>".(int)$srg['jumlah']."</td>
                            <td data-label='Harga'>Rp ".number_format($srg['harga'],0,',','.')."</td>
                            <td data-label='Subtotal'>Rp ".number_format($srg['subtotal'],0,',','.')."</td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>Tidak ada detail seragam</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</td>

<td data-label="Detail Angsuran">
    <?php if($t['metode'] == 'Kredit'): ?>
        <button class="btn btn-info btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#angsuran<?= $t['id_transaksi'] ?>">Lihat</button>
        <div class="collapse mt-2" id="angsuran<?= $t['id_transaksi'] ?>">
            <table class="table table-sm table-bordered table-collapse">
                <thead>
                    <tr>
                        <th>Tanggal Bayar</th>
                        <th>Jumlah Bayar</th>
                        <th>Sisa</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q_bayar = $koneksi->query("SELECT * FROM pembayaran WHERE id_transaksi = ".$t['id_transaksi']." ORDER BY tanggal ASC");
                    if ($q_bayar->num_rows > 0) {
                        while($b = $q_bayar->fetch_assoc()) {
                            echo "<tr>
                                <td data-label='Tanggal Bayar'>".htmlspecialchars($b['tanggal'])."</td>
                                <td data-label='Jumlah Bayar'>Rp ".number_format($b['jumlah_bayar'],0,',','.')."</td>
                                <td data-label='Sisa'>Rp ".number_format($b['sisa'],0,',','.')."</td>
                                <td data-label='Status'>".htmlspecialchars($b['status'])."</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4'>Belum ada pembayaran</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        -
    <?php endif; ?>
</td>

                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center">Belum ada transaksi</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
