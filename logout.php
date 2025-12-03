<?php
require 'koneksi.php';

// Clear "View As" mode terlebih dahulu (jika admin sedang intip)
if (isset($_SESSION['view_as_user_id'])) {
    unset($_SESSION['view_as_user_id']);
    // Redirect kembali ke admin panel
    header("Location: admin.php");
    exit;
}

// Logout penuh
session_destroy();
header("Location: login.php");
exit;
?>
