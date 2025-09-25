<?php
include "koneksi.php";

// Base URL untuk akses gambar (ubah sesuai lokasi kamu)
$base_url = "http://localhost/PAL"; // ganti sesuai URL lokal kamu

if (!isset($_GET['id_transaksi'])) {
    echo "ID Transaksi tidak ditemukan";
    exit;
}

$id_transaksi = (int)$_GET['id_transaksi'];

// Ambil data transaksi utama dan siswa
$q = mysqli_query($koneksi, "
    SELECT t.*, s.nis, s.nama_siswa, s.kelas, s.no_telp
    FROM tran t
    LEFT JOIN siswa s ON t.id_siswa = s.id_siswa
    WHERE t.id_transaksi={$id_transaksi}
");
if (!$q || mysqli_num_rows($q) == 0) {
    echo "Transaksi tidak ditemukan";
    exit;
}
$tran = mysqli_fetch_assoc($q);

// Ambil detail seragam per transaksi
$detail = [];
$qdetail = mysqli_query($koneksi, "
    SELECT sr.kode_seragam, sr.nama_seragam, td.harga, td.jumlah, td.subtotal
    FROM tran_detail td
    JOIN seragam sr ON td.id_seragam = sr.id_seragam
    WHERE td.id_transaksi = {$id_transaksi}
");
if ($qdetail && mysqli_num_rows($qdetail) > 0) {
    while($d = mysqli_fetch_assoc($qdetail)) {
        $detail[] = $d;
    }
}

// Ambil riwayat pembayaran
$riwayat = [];
$qbayar = mysqli_query($koneksi, "SELECT * FROM pembayaran WHERE id_transaksi={$id_transaksi} ORDER BY tanggal ASC");
if ($qbayar && mysqli_num_rows($qbayar) > 0) {
    while($pb = mysqli_fetch_assoc($qbayar)) {
        $riwayat[] = $pb;
    }
}

$tanggal_transaksi = date("Y-m-d", strtotime($tran['tanggal']));
$nama_siswa_slug = str_replace(' ', '_', strtolower($tran['nama_siswa']));
$nama_file = "nota_{$tanggal_transaksi}_{$nama_siswa_slug}.png";

$pesan_wa = "Assalamualaikum warahmatullahi wabarakatuh 🙏\n" .
            "\n" .
            "Dengan hormat, bersama ini kami dari Tata Usaha SMK Bhakti Putra menyampaikan Bukti Transaksi Kredit Pembayaran Seragam atas nama *{$tran['nama_siswa']}*.\n" .
            "Nota transaksi terlampir pada pesan ini, mohon untuk disimpan sebagai arsip dan referensi.\n" .
            "Terima kasih atas perhatian dan kerjasama Bapak/Ibu.\n" .
            "\n" .
            "Wassalamualaikum warahmatullahi wabarakatuh\n".
            "\n" .
            "Hormat kami,\n".
            "Tata Usaha SMK Bhakti Putra";
$no_wa_clean = preg_replace('/[^0-9]/', '', $tran['no_telp']);

function generateNotaHTML($tran, $detail, $riwayat, $base_url) {
    $html = '
    <div id="notaArea" style="background: white; padding: 40px; width: 794px; margin:auto; font-family: Roboto, sans-serif; position: relative;">
    
    <!-- Watermark Logo -->
    <img src="'.$base_url.'/images/logo.png" class="watermark" crossorigin="anonymous" style="position: absolute; top: 50%; left: 50%; width: 300px; height: 300px; opacity: 0.05; transform: translate(-50%, -50%); z-index: 0;" />
    
    <style>
    .header { text-align:center; margin-bottom:20px; position: relative; z-index: 2; }
    .header img { width:80px; height:auto; margin-bottom:5px; }
    .header h2{ margin:5px 0; font-size:24px; letter-spacing:1px; }
    .header p { margin:2px 0; font-size:12px; }
    hr { border:1px solid #555; margin:10px 0 20px 0; }
    h3,h4{ color:#2c3e50; }
    .table { width:100%; border-collapse: collapse; margin:10px 0; page-break-inside: avoid; z-index: 2; }
    .table th, .table td { border:1px solid #ccc; padding:8px; }
    .table th { background-color:#ecf0f1; font-weight:700; }
    .text-right { text-align:right; }
    .footer { margin-top:50px; text-align:right; font-size:14px; z-index: 2; }
    </style>

    <div class="header">
        <img src="'.$base_url.'/images/logo.png" alt="Logo Sekolah" crossorigin="anonymous">
        <h2>SMK Bhakti Putra</h2>
        <p>Telp: 081395342238 | Alamat: Jl. Andir RT01 RW02, Desa Ciaro, Kec. Nagreg, Kab. Bandung, Jawa Barat</p>
        <p>NPSN: 69976881</p>
        <hr>
    </div>
    <h3>Kode Transaksi: '.str_pad($tran['id_transaksi'],6,"0",STR_PAD_LEFT).'</h3>
    <h4>Data Siswa</h4>
    <table class="table">
        <tr><th>NIS</th><td>'.htmlspecialchars($tran['nis']).'</td></tr>
        <tr><th>Nama</th><td>'.htmlspecialchars($tran['nama_siswa']).'</td></tr>
        <tr><th>Kelas</th><td>'.htmlspecialchars($tran['kelas']).'</td></tr>
        <tr><th>No. Telp</th><td>'.htmlspecialchars($tran['no_telp']).'</td></tr>
    </table>
    <h4>Data Seragam</h4>
    <table class="table">
        <thead>
            <tr>
                <th>Kode Seragam</th>
                <th>Nama Seragam</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Jumlah</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>';
    $total = 0;
    foreach($detail as $d){
        $html .= '<tr>
            <td>'.htmlspecialchars($d['kode_seragam']).'</td>
            <td>'.htmlspecialchars($d['nama_seragam']).'</td>
            <td class="text-right">Rp '.number_format($d['harga'],0,',','.').'</td>
            <td class="text-right">'.htmlspecialchars($d['jumlah']).'</td>
            <td class="text-right">Rp '.number_format($d['subtotal'],0,',','.').'</td>
        </tr>';
        $total += $d['subtotal'];
    }
    $html .= '<tr>
        <th colspan="4" class="text-right">Total</th>
        <th class="text-right">Rp '.number_format($total,0,',','.').'</th>
    </tr>';
    $html .= '</tbody></table>';

    $html .= '
    <h4>Riwayat Pembayaran</h4>
    <table class="table">
    <thead><tr><th>Tanggal</th><th class="text-right">Dibayar</th><th class="text-right">Sisa</th><th>Status</th></tr></thead><tbody>';
    if(!empty($riwayat)){
        foreach($riwayat as $r){
            $html .= '<tr>
                <td>'.date("d-m-Y H:i", strtotime($r['tanggal'])).'</td>
                <td class="text-right">Rp '.number_format($r['jumlah_bayar'],0,',','.').'</td>
                <td class="text-right">Rp '.number_format($r['sisa'],0,',','.').'</td>
                <td>'.htmlspecialchars($r['status']).'</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="4" class="text-center">Belum ada pembayaran</td></tr>';
    }
    $html .= '</tbody></table>

    <div class="footer" style="width: 100%; text-align: right; margin-top: 50px; page-break-inside: avoid;">
        <div style="display: inline-block; text-align: center; width: 200px;">
            <p>Petugas TU</p>
            <br><br><br><br>
            <p>(_________________________)</p>
        </div>
    </div>

</div>';
return $html;


}

$htmlNota = generateNotaHTML($tran, $detail, $riwayat, $base_url);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Nota Transaksi</title>
<style>
.no-print { display: block; margin-bottom: 15px; }
@media print {
    .no-print { display: none; }
}
</style>
</head>
<body>

<div class="no-print" style="text-align:right;">
    <button onclick="window.print()">Cetak Nota</button>
    <button onclick="downloadNotaAsImage()">Download Gambar</button>
    <a href="https://wa.me/<?= $no_wa_clean; ?>?text=<?= urlencode($pesan_wa); ?>" target="_blank">
        <button>Kirim ke WhatsApp</button>
    </a>
</div>

<?= $htmlNota; ?>

<!-- Script html2canvas -->
<script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
<script>
function downloadNotaAsImage() {
    const elem = document.getElementById("notaArea");
    html2canvas(elem, {
        scale: 2,
        useCORS: true
    }).then(function(canvas) {
        var link = document.createElement("a");
        link.download = "<?= $nama_file ?>";
        link.href = canvas.toDataURL("image/png");
        link.click();
    });
}
</script>

</body>
</html>
