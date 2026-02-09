<?php
include 'koneksi.php';

// Tanggal & waktu sekarang
$tanggal = date('Y-m-d');
$waktu_sekarang = date('H:i:s');

// Konversi hari EN → ID
$hari_en = date('l');
$hari_map = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];
$hari = $hari_map[$hari_en];

// 1. Ambil semua jadwal hari ini
$qJadwal = mysqli_query($koneksi,"
    SELECT id_jadwal, jam_selesai
    FROM jadwal
    WHERE hari = '$hari'
");

while ($j = mysqli_fetch_assoc($qJadwal)) {

    $id_jadwal = $j['id_jadwal'];
    $jam_selesai = $j['jam_selesai'];

    // 2. Ketika waktu sudah mencapai jam_selesai → Alpha
    if ($waktu_sekarang < $jam_selesai) {
        continue;
    }

    // 3. Cek apakah absensi sudah ada
    $cek = mysqli_query($koneksi,"
        SELECT id_absensi
        FROM absensi
        WHERE id_jadwal = '$id_jadwal'
        AND tanggal = '$tanggal'
    ");

    // Jika belum tercatat → catat sebagai Alpha
    if (mysqli_num_rows($cek) == 0) {

        mysqli_query($koneksi,"
            INSERT INTO absensi (id_jadwal, tanggal, waktu_scan, status)
            VALUES ('$id_jadwal', '$tanggal', '$jam_selesai', 'Alpha')
        ");
    }
}

echo "AUTO ALPHA SUKSES DIJALANKAN";
?>
