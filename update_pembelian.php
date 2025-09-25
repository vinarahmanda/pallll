<?php
include "koneksi.php";
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pembelian'])) {
    $id_pembelian = (int) $_POST['id_pembelian'];
    $tanggal      = $_POST['tanggal'] ?? date('Y-m-d');
    $metode       = $_POST['metode'] ?? 'tunai';
    $dibayar      = (float) ($_POST['dibayar'] ?? 0);
    $id_supplier  = (int) ($_POST['id_supplier'] ?? 0);

    // === Proses upload nota baru (jika ada) ===
    $nota_file = $_POST['nota_file_old'] ?? '';
    if (!empty($_FILES['nota_file']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $fileName  = time() . "_" . basename($_FILES['nota_file']['name']);
        $targetPath = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['nota_file']['tmp_name'], $targetPath)) {
            $nota_file = $fileName;
        }
    }

    // === Hitung total dari detail barang ===
    $total = 0;
    if (!empty($_POST['edit_barang'])) {
        foreach ($_POST['edit_barang'] as $brg) {
            $harga = (float) ($brg['harga_beli'] ?? 0);
            $jumlah = (int) ($brg['jumlah'] ?? 0);
            $total += $harga * $jumlah;
        }
    }

    // === Update tabel pembelian ===
    $sql = "UPDATE pembelian 
            SET id_supplier=?, tanggal=?, metode_bayar=?, total=?, dibayar=?, nota_file=? 
            WHERE id_pembelian=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issddsi", $id_supplier, $tanggal, $metode, $total, $dibayar, $nota_file, $id_pembelian);
    $stmt->execute();
    $stmt->close();

    // === Hapus detail lama ===
    $conn->query("DELETE FROM pembelian_detail WHERE id_pembelian = $id_pembelian");

    // === Insert ulang detail barang ===
    if (!empty($_POST['edit_barang'])) {
        $sqlDetail = "INSERT INTO pembelian_detail (id_pembelian, nama_barang, harga_beli, harga_jual, jumlah, subtotal) 
                      VALUES (?,?,?,?,?,?)";
        $stmt = $conn->prepare($sqlDetail);
        foreach ($_POST['edit_barang'] as $brg) {
            $nama    = $brg['nama'] ?? '';
            $harga_b = (float) ($brg['harga_beli'] ?? 0);
            $harga_j = (float) ($brg['harga_jual'] ?? 0);
            $jumlah  = (int) ($brg['jumlah'] ?? 0);
            $subtotal = $harga_b * $jumlah;
            $stmt->bind_param("isddid", $id_pembelian, $nama, $harga_b, $harga_j, $jumlah, $subtotal);
            $stmt->execute();
        }
        $stmt->close();
    }

    // === Redirect kembali ke halaman pembelian ===
    header("Location: index.php?page=pembelian&status=updated");
    exit;
} else {
    echo "Akses tidak valid!";
}
?>
