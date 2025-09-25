<?php

require 'vendor/autoload.php';
include 'koneksi.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// Ambil parameter
$jenis_laporan = $_GET['jenis_laporan'] ?? '';
$tgl_mulai = $_GET['tgl_mulai'] ?? '';
$tgl_selesai = $_GET['tgl_selesai'] ?? '';

// Bersihkan output buffer sebelum generate PDF
if (ob_get_length()) ob_end_clean();
ob_start();
include 'laporan_template.php';
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

try {
	$dompdf->loadHtml($html);
	$dompdf->setPaper('A4', 'landscape');
	$dompdf->render();
	// Pastikan header PDF
	header('Content-Type: application/pdf');
	$dompdf->stream("laporan_$jenis_laporan.pdf", ["Attachment" => false]);
	exit; // Penting: stop output setelah PDF
} catch (Exception $e) {
	header('Content-Type: text/plain');
	echo "Gagal generate PDF: ", $e->getMessage();
	exit;
}