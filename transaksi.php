<?php
// index.php?page=transaksi
include "koneksi.php"; // pastikan koneksi.php mendefinisikan $koneksi (mysqli)

date_default_timezone_set('Asia/Jakarta');

/* ---------- Fungsi bantu ---------- */
function generateKodeTransaksi() {
    return 'TRX' . date('YmdHis'); // cukup pakai waktu detik, unik
}

/* ---------- Handle Actions ---------- */
// === Simpan (Tambah Transaksi) - SISWA BARU ===
if (isset($_POST['simpan'])) {
    // Validasi NIS
    $nis = substr(preg_replace('/[^0-9]/', '', $_POST['nis']), 0, 7);
    $check_nis = mysqli_query($koneksi, "SELECT * FROM siswa WHERE nis = '$nis'");
    if (mysqli_num_rows($check_nis) > 0) {
        echo "<script>alert('NIS sudah ada!'); window.history.back();</script>";
        exit;
    }

    $nama_siswa = strtoupper(mysqli_real_escape_string($koneksi, $_POST['nama_siswa']));
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $no_telp = '+62' . substr(preg_replace('/[^0-9]/', '', $_POST['no_telp']), 0, 13); 
// hasil total max 16 digit termasuk +62


    $sql_siswa = "INSERT INTO siswa (nis, nama_siswa, kelas, no_telp) VALUES ('$nis', '$nama_siswa', '$kelas', '$no_telp')";
    mysqli_query($koneksi, $sql_siswa);

    // Ambil id_siswa yang baru saja dimasukkan
    $id_siswa = mysqli_insert_id($koneksi);

    // === AUTO BUAT AKUN USER UNTUK SISWA BARU ===
    $cekUser = mysqli_query($koneksi, "SELECT * FROM users WHERE id_siswa='$id_siswa'");
    if (mysqli_num_rows($cekUser) == 0) {
        $username = $nis; // username = NIS
        $password = password_hash($nis, PASSWORD_DEFAULT); // password default = NIS (hash)
        $nama     = $nama_siswa;

        mysqli_query($koneksi, "INSERT INTO users (username, password, role, nama_lengkap, status, id_siswa) 
                                VALUES ('$username', '$password', 'siswa', '$nama', 'aktif', '$id_siswa')");
    }

    // Ambil data seragam dari JSON
    $seragam_data_json = $_POST['seragam_data'] ?? '';
    $seragam_data = json_decode($seragam_data_json, true);

    if (!$seragam_data || !is_array($seragam_data) || count($seragam_data) == 0) {
        echo "<script>alert('Data seragam tidak valid!'); window.history.back();</script>";
        exit;
    }

    // Hitung total subtotal semua seragam
    $total_subtotal = 0;
    foreach ($seragam_data as $item) {
        $harga = (float) $item['harga'];
        $jumlah = (int) $item['jumlah'];
        $total_subtotal += $harga * $jumlah;
    }

    $dibayar = (float) $_POST['dibayar'];
    $kurang = $total_subtotal - $dibayar;
    if ($kurang < 0) $kurang = 0;

    $metode = ($kurang > 0) ? 'Kredit' : 'Tunai';
    $status = ($kurang == 0) ? 'Lunas' : 'Belum Lunas';

    $kode_transaksi = mysqli_real_escape_string($koneksi, $_POST['kode_transaksi']);

    // Simpan transaksi utama (tanpa harga, jumlah, subtotal karena multi-item)
    $sql_transaksi = "INSERT INTO tran 
        (kode_transaksi, tanggal, id_siswa, dibayar, kurang, metode, status)
        VALUES ('$kode_transaksi', NOW(), '$id_siswa', '$dibayar', '$kurang', '$metode', '$status')";
    
    if (!mysqli_query($koneksi, $sql_transaksi)) {
        echo "Error simpan transaksi: " . mysqli_error($koneksi);
        exit;
    }

    $id_transaksi = mysqli_insert_id($koneksi);

    // Simpan detail transaksi per seragam ke tabel tran_detail
    foreach ($seragam_data as $item) {
        $id_seragam = (int) $item['id_seragam'];
        $harga = (float) $item['harga'];
        $jumlah = (int) $item['jumlah'];
        $subtotal = $harga * $jumlah;

        $sql_detail = "INSERT INTO tran_detail (id_transaksi, id_seragam, harga, jumlah, subtotal)
                       VALUES ($id_transaksi, $id_seragam, $harga, $jumlah, $subtotal)";
        if (!mysqli_query($koneksi, $sql_detail)) {
            echo "Error simpan detail: " . mysqli_error($koneksi);
            exit;
        }

        // Update stok seragam
        $sql_update_stok = "UPDATE seragam SET stok = stok - $jumlah WHERE id_seragam = $id_seragam";
        mysqli_query($koneksi, $sql_update_stok);
    }

    header("Location: index.php?page=transaksi");
    exit;
}

// === Simpan (Tambah Transaksi) - SISWA LAMA ===
if (isset($_POST['simpan_lama'])) {
    $id_siswa = (int)$_POST['id_siswa'];

    // Ambil data siswa lama
    $q_siswa = mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_siswa='$id_siswa'");
    $siswa = mysqli_fetch_assoc($q_siswa);

    if (!$siswa) {
        echo "<script>alert('Siswa tidak ditemukan!'); window.history.back();</script>";
        exit;
    }

    // Ambil data seragam (dari hidden input seragam_data_lama)
    $seragam_data_json = $_POST['seragam_data'] ?? '';
    // note: form name tetap 'seragam_data' di post; kita menempatkan hidden input id berbeda tapi name sama
    $seragam_data = json_decode($seragam_data_json, true);

    if (!$seragam_data || count($seragam_data) == 0) {
        echo "<script>alert('Data seragam tidak valid!'); window.history.back();</script>";
        exit;
    }

    // Hitung total
    $total_subtotal = 0;
    foreach ($seragam_data as $item) {
        $total_subtotal += $item['harga'] * $item['jumlah'];
    }

    $dibayar = (float)$_POST['dibayar'];
    $kurang = max(0, $total_subtotal - $dibayar);
    $metode = ($kurang > 0) ? 'Kredit' : 'Tunai';
    $status = ($kurang == 0) ? 'Lunas' : 'Belum Lunas';

    $kode_transaksi = mysqli_real_escape_string($koneksi, $_POST['kode_transaksi']);

    // Simpan transaksi
    $sql_transaksi = "INSERT INTO tran 
        (kode_transaksi, tanggal, id_siswa, dibayar, kurang, metode, status)
        VALUES ('$kode_transaksi', NOW(), '$id_siswa', '$dibayar', '$kurang', '$metode', '$status')";
    mysqli_query($koneksi, $sql_transaksi);
    $id_transaksi = mysqli_insert_id($koneksi);

    // Simpan detail
    foreach ($seragam_data as $item) {
        $id_seragam = (int)$item['id_seragam'];
        $harga = (float)$item['harga'];
        $jumlah = (int)$item['jumlah'];
        $subtotal = $harga * $jumlah;

        mysqli_query($koneksi, "INSERT INTO tran_detail (id_transaksi, id_seragam, harga, jumlah, subtotal)
                                VALUES ($id_transaksi, $id_seragam, $harga, $jumlah, $subtotal)");

        mysqli_query($koneksi, "UPDATE seragam SET stok = stok - $jumlah WHERE id_seragam = $id_seragam");
    }

    header("Location: index.php?page=transaksi");
    exit;
}

/* ---------- Update Transaksi (Edit multi-item) ---------- */
if (isset($_POST['update'])) {
    $id_transaksi = (int)($_POST['id_transaksi'] ?? 0);
    $id_siswa = (int)($_POST['id_siswa'] ?? 0);

    $nama_siswa = strtoupper(mysqli_real_escape_string($koneksi, $_POST['nama_siswa'] ?? ''));
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas'] ?? '');
    $no_telp = '+62' . substr(preg_replace('/[^0-9]/', '', $_POST['no_telp'] ?? ''), 0, 13);


    // ambil JSON seragam dari edit
    $seragam_data_json = $_POST['seragam_data_edit'] ?? '';
    $seragam_data = json_decode($seragam_data_json, true);

    if (!$seragam_data || !is_array($seragam_data) || count($seragam_data) == 0) {
        echo "<script>alert('Data seragam edit tidak valid! Pilih minimal 1 item.'); window.history.back();</script>";
        exit;
    }

    // Hitung total subtotal hasil edit
    $total_subtotal = 0;
    foreach ($seragam_data as $item) {
        $harga = (float) $item['harga'];
        $jumlah = (int) $item['jumlah'];
        $total_subtotal += $harga * $jumlah;
    }

    $dibayar = (float)($_POST['dibayar'] ?? 0);
    $kurang = $total_subtotal - $dibayar;
    if ($kurang < 0) $kurang = 0;

    $metode = ($kurang > 0) ? 'Kredit' : 'Tunai';
    $status = ($kurang == 0) ? 'Lunas' : 'Belum Lunas';

    // Transactional update: restore stok lama, hapus detail lama, insert detail baru, update stok baru, update siswa/users/tran
    mysqli_begin_transaction($koneksi);
    try {
        // 1) Restore stok dari detail lama
        $res_old = mysqli_query($koneksi, "SELECT id_seragam, jumlah FROM tran_detail WHERE id_transaksi='$id_transaksi'");
        while ($d = mysqli_fetch_assoc($res_old)) {
            $old_id_seragam = (int)$d['id_seragam'];
            $old_jumlah = (int)$d['jumlah'];
            mysqli_query($koneksi, "UPDATE seragam SET stok = stok + $old_jumlah WHERE id_seragam = $old_id_seragam");
        }

        // 2) Hapus detail lama
        mysqli_query($koneksi, "DELETE FROM tran_detail WHERE id_transaksi='$id_transaksi'");

        // 3) Insert detail baru (bisa multi-item)
        foreach ($seragam_data as $item) {
            $id_seragam_new = (int)$item['id_seragam'];
            $harga_new = (float)$item['harga'];
            $jumlah_new = (int)$item['jumlah'];
            $subtotal_new = $harga_new * $jumlah_new;

            $ins = mysqli_query($koneksi, "INSERT INTO tran_detail (id_transaksi, id_seragam, harga, jumlah, subtotal) VALUES ($id_transaksi, $id_seragam_new, $harga_new, $jumlah_new, $subtotal_new)");
            if (!$ins) throw new Exception("Gagal insert detail: " . mysqli_error($koneksi));

            // kurangi stok baru
            $updstok = mysqli_query($koneksi, "UPDATE seragam SET stok = stok - $jumlah_new WHERE id_seragam = $id_seragam_new");
            if (!$updstok) throw new Exception("Gagal update stok: " . mysqli_error($koneksi));
        }

        // 4) Update data siswa & users (nama/kelas/no_telp)
        if ($id_siswa > 0) {
            mysqli_query($koneksi, "UPDATE siswa SET nama_siswa='$nama_siswa', kelas='$kelas', no_telp='$no_telp' WHERE id_siswa='$id_siswa'");
            mysqli_query($koneksi, "UPDATE users SET nama_lengkap='$nama_siswa' WHERE id_siswa='$id_siswa'");
        }

        // 5) Update transaksi utama
        mysqli_query($koneksi, "UPDATE tran SET dibayar='$dibayar', kurang='$kurang', metode='$metode', status='$status' WHERE id_transaksi='$id_transaksi'");

        mysqli_commit($koneksi);
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        echo "Error update: " . $e->getMessage();
        exit;
    }

    header("Location: index.php?page=transaksi");
    exit;
}

/* ---------- Hapus Transaksi ---------- */
if (isset($_GET['hapus'])) {
    $id_transaksi = (int) $_GET['hapus'];

    // 1) Restore stok dari detail transaksi
    $res_details = mysqli_query($koneksi, "SELECT id_seragam, jumlah FROM tran_detail WHERE id_transaksi='$id_transaksi'");
    while ($d = mysqli_fetch_assoc($res_details)) {
        $id_seragam = (int)$d['id_seragam'];
        $jumlah = (int)$d['jumlah'];
        mysqli_query($koneksi, "UPDATE seragam SET stok = stok + $jumlah WHERE id_seragam = $id_seragam");
    }

    // 2) Ambil id_siswa dari transaksi (jika ada)
    $res = mysqli_query($koneksi, "SELECT id_siswa FROM tran WHERE id_transaksi='$id_transaksi'");
    $row = mysqli_fetch_assoc($res);
    $id_siswa = $row['id_siswa'] ?? null;

    // 3) Hapus detail transaksi dan transaksi utama
    mysqli_query($koneksi, "DELETE FROM tran_detail WHERE id_transaksi='$id_transaksi'");
    mysqli_query($koneksi, "DELETE FROM tran WHERE id_transaksi='$id_transaksi'");

    // 4) Hapus user & siswa hanya jika ini transaksi terakhir si siswa
if ($id_siswa) {
  $cek_transaksi_lain = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM tran WHERE id_siswa='$id_siswa'");
  $row_cek = mysqli_fetch_assoc($cek_transaksi_lain);

  if ($row_cek['jml'] == 0) {
      // Sudah tidak ada transaksi lain, boleh hapus user & siswa
      mysqli_query($koneksi, "DELETE FROM users WHERE id_siswa='$id_siswa'");
      mysqli_query($koneksi, "DELETE FROM siswa WHERE id_siswa='$id_siswa'");
  }
}


    header("Location: index.php?page=transaksi");
    exit;
}

/* ---------- Ambil data untuk tampilan ---------- */
$seragam_result = mysqli_query($koneksi, "SELECT * FROM seragam ORDER BY nama_seragam ASC");
$seragams = [];
if ($seragam_result) {
    while ($r = mysqli_fetch_assoc($seragam_result)) $seragams[] = $r;
}

// Query transaksi utama + hitung total dari detail
$cari = mysqli_real_escape_string($koneksi, $_GET['cari'] ?? '');
$where = "";
if ($cari !== '') {
    $where = "WHERE s.nama_siswa LIKE '%$cari%' OR s.nis LIKE '%$cari%'";
}

// ---------- Pagination ----------
$perPage = 5; // jumlah data per halaman
$pageNow = isset($_GET['hal']) ? max(1, (int)$_GET['hal']) : 1;
$offset = ($pageNow - 1) * $perPage;

// Hitung total data (pasti akurat)
$sqlCount = "
    SELECT COUNT(*) as total FROM (
        SELECT t.id_transaksi
        FROM tran t
        LEFT JOIN siswa s ON t.id_siswa = s.id_siswa
        $where
        GROUP BY t.id_transaksi
    ) AS temp
";
$resCount = mysqli_query($koneksi, $sqlCount);
$rowCount = mysqli_fetch_assoc($resCount);
$totalData = $rowCount['total'] ?? 0;
$totalHal = ceil($totalData / $perPage);




$transaksi_result = mysqli_query($koneksi, "
    SELECT t.*, s.nis, s.nama_siswa, s.kelas, s.no_telp,
           COALESCE(SUM(d.subtotal),0) as total_harga
    FROM tran t
    LEFT JOIN siswa s ON t.id_siswa = s.id_siswa
    LEFT JOIN tran_detail d ON t.id_transaksi = d.id_transaksi
    $where
    GROUP BY t.id_transaksi
    ORDER BY t.id_transaksi DESC
    LIMIT $perPage OFFSET $offset
");


$kode_baru = generateKodeTransaksi();

// Query siswa lama yang sudah lunas (tidak punya hutang)
$siswa_lunas = mysqli_query($koneksi, "
    SELECT s.id_siswa, s.nis, s.nama_siswa, s.kelas 
    FROM siswa s
    WHERE NOT EXISTS (
        SELECT 1 FROM tran t
        WHERE t.id_siswa = s.id_siswa
        AND t.status = 'Belum Lunas'
    )
    ORDER BY s.nama_siswa ASC
");

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Manajemen Transaksi</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* Background gradasi blur dengan efek cahaya */
body {
    min-height: 100vh;
    margin: 0;
    padding: 0;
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

/* Card modern */
.card {
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.12);
}

/* Table */
.table thead {
    background: linear-gradient(90deg, rgba(13,110,253,0.15), rgba(13,110,253,0.05));
}
.table th {
    font-weight: 600;
    color: #0d6efd;
}

/* Responsive tabel */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Typography */
h3 {
    font-weight: 700;
    color: #004080;
}

/* Tombol */
.btn {
    border-radius: 10px;
    font-weight: 500;
    transition: all 0.2s ease;
}
.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

/* Action bar (cari + tombol) */
.action-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

/* Biar form pencarian rapi */
.search-form {
    flex: 1;
    display: flex;
    gap: 8px;
}

/* =======================
   📱 Responsive Mobile
   ======================= */
@media (max-width: 992px) {
    /* Modal dialog full width on tablets and smaller */
    .modal-xl {
        max-width: 95vw;
        margin: 1.5rem auto;
    }
}

@media (max-width: 768px) {
    h3 {
        font-size: 1.25rem;
        text-align: center;
    }
    .btn {
        display: block;
        width: 100%;
        margin-bottom: 8px;
    }
    .action-bar {
        flex-direction: column;
        align-items: stretch;
    }
    .search-form {
        flex-direction: column !important;
        width: 100%;
    }
    .search-form input,
    .search-form button,
    .search-form a,
    .action-bar > .btn {
        width: 100%;
        margin: 0 !important;
    }
    .search-form button,
    .search-form a {
        margin-top: 6px !important;
    }
    .table {
        font-size: 0.85rem;
    }
    .table th, .table td {
        white-space: nowrap;
        padding: 0.3rem 0.5rem;
    }
    /* Form label dan input full width */
    .modal-body .row > [class*="col-"] {
        flex: 0 0 100% !important;
        max-width: 100% !important;
    }
    /* Input group full width */
    .input-group {
        width: 100%;
    }
    /* Table scroll horizontal */
    .table-responsive {
        overflow-x: auto;
    }
}

@media (max-width: 480px) {
    body::before, body::after {
        width: 250px;
        height: 250px;
        filter: blur(100px);
    }
    h3 {
        font-size: 1rem;
    }
    .table {
        font-size: 0.75rem;
    }
    /* Kurangi padding tombol */
    .btn {
        padding: 0.375rem 0.5rem;
        font-size: 0.85rem;
    }
    /* Modal header title lebih kecil */
    .modal-header .modal-title {
        font-size: 1.1rem;
    }
}

/* Table scroll on small devices */
.table-responsive {
    -webkit-overflow-scrolling: touch;
}

/* Fix modal footer buttons full width on mobile */
@media (max-width: 576px) {
    .modal-footer {
        flex-direction: column;
        gap: 8px;
    }
    .modal-footer button {
        width: 100%;
    }
}



</style>

</head>
<body>
<div class="container py-4">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0 text-primary">Data Transaksi</h3>
    <div class="d-flex gap-2">
    <div class="action-bar">
    <!-- Form Pencarian -->
    <form method="get" class="d-flex search-form">
        <input type="hidden" name="page" value="transaksi">
        <input type="text" name="cari" value="<?= htmlspecialchars($_GET['cari'] ?? '') ?>" 
               class="form-control form-control-sm" placeholder="Cari NIS / Nama...">
        <button type="submit" class="btn btn-sm btn-primary ms-2">Cari</button>
        <?php if (!empty($_GET['cari'])): ?>
            <a href="index.php?page=transaksi" class="btn btn-sm btn-danger ms-2">Reset</a>
        <?php endif; ?>
    </form>

    <!-- Tombol Tambah -->
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah">
        + Tambah Transaksi Baru
    </button>
    <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#modalTambahLama">
        + Tambah Transaksi Lagi 
    </button>
</div>


    </div>
</div>
    <div class="card p-3">
        <div class="table-responsive">
          <!-- Debug sementara -->
<p>Total Data: <?= $totalData ?> | Total Halaman: <?= $totalHal ?></p>

            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>No. Telp</th>
                        <th>Total Harga</th><th>Dibayar</th><th>Kurang</th><th>Metode</th><th>Status</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($transaksi_result) {
                    while ($row = mysqli_fetch_assoc($transaksi_result)) {
                        // Ambil semua detail transaksi (untuk prefill edit modal)
                        $detail_q_all = mysqli_query($koneksi, "SELECT * FROM tran_detail WHERE id_transaksi = " . (int)$row['id_transaksi']);
                        $details = [];
                        while ($d = mysqli_fetch_assoc($detail_q_all)) {
                            $details[] = $d;
                        }
                        // encode JSON untuk atribut data-details (escape quotes)
                        $details_json = htmlspecialchars(json_encode($details), ENT_QUOTES);

                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                            <td><?= htmlspecialchars($row['nis'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['nama_siswa'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['kelas'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['no_telp'] ?? '-') ?></td>
                            <td class="text-end">Rp<?= number_format($row['total_harga'],0,',','.') ?></td>
                            <td class="text-end">Rp<?= number_format($row['dibayar'],0,',','.') ?></td>
                            <td class="text-end">Rp<?= number_format($row['kurang'],0,',','.') ?></td>
                            <td><?= $row['metode'] ?></td>
                            <td><?= $row['status'] ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary btn-edit"
                                    data-id="<?= $row['id_transaksi'] ?>"
                                    data-idsiswa="<?= $row['id_siswa'] ?>"
                                    data-kode="<?= htmlspecialchars($row['kode_transaksi']) ?>"
                                    data-nis="<?= htmlspecialchars($row['nis']) ?>"
                                    data-nama="<?= htmlspecialchars($row['nama_siswa']) ?>"
                                    data-kelas="<?= htmlspecialchars($row['kelas']) ?>"
                                    data-telp="<?= htmlspecialchars($row['no_telp']) ?>"
                                    data-details='<?= $details_json ?>'
                                    data-dibayar="<?= $row['dibayar'] ?? 0 ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalEdit">
                                    Edit
                                </button>
                                <a href="index.php?page=transaksi&hapus=<?= $row['id_transaksi'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">Hapus</a>
                            </td>
                        </tr>
                <?php } } ?>
                </tbody>
            </table>
            <?php if ($totalHal > 1): ?>
<nav>
  <ul class="pagination justify-content-center mt-3">
    <li class="page-item <?= ($pageNow <= 1 ? 'disabled' : '') ?>">
      <a class="page-link" href="index.php?page=transaksi&hal=<?= $pageNow-1 ?><?= ($cari ? '&cari='.$cari : '') ?>">Sebelumnya</a>
    </li>
    <?php for($i=1; $i<=$totalHal; $i++): ?>
      <li class="page-item <?= ($i==$pageNow ? 'active' : '') ?>">
        <a class="page-link" href="index.php?page=transaksi&hal=<?= $i ?><?= ($cari ? '&cari='.$cari : '') ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
    <li class="page-item <?= ($pageNow >= $totalHal ? 'disabled' : '') ?>">
      <a class="page-link" href="index.php?page=transaksi&hal=<?= $pageNow+1 ?><?= ($cari ? '&cari='.$cari : '') ?>">Berikutnya</a>
    </li>
  </ul>
</nav>
<?php endif; ?>

        </div>
    </div>
</div>

<!-- Modal Tambah (multi-item seragam) -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <form method="post" id="formTambah">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Transaksi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <label class="form-label">Kode Transaksi</label>
              <input type="text" name="kode_transaksi" class="form-control" value="<?= $kode_baru ?>" readonly>
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">NIS</label>
              <input type="text" name="nis" maxlength="7" class="form-control" required>
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">Nama Siswa</label>
              <input type="text" name="nama_siswa" class="form-control text-uppercase" required>
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">Kelas</label>
              <select name="kelas" class="form-select" required>
                <option value="">-- Pilih Kelas --</option>
                <option value="X">X</option><option value="XI">XI</option><option value="XII">XII</option>
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">No. Telp</label>
              <div class="input-group">
                <span class="input-group-text">+62</span>
                <input type="text" name="no_telp" 
                      class="form-control"
                      value="<?= htmlspecialchars($row['no_telp'] ?? '') ?>">
            </div>

            </div>

            <div class="col-12">
              <label class="form-label">Pilih Seragam</label>
              <div class="table-responsive" style="max-height:300px; overflow-y:auto; border:1px solid #ddd; border-radius:6px;">
                <table class="table table-sm table-bordered mb-0 align-middle text-center">
                  <thead class="table-light">
                    <tr>
                      <th>Pilih</th>
                      <th>Nama Seragam</th>
                      <th>Harga</th>
                      <th>Stok</th>
                      <th>Jumlah</th>
                      <th>Subtotal</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach($seragams as $s): ?>
                    <tr>
                    <td>
                        <input type="checkbox" 
                              class="chk-seragam" 
                              data-id="<?= $s['id_seragam'] ?>" 
                              data-harga="<?= $s['harga'] ?>" 
                              <?= ($s['stok'] <= 0 ? 'disabled' : '') ?> />
                      </td>
                      <td><?= htmlspecialchars($s['nama_seragam']) ?></td>
                      <td class="text-end">Rp<?= number_format($s['harga'],0,',','.') ?></td>
                      <td class="text-center">
                        <?= (int)$s['stok'] ?> 
                        <?php if ($s['stok'] <= 0): ?>
                          <span class="badge bg-danger ms-1">Habis</span>
                        <?php endif; ?>
                      </td>
                      <td>
                      <input type="number" min="1" value="1"
  class="form-control form-control-sm jumlah-seragam"
  data-id="<?= $s['id_seragam'] ?>"
  <?= ($s['stok'] <= 0 ? 'disabled' : '') ?> />

                      </td>
                      <td class="text-end subtotal-seragam" data-id="<?= $s['id_seragam'] ?>">Rp0</td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-12 col-md-4">
              <label class="form-label">Total Harga</label>
              <input type="text" id="total_harga_lama" class="form-control" readonly value="0">
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label">Dibayar</label>
              <input type="number" name="dibayar" id="dibayar_add" class="form-control" value="0" min="0" required>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label">Kurang</label>
              <input type="number" name="kurang" id="kurang_lama" class="form-control" readonly value="0">
            </div>

            <!-- Input tersembunyi untuk kirim data seragam -->
            <input type="hidden" name="seragam_data" id="seragam_data" />
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tambah Transaksi untuk Siswa Lama -->
<div class="modal fade" id="modalTambahLama" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <form method="post" id="formTambahLama">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Transaksi (Siswa Lama)</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <label class="form-label">Kode Transaksi</label>
              <input type="text" name="kode_transaksi" class="form-control" value="<?= $kode_baru ?>" readonly>
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">Pilih Siswa</label>
              <select name="id_siswa" class="form-select" required>
                <option value="">-- Pilih Siswa --</option>
                <?php while($s = mysqli_fetch_assoc($siswa_lunas)): ?>
                  <option value="<?= $s['id_siswa'] ?>">
                    <?= $s['nis'] ?> - <?= $s['nama_siswa'] ?> (<?= $s['kelas'] ?>)
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label">Pilih Seragam</label>
              <div class="table-responsive" style="max-height:300px; overflow-y:auto; border:1px solid #ddd; border-radius:6px;">
                <table class="table table-sm table-bordered mb-0 align-middle text-center">
                  <thead class="table-light">
                    <tr>
                      <th>Pilih</th>
                      <th>Nama Seragam</th>
                      <th>Harga</th>
                      <th>Stok</th>
                      <th>Jumlah</th>
                      <th>Subtotal</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach($seragams as $s): ?>
                    <tr>
                    <td>
                        <input type="checkbox" 
                              class="chk-seragam" 
                              data-id="<?= $s['id_seragam'] ?>" 
                              data-harga="<?= $s['harga'] ?>" 
                              <?= ($s['stok'] <= 0 ? 'disabled' : '') ?> />
                      </td>
                      <td><?= htmlspecialchars($s['nama_seragam']) ?></td>
                      <td class="text-end">Rp<?= number_format($s['harga'],0,',','.') ?></td>
                      <td class="text-center">
                        <?= (int)$s['stok'] ?> 
                        <?php if ($s['stok'] <= 0): ?>
                          <span class="badge bg-danger ms-1">Habis</span>
                        <?php endif; ?>
                      </td>
                      <td>
                      <input type="number" min="1" value="1"
  class="form-control form-control-sm jumlah-seragam"
  data-id="<?= $s['id_seragam'] ?>"
  <?= ($s['stok'] <= 0 ? 'disabled' : '') ?> />

                      </td>
                      <td class="text-end subtotal-seragam" data-id="<?= $s['id_seragam'] ?>">Rp0</td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-12 col-md-4">
  <label class="form-label">Total Harga</label>
  <input type="text" id="total_harga_lama" class="form-control" readonly value="0">
</div>
<div class="col-12 col-md-4">
  <label class="form-label">Dibayar</label>
  <input type="number" name="dibayar" id="dibayar_lama" class="form-control" value="0" min="0" required>
</div>
<div class="col-12 col-md-4">
  <label class="form-label">Kurang</label>
  <input type="number" name="kurang" id="kurang_lama" class="form-control" readonly value="0">
</div>

<input type="hidden" name="seragam_data" id="seragam_data_lama" />

          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="simpan_lama" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit (multi-item seragam) -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <form method="post" id="formEdit">
        <div class="modal-header"><h5 class="modal-title">Edit Transaksi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-3">
                <input type="hidden" name="id_transaksi" id="id_transaksi">
                <input type="hidden" name="id_siswa" id="id_siswa">
                <div class="col-12 col-md-6"><label class="form-label">Kode Transaksi</label><input type="text" id="kode_edit" name="kode_transaksi" class="form-control" readonly></div>
                <div class="col-12 col-md-6"><label class="form-label">NIS</label><input type="text" id="nis_edit" name="nis" class="form-control" readonly></div>

                <div class="col-12 col-md-6"><label class="form-label">Nama Siswa</label><input type="text" id="nama_edit" name="nama_siswa" class="form-control text-uppercase" required></div>
                <div class="col-12 col-md-6"><label class="form-label">Kelas</label>
                    <select id="kelas_edit" name="kelas" class="form-select" required>
                        <option value="">-- Pilih Kelas --</option><option value="X">X</option><option value="XI">XI</option><option value="XII">XII</option>
                    </select>
                </div>
                <div class="col-12 col-md-6"><label class="form-label">No. Telp</label><div class="input-group"><input type="text" id="telp_edit" name="no_telp" class="form-control" required></div></div>

                <div class="col-12">
                  <label class="form-label">Pilih Seragam (Edit)</label>
                  <div class="table-responsive" style="max-height:300px; overflow-y:auto; border:1px solid #ddd; border-radius:6px;">
                    <table class="table table-sm table-bordered mb-0 align-middle text-center" id="tableEditSeragam">
                      <thead class="table-light">
                        <tr>
                          <th>Pilih</th>
                          <th>Nama Seragam</th>
                          <th>Harga</th>
                          <th>Stok</th>
                          <th>Jumlah</th>
                          <th>Subtotal</th>
                        </tr>
                      </thead>
                      <tbody>
                          <?php foreach($seragams as $s): ?>
                          <tr>
                            <td>
                              <input type="checkbox" 
                                    class="chk-seragam-edit" 
                                    data-id="<?= $s['id_seragam'] ?>" 
                                    data-harga="<?= $s['harga'] ?>" 
                                    <?= ($s['stok'] <= 0 ? 'disabled' : '') ?> />
                            </td>
                            <td><?= htmlspecialchars($s['nama_seragam']) ?></td>
                            <td class="text-end">Rp<?= number_format($s['harga'],0,',','.') ?></td>
                            <td class="text-center">
                              <?= (int)$s['stok'] ?>
                              <?php if ($s['stok'] <= 0): ?>
                                <span class="badge bg-danger ms-1">Habis</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <input type="number" 
                                    min="1" 
                                    value="1" 
                                    class="form-control form-control-sm jumlah-seragam-edit" 
                                    data-id="<?= $s['id_seragam'] ?>" 
                                    <?= ($s['stok'] <= 0 ? 'disabled' : '') ?> />
                            </td>
                            <td class="text-end subtotal-seragam-edit" data-id="<?= $s['id_seragam'] ?>">Rp0</td>
                          </tr>
                          <?php endforeach; ?>
                        </tbody>
                    </table>
                  </div>
                </div>

                <div class="col-12 col-md-4">
                  <label class="form-label">Total Harga</label>
                  <input type="text" id="total_harga_edit" class="form-control" readonly value="0">
                </div>
                <div class="col-12 col-md-4">
                  <label class="form-label">Dibayar</label>
                  <input type="number" name="dibayar" id="dibayar_edit" class="form-control" value="0" min="0" required>
                </div>
                <div class="col-12 col-md-4">
                  <label class="form-label">Kurang</label>
                  <input type="number" name="kurang" id="kurang_edit" class="form-control" readonly value="0">
                </div>

                <!-- Input tersembunyi untuk kirim data seragam (edit) -->
                <input type="hidden" name="seragam_data_edit" id="seragam_data_edit" />
            </div>
        </div>
        <div class="modal-footer"><button type="submit" name="update" class="btn btn-primary">Update</button></div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  /* ---------------- Helper ---------------- */
  function formatRupiah(num) {
    let angka = Number(num) || 0;
    return 'Rp' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  }

  /* ---------------- Tambah Siswa Lama ---------------- */
  const checkboxes = document.querySelectorAll('#modalTambahLama .chk-seragam');
  const jumlahInputs = document.querySelectorAll('#modalTambahLama .jumlah-seragam');
  const totalHargaInput = document.getElementById('total_harga_lama'); 
  const dibayarInput = document.getElementById('dibayar_add');
  const kurangInput = document.getElementById('kurang_lama');
  const seragamDataInput = document.getElementById('seragam_data_lama');

  function updateTotalLama() {
    let total = 0;
    let data = [];
    checkboxes.forEach(cb => {
      const id = cb.dataset.id;
      const harga = parseFloat(cb.dataset.harga);
      const jumlahInput = document.querySelector(`#modalTambahLama .jumlah-seragam[data-id="${id}"]`);
      const subtotalCell = document.querySelector(`#modalTambahLama .subtotal-seragam[data-id="${id}"]`);

      if (cb.checked) {
        const jumlah = parseInt(jumlahInput.value) || 1;
        const subtotal = harga * jumlah;
        subtotalCell.textContent = formatRupiah(subtotal);
        total += subtotal;
        data.push({ id_seragam:id, harga: harga, jumlah: jumlah });
        jumlahInput.disabled = false;
      } else {
        subtotalCell.textContent = "Rp0";
        jumlahInput.disabled = true;
        jumlahInput.value = 1;
      }
    });

    totalHargaInput.value = total;
    let dibayar = parseFloat(dibayarInput.value) || 0;
    kurangInput.value = Math.max(total - dibayar, 0);
    seragamDataInput.value = JSON.stringify(data);
  }

  checkboxes.forEach(chk => chk.addEventListener('change', updateTotalLama));
  jumlahInputs.forEach(inp => inp.addEventListener('input', updateTotalLama));
  dibayarInput.addEventListener('input', updateTotalLama);

  updateTotalLama();

  /* ---------------- Edit modal logic ---------------- */
  function updateTotalEdit() {
    let total = 0;
    let data = [];
    document.querySelectorAll('#tableEditSeragam .chk-seragam-edit').forEach(cb => {
      const id = cb.dataset.id;
      const harga = parseFloat(cb.dataset.harga);
      const jumlahInput = document.querySelector(`#tableEditSeragam .jumlah-seragam-edit[data-id='${id}']`);
      const subtotalCell = document.querySelector(`#tableEditSeragam .subtotal-seragam-edit[data-id='${id}']`);

      if (cb.checked) {
        let jumlah = parseInt(jumlahInput.value) || 1;
        let subtotal = harga * jumlah;
        subtotalCell.textContent = formatRupiah(subtotal);
        total += subtotal;
        data.push({id_seragam:id, harga:harga, jumlah:jumlah});
        jumlahInput.disabled = false;
      } else {
        subtotalCell.textContent = "Rp0";
        jumlahInput.disabled = true;
        jumlahInput.value = 1;
      }
    });

    document.getElementById('total_harga_edit').value = total;
    let dibayar = parseFloat(document.getElementById('dibayar_edit').value || 0);
    document.getElementById('kurang_edit').value = Math.max(total - dibayar, 0);
    document.getElementById('seragam_data_edit').value = JSON.stringify(data);
  }

  document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', function() {
      document.getElementById('id_transaksi').value = this.dataset.id;
      document.getElementById('id_siswa').value = this.dataset.idsiswa;
      document.getElementById('kode_edit').value = this.dataset.kode;
      document.getElementById('nis_edit').value = this.dataset.nis;
      document.getElementById('nama_edit').value = this.dataset.nama;
      document.getElementById('kelas_edit').value = this.dataset.kelas;
      document.getElementById('telp_edit').value = this.dataset.telp;
      document.getElementById('dibayar_edit').value = this.dataset.dibayar;

      // reset
      document.querySelectorAll('#tableEditSeragam .chk-seragam-edit').forEach(cb => cb.checked = false);
      document.querySelectorAll('#tableEditSeragam .jumlah-seragam-edit').forEach(inp => { inp.value = 1; inp.disabled = true; });
      document.querySelectorAll('#tableEditSeragam .subtotal-seragam-edit').forEach(td => td.innerText = 'Rp0');

      // isi data lama
      let details = JSON.parse(this.dataset.details || "[]");
      details.forEach(item => {
        let id = item.id_seragam;
        let cb = document.querySelector(`#tableEditSeragam .chk-seragam-edit[data-id='${id}']`);
        let inp = document.querySelector(`#tableEditSeragam .jumlah-seragam-edit[data-id='${id}']`);
        if (cb) cb.checked = true;
        if (inp) { inp.value = item.jumlah; inp.disabled = false; }
      });

      updateTotalEdit();
    });
  });

  document.querySelectorAll('#tableEditSeragam .chk-seragam-edit, #tableEditSeragam .jumlah-seragam-edit, #dibayar_edit')
    .forEach(el => {
      el.addEventListener('input', updateTotalEdit);
      el.addEventListener('change', updateTotalEdit);
    });

  updateTotalEdit();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  function formatRupiah(angka) {
    return 'Rp' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function hitungTotal(formId) {
    let total = 0;
    let seragamData = [];

    // loop semua baris seragam
    document.querySelectorAll('#' + formId + ' .chk-seragam').forEach(chk => {
      let id = chk.dataset.id;
      let harga = parseFloat(chk.dataset.harga);
      let jumlahInput = document.querySelector('#' + formId + ' .jumlah-seragam[data-id="'+id+'"]');
      let subtotalCell = document.querySelector('#' + formId + ' .subtotal-seragam[data-id="'+id+'"]');

      if (chk.checked && jumlahInput) {
        let jumlah = parseInt(jumlahInput.value) || 1;
        let subtotal = harga * jumlah;
        total += subtotal;

        if (subtotalCell) subtotalCell.textContent = formatRupiah(subtotal);

        seragamData.push({
          id_seragam: id,
          harga: harga,
          jumlah: jumlah
        });
      } else {
        if (subtotalCell) subtotalCell.textContent = "Rp0";
      }
    });

    // update total harga di form
    let totalInput = document.querySelector('#' + formId + ' #total_harga_lama');
    if (totalInput) totalInput.value = total;

    // update kurang
    let dibayarInput = document.querySelector('#' + formId + ' [name="dibayar"]');
    let kurangInput = document.querySelector('#' + formId + ' #kurang_lama');
    if (dibayarInput && kurangInput) {
      let dibayar = parseFloat(dibayarInput.value) || 0;
      kurangInput.value = Math.max(0, total - dibayar);
    }

    // simpan ke hidden input
    let hiddenInput = document.querySelector('#' + formId + ' #seragam_data');
    if (hiddenInput) hiddenInput.value = JSON.stringify(seragamData);
  }

  // event listener untuk setiap checkbox & jumlah
  ['formTambah', 'formTambahLama'].forEach(formId => {
    document.querySelectorAll('#' + formId + ' .chk-seragam, #' + formId + ' .jumlah-seragam').forEach(el => {
      el.addEventListener('change', () => hitungTotal(formId));
      el.addEventListener('keyup', () => hitungTotal(formId));
    });

    let dibayarInput = document.querySelector('#' + formId + ' [name="dibayar"]');
    if (dibayarInput) {
      dibayarInput.addEventListener('input', () => hitungTotal(formId));
    }
  });
});
</script>

</body>
</html>
