<?php
// Start session hanya jika belum aktif
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Matikan display errors supaya warning tidak ikut tercetak di PDF
ini_set('display_errors', 0);
error_reporting(E_ALL);

include 'koneksi.php';
require 'vendor/autoload.php';

use Dompdf\Dompdf;

// Ambil filter dari GET
$jenis_laporan = isset($_GET['jenis_laporan']) ? $_GET['jenis_laporan'] : '';
$tgl_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : '';
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : '';

// Fungsi escape output
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// --- MODE PDF: Cetak PDF jika tombol cetak ditekan ---
if (isset($_GET['cetak_pdf']) && $_GET['cetak_pdf'] == 1 && $jenis_laporan != '') {
    // Bersihkan output buffer sebelum generate PDF
    if (ob_get_length()) ob_end_clean();
    // Generate konten HTML khusus untuk PDF
    $html_content = generatePdfContent($koneksi, $jenis_laporan, $tgl_mulai, $tgl_selesai);
    // Buat PDF
    $dompdf = new Dompdf();
    try {
        $dompdf->loadHtml($html_content);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        header('Content-Type: application/pdf');
        $dompdf->stream("laporan_" . $jenis_laporan . "_" . date('Y-m-d') . ".pdf", ["Attachment" => false]);
        exit; // PENTING: Exit langsung setelah PDF di-output
    } catch (Exception $e) {
        header('Content-Type: text/plain');
        echo "Gagal generate PDF: ", $e->getMessage();
        exit;
    }
}

// Fungsi untuk generate konten PDF
function generatePdfContent($koneksi, $jenis_laporan, $tgl_mulai, $tgl_selesai) {
    $logoPath = __DIR__ . "/images/logo.png"; // pastikan file ada di folder images
if (file_exists($logoPath)) {
    $logoData = base64_encode(file_get_contents($logoPath));
    $logo = 'data:image/png;base64,' . $logoData;
} else {
    $logo = ''; // fallback kalau file tidak ditemukan
}

    $html = '

    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan ' . ucfirst($jenis_laporan) . '</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 0; 
                padding: 20px;
                font-size: 12px;
            }
            h2, h4 { 
                text-align: center; 
                margin-bottom: 20px;
                color: #333;
            }
            table { 
                border-collapse: collapse; 
                width: 100%; 
                margin-top: 10px; 
            }
            table, th, td { 
                border: 1px solid black; 
            }
            th { 
                background-color: #add8e6; /* biru muda */
                color: #000;              /* teks hitam biar jelas */
                font-weight: bold;
                padding: 6px;
                text-align: center;
            }
            td { 
                padding: 5px; 
                text-align: center; 
                font-size: 11px; 
            }
            
            .text-left { text-align: left; }
            .header-info {
                text-align: center;
                margin-bottom: 30px;
            }
            .period-info {
                text-align: center;
                margin-bottom: 20px;
                font-style: italic;
            }
            body { font-family: Arial, sans-serif; font-size: 12px; margin: 0; padding: 20px; }
            .kop-surat {
                display: flex;
                align-items: center;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
                margin-bottom: 20px;
            }
            .kop-surat img {
                width: 70px;
                height: 70px;
                margin-right: 15px;
            }
            .kop-text {
                text-align: center;
                width: 100%;
            }
            .kop-text h3, .kop-text h4, .kop-text p {
                margin: 0;
                line-height: 1.3;
            }
            .ttd {
                margin-top: 50px;
                text-align: center;
                page-break-inside: avoid; /* jangan pecah di tengah */
                page-break-before: avoid;
                page-break-after: avoid;
            }            
    </style>
    </head>
    <body>
    <div class="kop">
    <div style="text-align:center;">
        ' . ($logo != '' ? '<img src="' . $logo . '" style="width:80px;height:auto;"><br>' : '') . '
        <h2>SMK Bhakti Putra</h2>
        <p>Telp: 081395342238 | Alamat: Jl. Andir RT01 RW02, Desa Ciaro, Kec. Nagreg, Kab. Bandung, Jawa Barat</p>
        <p>NPSN: 69976881</p>
    </div>
