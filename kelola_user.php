<?php
include "koneksi.php";

// --- Pencarian ---
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Pagination
$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$limit = 5;
$offset = ($halaman - 1) * $limit;

// Hitung total data
$count_sql = "SELECT COUNT(*) AS total 
              FROM users 
              LEFT JOIN siswa ON users.id_siswa = siswa.id_siswa
              WHERE (users.nama_lengkap LIKE '%$search%' OR siswa.nama_siswa LIKE '%$search%')";
$count_result = mysqli_query($koneksi, $count_sql);
$count_row = mysqli_fetch_assoc($count_result);
$total_data = $count_row['total'];
$total_halaman = ceil($total_data / $limit);

// Query ambil data
$sql = "SELECT users.*, siswa.nama_siswa AS nama_siswa, siswa.nis 
        FROM users 
        LEFT JOIN siswa ON users.id_siswa = siswa.id_siswa
        WHERE (users.nama_lengkap LIKE '%$search%' OR siswa.nama_siswa LIKE '%$search%')
        ORDER BY users.id_user DESC
        LIMIT $limit OFFSET $offset";
$result = mysqli_query($koneksi, $sql);


// --- Proses Update Password ---
if (isset($_POST['update_password'])) {
    $id_user = intval($_POST['id_user']);
    $password = $_POST['password'];

    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password='$hashed' WHERE id_user=$id_user";
        if (mysqli_query($koneksi, $sql)) {
            $msg = "Password user berhasil diperbarui.";
        } else {
            $msg = "Gagal memperbarui password.";
        }
    }
}

// --- Proses Update NIS untuk siswa ---
if (isset($_POST['update_nis'])) {
    $id_user = intval($_POST['id_user']);
    $nis = trim($_POST['nis']);

    if (!empty($nis)) {
        // hash password baru
        $hashed = password_hash($nis, PASSWORD_DEFAULT);

        // update ke tabel users (username & password)
        $sql_users = "UPDATE users 
                      SET username='$nis', password='$hashed' 
                      WHERE id_user=$id_user";

        // update ke tabel siswa (nis)
        $sql_siswa = "UPDATE siswa 
                      SET nis='$nis' 
                      WHERE id_siswa=(SELECT id_siswa FROM users WHERE id_user=$id_user)";

        if (mysqli_query($koneksi, $sql_users) && mysqli_query($koneksi, $sql_siswa)) {
            $msg = "NIS, Username, dan Password siswa berhasil diperbarui.";
        } else {
            $msg = "Gagal memperbarui NIS.";
        }
    }
}



