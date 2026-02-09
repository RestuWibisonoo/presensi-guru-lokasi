<?php
// WAJIB ADA DI PALING ATAS
define('ACCESS_FROM_ROUTER', true);

// Ambil variabel 'page' dari .htaccess
$page = $_GET['page'] ?? 'dashboard';

// Bersihkan URL dari karakter aneh
$page = str_replace('.php', '', $page);

// Daftar rute yang diperbolehkan (Whitelist)
// Format: 'nama_url' => 'nama_file_asli.php'
$routes = [
    'dashboard'   => 'dashboard.php',
    'rekap'       => 'rekap.php',
    'pengaturan'  => 'pengaturan.php',
    'users'       => 'users.php',
    'jadwal'      => 'jadwal.php',
    'ruangan'     => 'ruangan.php',
    'lokasi'      => 'lokasi_ruangan.php',
    'login'       => 'login.php',
    'logout'      => 'logout.php',
    'piket'       => 'index.php' // Monitoring piket
];

// Cek apakah halaman yang diminta ada di daftar
if (array_key_exists($page, $routes)) {
    include $routes[$page];
} else {
    // Jika tidak ada, tampilkan halaman 404 sederhana
    echo "<h1 style='text-align:center; margin-top:100px;'>404 - Halaman Tidak Ditemukan</h1>";
    echo "<p style='text-align:center;'><a href='dashboard'>Kembali ke Dashboard</a></p>";
}
?>