</div>
<hr>
        <div class="header-info">
            <h2>LAPORAN ' . strtoupper(str_replace('_', ' ', $jenis_laporan)) . '</h2>';
            
    if (!in_array($jenis_laporan, ['siswa', 'supplier']) && $tgl_mulai && $tgl_selesai) {
        $html .= '<div class="period-info">Periode: ' . date('d/m/Y', strtotime($tgl_mulai)) . ' - ' . date('d/m/Y', strtotime($tgl_selesai)) . '</div>';
    }
    
    $html .= '</div>';
    
    // Generate tabel data
    $html .= generateTableData($koneksi, $jenis_laporan, $tgl_mulai, $tgl_selesai);
    
    $html .= '
    <!-- Blok tanda tangan utuh (tidak akan terpotong halaman) -->
    <div style="width: 100%; page-break-inside: avoid; margin-top: 50px;">

        <!-- Bagian tanggal -->
        <div style="width: 100%; text-align: right;">
            <div style="display: inline-block; text-align: center; width: 200px;">
                <p>Bandung, ' . date('d m Y') . '</p>
            </div>
        </div>

        <!-- Bagian tanda tangan -->
        <div style="width: 100%; text-align: right; margin-top: 15px;">
            <div style="display: inline-block; text-align: center; width: 200px;">
                <p>Petugas TU</p>
                <br><br><br><br> 
                <p>(__________________)</p>
            </div>
        </div>

    </div>

</body>
</html>';
    
    return $html;
}

