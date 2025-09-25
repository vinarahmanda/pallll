<?php
include "koneksi.php";

// --- Pagination ---
$limit = 5; // jumlah data per halaman
$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
if($halaman < 1) $halaman = 1;
$offset = ($halaman - 1) * $limit;

// Hitung total data
$totalQuery = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa");
$totalData = mysqli_fetch_assoc($totalQuery)['total'];
$totalPages = ceil($totalData / $limit);

// Query data siswa dengan limit
$q = mysqli_query($koneksi, "SELECT * FROM siswa ORDER BY nama_siswa ASC LIMIT $limit OFFSET $offset");
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Data Siswa</title>
  <style>
* { box-sizing: border-box; margin: 0; padding: 0; }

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

  /* Background gradasi biru muda + putih dengan animasi */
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

/* Judul */
h2 {
  text-align: center;
  margin: 20px 0;
  font-size: 2.2rem;
  font-weight: 700;
  color: #fff;
  text-shadow: 0 0 15px rgba(52,152,219,0.8),
               0 0 30px rgba(52,152,219,0.5);
  background: linear-gradient(90deg, #007bff, #00c6ff);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

/* Search Box */
.search-box {
  margin-bottom: 20px;
  text-align: center;
}
.search-box input {
  padding: 10px 14px;
  width: 260px;
  border: 1.8px solid #fff;
  border-radius: 8px;
  font-size: 1rem;
  backdrop-filter: blur(6px);
  background: rgba(255,255,255,0.6);
  transition: 0.3s;
}
.search-box input:focus {
  border-color: #3498db;
  outline: none;
  box-shadow: 0 0 8px rgba(52,152,219,0.6);
}

/* Tombol */
.btn-reset {
  background: #e74c3c;
  color: #fff;
  border: none;
  padding: 10px 16px;
  margin-left: 10px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: 0.3s;
  box-shadow: 0 0 12px rgba(231,76,60,0.6);
}
.btn-reset:hover { background: #c0392b; }

.btn-view, .btn-edit {
  border: none;
  padding: 8px 14px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.9rem;
  cursor: pointer;
  transition: 0.3s;
  box-shadow: 0 0 12px rgba(0,0,0,0.2);
}
.btn-view { background: #27ae60; color: #fff; }
.btn-view:hover { background: #219150; }
.btn-edit { background: #e67e22; color: #fff; }
.btn-edit:hover { background: #cf711a; }

.btn-save {
  background: #2980b9;
  color: #fff;
  padding: 12px 20px;
  border: none;
  border-radius: 10px;
  font-weight: 700;
  font-size: 1rem;
  cursor: pointer;
  transition: 0.3s;
  box-shadow: 0 0 15px rgba(41,128,185,0.6);
}
.btn-save:hover { background: #1c5980; }

/* Table */
table {
  width: 100%;
  max-width: 1100px;
  border-collapse: collapse;
  background: rgba(255,255,255,0.85);
  border-radius: 12px;
  overflow: hidden;
  backdrop-filter: blur(10px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.25);
}
thead {
  background: linear-gradient(90deg, #2980b9, #3498db);
  color: #fff;
}
th, td {
  padding: 16px 20px;
  text-align: left;
  border-bottom: 1px solid rgba(0,0,0,0.08);
  font-size: 1rem;
}
tbody tr:hover {
  background: rgba(52,152,219,0.08);
}

/* Modal */
.modal {
  display: none;
  position: fixed;
  z-index: 9999;
  left: 0; top: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.5);
  backdrop-filter: blur(5px);
  padding: 20px;
}
.modal-content {
  background: #fff;
  border-radius: 24px;
  max-width: 800px;
  width: 100%;
  margin: 40px auto;
  padding: 30px 40px;
  position: relative;
  box-shadow: 0 10px 25px rgba(0,140,255,0.15);
  animation: fadeIn 0.4s ease;
}
@keyframes fadeIn {
  from { opacity:0; transform:translateY(-20px); }
  to { opacity:1; transform:translateY(0); }
}
.close {
  position: absolute;
  top: 15px; right: 20px;
  font-size: 28px; font-weight: 700;
  color: #7f8c8d;
  cursor: pointer;
}
.close:hover { color: #e74c3c; }

/* Card */
.card {
  border-radius: 18px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.1);
  background: #fff;
  transition: transform 0.2s ease-in-out;
  max-width: 1200px;
  width: 100%;
  padding: 30px 40px;
}
.card:hover { transform: translateY(-5px); }

/* Container tengah */
.container {
  margin-top: 40px;
  max-width: 1100px;
}

/* Badge status */
.badge-status {
  font-size: 0.9em;
  padding: 6px 10px;
  border-radius: 12px;
}

/* Tombol collapse */
.btn-sm { border-radius: 10px; }

/* Pagination */
.pagination {
  margin-top: 20px;
  text-align: center;
}
.page-link {
  display: inline-block;
  padding: 8px 14px;
  margin: 2px;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 600;
  background: #d6eaf8;
  color: #21618c;
  transition: 0.3s;
}
.page-link:hover { background: #85c1e9; color: #fff; }
.page-link.active { background: #5dade2; color: #fff; box-shadow: 0 0 10px rgba(93,173,226,0.7); }
.page-link.prev, .page-link.next { background: #aed6f1; color: #1b4f72; }

/* Responsif */
@media (max-width:768px){
  table, thead, tbody, tr, td, th { display: block; }
  thead { display: none; }
  tr { margin-bottom: 15px; background: rgba(255,255,255,0.7); border-radius: 10px; overflow: hidden; }
  td { padding: 10px 14px; text-align: right; position: relative; }
  td::before {
    content: attr(data-label);
    position: absolute; left: 14px;
    font-weight: 600;
    color: #2980b9;
    text-align: left;
  }
}
</style>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<h2>Data Siswa</h2>

<div class="search-box">
  <input type="text" id="searchInput" placeholder="Cari nama siswa...">
  <button class="btn-reset" onclick="resetFilter()">Reset</button>
</div>

<table id="siswaTable">
  <thead>
    <tr>
      <th>NIS</t><th>Nama</th><th>Kelas</th><th>No Telp</th><th>View</th><th>Aksi</th>
    </tr>
  </thead>
  <tbody>
<?php
if(mysqli_num_rows($q) > 0){
  while($row = mysqli_fetch_assoc($q)){
    echo "<tr>
      <td>".htmlspecialchars($row['nis'])."</td>
      <td class='nama'>".htmlspecialchars($row['nama_siswa'])."</td>
      <td>".htmlspecialchars($row['kelas'])."</td>
      <td>".htmlspecialchars($row['no_telp'])."</td>
      <td><button class='btn-view' onclick=\"showTransaksi('".$row['id_siswa']."','".$row['nama_siswa']."')\">Lihat Transaksi</button></td>
      <td><button class='btn-edit' onclick=\"editSiswa('".$row['id_siswa']."')\">Edit</button></td>
    </tr>";
  }
} else {
  echo "<tr><td colspan='7' style='text-align:center;padding:20px;'>Tidak ada data siswa</td></tr>";
}
?>
</tbody>

</table>
<div class="pagination">
  <?php if($halaman > 1): ?>
    <a href="?page=siswa&halaman=<?= $halaman-1 ?>" class="page-link prev">&laquo; Prev</a>
  <?php endif; ?>

  <?php for($i=1; $i<=$totalPages; $i++): ?>
    <a href="?page=siswa&halaman=<?= $i ?>" 
       class="page-link <?= ($i==$halaman) ? 'active' : '' ?>">
       <?= $i ?>
    </a>
  <?php endfor; ?>

  <?php if($halaman < $totalPages): ?>
    <a href="?page=siswa&halaman=<?= $halaman+1 ?>" class="page-link next">Next &raquo;</a>
  <?php endif; ?>
</div>



<!-- Modal Transaksi -->
<div id="modalTransaksi" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal('modalTransaksi')">&times;</span>
    <h3 id="judulTransaksi">Data Transaksi</h3>
    <div id="dataTransaksi" style="max-height:400px;overflow-y:auto;"></div>
  </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal('modalEdit')">&times;</span>
    <h3>Edit Data Siswa</h3>
    <form id="formEdit">
      <input type="hidden" name="id_siswa" id="edit_id" />
      <div class="form-group"><label>Nama Siswa</label><input type="text" name="nama_siswa" id="edit_nama" required></div>
      <div class="form-group"><label>Kelas</label><input type="text" name="kelas" id="edit_kelas" required></div>
      <div class="form-group"><label>No Telp</label><input type="text" name="no_telp" id="edit_telp" required></div>
      <button type="submit" class="btn-save">Simpan</button>
    </form>
  </div>
</div>

<script>
$(document).ready(function(){

// Filter nama realtime
$("#searchInput").on("keyup", function(){
  let value = $(this).val().toLowerCase().trim();
  $("#siswaTable tbody tr").filter(function(){
    let nama = $(this).find(".nama").text().toLowerCase();
    $(this).toggle(nama.indexOf(value) > -1);
  });
});

// Reset filter
window.resetFilter = function(){
  $("#searchInput").val("");
  $("#siswaTable tbody tr").show();
}

// Show transaksi
window.showTransaksi = function(id_siswa,nama){
  $("#judulTransaksi").text("Data Transaksi - " + nama);
  $.post("ajax_siswa.php", {getTransaksi:1, id_siswa:id_siswa}, function(data){
    $("#dataTransaksi").html(data);
    $("#modalTransaksi").fadeIn(200);
  });
}

// Edit siswa
window.editSiswa = function(id){
  $.post("ajax_siswa.php", {getSiswa:1, id_siswa:id}, function(data){
    let siswa = JSON.parse(data);
    $("#edit_id").val(siswa.id_siswa);
    $("#edit_nama").val(siswa.nama_siswa);
    $("#edit_kelas").val(siswa.kelas);
    $("#edit_telp").val(siswa.no_telp);
    $("#modalEdit").fadeIn(200);
  });
}

// Submit edit form
$("#formEdit").submit(function(e){
  e.preventDefault();
  let formData = $(this).serialize() + "&updateSiswa=1";
  $.post("ajax_siswa.php", formData, function(resp){
    if(resp.trim() === "sukses"){
      alert("Data berhasil diperbarui!");
      location.reload();
    } else {
      alert("Gagal update data.");
    }
  });
});

// Close modal
window.closeModal = function(id){
  $("#"+id).fadeOut(200);
}

// Klik luar modal
$(document).mouseup(function(e){
  $(".modal:visible").each(function(){
    let content = $(this).find(".modal-content");
    if(!content.is(e.target) && content.has(e.target).length===0){ $(this).fadeOut(200); }
  });
});

});

</script>
</body>
</html>
