<?php
require 'koneksi.php';
cekLogin();

// Hanya Admin yang boleh akses halaman ini
if (!isAdmin()) {
    header("Location: index.php");
    exit;
}

// Proses Tambah User Baru
if (isset($_POST['tambah_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    
    $q = "INSERT INTO users (username, password, role, status, nama_lengkap) 
          VALUES ('$username', '$password', 'user', 'aktif', '$nama')";
    
    if (mysqli_query($conn, $q)) {
        $success = "User baru berhasil ditambahkan!";
    } else {
        $error = "Gagal menambahkan user: " . mysqli_error($conn);
    }
}

// Proses Update Status User (Aktifkan/Nonaktifkan)
if (isset($_GET['toggle_status'])) {
    $user_id = (int)$_GET['toggle_status'];
    $new_status = $_GET['status'];
    
    mysqli_query($conn, "UPDATE users SET status='$new_status' WHERE id='$user_id'");
    header("Location: admin.php");
    exit;
}

// Proses "View As" (Mode Intip Data Klien)
if (isset($_GET['view_as'])) {
    $_SESSION['view_as_user_id'] = (int)$_GET['view_as'];
    header("Location: index.php");
    exit;
}

// Check success message dari session (after delete user)
if (isset($_SESSION['admin_success'])) {
    $success = $_SESSION['admin_success'];
    unset($_SESSION['admin_success']);
}

// Ambil Semua User (kecuali admin sendiri)
$users = mysqli_query($conn, "SELECT * FROM users WHERE role='user' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - AyamPintar SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; padding-bottom: 50px; }
        .navbar-custom {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .navbar-custom h4 { margin: 0; font-weight: 800; }
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .user-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 5px solid #0d6efd;
        }
        .user-card.nonaktif { border-left-color: #dc3545; opacity: 0.6; }
        .btn-view { background: linear-gradient(135deg, #6610f2, #520dc2); border: none; color: white; }
        .btn-view:hover { background: linear-gradient(135deg, #520dc2, #3d0a94); color: white; }
    </style>
</head>
<body>

<div class="navbar-custom">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4><i class="fas fa-shield-alt me-2"></i> Super Admin Panel</h4>
                <small>Selamat datang, <?= getNamaUser($_SESSION['user_id']) ?></small>
            </div>
            <a href="logout.php" class="btn btn-light btn-sm rounded-pill"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>
</div>

<div class="container mt-4">
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i> <?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h5 class="text-primary fw-bold mb-3"><i class="fas fa-user-plus me-2"></i> Tambah User Baru</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" placeholder="Nama Lengkap" required>
                    </div>
                    <button type="submit" name="tambah_user" class="btn btn-primary w-100 fw-bold">
                        <i class="fas fa-save me-2"></i> TAMBAH USER
                    </button>
                </form>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card card-custom p-4">
                <h5 class="text-primary fw-bold mb-3"><i class="fas fa-users me-2"></i> Daftar User Terdaftar</h5>
                
                <?php if (mysqli_num_rows($users) > 0): ?>
                    <?php while($u = mysqli_fetch_assoc($users)): ?>
                        <div class="user-card <?= $u['status'] == 'nonaktif' ? 'nonaktif' : '' ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($u['nama_lengkap']) ?></h6>
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i> <?= $u['username'] ?> &nbsp;|&nbsp;
                                        <i class="fas fa-calendar me-1"></i> <?= date('d M Y', strtotime($u['created_at'])) ?>
                                    </small>
                                    <br>
                                    <span class="badge <?= $u['status'] == 'aktif' ? 'bg-success' : 'bg-danger' ?> mt-2">
                                        <?= strtoupper($u['status']) ?>
                                    </span>
                                </div>
                                <div class="d-flex gap-2">
                                    <!-- Tombol View As (Mode Intip) -->
                                    <a href="?view_as=<?= $u['id'] ?>" class="btn btn-view btn-sm">
                                        <i class="fas fa-eye me-1"></i> Lihat Data
                                    </a>
                                    
                                    <!-- Toggle Status -->
                                    <?php if ($u['status'] == 'aktif'): ?>
                                        <a href="?toggle_status=<?= $u['id'] ?>&status=nonaktif" class="btn btn-danger btn-sm" onclick="return confirm('Nonaktifkan user ini?')">
                                            <i class="fas fa-ban"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="?toggle_status=<?= $u['id'] ?>&status=aktif" class="btn btn-success btn-sm" onclick="return confirm('Aktifkan user ini?')">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <!-- Tombol Hapus User -->
                                    <a href="hapus_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('⚠️ PERINGATAN!\n\nHapus user ini akan menghapus SEMUA data:\n- Siklus\n- Input harian\n- Penjualan\n- Stok\n\nYakin ingin menghapus user: <?= htmlspecialchars($u['nama_lengkap']) ?>?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-users fa-3x mb-3"></i>
                        <p>Belum ada user terdaftar. Tambahkan user pertama Anda!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="card card-custom p-4 mt-4">
        <h5 class="text-info fw-bold mb-3"><i class="fas fa-info-circle me-2"></i> Panduan Penggunaan</h5>
        <ol>
            <li><strong>Tambah User Baru:</strong> Isi form di sebelah kiri untuk membuat akun klien baru.</li>
            <li><strong>Lihat Data (View As):</strong> Klik tombol <span class="badge bg-purple">Lihat Data</span> untuk masuk ke dashboard klien dan melihat semua data mereka. Anda tidak bisa mengubah data dalam mode ini.</li>
            <li><strong>Aktifkan/Nonaktifkan:</strong> Gunakan tombol hijau (✓) atau merah (✗) untuk mengaktifkan atau menonaktifkan akses user.</li>
            <li><strong>Hapus User:</strong> Klik tombol🗑️ untuk menghapus user dan SEMUA datanya secara permanent. Tidak bisa di-undo!</li>
            <li><strong>Keluar dari Mode Intip:</strong> Saat sudah masuk ke dashboard klien, klik tombol "Kembali ke Admin Panel" di navbar.</li>
        </ol>
    </div>
    
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
