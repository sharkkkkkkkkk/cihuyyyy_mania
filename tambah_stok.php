<?php
include 'koneksi.php';
cekLogin();

// Cegah akses jika admin sedang mode read-only
if (isReadOnly()) {
    die("Akses ditolak: Mode Read-Only tidak bisa mengubah data.");
}

$user_id = getUserId();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_siklus = $_POST['id_siklus'];
    $tanggal = $_POST['tanggal'];
    $jenis = $_POST['jenis']; // 'pakan' atau 'obat'
    $nama = mysqli_real_escape_string($conn, $_POST['nama_item']);
    $jumlah_input = (float) $_POST['jumlah'];
    $unit = $_POST['unit']; // 'kg' atau 'sak'
    
    // KONVERSI: Jika unit SAK, konversi ke KG (1 SAK = 50 KG)
    if ($unit == 'sak') {
        $jumlah_kg = $jumlah_input * 50;  // Convert SAK to KG
    } else {
        $jumlah_kg = $jumlah_input;  // Sudah dalam KG
    }

    // Simpan dalam KG ke database
    $query = "INSERT INTO stok_masuk (user_id, id_siklus, tanggal, jenis, nama_item, jumlah) 
              VALUES ('$user_id', '$id_siklus', '$tanggal', '$jenis', '$nama', '$jumlah_kg')";

    if (mysqli_query($conn, $query)) {
        $message = "Stok berhasil ditambahkan: ";
        if ($unit == 'sak') {
            $message .= "$jumlah_input SAK ($jumlah_kg KG)";
        } else {
            $message .= "$jumlah_kg KG";
        }
        echo "<script>alert('$message'); window.location='index.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>