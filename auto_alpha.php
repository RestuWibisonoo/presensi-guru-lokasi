<?php
include 'koneksi.php';

// Sinkronkan Timezone
$q_set = mysqli_query($koneksi, "SELECT zona_waktu FROM pengaturan LIMIT 1");
$s = mysqli_fetch_assoc($q_set);
date_default_timezone_set($s['zona_waktu'] ?? 'Asia/Jakarta');

$waktu_sekarang = date('H:i:s');
$hari_list = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];

// Jalankan pengecekan untuk 3 hari terakhir (agar tidak ada yang terlewat jika server mati)
for ($i = 0; $i <= 3; $i++) {
    $tgl_cek = date('Y-m-d', strtotime("-$i days"));
    $hari_cek = $hari_list[date('l', strtotime($tgl_cek))];

    // Ambil jadwal pada hari tersebut
    // Jika mengecek hari ini ($i=0), hanya ambil yang jam_selesai sudah lewat
    $sql_jadwal = "SELECT id_jadwal FROM jadwal WHERE hari = '$hari_cek'";
    if ($i == 0) {
        $sql_jadwal .= " AND jam_selesai < '$waktu_sekarang'";
    }

    $query_jadwal = mysqli_query($koneksi, $sql_jadwal);

    while ($j = mysqli_fetch_assoc($query_jadwal)) {
        $id_jadwal = $j['id_jadwal'];
        
        // Cek apakah sudah ada catatan absensi (Hadir/Telat/Izin/Alpha/dll)
        $cek_absen = mysqli_query($koneksi, "SELECT id_absensi FROM absensi 
                                             WHERE id_jadwal = '$id_jadwal' 
                                             AND tanggal = '$tgl_cek'");
        
        if (mysqli_num_rows($cek_absen) == 0) {
            // Masukkan data Alpha secara fisik ke database
            mysqli_query($koneksi, "INSERT INTO absensi (id_jadwal, tanggal, waktu_scan, status, lokasi_valid) 
                                    VALUES ('$id_jadwal', '$tgl_cek', '00:00:00', 'Alpha', 'no_gps')");
        }
    }
}
echo "LOG: Auto-Alpha Sync Success.";
?>