// --- Proses Hapus User ---
if (isset($_GET['hapus'])) {
    $id_user = intval($_GET['hapus']);
    $cek = mysqli_query($koneksi, "SELECT role FROM users WHERE id_user=$id_user");
    $user = mysqli_fetch_assoc($cek);

    if ($user && strtolower($user['role']) != 'siswa') {
        mysqli_query($koneksi, "DELETE FROM users WHERE id_user=$id_user");
        $msg = "User berhasil dihapus.";
    } else {
        $msg = "User siswa tidak bisa dihapus di sini.";
    }
}


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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

        /* Background gradasi biru muda + putih dengan animasi */
        background: linear-gradient(120deg, #dff6ff, #ffffff, #cdefff, #e6f7ff);
        background-size: 300% 300%;
        animation: gradientShift 12s ease infinite;
    }

    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .container {
    background: #ffffffcc;   /* putih transparan */
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 100% !important;
    margin: auto;
    }

    .table-responsive {
        width: 100%;
    }

    h3 {
        text-align: center;
        color: #66b3ff;  
        font-weight: 700;
        margin-bottom: 25px;
    }

    form.row {
        justify-content: center;
        text-align: center;
    }

    table {
        width: 100% !important;
        border-collapse: collapse;
    }

    /* Header tabel biru muda */
    table thead, 
    table thead tr, 
    table thead th {
        background-color: #66b3ff !important;
        color: white !important;
        text-align: center;
    }

    table tbody tr:hover {
        background-color: #f0f8ff;
    }

    /* Tombol */
    .btn-primary { background-color: #3399ff; border: none; }
    .btn-primary:hover { background-color: #0073e6; }

    .btn-warning { background-color: #ffcc00; border: none; color: #333; }
    .btn-warning:hover { background-color: #e6b800; }

    .btn-danger { background-color: #ff4d4d; border: none; }
    .btn-danger:hover { background-color: #e60000; }

    .btn-info { background-color: #33cccc; border: none; color: white; }
    .btn-info:hover { background-color: #009999; }
</style>


</head>
<body>
<div class="container mt-4">
    <h3>Kelola Users</h3>

    <?php if (!empty($msg)): ?>
        <div class="alert alert-info"><?= $msg ?></div>
    <?php endif; ?>

    <!-- Form Pencarian -->
    <form method="get" class="row g-2 mb-3">
        <input type="hidden" name="page" value="kelola_user"> <!-- biar tidak balik ke dashboard -->
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" 
                   placeholder="Cari nama..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Cari</button>
        </div>
        <div class="col-md-2">
            <a href="index.php?page=kelola_user" class="btn btn-secondary w-100">Reset</a>
        </div>
    </form>

    <!-- Tabel Users -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
        <thead class="custom-header">
                <tr>
                    <th>No</th>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php 
            $no = $offset + 1;
            if (mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)) { ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td>
                            <?= htmlspecialchars(strtolower($row['role']) == 'siswa' ? $row['nama_siswa'] : $row['nama_lengkap']) ?>
                        </td>
                        <td><?= $row['role'] ?></td>
                        <td>
                            <?php if ($row['status'] == 'aktif'): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                        <?php if (strtolower($row['role']) != 'siswa'): ?>
                                <!-- Tombol Edit Password -->
                                <button class="btn btn-sm btn-warning" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editModal<?= $row['id_user'] ?>">
                                    Edit Password
                                </button>
                                <!-- Tombol Hapus -->
                                <a href="index.php?page=kelola_user&hapus=<?= $row['id_user'] ?>" 
                                class="btn btn-sm btn-danger"
                                onclick="return confirm('Yakin hapus user ini?')">Hapus</a>
                            <?php else: ?>
                                <!-- Tombol Edit NIS -->
                                <button class="btn btn-sm btn-info" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editNisModal<?= $row['id_user'] ?>">
                                    Edit NIS
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Modal Edit NIS -->
                    <div class="modal fade" id="editNisModal<?= $row['id_user'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                        <form method="post">
                            <div class="modal-header">
                            <h5 class="modal-title">Edit NIS - <?= htmlspecialchars($row['nama_siswa']) ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                            <input type="hidden" name="id_user" value="<?= $row['id_user'] ?>">
                            <div class="mb-3">
                                <label>NIS Baru</label>
                                <input type="text" name="nis" class="form-control" 
                                value="<?= htmlspecialchars($row['nis'] ?? '') ?>" required>

                            </div>
                            </div>
                            <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="update_nis" class="btn btn-primary">Simpan</button>
                            </div>
                        </form>
                        </div>
                    </div>
                    </div>


                    <!-- Modal Edit Password -->
                    <div class="modal fade" id="editModal<?= $row['id_user'] ?>" tabindex="-1">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form method="post">
                            <div class="modal-header">
                              <h5 class="modal-title">Edit Password - <?= htmlspecialchars($row['username']) ?></h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                              <input type="hidden" name="id_user" value="<?= $row['id_user'] ?>">
                              <div class="mb-3">
                                <label>Password Baru</label>
                                <input type="password" name="password" class="form-control" required>
                              </div>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                              <button type="submit" name="update_password" class="btn btn-primary">Simpan</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>
                <?php } 
            } else { ?>
                <tr>
                    <td colspan="6" class="text-center">Tidak ada data user</td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        <!-- Pagination -->
        <nav>
        <ul class="pagination justify-content-center">
            <!-- Tombol Prev -->
            <li class="page-item <?= ($halaman <= 1) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=kelola_user&halaman=<?= $halaman-1; ?>&search=<?= $search ?>">Prev</a>
            </li>

            <!-- Nomor Halaman -->
            <?php for($i = 1; $i <= $total_halaman; $i++): ?>
            <li class="page-item <?= ($i == $halaman) ? 'active' : '' ?>">
                <a class="page-link" href="?page=kelola_user&halaman=<?= $i; ?>&search=<?= $search ?>">
                <?= $i; ?>
                </a>
            </li>
            <?php endfor; ?>

            <!-- Tombol Next -->
            <li class="page-item <?= ($halaman >= $total_halaman) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=kelola_user&halaman=<?= $halaman+1; ?>&search=<?= $search ?>">Next</a>
            </li>
        </ul>
        </nav>

    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
