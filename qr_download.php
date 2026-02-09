<?php
include 'koneksi.php';
include 'phpqrcode/qrlib.php';  // pastikan path benar

if (!isset($_GET['kode'])) {
    die("Kode QR tidak ditemukan.");
}

$kode = $_GET['kode'];

// Folder temporary
$tmpDir = "temp_qr/";
if (!file_exists($tmpDir)) {
    mkdir($tmpDir, 0777, true);
}

$filename = $tmpDir . $kode . ".png";

// Generate QR ke file
QRcode::png($kode, $filename, QR_ECLEVEL_L, 5);

// Pastikan file ada
if (!file_exists($filename)) {
    die("Gagal membuat QR.");
}

// Header download
header('Content-Description: File Transfer');
header('Content-Type: image/png');
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($filename));
readfile($filename);

// Hapus file setelah dikirim
unlink($filename);
exit;
