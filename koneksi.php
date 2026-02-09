<?php

if (session_status() === PHP_SESSION_NONE) {
    // Hanya jalankan ini jika session BELUM dimulai
    ini_set('session.gc_maxlifetime', 3600);
    ini_set('session.cookie_lifetime', 3600);
}

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = ''; 
$db   = 'presensi_guru';

$koneksi = mysqli_connect($host, $user, $pass, $db);

mysqli_query($koneksi, "SET time_zone = '" . date('P') . "'");

if (!$koneksi) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}

// 1. AMBIL DATA PENGATURAN TERLEBIH DAHULU
$query_setting = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id = 1");
$setting = mysqli_fetch_assoc($query_setting);

// Set variabel global
$nama_sekolah = $setting['nama_sekolah'] ?? "Sekolah Default";
$logo_sekolah = $setting['logo'] ?? "logo.png";
$timezone     = $setting['zona_waktu'] ?? "Asia/Jakarta";

// 2. SET ZONA WAKTU PHP (Harus sebelum hitung offset)
date_default_timezone_set($timezone);

// 3. SEKARANG HITUNG OFFSET (Setelah PHP berada di zona waktu yang benar)
$now = new DateTime();
$mins = $now->getOffset() / 60;
$sgn = ($mins < 0 ? -1 : 1);
$mins = abs($mins);
$hrs = floor($mins / 60);
$mins -= $hrs * 60;
$offset = sprintf('%+03d:%02d', $hrs * $sgn, $mins);

// 4. SINKRONKAN WAKTU DATABASE DENGAN OFFSET YANG SUDAH BENAR
mysqli_query($koneksi, "SET time_zone='$offset'");
?>
