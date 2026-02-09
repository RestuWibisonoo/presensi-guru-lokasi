<?php
session_start();

$host = "localhost";
$user = "root";
$pass = ""; 
$db   = "guru"; // Sesuaikan dengan nama database Anda

$koneksi = mysqli_connect($host, $user, $pass, $db);
// Menyamakan waktu database dengan waktu PHP yang sudah kita set
$now = new DateTime();
$mins = $now->getOffset() / 60;
$sgn = ($mins < 0 ? -1 : 1);
$mins = abs($mins);
$hrs = floor($mins / 60);
$mins -= $hrs * 60;
$offset = sprintf('%+03d:%02d', $hrs * $sgn, $mins);

mysqli_query($koneksi, "SET time_zone='$offset'");

if (!$koneksi) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}

// AMBIL DATA PENGATURAN DARI DATABASE
$query_setting = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id = 1");
$setting = mysqli_fetch_assoc($query_setting);

// Set variabel global untuk digunakan di file lain
$nama_sekolah = $setting['nama_sekolah'] ?? "Sekolah Default";
$logo_sekolah = $setting['logo'] ?? "logo.png";
$timezone     = $setting['zona_waktu'] ?? "Asia/Jakarta";

// Set zona waktu sesuai pilihan di database
date_default_timezone_set($timezone);
?>