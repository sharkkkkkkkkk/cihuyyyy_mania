<?php
/**
 * DATABASE SETUP CHECKER
 * Script untuk cek apakah database sudah terbuat dan terkoneksi dengan benar
 */

$host = "localhost";
$user = "root";
$pass = "";
$db   = "saas_ayam";

// Test koneksi tanpa database dulu
$conn_test = @mysqli_connect($host, $user, $pass);

if (!$conn_test) {
    die("❌ Koneksi ke MySQL gagal: " . mysqli_connect_error());
}

echo "✅ Koneksi ke MySQL berhasil!<br><br>";

// Cek apakah database sudah ada
$db_check = mysqli_query($conn_test, "SHOW DATABASES LIKE '$db'");

if (mysqli_num_rows($db_check) == 0) {
    echo "⚠️ Database <strong>'$db'</strong> belum ada.<br>";
    echo "💡 Membuat database...<br>";
    
    if (mysqli_query($conn_test, "CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
        echo "✅ Database <strong>'$db'</strong> berhasil dibuat!<br><br>";
    } else {
        die("❌ Gagal membuat database: " . mysqli_error($conn_test));
    }
} else {
    echo "✅ Database <strong>'$db'</strong> sudah ada.<br><br>";
}

mysqli_close($conn_test);

// Test koneksi ke database
$conn = @mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("❌ Koneksi ke database '$db' gagal: " . mysqli_connect_error());
}

echo "✅ Koneksi ke database <strong>'$db'</strong> berhasil!<br><br>";

// Cek apakah tabel users sudah ada
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");

if (mysqli_num_rows($table_check) == 0) {
    echo "⚠️ Tabel 'users' belum ada.<br>";
    echo "💡 <strong>LANGKAH BERIKUTNYA:</strong><br>";
    echo "1. Buka phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a><br>";
    echo "2. Pilih database '<strong>$db</strong>' di sidebar kiri<br>";
    echo "3. Klik tab 'Import'<br>";
    echo "4. Upload file <strong>db_ayam1.sql</strong><br>";
    echo "5. Klik 'Go' / 'Kirim'<br><br>";
} else {
    echo "✅ Tabel 'users' sudah ada.<br>";
    
    // Cek apakah ada user admin
    $admin_check = mysqli_query($conn, "SELECT * FROM users WHERE role='admin' LIMIT 1");
    
    if (mysqli_num_rows($admin_check) > 0) {
        $admin = mysqli_fetch_assoc($admin_check);
        echo "✅ User Admin ditemukan: <strong>{$admin['username']}</strong><br><br>";
        
        echo "<div style='background:#d4edda;padding:15px;border-radius:5px;border-left:5px solid #28a745'>";
        echo "<h3 style='color:#155724;margin:0 0 10px 0'>🎉 SETUP SELESAI!</h3>";
        echo "<p style='margin:0;color:#155724'>Aplikasi siap digunakan. Silakan login:</p>";
        echo "<a href='login.php' style='display:inline-block;margin-top:10px;padding:10px 20px;background:#28a745;color:white;text-decoration:none;border-radius:5px;font-weight:bold'>LOGIN SEKARANG</a>";
        echo "</div>";
    } else {
        echo "⚠️ User Admin tidak ditemukan. Import ulang file SQL.<br>";
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup Checker</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; padding: 40px; max-width: 800px; margin: 0 auto; background: #f5f5f5; }
        h2 { color: #333; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <h2>🔧 Database Setup Checker</h2>
    <hr>
</body>
</html>
