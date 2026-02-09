<?php
session_start();

// Cek otorisasi (pastikan hanya user yang login yang bisa mengakses)
if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit();
}

// Ambil parameter tujuan dari URL
$tujuan = $_GET['to'] ?? 'index.php';

// Sanitasi dan mapping tujuan untuk keamanan
$target_map = [
    'dashboard' => 'index.php',
    'users' => 'users.php',
    'ruangan' => 'ruangan.php',
    'jadwal' => 'jadwal.php',
    'rekap' => 'rekap.php',
    'logout' => 'logout.php'
];

// Tentukan URL tujuan akhir
$final_url = $target_map[$tujuan] ?? 'index.php'; // Default ke index.php jika tidak dikenali

// Lakukan pengalihan
header('Location: ' . $final_url);
exit();
?>