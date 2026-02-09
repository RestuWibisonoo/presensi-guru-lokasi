<?php
// debug_guru.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>Debug Mode - Cek Error Login Guru</h2>";

// Cek session
session_start();
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . "<br>";

// Cek koneksi database
include 'koneksi.php';
echo "Koneksi Database: " . ($koneksi ? "SUKSES" : "GAGAL") . "<br>";

// Test query guru
$test_query = "SELECT * FROM users WHERE role = 'guru' LIMIT 1";
$result = mysqli_query($koneksi, $test_query);
echo "Query Test Guru: " . ($result ? "SUKSES" : "GAGAL: " . mysqli_error($koneksi)) . "<br>";

// Cek struktur tabel
echo "<h3>Struktur Tabel users:</h3>";
$structure = mysqli_query($koneksi, "DESCRIBE users");
while($row = mysqli_fetch_assoc($structure)) {
    echo "{$row['Field']} - {$row['Type']}<br>";
}

// Test login manual
echo "<h3>Test Login Manual:</h3>";
$test_username = "budi";
$test_password = md5("budi123"); // Ganti dengan password asli

$query = "SELECT * FROM users WHERE username='$test_username' AND password='$test_password'";
$test = mysqli_query($koneksi, $query);
echo "Login Test: " . (mysqli_num_rows($test) > 0 ? "SUKSES" : "GAGAL") . "<br>";

// Cek file permission
echo "<h3>Permission File:</h3>";
$files = ['koneksi.php', 'autentikasi.php', 'scan.php'];
foreach($files as $file) {
    echo "$file: " . (file_exists($file) ? "ADA" : "TIDAK ADA") . "<br>";
}

// Cek PHP version
echo "<h3>PHP Info:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Memory Limit: " . ini_get('memory_limit') . "<br>";
echo "Max Execution Time: " . ini_get('max_execution_time') . "<br>";

// Cek error log
echo "<h3>Error Log:</h3>";
echo "Error Log Path: " . ini_get('error_log') . "<br>";
if(file_exists('error_log')) {
    echo "File error_log ditemukan<br>";
    $log = file_get_contents('error_log', false, null, -500);
    echo "<pre>" . htmlspecialchars($log) . "</pre>";
}
?>