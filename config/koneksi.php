<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "aplikasi_penjualan";

$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Base URL project (selalu tersedia, tidak tergantung koneksi)
$base_url = "http://localhost/aplikasi-penjualan/";

// Set Global Timezone (WIB) agar waktu transaksi akurat
date_default_timezone_set('Asia/Jakarta');
mysqli_query($koneksi, "SET time_zone = '+07:00'");

// Pastikan session sudah start untuk menyimpan token CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security: Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Security: Helper fungsi untuk XSS (hindari injeksi HTML/JS)
function h($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>