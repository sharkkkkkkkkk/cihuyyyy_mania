<?php
require 'koneksi.php';
cekLogin();

// Hanya Admin yang boleh akses
if (!isAdmin()) {
    die("Access Denied: Admin only!");
}

if (!isset($_GET['id'])) {
    header("Location: admin.php");
    exit;
}

$user_id_to_delete = (int)$_GET['id'];

// Ambil info user yang akan dihapus
$q_user = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id_to_delete' AND role='user'");
$user = mysqli_fetch_assoc($q_user);

if (!$user) {
    die("User tidak ditemukan atau tidak bisa dihapus!");
}

// Mulai transaction untuk data integrity
mysqli_begin_transaction($conn);

try {
    // 1. Hapus data rekapan_harian (input harian)
    mysqli_query($conn, "DELETE FROM rekapan_harian WHERE user_id='$user_id_to_delete'");
    
    // 2. Hapus data penjualan
    mysqli_query($conn, "DELETE FROM penjualan WHERE user_id='$user_id_to_delete'");
    
    // 3. Hapus data stok_masuk
    mysqli_query($conn, "DELETE FROM stok_masuk WHERE user_id='$user_id_to_delete'");
    
    // 4. Hapus data siklus
    mysqli_query($conn, "DELETE FROM siklus WHERE user_id='$user_id_to_delete'");
    
    // 5. Hapus user itu sendiri
    mysqli_query($conn, "DELETE FROM users WHERE id='$user_id_to_delete'");
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Redirect dengan sukses message
    $_SESSION['admin_success'] = "User '" . htmlspecialchars($user['nama_lengkap']) . "' dan semua datanya berhasil dihapus!";
    header("Location: admin.php");
    exit;
    
} catch (Exception $e) {
    // Rollback jika ada error
    mysqli_rollback($conn);
    die("ERROR: Gagal menghapus user - " . $e->getMessage());
}
?>
