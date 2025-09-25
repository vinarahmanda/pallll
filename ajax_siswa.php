<?php
include "koneksi.php";

// Ambil transaksi
if (isset($_POST['getTransaksi']) && isset($_POST['id_siswa'])) {
    $id_siswa = mysqli_real_escape_string($koneksi, $_POST['id_siswa']);
    $sql = "SELECT t.id_transaksi, t.kode_transaksi, t.tanggal, 
                   sg.nama_seragam, 
                   d.harga, d.jumlah, d.subtotal, 
                   t.dibayar, t.kurang, t.metode, t.status
            FROM tran t
            JOIN tran_detail d ON t.id_transaksi = d.id_transaksi
            JOIN seragam sg ON d.id_seragam = sg.id_seragam
            WHERE t.id_siswa = '$id_siswa'
            ORDER BY t.tanggal DESC, t.id_transaksi DESC, d.id_detail ASC";
    $q = mysqli_query($koneksi, $sql);
    if (mysqli_num_rows($q) > 0) {
        echo "<table border='1' width='100%' style='border-collapse:collapse;'>
                <tr style='background:#3498db;color:#fff;'>
                  <th>Kode</th><th>Tanggal</th><th>Seragam</th>
                  <th>Harga</th><th>Jumlah</th><th>Subtotal</th>
                  <th>Dibayar</th><th>Kurang</th>
                  <th>Metode</th><th>Status</th>
                </tr>";
        // Untuk menghindari pengulangan nilai transaksi yang sama pada baris detail yang berbeda,
        // kita simpan id_transaksi terakhir dan hanya tampilkan data transaksi sekali per transaksi
        $last_id_transaksi = null;
        while ($row = mysqli_fetch_assoc($q)) {
            $showTransaksiData = false;
            if ($last_id_transaksi !== $row['id_transaksi']) {
                $showTransaksiData = true;
                $last_id_transaksi = $row['id_transaksi'];
            }
            echo "<tr>";
            // Jika transaksi baru, tampilkan data transaksi, jika tidak kosongkan kolomnya agar rapi
            if ($showTransaksiData) {
                echo "<td rowspan='1'>{$row['kode_transaksi']}</td>";
                echo "<td rowspan='1'>{$row['tanggal']}</td>";
            } else {
                echo "<td></td><td></td>";
            }
            echo "<td>{$row['nama_seragam']}</td>";
            echo "<td>Rp ".number_format($row['harga'],0,",",".")."</td>";
            echo "<td>{$row['jumlah']}</td>";
            echo "<td>Rp ".number_format($row['subtotal'],0,",",".")."</td>";
            if ($showTransaksiData) {
                echo "<td rowspan='1'>Rp ".number_format($row['dibayar'],0,",",".")."</td>";
                echo "<td rowspan='1'>Rp ".number_format($row['kurang'],0,",",".")."</td>";
                echo "<td rowspan='1'>{$row['metode']}</td>";
                echo "<td rowspan='1'>{$row['status']}</td>";
            } else {
                echo "<td></td><td></td><td></td><td></td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color:red;'>Belum ada transaksi untuk siswa ini.</p>";
    }
    exit;
}

// Ambil data siswa
if (isset($_POST['getSiswa']) && isset($_POST['id_siswa'])) {
    $id = mysqli_real_escape_string($koneksi, $_POST['id_siswa']);
    $q = mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_siswa='$id'");
    echo json_encode(mysqli_fetch_assoc($q));
    exit;
}

// Update siswa
if (isset($_POST['updateSiswa'])) {
    $id = mysqli_real_escape_string($koneksi, $_POST['id_siswa']);
    $nis = mysqli_real_escape_string($koneksi, $_POST['nis']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_siswa']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $telp = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $sql = "UPDATE siswa SET nis='$nis', nama_siswa='$nama', kelas='$kelas', no_telp='$telp'
            WHERE id_siswa='$id'";
    if (mysqli_query($koneksi, $sql)) {
        echo "sukses";
    } else {
        echo "gagal";
    }
    exit;
}
?>