// Fungsi untuk generate data tabel
function generateTableData($koneksi, $jenis_laporan, $tgl_mulai, $tgl_selesai) {
    $html = '';
    
    if (in_array($jenis_laporan, ['transaksi', 'kredit', 'tunai'])) {
        if (!$tgl_mulai || !$tgl_selesai) {
            return '<p style="text-align: center;">Tanggal tidak valid.</p>';
        }
        
        $tgl_mulai_esc = $koneksi->real_escape_string($tgl_mulai);
        $tgl_selesai_esc = $koneksi->real_escape_string($tgl_selesai);
        $filter_metode = "";
        
        if ($jenis_laporan === 'kredit') $filter_metode = " AND t.metode='Kredit' ";
        if ($jenis_laporan === 'tunai') $filter_metode = " AND t.metode='Tunai' ";
        
        $sql = "SELECT t.*, s.nis, s.nama_siswa, s.kelas
                FROM tran t
                JOIN siswa s ON t.id_siswa = s.id_siswa
                WHERE DATE(t.tanggal) BETWEEN '$tgl_mulai_esc' AND '$tgl_selesai_esc' $filter_metode
                ORDER BY t.tanggal DESC";
        
        $res = $koneksi->query($sql);
        
        if ($res && $res->num_rows > 0) {
            $html .= '<table>';
            $html .= '<thead><tr><th>No</th><th>Kode</th><th>Tanggal</th><th>Nama Siswa</th><th>Kelas</th><th>Dibayar</th><th>Kurang</th><th>Metode</th><th>Status</th></tr></thead><tbody>';
            
            $no = 1;
            $total_dibayar = 0;
            $total_kurang = 0;
            
            while ($row = $res->fetch_assoc()) {
                $html .= '<tr>';
                $html .= '<td>' . $no++ . '</td>';
                $html .= '<td>' . e($row['kode_transaksi']) . '</td>';
                $html .= '<td>' . date('d/m/Y', strtotime($row['tanggal'])) . '</td>';
                $html .= '<td class="text-left">' . e($row['nama_siswa']) . '</td>';
                $html .= '<td>' . e($row['kelas']) . '</td>';
                $html .= '<td>Rp ' . number_format($row['dibayar'], 0, ',', '.') . '</td>';
                $html .= '<td>Rp ' . number_format($row['kurang'], 0, ',', '.') . '</td>';
                $html .= '<td>' . e($row['metode']) . '</td>';
                $html .= '<td>' . e($row['status']) . '</td>';
                $html .= '</tr>';
                
                $total_dibayar += $row['dibayar'];
                $total_kurang += $row['kurang'];
            }
            
            $html .= '<tr style="font-weight: bold; background-color: #f0f0f0;">';
            $html .= '<td colspan="5">TOTAL</td>';
            $html .= '<td>Rp ' . number_format($total_dibayar, 0, ',', '.') . '</td>';
            $html .= '<td>Rp ' . number_format($total_kurang, 0, ',', '.') . '</td>';
            $html .= '<td colspan="2">-</td>';
            $html .= '</tr>';
            
            $html .= '</tbody></table>';
        } else {
            $html .= '<p style="text-align: center;">Tidak ada data transaksi pada periode tersebut.</p>';
        }
        
    } elseif ($jenis_laporan == 'pembelian') {
        if (!$tgl_mulai || !$tgl_selesai) {
            $html .= '<p style="text-align:center;">Tanggal tidak valid.</p>';
            return $html;
        }
    
        $tgl_mulai_esc = $koneksi->real_escape_string($tgl_mulai);
        $tgl_selesai_esc = $koneksi->real_escape_string($tgl_selesai);
    
        $sql = "SELECT p.*, s.nama_supplier
                FROM pembelian p
                JOIN supplier s ON p.id_supplier = s.id_supplier
                WHERE DATE(p.tanggal) BETWEEN '$tgl_mulai_esc' AND '$tgl_selesai_esc'
                ORDER BY p.tanggal DESC";
        $res = $koneksi->query($sql);
    
        $html .= '<h4 class="mb-3">Laporan Pembelian</h4>';
    
        if ($res && $res->num_rows > 0) {
            $html .= '<table border="1" cellspacing="0" cellpadding="5" width="100%">';
            $html .= '<thead><tr>
                        <th>No</th>
                        <th>Supplier</th>
                        <th>Total</th>
                        <th>Dibayar</th>
                        <th>Sisa Hutang</th>
                        <th>Tanggal</th>
                        <th>Detail Seragam</th>
                      </tr></thead><tbody>';
    
            $no = 1;
            $grand_total = 0;
    
            while ($row = $res->fetch_assoc()) {
                $id_pembelian = (int)$row['id_pembelian'];
    
                // Ambil detail seragam
                $sql_detail = "SELECT d.*, g.nama_seragam, g.ukuran
                               FROM pembelian_detail d
                               JOIN seragam g ON d.id_seragam = g.id_seragam
                               WHERE d.id_pembelian = $id_pembelian";
                $det = $koneksi->query($sql_detail);
    
                $detail_html = '';
                if ($det && $det->num_rows > 0) {
                    $detail_html .= '<table border="1" cellspacing="0" cellpadding="3" width="100%">';
                    $detail_html .= '<thead><tr>
                                        <th>No</th>
                                        <th>Nama Seragam</th>
                                        <th>Ukuran</th>
                                        <th>Jumlah</th>
                                        <th>Harga Beli</th>
                                        <th>Subtotal</th>
                                     </tr></thead><tbody>';
                    $no_det = 1;
                    while ($d = $det->fetch_assoc()) {
                        $detail_html .= '<tr>
                                            <td>'.$no_det++.'</td>
                                            <td>'.e($d['nama_seragam']).'</td>
                                            <td>'.e($d['ukuran']).'</td>
                                            <td>'.$d['jumlah'].'</td>
                                            <td>Rp '.number_format($d['harga_beli'],0,',','.').'</td>
                                            <td>Rp '.number_format($d['subtotal'],0,',','.').'</td>
                                         </tr>';
                    }
                    $detail_html .= '</tbody></table>';
                }
    
                $html .= '<tr>';
                $html .= '<td>'.$no++.'</td>';
                $html .= '<td>'.e($row['nama_supplier']).'</td>';
                $html .= '<td>Rp '.number_format($row['total'], 0, ',', '.').'</td>';
                $html .= '<td>Rp '.number_format($row['dibayar'], 0, ',', '.').'</td>';
                $html .= '<td>Rp '.number_format($row['sisa_hutang'], 0, ',', '.').'</td>';
                $html .= '<td>'.date('d/m/Y', strtotime($row['tanggal'])).'</td>';
                $html .= '<td>'.$detail_html.'</td>';
                $html .= '</tr>';
    
                $grand_total += $row['total'];
            }
    
            $html .= '<tr style="font-weight:bold;background:#eee">';
            $html .= '<td colspan="2">GRAND TOTAL</td>';
            $html .= '<td>Rp '.number_format($grand_total, 0, ',', '.').'</td>';
            $html .= '<td colspan="4"></td>';
            $html .= '</tr>';
    
            $html .= '</tbody></table>';
        } else {
            $html .= '<p style="text-align:center;">Tidak ada data pembelian pada periode tersebut.</p>';
        }
    
        return $html;
   
          
    } elseif ($jenis_laporan == 'hutang') {
        if (!$tgl_mulai || !$tgl_selesai) {
            return '<p style="text-align: center;">Tanggal tidak valid.</p>';
        }
        
        $tgl_mulai_esc = $koneksi->real_escape_string($tgl_mulai);
        $tgl_selesai_esc = $koneksi->real_escape_string($tgl_selesai);
        
        $sql = "SELECT p.*, s.nama_supplier, s.alamat, s.no_telp
                FROM pembelian p
                JOIN supplier s ON p.id_supplier = s.id_supplier
                WHERE DATE(p.tanggal) BETWEEN '$tgl_mulai_esc' AND '$tgl_selesai_esc'
                ORDER BY p.tanggal DESC";
        
        $res = $koneksi->query($sql);
        
        if ($res && $res->num_rows > 0) {
            $html .= '<table>';
            $html .= '<thead><tr><th>No</th><th>Supplier</th><th>Alamat</th><th>No. Telp</th><th>Tanggal</th><th>Total</th><th>Dibayar</th><th>Sisa Hutang</th></tr></thead><tbody>';
            
            $no = 1;
            $total_hutang = 0;
            $total_dibayar = 0;
            $total_sisa = 0;
            
            while ($row = $res->fetch_assoc()) {
                $html .= '<tr>';
                $html .= '<td>' . $no++ . '</td>';
                $html .= '<td class="text-left">' . e($row['nama_supplier']) . '</td>';
                $html .= '<td class="text-left">' . e($row['alamat']) . '</td>';
                $html .= '<td>' . e($row['no_telp']) . '</td>';
                $html .= '<td>' . date('d/m/Y', strtotime($row['tanggal'])) . '</td>';
                $html .= '<td>Rp ' . number_format($row['total'], 0, ',', '.') . '</td>';
                $html .= '<td>Rp ' . number_format($row['dibayar'], 0, ',', '.') . '</td>';
                $html .= '<td>Rp ' . number_format($row['sisa_hutang'], 0, ',', '.') . '</td>';
                $html .= '</tr>';
                
                $total_hutang += $row['total'];
                $total_dibayar += $row['dibayar'];
                $total_sisa += $row['sisa_hutang'];
            }
            
            $html .= '<tr style="font-weight: bold; background-color: #f0f0f0;">';
            $html .= '<td colspan="5">TOTAL</td>';
            $html .= '<td>Rp ' . number_format($total_hutang, 0, ',', '.') . '</td>';
            $html .= '<td>Rp ' . number_format($total_dibayar, 0, ',', '.') . '</td>';
            $html .= '<td>Rp ' . number_format($total_sisa, 0, ',', '.') . '</td>';
            $html .= '</tr>';
            
            $html .= '</tbody></table>';
        } else {
            $html .= '<p style="text-align: center;">Tidak ada data hutang pada periode tersebut.</p>';
        }
        
    } elseif ($jenis_laporan == 'siswa') {
        $sql = "SELECT * FROM siswa ORDER BY nama_siswa ASC";
        $res = $koneksi->query($sql);
        
        if ($res && $res->num_rows > 0) {
            $html .= '<table>';
            $html .= '<thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>No. Telp</th></tr></thead><tbody>';
            
            $no = 1;
            while ($row = $res->fetch_assoc()) {
                $html .= '<tr>';
                $html .= '<td>' . $no++ . '</td>';
                $html .= '<td>' . e($row['nis']) . '</td>';
                $html .= '<td class="text-left">' . e($row['nama_siswa']) . '</td>';
                $html .= '<td>' . e($row['kelas']) . '</td>';
                $html .= '<td>' . e($row['no_telp']) . '</td>';
                $html .= '</tr>';
            }
            
            $html .= '</tbody></table>';
            $html .= '<p style="margin-top: 20px;"><strong>Total Siswa: ' . ($no - 1) . ' orang</strong></p>';
        } else {
            $html .= '<p style="text-align: center;">Tidak ada data siswa.</p>';
        }
        
    } elseif ($jenis_laporan == 'supplier') {
        $sql = "SELECT * FROM supplier ORDER BY nama_supplier ASC";
        $res = $koneksi->query($sql);
        
        if ($res && $res->num_rows > 0) {
            $html .= '<table>';
            $html .= '<thead><tr><th>No</th><th>Nama Supplier</th><th>Alamat</th><th>No. Telp</th></tr></thead><tbody>';
            
            $no = 1;
            while ($row = $res->fetch_assoc()) {
                $html .= '<tr>';
                $html .= '<td>' . $no++ . '</td>';
                $html .= '<td class="text-left">' . e($row['nama_supplier']) . '</td>';
                $html .= '<td class="text-left">' . e($row['alamat']) . '</td>';
                $html .= '<td>' . e($row['no_telp']) . '</td>';
                $html .= '</tr>';
            }
            
            $html .= '</tbody></table>';
            $html .= '<p style="margin-top: 20px;"><strong>Total Supplier: ' . ($no - 1) . ' supplier</strong></p>';
        } else {
            $html .= '<p style="text-align: center;">Tidak ada data supplier.</p>';
        }
    }
    
    return $html;
}

