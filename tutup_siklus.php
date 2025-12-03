<?php
include 'koneksi.php';
cekLogin();

// Cegah akses jika admin sedang mode read-only
if (isReadOnly()) {
    die("Akses ditolak: Mode Read-Only tidak bisa mengubah data.");
}

$user_id = getUserId();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Update hanya jika siklus milik user yang login
    mysqli_query($conn, "UPDATE siklus SET status='selesai' WHERE id=$id AND user_id='$user_id'");
    header("Location: index.php");
}
?>