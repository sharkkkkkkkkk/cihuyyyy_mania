<?php
include 'koneksi.php';
cekLogin();

// Cegah akses jika admin sedang mode read-only
if (isReadOnly()) {
    die("Akses ditolak: Mode Read-Only tidak bisa mengubah data.");
}

$user_id = getUserId();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kandang = mysqli_real_escape_string($conn, $_POST['kandang']);
    $tgl = $_POST['tgl_mulai'];
    $pop = (int) $_POST['populasi'];
    $pakan = (float) $_POST['stok_pakan'];

    // Konversi jika input dalam satuan Sak
    if (isset($_POST['satuan_pakan']) && $_POST['satuan_pakan'] == 'sak') {
        $pakan = $pakan * 50;
    }

    // Insert dengan user_id
    $q = "INSERT INTO siklus (user_id, nama_kandang, tanggal_mulai, populasi_awal, stok_pakan_awal, status) 
          VALUES ('$user_id', '$kandang', '$tgl', '$pop', '$pakan', 'aktif')";
          
    if (mysqli_query($conn, $q)) {
        header("Location: index.php");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>