// FUNGSI UNTUK TAMPILAN HTML (BUKAN PDF)
function tampilkan_laporan_html($koneksi, $jenis_laporan, $tgl_mulai, $tgl_selesai) {
    if(in_array($jenis_laporan,['transaksi','kredit','tunai'])) {
        if(!$tgl_mulai || !$tgl_selesai){
            echo '<div class="alert alert-warning">Silakan pilih tanggal mulai dan selesai.</div>';
            return;
        }
        $tgl_mulai_esc = $koneksi->real_escape_string($tgl_mulai);
        $tgl_selesai_esc = $koneksi->real_escape_string($tgl_selesai);
        $filter_metode = "";
        if ($jenis_laporan === 'kredit') $filter_metode = " AND t.metode='Kredit' ";
        if ($jenis_laporan === 'tunai') $filter_metode = " AND t.metode='Tunai' ";
        $sql = "SELECT t.*, s.nis, s.nama_siswa, s.kelas
                FROM tran t
                JOIN siswa s ON t.id_siswa = s.id_siswa
                WHERE DATE(t.tanggal) BETWEEN '$tgl_mulai_esc' AND '$tgl_selesai_esc' $filter_metode
                ORDER BY t.tanggal DESC";
        $res = $koneksi->query($sql);
        $judul = $jenis_laporan=='kredit'?'Laporan Kredit':($jenis_laporan=='tunai'?'Laporan Transaksi Tunai':'Laporan Transaksi');
        echo '<h4>'.$judul.'</h4>';
        if($res && $res->num_rows>0){
            echo '<div class="table-responsive">';
            echo '<table class="table table-bordered table-hover">';
            echo '<thead class="table-dark"><tr><th>ID</th><th>Kode</th><th>Tanggal</th><th>Nama Siswa</th><th>Kelas</th><th>Dibayar</th><th>Kurang</th><th>Metode</th><th>Status</th></tr></thead><tbody>';
            while($row=$res->fetch_assoc()){
                echo '<tr>';
                echo '<td>'.e($row['id_transaksi']).'</td>';
                echo '<td>'.e($row['kode_transaksi']).'</td>';
                echo '<td>'.date('d/m/Y', strtotime($row['tanggal'])).'</td>';
                echo '<td>'.e($row['nama_siswa']).'</td>';
                echo '<td>'.e($row['kelas']).'</td>';
                echo '<td>Rp '.number_format($row['dibayar'],0,',','.').'</td>';
                echo '<td>Rp '.number_format($row['kurang'],0,',','.').'</td>';
                echo '<td><span class="badge bg-'.($row['metode']=='Tunai'?'success':'warning').'">'.e($row['metode']).'</span></td>';
                echo '<td><span class="badge bg-'.($row['status']=='Lunas'?'success':'danger').'">'.e($row['status']).'</span></td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        } else { 
            echo '<div class="alert alert-info">Tidak ada data transaksi pada periode tersebut.</div>'; 
        }
    }
    elseif ($jenis_laporan == 'pembelian') {
        if (!$tgl_mulai || !$tgl_selesai) {
            echo '<div class="alert alert-warning">Silakan pilih tanggal mulai dan selesai.</div>';
            return;
        }
    
        $tgl_mulai_esc = $koneksi->real_escape_string($tgl_mulai);
        $tgl_selesai_esc = $koneksi->real_escape_string($tgl_selesai);
    
        $sql = "SELECT p.*, s.nama_supplier
                FROM pembelian p
                JOIN supplier s ON p.id_supplier = s.id_supplier
                WHERE DATE(p.tanggal) BETWEEN '$tgl_mulai_esc' AND '$tgl_selesai_esc'
                ORDER BY p.tanggal DESC";
        $res = $koneksi->query($sql);
    
        echo '<h4>Laporan Pembelian</h4>';
    
        if ($res && $res->num_rows > 0) {
            echo '<div class="table-responsive">';
            echo '<table class="table table-bordered table-hover align-middle">';
            echo '<thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th>Supplier</th>
                        <th>Total</th>
                        <th>Dibayar</th>
                        <th>Sisa Hutang</th>
                        <th>Tanggal</th>
                        <th>Detail Seragam</th>
                    </tr>
                  </thead><tbody>';
    
            $no = 1;
            $grand_total = 0;
    
            while ($row = $res->fetch_assoc()) {
                $id_pembelian = (int)$row['id_pembelian'];
    
                // --- Detail seragam ---
                $sql_detail = "SELECT d.*, g.nama_seragam, g.ukuran
                               FROM pembelian_detail d
                               JOIN seragam g ON d.id_seragam = g.id_seragam
                               WHERE d.id_pembelian = $id_pembelian";
                $det = $koneksi->query($sql_detail);
    
                $detail_html = '';
                if ($det && $det->num_rows > 0) {
                    $detail_html .= '<table class="table table-sm table-bordered mb-0">';
                    $detail_html .= '<thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Seragam</th>
                                            <th>Ukuran</th>
                                            <th>Jumlah</th>
                                            <th>Harga Beli</th>
                                            <th>Subtotal</th>
                                        </tr>
                                     </thead><tbody>';
                    $no_det = 1;
                    while ($d = $det->fetch_assoc()) {
                        $detail_html .= '<tr>
                                            <td>'.$no_det++.'</td>
                                            <td>'.e($d['nama_seragam']).'</td>
                                            <td>'.e($d['ukuran']).'</td>
                                            <td>'.$d['jumlah'].'</td>
                                            <td>Rp '.number_format($d['harga_beli'],0,',','.').'</td>
                                            <td>Rp '.number_format($d['subtotal'],0,',','.').'</td>
                                         </tr>';
                    }
                    $detail_html .= '</tbody></table>';
                } else {
                    $detail_html = '<em>Tidak ada detail</em>';
                }
    
                echo '<tr>';
                echo '<td>'.$no++.'</td>';
                echo '<td>'.e($row['nama_supplier']).'</td>';
                echo '<td>Rp '.number_format($row['total'], 0, ',', '.').'</td>';
                echo '<td>Rp '.number_format($row['dibayar'], 0, ',', '.').'</td>';
                echo '<td>Rp '.number_format($row['sisa_hutang'], 0, ',', '.').'</td>';
                echo '<td>'.date('d/m/Y', strtotime($row['tanggal'])).'</td>';
                echo '<td>'.$detail_html.'</td>';
                echo '</tr>';
    
                $grand_total += $row['total'];
            }
    
            // --- Grand total ---
            echo '<tr class="fw-bold table-secondary">';
            echo '<td colspan="2">GRAND TOTAL</td>';
            echo '<td>Rp '.number_format($grand_total, 0, ',', '.').'</td>';
            echo '<td colspan="4"></td>';
            echo '</tr>';
    
            echo '</tbody></table></div>';
        } else {
            echo '<div class="alert alert-info">Tidak ada data pembelian pada periode tersebut.</div>';
        }
    }    
    elseif($jenis_laporan=='hutang') {
        if(!$tgl_mulai || !$tgl_selesai){
            echo '<div class="alert alert-warning">Silakan pilih tanggal mulai dan selesai.</div>';
            return;
        }
        $tgl_mulai_esc = $koneksi->real_escape_string($tgl_mulai);
        $tgl_selesai_esc = $koneksi->real_escape_string($tgl_selesai);
        $sql = "SELECT p.*, s.nama_supplier, s.alamat, s.no_telp
                FROM pembelian p
                JOIN supplier s ON p.id_supplier = s.id_supplier
                WHERE DATE(p.tanggal) BETWEEN '$tgl_mulai_esc' AND '$tgl_selesai_esc'
                ORDER BY p.tanggal DESC";
        $res = $koneksi->query($sql);
        echo '<h4>Laporan Hutang</h4>';
        if($res && $res->num_rows>0){
            echo '<div class="table-responsive">';
            echo '<table class="table table-bordered table-hover">';
            echo '<thead class="table-dark"><tr><th>ID</th><th>Supplier</th><th>Alamat</th><th>No. Telp</th><th>Tanggal</th><th>Total</th><th>Dibayar</th><th>Sisa</th></tr></thead><tbody>';
            while($row=$res->fetch_assoc()){
                echo '<tr>';
                echo '<td>'.e($row['id_pembelian']).'</td>';
                echo '<td>'.e($row['nama_supplier']).'</td>';
                echo '<td>'.e($row['alamat']).'</td>';
                echo '<td>'.e($row['no_telp']).'</td>';
                echo '<td>'.date('d/m/Y', strtotime($row['tanggal'])).'</td>';
                echo '<td>Rp '.number_format($row['total'],0,',','.').'</td>';
                echo '<td>Rp '.number_format($row['dibayar'],0,',','.').'</td>';
                echo '<td>Rp '.number_format($row['sisa_hutang'],0,',','.').'</td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        } else { 
            echo '<div class="alert alert-info">Tidak ada data hutang pada periode tersebut.</div>'; 
        }
    }
    elseif($jenis_laporan=='siswa') {
        $sql = "SELECT * FROM siswa ORDER BY nama_siswa ASC";
        $res = $koneksi->query($sql);
        echo '<h4>Laporan Data Siswa</h4>';
        if($res && $res->num_rows>0){
            echo '<div class="table-responsive">';
            echo '<table class="table table-bordered table-hover">';
            echo '<thead class="table-dark"><tr><th>ID</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>No. Telp</th></tr></thead><tbody>';
            while($row=$res->fetch_assoc()){
                echo '<tr>';
                echo '<td>'.e($row['id_siswa']).'</td>';
                echo '<td>'.e($row['nis']).'</td>';
                echo '<td>'.e($row['nama_siswa']).'</td>';
                echo '<td>'.e($row['kelas']).'</td>';
                echo '<td>'.e($row['no_telp']).'</td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        } else { 
            echo '<div class="alert alert-info">Tidak ada data siswa.</div>'; 
        }
    }
    elseif($jenis_laporan=='supplier') {
        $sql = "SELECT * FROM supplier ORDER BY nama_supplier ASC";
        $res = $koneksi->query($sql);
        echo '<h4>Laporan Supplier</h4>';
        if($res && $res->num_rows>0){
            echo '<div class="table-responsive">';
            echo '<table class="table table-bordered table-hover">';
            echo '<thead class="table-dark"><tr><th>ID</th><th>Nama Supplier</th><th>Alamat</th><th>No. Telp</th></tr></thead><tbody>';
            while($row=$res->fetch_assoc()){
                echo '<tr>';
                echo '<td>'.e($row['id_supplier']).'</td>';
                echo '<td>'.e($row['nama_supplier']).'</td>';
                echo '<td>'.e($row['alamat']).'</td>';
                echo '<td>'.e($row['no_telp']).'</td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        } else { 
            echo '<div class="alert alert-info">Tidak ada data supplier.</div>'; 
        }
    }
}

// --- MULAI OUTPUT HTML (HANYA JIKA BUKAN MODE PDF) ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Modern</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    /* Animasi background biru muda ↔ putih */
    @keyframes gradientMove {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    body { 
        font-family: Arial, sans-serif; 
        margin: 0; 
        padding: 20px;
        font-size: 12px;
        color: #333;
        background: linear-gradient(120deg, #b0e0ff, #ffffff, #b0e0ff); /* biru muda + putih */
        background-size: 300% 300%;
        animation: gradientMove 15s ease infinite;
    }

    h2, h4 { 
        text-align: center; 
        margin-bottom: 20px;
        color: #1d4ed8; /* biru lebih gelap */
    }

    table { 
        width: 100%; 
        border-collapse: collapse; 
        margin-top: 20px;
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    th, td { 
        border: 1px solid #cbd5e1; 
        padding: 10px; 
        text-align: center;
        font-size: 11px;
    }

    th { 
        background-color: #3b82f6; /* biru muda solid */
        color: white;              /* teks putih */
        font-weight: 700;          /* bold */
        letter-spacing: 0.5px;
    }

    tr:nth-child(even) td {
        background-color: #f0f8ff; /* putih kebiruan */
    }

    tr:hover td {
        background-color: #dbeafe; /* highlight biru muda saat hover */
        transition: background 0.3s ease;
    }

    .text-left { text-align: left; }

    .header-info {
        text-align: center;
        margin-bottom: 30px;
    }

    .period-info {
        text-align: center;
        margin-bottom: 20px;
        font-style: italic;
        color: #1d4ed8;
    }
</style>

</head>
<body>
<div class="container print-area">
    <h2>Laporan Modern</h2>

    <!-- Form Filter -->
    <form method="GET" action="index.php" class="row g-3 mb-4 no-print">
        <input type="hidden" name="page" value="laporan">
        <div class="col-md-4">
            <label for="jenis_laporan" class="form-label">Jenis Laporan</label>
            <select id="jenis_laporan" name="jenis_laporan" class="form-select" required onchange="this.form.submit()">
                <option value="" disabled <?= $jenis_laporan==''?'selected':'' ?>>-- Pilih Jenis Laporan --</option>
                <option value="transaksi" <?= $jenis_laporan=='transaksi'?'selected':'' ?>>Laporan Transaksi</option>
                <option value="kredit" <?= $jenis_laporan=='kredit'?'selected':'' ?>>Laporan Kredit</option>
                <option value="tunai" <?= $jenis_laporan=='tunai'?'selected':'' ?>>Laporan Transaksi Tunai</option>
                <option value="hutang" <?= $jenis_laporan=='hutang'?'selected':'' ?>>Laporan Hutang</option>
                <option value="siswa" <?= $jenis_laporan=='siswa'?'selected':'' ?>>Laporan Data Siswa</option>
                <option value="supplier" <?= $jenis_laporan=='supplier'?'selected':'' ?>>Laporan Supplier</option>
                <option value="pembelian" <?= $jenis_laporan=='pembelian'?'selected':'' ?>>Laporan Pembelian</option>
            </select>
        </div>
        <div class="col-md-3">
            <label for="tgl_mulai" class="form-label">Tanggal Mulai</label>
            <input type="date" id="tgl_mulai" name="tgl_mulai" class="form-control" value="<?= e($tgl_mulai) ?>" <?= in_array($jenis_laporan,['siswa','supplier'])?'disabled':'' ?>>
        </div>
        <div class="col-md-3">
            <label for="tgl_selesai" class="form-label">Tanggal Selesai</label>
            <input type="date" id="tgl_selesai" name="tgl_selesai" class="form-control" value="<?= e($tgl_selesai) ?>" <?= in_array($jenis_laporan,['siswa','supplier'])?'disabled':'' ?>>
        </div>
        <div class="col-md-2 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary w-100">Tampilkan</button>
            <a href="index.php?page=laporan" class="btn btn-secondary w-100">Reset</a>
        </div>
    </form>

    <?php
    // Tombol cetak PDF
    if ($jenis_laporan != ''): ?>
    <a href="index.php?page=laporan&jenis_laporan=<?= $jenis_laporan ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_selesai=<?= $tgl_selesai ?>&cetak_pdf=1" class="btn btn-success no-print mb-3">
        <i class="bi bi-file-earmark-pdf"></i> Cetak PDF
    </a>
    <?php endif; ?>

    <?php
    // Tampilkan laporan HTML (bukan PDF)
    if ($jenis_laporan != '') {
        tampilkan_laporan_html($koneksi, $jenis_laporan, $tgl_mulai, $tgl_selesai);
    }
    ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
