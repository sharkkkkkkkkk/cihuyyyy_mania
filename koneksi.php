<?php
// Start session hanya jika belum ada session aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "whsfynns_kontol"; // Default user XAMPP
$pass = "2~2pXsdoLpnZPYf8";     // Default password XAMPP (kosong)
$db   = "whsfynns_ayamm_ternakk";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// ============================================
// FUNGSI MULTI-TENANT & SECURITY
// ============================================

/**
 * Fungsi cekLogin: Memastikan user sudah login dan statusnya aktif
 * Redirect ke login.php jika belum login
 */
function cekLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
    
    global $conn;
    $user_id = $_SESSION['user_id'];
    
    // Cek status user (harus aktif)
    $q = mysqli_query($conn, "SELECT status FROM users WHERE id='$user_id' LIMIT 1");
    $u = mysqli_fetch_assoc($q);
    
    if (!$u || $u['status'] != 'aktif') {
        session_destroy();
        header("Location: login.php?error=nonaktif");
        exit;
    }
}

/**
 * Fungsi getUserId: Mengembalikan user_id yang sedang aktif
 * - Jika user biasa login, return ID mereka
 * - Jika Admin sedang "View As" klien, return ID klien yang sedang dilihat
 */
function getUserId() {
    // Mode "View As" (Admin sedang mengintip data klien)
    if (isset($_SESSION['view_as_user_id'])) {
        return $_SESSION['view_as_user_id'];
    }
    
    // Mode normal (user login biasa)
    return $_SESSION['user_id'] ?? 0;
}

/**
 * Fungsi isReadOnly: Return TRUE jika Admin sedang melihat data klien (mode intip)
 * Jika TRUE, semua tombol Input/Edit/Hapus akan disembunyikan
 */
function isReadOnly() {
    return isset($_SESSION['view_as_user_id']);
}

/**
 * Fungsi isAdmin: Cek apakah user yang login adalah Super Admin
 */
function isAdmin() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return false;
    
    $user_id = $_SESSION['user_id'];
    $q = mysqli_query($conn, "SELECT role FROM users WHERE id='$user_id' LIMIT 1");
    $u = mysqli_fetch_assoc($q);
    
    return ($u && $u['role'] == 'admin');
}

/**
 * Fungsi getNamaUser: Ambil nama lengkap user untuk ditampilkan
 */
function getNamaUser($user_id = null) {
    global $conn;
    if ($user_id === null) $user_id = getUserId();
    
    $q = mysqli_query($conn, "SELECT nama_lengkap, username FROM users WHERE id='$user_id' LIMIT 1");
    $u = mysqli_fetch_assoc($q);
    
    return $u ? ($u['nama_lengkap'] ?: $u['username']) : 'User';
}

// ============================================
// FUNGSI RUMUS PERFORMA (FCR & IP) - TETAP SAMA
// ============================================

function hitungPerforma($pop_awal, $tot_mati, $tot_pakan, $bw, $umur) {
    $hidup = $pop_awal - $tot_mati;
    $total_daging = $hidup * $bw;
    
    // FCR = Pakan / Daging
    $fcr = ($total_daging > 0) ? ($tot_pakan / $total_daging) : 0;
    
    // IP = (Daya Hidup % * BW * 100) / (FCR * Umur)
    $ip = 0;
    if ($fcr > 0 && $umur > 0) {
        $daya_hidup_persen = ($hidup / $pop_awal) * 100;
        $ip = ($daya_hidup_persen * $bw * 100) / ($fcr * $umur);
    }

    return [
        'hidup' => $hidup,
        'fcr' => number_format($fcr, 3),
        'ip' => number_format($ip, 0)
    ];
}
?>