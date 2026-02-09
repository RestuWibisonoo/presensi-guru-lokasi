<?php
// 1. Arahkan ke file library
$lib_path = dirname(__FILE__) . '/libs/SimpleXLSXGen.php';

if (file_exists($lib_path)) {
    require_once $lib_path;
} else {
    die("Error: File <b>SimpleXLSXGen.php</b> tidak ditemukan di folder <b>libs/</b>.");
}

// 2. Beritahu PHP untuk menggunakan Namespace Shuchkin
use Shuchkin\SimpleXLSXGen;

// 3. Siapkan data
$header = ['username', 'nama_lengkap', 'role', 'password'];
$contoh_data = ['guru_sample', 'Nama Guru Contoh', 'guru', '123456'];

$data = [$header, $contoh_data];

// 4. Proses download
try {
    // Sekarang panggil kelasnya (sudah dikenali karena baris 'use' di atas)
    SimpleXLSXGen::fromArray($data)->downloadAs('template_user_absensi.xlsx');
} catch (Exception $e) {
    echo "Terjadi kesalahan: " . $e->getMessage();
}
exit();