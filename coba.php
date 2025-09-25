<?php
// index.php?page=pembelian
// Pastikan file koneksi.php ada dan menyediakan $koneksi
// File ini sudah meng-handle session sendiri jika belum dimulai.

include "koneksi.php";
if (session_status() == PHP_SESSION_NONE) session_start();

// --------------------------------------------------
// SIMPLE UTIL: fungsi untuk mengembalikan JSON AJAX
// --------------------------------------------------
function ajax_json($arr) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr);
    exit;
}

// 🔐 Cek Role (hanya Admin TU yang boleh)
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'Admin TU') {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini'); window.location='index.php?page=dashboard';</script>";
    exit;
}

// Pastikan folder uploads ada
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

/* ----------------------------------------
   Simple form-token untuk mencegah double submit
   - kita simpan token di session: $_SESSION['form_tokens']
---------------------------------------- */
if (!isset($_SESSION['form_tokens']) || !is_array($_SESSION['form_tokens'])) {
    $_SESSION['form_tokens'] = [];
}
// cleanup older tokens (lebih dari 2 jam)
foreach ($_SESSION['form_tokens'] as $tk => $ts) {
    if ($ts < time() - 7200) unset($_SESSION['form_tokens'][$tk]);
}

/* ---------------------------
   Helper: format phone to +62
   - menerima string, mengembalikan format +62xxxx (digits only besides leading +)
--------------------------- */
function format_to_plus62($phone) {
    // remove non-digits except leading +
    $p = preg_replace('/[^\d+]/', '', $phone);
    // if starts with +, keep it
    if (strpos($p, '+') === 0) {
        // normalize +62... if it's +0 or +62 already
        if (preg_match('/^\+62/', $p)) return $p;
        // remove leading + and handle
        $p2 = preg_replace('/^\+/', '', $p);
        // if starts with 0 -> replace 0 with 62
        if (strpos($p2, '0') === 0) $p2 = '62' . substr($p2, 1);
        return '+' . $p2;
    } else {
        // no plus: ensure digits only
        $digits = preg_replace('/\D/', '', $p);
        if ($digits === '') return $phone;
        if (strpos($digits, '0') === 0) {
            // 0xxxx -> +62xxxx
            return '+62' . substr($digits, 1);
        } elseif (strpos($digits, '62') === 0) {
            return '+' . $digits;
        } else {
            // assume local number without 0 -> prefix +62
            return '+62' . $digits;
        }
    }
}

/* ---------------------------
   HANDLING: Tambah Supplier
   --------------------------- */
if (isset($_POST['simpan_supplier'])) {
    $nama   = trim($koneksi->real_escape_string($_POST['nama_supplier'] ?? ''));
    $alamat = trim($koneksi->real_escape_string($_POST['alamat'] ?? ''));
    $telp_raw   = trim($_POST['no_telp'] ?? '');

    // format telp ke +62
    $telp_formatted = $koneksi->real_escape_string(format_to_plus62($telp_raw));

    // Cek duplicate berdasarkan nama (case-insensitive)
    $cek = $koneksi->query("SELECT id_supplier FROM supplier WHERE LOWER(TRIM(nama_supplier)) = LOWER('$nama') LIMIT 1");
    if ($cek && $cek->num_rows > 0) {
        echo "<script>alert('Supplier sudah ada, tidak ditambahkan duplikat.'); window.location='index.php?page=pembelian';</script>";
        exit;
    }

    $koneksi->query("INSERT INTO supplier (nama_supplier, alamat, no_telp) 
                     VALUES ('$nama','$alamat','$telp_formatted')");
    echo "<script>alert('Supplier baru berhasil ditambahkan!'); window.location='index.php?page=pembelian';</script>";
    exit;
}

/* ---------------------------
   HANDLING: Tambah Barang/Seragam
   --------------------------- */
   if (isset($_POST['simpan_barang'])) {
    // 🔄 Generate kode otomatis
    $resKode = $koneksi->query("SELECT MAX(kode_seragam) AS max_kode FROM seragam");
    $rowKode = $resKode->fetch_assoc();
    $lastKode = $rowKode['max_kode'];

    $num = 0;
    if ($lastKode) {
        $num = (int)substr($lastKode, 3); // ambil angka setelah prefix SRG
    }
    $num++;
    $kode = "SRG" . str_pad($num, 3, "0", STR_PAD_LEFT);

    // Data lain dari form
    $nama   = trim($koneksi->real_escape_string($_POST['nama_seragam'] ?? ''));
    $ukuran = trim($koneksi->real_escape_string($_POST['ukuran'] ?? ''));

    // Simpan
    $koneksi->query("INSERT INTO seragam (kode_seragam, nama_seragam, ukuran, harga, stok) 
                     VALUES ('$kode', '$nama', '$ukuran', 0, 0)");
    echo "<script>alert('Barang baru berhasil ditambahkan dengan kode $kode!'); window.location='index.php?page=pembelian';</script>";
    exit;
}


/* ---------------------------
   HANDLING: Simpan Pembelian (Header + Detail + Upload Nota)
   - Menggunakan form_token untuk mencegah double submit
   - Menggunakan transaction untuk konsistensi
   --------------------------- */
if (isset($_POST['simpan_pembelian'])) {
    // cek token
    $form_token = $_POST['form_token'] ?? '';
    if (empty($form_token) || !isset($_SESSION['form_tokens'][$form_token])) {
        echo "<script>alert('Form sudah dikirim atau token tidak valid. Coba buka ulang halaman.'); window.location='index.php?page=pembelian';</script>";
        exit;
    }
    // tandai token sudah digunakan (hapus)
    unset($_SESSION['form_tokens'][$form_token]);

    $id_supplier = intval($_POST['id_supplier'] ?? 0);
    $tanggal     = $koneksi->real_escape_string($_POST['tanggal'] ?? date('Y-m-d'));
    $dibayar     = floatval($_POST['dibayar'] ?? 0);

    // Validate barang array
    if (!isset($_POST['barang']) || !is_array($_POST['barang']) || count($_POST['barang']) == 0) {
        echo "<script>alert('Tidak ada barang yang diinput.'); window.location='index.php?page=pembelian';</script>";
        exit;
    }

    // Hitung total
    $total = 0;
    foreach ($_POST['barang'] as $seragams) {
        $harga_beli = floatval($seragams['harga_beli'] ?? 0);
        $jumlah     = intval($seragams['jumlah'] ?? 0);
        $subtotal   = $harga_beli * $jumlah;
        $total += $subtotal;
    }

    // Handle upload nota (opsional)
    $nota_filename_db = null;
    // Handle upload nota (wajib)
if (!isset($_FILES['nota']) || $_FILES['nota']['error'] == UPLOAD_ERR_NO_FILE) {
  echo "<script>alert('File nota wajib diupload.'); window.location='index.php?page=pembelian';</script>";
  exit;
}

$f = $_FILES['nota'];
// Validasi error upload
if ($f['error'] !== UPLOAD_ERR_OK) {
  echo "<script>alert('Error upload file nota.'); window.location='index.php?page=pembelian';</script>";
  exit;
}

// Validasi mime/extension (jpg/jpeg)
$allowed = ['image/jpeg','image/jpg'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $f['tmp_name']);
finfo_close($finfo);
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
if (!in_array($mime, $allowed) || !in_array($ext, ['jpg','jpeg'])) {
  echo "<script>alert('Format nota harus JPG/JPEG.'); window.location='index.php?page=pembelian';</script>";
  exit;
}

// Move file dengan nama unik
$newName = 'nota_'.time().'_'.bin2hex(random_bytes(6)).'.'.$ext;
if (!move_uploaded_file($f['tmp_name'], $uploadDir.$newName)) {
  echo "<script>alert('Gagal menyimpan file nota.'); window.location='index.php?page=pembelian';</script>";
  exit;
}
$nota_filename_db = $koneksi->real_escape_string($newName);


    $sisa_hutang = max(0, $total - $dibayar);
    // metode otomatis: jika sisa_hutang 0 -> tunai, else kredit
    $metode_bayar = ($sisa_hutang == 0) ? 'tunai' : 'kredit';

    // Mulai transaction
    $koneksi->begin_transaction();
    try {
        $koneksi->query("INSERT INTO pembelian (id_supplier,tanggal,metode_bayar,total,dibayar,sisa_hutang,nota_file) 
                         VALUES ('$id_supplier','$tanggal','$metode_bayar','$total','$dibayar','$sisa_hutang', ".($nota_filename_db? "'$nota_filename_db'": "NULL").")");
        $id_pembelian = $koneksi->insert_id;

        // Simpan detail dan update stok + harga jual
        foreach ($_POST['barang'] as $seragams) {
            $id_seragam = intval($seragams['id_seragam']);
            $harga_beli = floatval($seragams['harga_beli']);
            $harga_jual = floatval($seragams['harga_jual']);
            $jumlah     = intval($seragams['jumlah']);
            $subtotal   = $harga_beli * $jumlah;

            $koneksi->query("INSERT INTO pembelian_detail (id_pembelian,id_seragam,harga_beli,harga_jual,jumlah,subtotal) 
                             VALUES ('$id_pembelian','$id_seragam','$harga_beli','$harga_jual','$jumlah','$subtotal')");

            // Update stok seragam + harga jual
            $koneksi->query("UPDATE seragam SET stok = stok + $jumlah, harga='$harga_jual' WHERE id_seragam='$id_seragam'");
        }

        $koneksi->commit();
        echo "<script>alert('Pembelian berhasil disimpan!'); window.location='index.php?page=pembelian';</script>";
        exit;
    } catch (Exception $e) {
        $koneksi->rollback();
        // jika ada file nota disimpan, hapus agar tidak orphan
        if ($nota_filename_db && file_exists($uploadDir.$nota_filename_db)) @unlink($uploadDir.$nota_filename_db);
        echo "<script>alert('Gagal menyimpan pembelian: ".$koneksi->error."'); window.location='index.php?page=pembelian';</script>";
        exit;
    }
}

/* ---------------------------
   HANDLING: Delete Pembelian (via AJAX atau POST)
   - sekarang akan mengurangi stok sesuai detail (rollback & transaction)
   --------------------------- */
   if (isset($_POST['delete_pembelian'])) {
    $id = intval($_POST['id_pembelian'] ?? 0);
    $koneksi->begin_transaction();
    try {
        $detRes = $koneksi->query("SELECT id_seragam, jumlah FROM pembelian_detail WHERE id_pembelian = $id");
        if ($detRes && $detRes->num_rows > 0) {
            while ($d = $detRes->fetch_assoc()) {
                $id_ser = intval($d['id_seragam']);
                $jml    = intval($d['jumlah']);
                $koneksi->query("UPDATE seragam SET stok = GREATEST(0, stok - $jml) WHERE id_seragam = $id_ser");
            }
        }

        $res = $koneksi->query("SELECT nota_file FROM pembelian WHERE id_pembelian = $id LIMIT 1");
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if (!empty($row['nota_file'])) {
                $file = $uploadDir . $row['nota_file'];
                if (file_exists($file)) @unlink($file);
            }
        }

        $koneksi->query("DELETE FROM pembelian_detail WHERE id_pembelian = $id");
        $koneksi->query("DELETE FROM pembelian WHERE id_pembelian = $id");

        $koneksi->commit();

        echo "<script>alert('Pembelian dihapus!'); window.location='index.php?page=pembelian';</script>";
        exit;
    } catch (Exception $e) {
        $koneksi->rollback();
        echo "<script>alert('Gagal menghapus pembelian: " . addslashes($e->getMessage()) . "'); window.location='index.php?page=pembelian';</script>";
        exit;
    }
}


/* ---------------------------
   HANDLING: Edit Pembelian Header (via AJAX atau POST)
   - Update header (tanggal, metode_bayar, dibayar) + handling upload nota edit
   - Mengembalikan JSON bila via AJAX
   --------------------------- */
   /* ---------------------------
   HANDLING: Edit Pembelian (HEADER + DETAIL)
--------------------------- */
if (isset($_POST['edit_pembelian'])) {
  $id_pembelian = intval($_POST['edit_id_pembelian'] ?? 0);
  $id_supplier = intval($_POST['edit_id_supplier'] ?? 0);
  $tanggal = $koneksi->real_escape_string($_POST['edit_tanggal'] ?? date('Y-m-d'));
  $dibayar = floatval($_POST['edit_dibayar'] ?? 0);
  $uploadDir = "uploads/nota/";

  // Ambil data lama
  $res = $koneksi->query("SELECT total, nota_file FROM pembelian WHERE id_pembelian = $id_pembelian LIMIT 1");
  if ($res && $res->num_rows > 0) {
      $row = $res->fetch_assoc();
      $nota_old = $row['nota_file'];

      // Hitung ulang total
      $total = 0;
      foreach ($_POST['barang'] as $seragams) {
          $total += floatval($seragams['harga_beli']) * intval($seragams['jumlah']);
      }

      $sisa = max(0, $total - $dibayar);
      $metode = ($sisa == 0) ? 'tunai' : 'kredit';

      $koneksi->begin_transaction();
      try {
          $nota_filename_db = $nota_old;

          // ✅ Ganti nota jika diupload ulang
          if (isset($_FILES['edit_nota']) && $_FILES['edit_nota']['error'] != UPLOAD_ERR_NO_FILE) {
              $f = $_FILES['edit_nota'];
              if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception("Upload file gagal");

              $allowed = ['image/jpeg', 'image/jpg'];
              $finfo = finfo_open(FILEINFO_MIME_TYPE);
              $mime = finfo_file($finfo, $f['tmp_name']);
              finfo_close($finfo);

              $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
              if (!in_array($mime, $allowed) || !in_array($ext, ['jpg', 'jpeg'])) {
                  throw new Exception("Format nota harus JPG/JPEG");
              }

              $newName = 'nota_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
              if (!move_uploaded_file($f['tmp_name'], $uploadDir . $newName)) {
                  throw new Exception("Gagal menyimpan file nota");
              }
              $nota_filename_db = $koneksi->real_escape_string($newName);
              if (!empty($nota_old) && file_exists($uploadDir . $nota_old)) @unlink($uploadDir . $nota_old);
          }

          // 🔄 Update header pembelian
          $ok = $koneksi->query("
              UPDATE pembelian 
              SET id_supplier='$id_supplier', tanggal='$tanggal', metode_bayar='$metode', total='$total', dibayar='$dibayar', sisa_hutang='$sisa', 
                  nota_file=" . ($nota_filename_db ? "'$nota_filename_db'" : "NULL") . " 
              WHERE id_pembelian = $id_pembelian
          ");
          if (!$ok) throw new Exception($koneksi->error);

          // 🧹 Hapus detail lama
          $koneksi->query("DELETE FROM pembelian_detail WHERE id_pembelian = $id_pembelian");

          // 📦 Simpan ulang detail barang
          foreach ($_POST['barang'] as $barang) {
              $id_seragam = intval($barang['id_seragam']);
              $harga_beli = floatval($barang['harga_beli']);
              $harga_jual = floatval($barang['harga_jual']);
              $jumlah     = intval($barang['jumlah']);
              $subtotal   = $harga_beli * $jumlah;

              $koneksi->query("
                  INSERT INTO pembelian_detail (id_pembelian, id_seragam, harga_beli, harga_jual, jumlah, subtotal) 
                  VALUES ('$id_pembelian', '$id_seragam', '$harga_beli', '$harga_jual', '$jumlah', '$subtotal')
              ");

              // 📦 Update harga jual barang di tabel seragam
              $koneksi->query("UPDATE seragam SET harga='$harga_jual' WHERE id_seragam='$id_seragam'");
          }

          $koneksi->commit();
          echo "<script>alert('✅ Pembelian berhasil diperbarui!'); window.location='index.php?page=pembelian';</script>";
          exit;
      } catch (Exception $e) {
          $koneksi->rollback();
          echo "<script>alert('❌ Gagal memperbarui pembelian: " . addslashes($e->getMessage()) . "'); window.location='index.php?page=pembelian';</script>";
          exit;
      }
  } else {
      echo "<script>alert('❌ Data pembelian tidak ditemukan'); window.location='index.php?page=pembelian';</script>";
      exit;
  }
}



/* ---------------------------
   Ambil data suppliers & seragams untuk form
   --------------------------- */
   $suppliers = $koneksi->query("SELECT * FROM supplier WHERE status='aktif' ORDER BY nama_supplier");

$seragams  = $koneksi->query("SELECT * FROM seragam ORDER BY nama_seragam");

/* ---------------------------
   Ambil riwayat pembelian (dengan filter tanggal opsional)
   --------------------------- */
$where = '';
if (isset($_GET['tanggal_filter']) && !empty($_GET['tanggal_filter'])) {
    $tgl = $koneksi->real_escape_string($_GET['tanggal_filter']);
    $where = " WHERE p.tanggal = '$tgl' ";
}

// --- Pagination Setup ---
$perPage = 5; // jumlah baris per halaman
$page = isset($_GET['hal']) ? max(1, intval($_GET['hal'])) : 1;
$offset = ($page - 1) * $perPage;

// Hitung total data sesuai filter
$sqlCount = "SELECT COUNT(*) AS total 
             FROM pembelian p 
             JOIN supplier s ON p.id_supplier = s.id_supplier 
             $where";
$countRes = $koneksi->query($sqlCount);
$totalRows = $countRes->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $perPage);

// Query data sesuai halaman
$sqlData = "SELECT p.*, s.nama_supplier, s.alamat, s.no_telp 
            FROM pembelian p 
            JOIN supplier s ON p.id_supplier = s.id_supplier 
            $where
            ORDER BY p.tanggal DESC, p.id_pembelian DESC
            LIMIT $perPage OFFSET $offset";
$riwayat = $koneksi->query($sqlData);



$riwayat = $koneksi->query("SELECT p.*, s.nama_supplier, s.alamat, s.no_telp 
                            FROM pembelian p 
                            JOIN supplier s ON p.id_supplier = s.id_supplier 
                            $where
                            ORDER BY p.tanggal DESC, p.id_pembelian DESC
                            LIMIT $perPage OFFSET $offset");


/* ---------------------------
   Prepare a fresh form token untuk mencegah double submit form simpan_pembelian
   - token disimpan di session sampai digunakan
   --------------------------- */
$form_token = bin2hex(random_bytes(16));
$_SESSION['form_tokens'][$form_token] = time();

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Form Pembelian Barang — Sistem</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
  :root {
    --primary:#4dafff;   /* biru muda cerah */
    --primary-light:#80cfff;
    --accent:#2196f3;    /* biru medium untuk aksen */
    --card-bg:#ffffff;
    --text-dark:#2c3e50;
  }

  body {
    font-family: 'Inter', system-ui, sans-serif;
    background: linear-gradient(135deg, #e6f7ff 0%, #f8fbff 50%, #ffffff 100%);
    color: var(--text-dark);
    min-height: 100vh;
  }

  h2 {
    font-weight: 700;
    color: var(--accent);
    margin-bottom: 1.5rem;
    animation: fadeSlideDown 0.8s ease-out;
  }

  @keyframes fadeSlideDown {
    from {opacity: 0; transform: translateY(-15px);}
    to {opacity: 1; transform: translateY(0);}
  }

  .card {
    border: none;
    border-radius: 16px;
    background: var(--card-bg);
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    transition: transform 0.25s ease, box-shadow 0.25s ease;
  }
  .card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 28px rgba(0,0,0,0.08);
  }

  .card-header {
    background: linear-gradient(90deg, var(--primary-light), var(--primary));
    color: white;
    border-top-left-radius: 16px;
    border-top-right-radius: 16px;
    font-weight: 600;
    letter-spacing: .3px;
  }

  .btn-primary {
    background: var(--primary);
    border: none;
    font-weight: 600;
    transition: background 0.2s ease;
  }
  .btn-primary:hover {
    background: var(--accent);
  }

  .btn-outline-warning, .btn-outline-secondary {
    border-radius: 10px;
  }

  table thead {
    background: var(--primary);
    color: white;
  }
  table tbody tr:hover {
    background: #f1faff;
  }

  .nota-thumb {
    border:2px solid var(--primary-light);
    transition: transform 0.2s ease;
  }
  .nota-thumb:hover {
    transform: scale(1.05);
  }

  /* Icon style */
  .menu-icon, .btn svg {
    width:18px;
    height:18px;
    fill: var(--primary);
    stroke: var(--primary);
  }

  /* Summary box */
  .summary-box {
    background: linear-gradient(135deg, var(--primary-light), #ffffff);
    border-radius: 12px;
    padding: 10px 14px;
    text-align: center;
    font-weight: 700;
    color: var(--accent);
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
  }

  /* Responsif mobile */
  @media (max-width: 768px){
    .card-body.row > .col-md-4,
    .card-body.row > .col-md-3,
    .card-body.row > .col-md-2 {
      flex: 0 0 100%;
      max-width: 100%;
    }

    .float-actions {
      flex-direction: column;
      gap: 4px;
    }

    .summary-box {
      margin-bottom: 8px;
    }
  }
  .nota-thumb {
  max-width: 80px;   /* biar kecil */
  max-height: 80px;
  border-radius: 8px;
  border: 2px solid var(--primary-light);
  box-shadow: 0 3px 8px rgba(0,0,0,0.06);
  object-fit: cover;
  transition: transform 0.2s ease;
}
.nota-thumb:hover {
  transform: scale(1.1);
}
#modalDetailBarang .modal-body {
  max-height: 70vh; /* modal tidak melebihi tinggi layar */
  overflow-y: auto; /* bikin scroll kalau konten kepanjangan */
}

/* opsional: header tetap terlihat saat scroll */
#modalDetailBarang .modal-header {
  position: sticky;
  top: 0;
  background: #fff;
  z-index: 10;
}
.pagination .page-link {
  color: #2f80ed;
  border-radius: 10px;
  font-weight: 500;
}
.pagination .page-link:hover {
  background-color: #6ebdff;
  color: #fff;
}
.pagination .active .page-link {
  background-color: #2f80ed;
  color: #fff;
  border: none;
}


</style>

</head>
<body>
<div class="container py-4">
  <h2 class="text-center mb-4">🛒 Form Pembelian Barang</h2>

  <!-- FORM PEMBELIAN -->
  <form method="POST" enctype="multipart/form-data" id="formPembelian">
    <input type="hidden" name="form_token" value="<?= htmlspecialchars($form_token) ?>">
    <div class="card">
      <div class="card-header">Data Transaksi</div>
      <div class="card-body row g-3">
        <div class="col-md-4">
          <label class="form-label">Supplier</label>
          <div class="input-group">
            <select name="id_supplier" class="form-control" required>
              <option value="">-- Pilih Supplier --</option>
              <?php 
                $suppliers->data_seek(0);
                while($s=$suppliers->fetch_assoc()): ?>
                <option value="<?= $s['id_supplier'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?> - <?= htmlspecialchars($s['no_telp']) ?></option>
              <?php endwhile; ?>
            </select>
            <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalSupplier">+ Supplier</button>
          </div>
        </div>

        <div class="col-md-3">
          <label class="form-label">Tanggal</label>
          <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="col-md-3">
          <label class="form-label">Metode Bayar</label>
          <!-- tambahkan id supaya JS dapat akses -->
          <select id="metode" name="metode_bayar" class="form-control" required>
            <option value="tunai">Tunai</option>
            <option value="kredit">Kredit</option>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label">Dibayar</label>
          <input type="number" name="dibayar" id="dibayar" class="form-control" value="0" min="0" required>
        </div>

        <div class="col-md-12">
          <label class="form-label">Foto Nota Pembelian (jpg/jpeg)</label>
          <input type="file" name="nota" accept=".jpg,.jpeg,image/jpeg" class="form-control">
          <div class="muted-small mt-1">Format file hanya JPG / JPEG. Ukuran maksimal tergantung konfigurasi server.</div>
        </div>
      </div>
    </div>

    <!-- Detail Barang -->
    <div class="card">
      <div class="card-header">Barang Dibeli</div>
      <div class="card-body" id="barang-list">
        <div class="row g-2 mb-2 barang-item align-items-end">
          <div class="col-md-3">
            <label class="form-label">Barang</label>
            <div class="input-group">
              <select name="barang[0][id_seragam]" class="form-control" required>
                <option value="">-- Pilih Barang --</option>
                <?php 
                $seragams->data_seek(0);
                while($b=$seragams->fetch_assoc()): ?>
                  <option value="<?= $b['id_seragam'] ?>"><?= htmlspecialchars($b['kode_seragam']) ?> - <?= htmlspecialchars($b['nama_seragam']) ?> (<?= htmlspecialchars($b['ukuran']) ?>)</option>
                <?php endwhile; ?>
              </select>
              <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalBarang">+ Barang</button>
            </div>
          </div>

          <div class="col-md-2">
            <label class="form-label">Harga Beli</label>
            <input type="number" step="0.01" name="barang[0][harga_beli]" class="form-control harga-beli" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">Harga Jual</label>
            <input type="number" step="0.01" name="barang[0][harga_jual]" class="form-control harga-jual" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">Jumlah</label>
            <input type="number" name="barang[0][jumlah]" class="form-control jumlah" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">Subtotal</label>
            <input type="text" name="barang[0][subtotal]" class="form-control subtotal" readonly>
          </div>

          <div class="col-md-1 d-flex align-items-end">
            <button type="button" class="btn btn-danger remove-barang">X</button>
          </div>
        </div>
      </div>
      <div class="card-body">
        <button type="button" id="add-barang" class="btn btn-secondary">+ Tambah Barang</button>
      </div>
    </div>

    <!-- Summary -->
    <div class="card">
      <div class="card-body row">
        <div class="col-md-4 summary-box">Total: Rp <span id="total">0</span></div>
        <div class="col-md-4 summary-box">Dibayar: Rp <span id="dibayar-view">0</span></div>
        <div class="col-md-4 summary-box">Sisa Hutang: Rp <span id="sisa">0</span></div>
      </div>
    </div>

    <button type="submit" name="simpan_pembelian" class="btn btn-primary w-100">Simpan Pembelian</button>
  </form>

  <!-- Tombol lihat hutang (mengarah ke file terpisah) -->
  <div class="d-flex justify-content-end mt-3">
    <a href="index.php?page=hutang" class="btn btn-outline-warning me-2">🔎 Lihat Hutang</a>
  </div>
  <div class="d-flex justify-content-end mt-3">
  <a href="supplier.php" class="btn btn-outline-primary me-2">
    🏭 Lihat Supplier
  </a>
</div>

  <!-- FILTER / SEARCH RIWAYAT -->
  <div class="card mt-4">
    <div class="card-header">Riwayat Pembelian</div>
    <div class="card-body">
      <form method="GET" class="row g-2 align-items-center mb-3">
        <input type="hidden" name="page" value="pembelian">
        <div class="col-auto">
          <input type="date" name="tanggal_filter" class="form-control" value="<?= isset($_GET['tanggal_filter'])?htmlspecialchars($_GET['tanggal_filter']):'' ?>">
        </div>
        <div class="col-auto">
          <button class="btn btn-primary" type="submit">Filter</button>
        </div>
        <div class="col-auto">
          <a href="index.php?page=pembelian" class="btn btn-outline-secondary">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
      <table class="table table-bordered align-middle">
        <thead>
          <tr><th>#</th><th>Supplier</th><th>Total</th><th>Dibayar</th><th>Sisa Hutang</th><th>Nota</th><th>Tanggal</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php if($riwayat && $riwayat->num_rows>0):
            $no=1;
            while($r=$riwayat->fetch_assoc()):
              $idp = $r['id_pembelian'];
              // Ambil detail untuk row — akan dipakai saat tombol Detail Barang diklik (bisa juga diambil via AJAX)
              $detRes = $koneksi->query("SELECT pd.*, s.kode_seragam, s.nama_seragam FROM pembelian_detail pd JOIN seragam s ON pd.id_seragam=s.id_seragam WHERE pd.id_pembelian=$idp");
          ?>
            <tr id="row-<?= $idp ?>">
              <td><?= $no++ ?></td>
              <td>
                <?= htmlspecialchars($r['nama_supplier']) ?>
                <div class="muted-small"><?= htmlspecialchars($r['alamat']) ?> • <?= htmlspecialchars($r['no_telp']) ?></div>
              </td>
              <td>Rp <?= number_format($r['total']) ?></td>
              <td>Rp <?= number_format($r['dibayar']) ?></td>
              <td>Rp <?= number_format($r['sisa_hutang']) ?></td>
              <td>
                <?php if(!empty($r['nota_file']) && file_exists($uploadDir.$r['nota_file'])): ?>
                  <img src="uploads/<?= htmlspecialchars($r['nota_file']) ?>" class="nota-thumb" data-bs-toggle="modal" data-bs-target="#modalNotaView" data-nota="<?= htmlspecialchars($r['nota_file']) ?>" alt="nota">
                <?php else: ?>
                  <div class="muted-small">-</div>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($r['tanggal']) ?></td>
              <td>
                <div class="float-actions">
                  <button type="button" class="btn btn-sm btn-info btn-detail-barang" 
                          data-bs-toggle="modal" data-bs-target="#modalDetailBarang"
                          data-id="<?= $idp ?>">
                    Detail Barang
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-secondary btn-detail-supplier" 
                          data-bs-toggle="modal" data-bs-target="#modalDetailSupplier"
                          data-nama="<?= htmlspecialchars($r['nama_supplier']) ?>"
                          data-alamat="<?= htmlspecialchars($r['alamat']) ?>"
                          data-telp="<?= htmlspecialchars($r['no_telp']) ?>">
                    Supplier
                  </button>
                  <button 
  type="button" 
  class="btn btn-sm btn-warning btn-edit"
  data-bs-toggle="modal" 
  data-bs-target="#modalEdit"
  data-id="<?= $idp ?>"
  data-tanggal="<?= htmlspecialchars($r['tanggal']) ?>"
  data-metode="<?= htmlspecialchars($r['metode_bayar']) ?>"
  data-dibayar="<?= htmlspecialchars($r['dibayar']) ?>"
  data-nota="<?= htmlspecialchars($r['nota_file']) ?>"
  data-barang='<?= htmlspecialchars(json_encode($detailBarang)) ?>'>
  Edit
</button>


                  <button type="button" class="btn btn-sm btn-danger btn-delete" data-id="<?= $idp ?>">Hapus</button>
                </div>

                <!-- Hidden: detail items (to be used by modal) -->
                <div id="detail-data-<?= $idp ?>" style="display:none">
                  <table class="table table-sm">
                    <thead><tr><th>Kode</th><th>Nama</th><th>Harga Beli</th><th>Harga Jual</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
                    <tbody>
                    <?php if($detRes && $detRes->num_rows>0):
                      while($d = $detRes->fetch_assoc()): ?>
                        <tr>
                          <td><?= htmlspecialchars($d['kode_seragam']) ?></td>
                          <td><?= htmlspecialchars($d['nama_seragam']) ?></td>
                          <td>Rp <?= number_format($d['harga_beli']) ?></td>
                          <td>Rp <?= number_format($d['harga_jual']) ?></td>
                          <td><?= $d['jumlah'] ?></td>
                          <td>Rp <?= number_format($d['subtotal']) ?></td>
                        </tr>
                      <?php endwhile;
                    else: ?>
                      <tr><td colspan="6" class="text-center">Tidak ada detail</td></tr>
                    <?php endif; ?>
                    </tbody>
                  </table>


                </div>

              </td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="8" class="text-center">Belum ada pembelian</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>

</div>

<!-- MODAL: Tambah Supplier -->
<div class="modal fade" id="modalSupplier" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content" id="formTambahSupplier">
      <div class="modal-header"><h5 class="modal-title">Tambah Supplier Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="text" name="nama_supplier" class="form-control mb-2" placeholder="Nama Supplier" required>
        <input type="text" name="alamat" class="form-control mb-2" placeholder="Alamat">
        <input type="text" name="no_telp" id="supplier_telp" class="form-control mb-2" placeholder="No Telp (contoh: 0812... atau +62812...)" required>
      </div>
      <div class="modal-footer"><button type="submit" name="simpan_supplier" class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>

<!-- 🔹 Modal Barang -->
<div class="modal fade" id="modalBarang" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Barang Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
      <?php
// ambil kode otomatis untuk ditampilkan di form tambah barang
$resKode = $koneksi->query("SELECT MAX(kode_seragam) AS max_kode FROM seragam");
$rowKode = $resKode->fetch_assoc();
$lastKode = $rowKode['max_kode'];

$num = 0;
if ($lastKode) {
    $num = (int)substr($lastKode, 3);
}
$num++;
$nextKode = "SRG" . str_pad($num, 3, "0", STR_PAD_LEFT);
?>
<input type="text" name="kode_seragam" class="form-control mb-2" placeholder="Kode Barang" value="<?= $nextKode ?>" readonly>
        <input type="text" name="nama_seragam" class="form-control mb-2" placeholder="Nama Barang" required>
        <input type="text" name="ukuran" class="form-control mb-2" placeholder="Ukuran">
      </div>
      <div class="modal-footer">
        <button type="submit" name="simpan_barang" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>


<!-- MODAL: View Nota -->
<div class="modal fade" id="modalNotaView" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Foto Nota</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body text-center">
        <img src="" id="modal-nota-img" style="max-width:100%; border-radius:8px; border:1px solid #e9ecef;">
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Detail Barang -->
<div class="modal fade" id="modalDetailBarang" tabindex="-1">
  <div class="modal-dialog modal-xl"> <!-- ganti modal-lg jadi modal-xl -->
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Barang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="modal-detail-barang-body">
        <!-- akan diisi oleh JS -->
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Detail Supplier -->
<div class="modal fade" id="modalDetailSupplier" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Detail Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p><strong>Nama:</strong> <span id="sup-nama"></span></p>
        <p><strong>Alamat:</strong> <span id="sup-alamat"></span></p>
        <p><strong>Telepon:</strong> <span id="sup-telp"></span></p>
        <p id="sup-whatsapp-container" style="display:none;">
          <a href="#" target="_blank" id="sup-whatsapp-link" class="btn btn-success">Chat via WhatsApp</a>
        </p>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Edit Pembelian -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <form method="POST" enctype="multipart/form-data" class="modal-content">
      <input type="hidden" name="edit_id_pembelian" id="edit_id_pembelian">
      
      <div class="modal-header">
        <h5 class="modal-title">Edit Pembelian</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Supplier</label>
            <select name="edit_id_supplier" id="edit_id_supplier" class="form-control" required>
              <option value="">-- Pilih Supplier --</option>
              <?php 
              $suppliers->data_seek(0);
              while($s = $suppliers->fetch_assoc()): ?>
                <option value="<?= $s['id_supplier'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Tanggal</label>
            <input type="date" name="edit_tanggal" id="edit_tanggal" class="form-control" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Dibayar</label>
            <input type="number" name="edit_dibayar" id="edit_dibayar" class="form-control" required>
          </div>
        </div>

        <!-- ✅ DETAIL BARANG -->
        <div id="edit-barang-list">
          <div class="barang-item row g-3 mb-2">
            <div class="col-md-3">
              <label class="form-label">Barang</label>
              <select name="barang[0][id_seragam]" class="form-control" required>
                <option value="">-- Pilih Barang --</option>
                <?php 
                $seragams->data_seek(0);
                while($b = $seragams->fetch_assoc()): ?>
                  <option value="<?= $b['id_seragam'] ?>"><?= htmlspecialchars($b['nama_seragam']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label">Harga Beli</label>
              <input type="number" name="barang[0][harga_beli]" class="form-control harga-beli" required>
            </div>

            <div class="col-md-2">
              <label class="form-label">Harga Jual</label>
              <input type="number" name="barang[0][harga_jual]" class="form-control" required>
            </div>

            <div class="col-md-2">
              <label class="form-label">Jumlah</label>
              <input type="number" name="barang[0][jumlah]" class="form-control jumlah" required>
            </div>

            <div class="col-md-2">
              <label class="form-label">Subtotal</label>
              <input type="number" class="form-control subtotal" readonly>
            </div>

            <div class="col-md-1 d-flex align-items-end">
              <button type="button" class="btn btn-danger remove-barang w-100">🗑️</button>
            </div>
          </div>

          <button type="button" class="btn btn-success btn-sm mt-2" id="add-barang">+ Tambah Barang</button>

          <div class="mt-4">
            <p><strong>Total:</strong> Rp <span id="total">0</span></p>
            <label class="form-label">Sisa</label>
            <p>Rp <span id="sisa">0</span></p>
            <input type="hidden" id="metode" name="metode">
          </div>
        </div>

        <!-- Ganti Nota -->
        <div class="mt-3">
          <label class="form-label">Ganti Nota (opsional)</label>
          <input type="file" name="edit_nota" accept=".jpg,.jpeg" class="form-control">
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" name="edit_pembelian" class="btn btn-warning w-100">💾 Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>


<?php if($totalPages > 0): ?>
<div class="d-flex justify-content-center mt-3">
  <nav>
    <ul class="pagination">
      <!-- Tombol Prev -->
      <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
        <a class="page-link" href="?page=pembelian&hal=<?= $page-1 ?><?= isset($_GET['tanggal_filter']) ? '&tanggal_filter='.urlencode($_GET['tanggal_filter']) : '' ?>">«</a>
      </li>

      <!-- Nomor Halaman -->
      <?php for($i=1; $i<=$totalPages; $i++): ?>
        <li class="page-item <?= ($i==$page)?'active':'' ?>">
          <a class="page-link" href="?page=pembelian&hal=<?= $i ?><?= isset($_GET['tanggal_filter']) ? '&tanggal_filter='.urlencode($_GET['tanggal_filter']) : '' ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>

      <!-- Tombol Next -->
      <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
        <a class="page-link" href="?page=pembelian&hal=<?= $page+1 ?><?= isset($_GET['tanggal_filter']) ? '&tanggal_filter='.urlencode($_GET['tanggal_filter']) : '' ?>">»</a>
      </li>
    </ul>
  </nav>
</div>
<?php endif; ?>
<!-- JS -->
<script>
let barangIndex = 1;

window.semuaSeragam = <?= json_encode($seragams->fetch_all(MYSQLI_ASSOC)) ?>;


// ➕ Tambah baris barang
document.getElementById('add-barang').addEventListener('click', function(){
  let list = document.getElementById('barang-list');
  let first = document.querySelector('.barang-item');
  let newItem = first.cloneNode(true);

  // reset input di clone
  newItem.querySelectorAll('input').forEach(el => el.value = '');
  newItem.querySelectorAll('select').forEach(el => el.selectedIndex = 0);

  // update atribut name agar index berbeda
  newItem.querySelectorAll('input,select').forEach(el => {
    let name = el.getAttribute('name');
    if(name) el.setAttribute('name', name.replace(/\[\d+\]/, '[' + barangIndex + ']'));
  });

  barangIndex++;
  list.appendChild(newItem);
  attachEvents(newItem);
  updateSummary();
});

// 🔄 Update ringkasan total, dibayar, sisa, metode
function updateSummary(){
  let total = 0;
  document.querySelectorAll('.barang-item').forEach(item => {
    let harga = parseFloat(item.querySelector('.harga-beli').value) || 0;
    let jumlah = parseFloat(item.querySelector('.jumlah').value) || 0;
    let subtotal = harga * jumlah;
    let subEl = item.querySelector('.subtotal');
    if(subEl) subEl.value = subtotal;
    total += subtotal;
  });

  document.getElementById('total').textContent = Intl.NumberFormat('id-ID').format(total);
  let dibayar = parseFloat(document.getElementById('dibayar').value) || 0;
  document.getElementById('dibayar-view').textContent = Intl.NumberFormat('id-ID').format(dibayar);
  let sisa = total - dibayar;
  if(sisa < 0) sisa = 0;
  document.getElementById('sisa').textContent = Intl.NumberFormat('id-ID').format(sisa);

  let metodeEl = document.getElementById('metode');
  if(metodeEl){
    metodeEl.value = (sisa > 0) ? "kredit" : "tunai";
  }
}

// 🗑️ Hapus baris barang
function attachEvents(item){
  let removeBtn = item.querySelector('.remove-barang');
  removeBtn.addEventListener('click', function(){
    if(document.querySelectorAll('.barang-item').length > 1){
      item.remove();
      updateSummary();
    } else {
      alert("Minimal 1 barang harus ada.");
    }
  });

  item.querySelectorAll('.harga-beli,.jumlah').forEach(el => el.addEventListener('input', updateSummary));
}
attachEvents(document.querySelector('.barang-item'));

// 🔄 Update ketika dibayar berubah
document.getElementById('dibayar').addEventListener('input', updateSummary);

// 📸 Modal Nota
const notaModal = document.getElementById('modalNotaView');
if(notaModal){
  notaModal.addEventListener('show.bs.modal', function(event){
    let btn = event.relatedTarget;
    let filename = btn.getAttribute('data-nota');
    document.getElementById('modal-nota-img').src = 'uploads/' + filename;
  });
}

// 📦 Modal Detail Barang
document.addEventListener('click', function(e){
  if(e.target.classList.contains('btn-detail-barang')){
    let id = e.target.dataset.id;
    let html = document.getElementById('detail-data-'+id).innerHTML;
    document.getElementById('modal-detail-barang-body').innerHTML = html;
  }
});

// 🏢 Modal Detail Supplier + auto +62 + WhatsApp
document.addEventListener('click', function(e){
  if(e.target.classList.contains('btn-detail-supplier')){
    let telp = e.target.dataset.telp || '';
    let telpDisplay = telp;
    if(telp && !telp.startsWith('+')){
      telpDisplay = telp.startsWith('0') ? '+62' + telp.slice(1) : '+62' + telp;
    }

    document.getElementById('sup-nama').textContent = e.target.dataset.nama;
    document.getElementById('sup-alamat').textContent = e.target.dataset.alamat;
    document.getElementById('sup-telp').textContent = telpDisplay;

    if(telpDisplay){
      let digits = telpDisplay.replace(/\D/g,'');
      let waHref = 'https://wa.me/' + digits;
      document.getElementById('sup-whatsapp-link').setAttribute('href', waHref);
      document.getElementById('sup-whatsapp-container').style.display = 'block';
    } else {
      document.getElementById('sup-whatsapp-container').style.display = 'none';
    }
  }
});

// ✏️ Modal Edit (versi baru - TANPA get_pembelian_detail.php)
document.addEventListener('click', function(e){
  if(e.target.classList.contains('btn-edit')){
    const id = e.target.dataset.id;
    const tanggal = e.target.dataset.tanggal;
    const metode = e.target.dataset.metode;
    const dibayar = e.target.dataset.dibayar;
    const nota = e.target.dataset.nota;
    const supplier = e.target.dataset.supplier;
    const detailSeragam = JSON.parse(e.target.dataset.barang || '[]');

    // 📝 Set data utama
    document.getElementById('edit_id_pembelian').value = id;
    document.getElementById('edit_tanggal').value = tanggal;
    document.getElementById('edit_dibayar').value = dibayar;
    document.getElementById('edit_id_supplier').value = supplier;

    // 📸 Preview nota lama
    let preview = document.getElementById('edit-nota-preview');
    if(preview){
      preview.innerHTML = nota
        ? `<img src="uploads/nota/${nota}" style="max-width:120px;border-radius:6px;border:1px solid #e9ecef;"> <div class="muted-small">Nota lama</div>`
        : '<div class="muted-small">Tidak ada nota tersimpan</div>';
    }

    // 🧵 Bangun ulang daftar seragam di modal
    const container = document.getElementById('edit-barang-list');
    container.innerHTML = ''; // kosongkan dulu

    detailSeragam.forEach((seragam, i) => {
      container.innerHTML += `
        <div class="row g-2 mb-2 barang-item">
          <div class="col-md-3">
            <label class="form-label">Seragam</label>
            <select name="barang[${i}][id_seragam]" class="form-control" required>
              <option value="">-- Pilih Seragam --</option>
              ${window.semuaSeragam.map(s => `
                <option value="${s.id_seragam}" ${s.id_seragam == seragam.id_seragam ? 'selected' : ''}>${s.nama_seragam}</option>
              `).join('')}
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label">Harga Beli</label>
            <input type="number" name="barang[${i}][harga_beli]" class="form-control harga-beli" value="${seragam.harga_beli}" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">Harga Jual</label>
            <input type="number" name="barang[${i}][harga_jual]" class="form-control harga-jual" value="${seragam.harga_jual}" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">Jumlah</label>
            <input type="number" name="barang[${i}][jumlah]" class="form-control jumlah" value="${seragam.jumlah}" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">Subtotal</label>
            <input type="number" class="form-control subtotal" value="${seragam.subtotal}" readonly>
          </div>

          <div class="col-md-1 d-flex align-items-end">
            <button type="button" class="btn btn-danger remove-barang w-100">🗑️</button>
          </div>
        </div>
      `;
    });

    // Re-attach events supaya subtotal & total tetap jalan
    document.querySelectorAll('.barang-item').forEach(item => attachEvents(item));
    updateSummary();
  }
});



// 🗑️ Hapus pembelian via AJAX tanpa JSON
document.addEventListener('click', function(e){
  if(e.target.classList.contains('btn-delete')){
    if(confirm("Yakin ingin menghapus pembelian ini?")){
      let id = e.target.dataset.id;
      fetch("index.php?page=pembelian",{
        method:"POST",
        headers:{
          'Content-Type':'application/x-www-form-urlencoded',
          'X-Requested-With':'XMLHttpRequest'
        },
        body:"delete_pembelian=1&id_pembelian="+id
      })
      .then(r => r.text())  // pakai text() karena PHP tidak mengirim JSON
      .then(res => {
        let row = document.getElementById("row-" + id);
        if(row) row.remove();
        alert("Pembelian berhasil dihapus!");
      })
      .catch(err => alert("Terjadi error saat menghapus: " + err));
    }
  }
});

document.getElementById("formPembelian").addEventListener("submit", function(e) {
  const nota = document.querySelector("input[name='nota']");
  
  if (!nota.files.length) {
    e.preventDefault(); // cegah submit
    alert("⚠️ Harap upload foto nota pembelian sebelum simpan.");
    nota.focus();
    return false;
  }
});

// 🚀 Form Edit via AJAX tanpa JSON
document.getElementById('formEdit').addEventListener('submit', function(e){
  e.preventDefault();
  let formData = new FormData(this);
  formData.append("edit_pembelian","1");
  fetch("index.php?page=pembelian",{
    method:"POST",
    body:formData,
    headers:{'X-Requested-With':'XMLHttpRequest'}
  })
  .then(r => r.text())
  .then(res => {
    let editModalEl = document.getElementById('modalEdit');
    let modal = bootstrap.Modal.getInstance(editModalEl);
    if(modal) modal.hide();
    alert("Pembelian diperbarui!");
    // minimal update row: reload page cepat atau manipulasi DOM jika mau
    location.reload(); // sederhana tapi aman
  })
  .catch(err => alert("Terjadi error saat mengupdate: " + err));
});

// auto-format supplier phone saat submit modal
document.getElementById('formTambahSupplier').addEventListener('submit', function(e){
  let telEl = document.getElementById('supplier_telp');
  let v = telEl.value.trim();
  if(v){
    let digits = v.replace(/\D/g,'');
    if(digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if(!digits.startsWith('62')) digits = '62' + digits;
    telEl.value = '+' + digits;
  }
});

// update edit_metode otomatis
document.getElementById('edit_dibayar').addEventListener('input', function(){
  let id = document.getElementById('edit_id_pembelian').value;
  if(!id) return;
  let row = document.getElementById('row-'+id);
  if(!row) return;
  let totalText = row.children[2].textContent.replace(/[^\d]/g,'');
  let totalVal = parseFloat(totalText) || 0;
  let dib = parseFloat(this.value) || 0;
  let sisa = Math.max(0, totalVal - dib);
  document.getElementById('edit_metode').value = (sisa > 0) ? 'kredit' : 'tunai';
});
</script>



</body>
</html>
