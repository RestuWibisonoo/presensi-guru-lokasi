<?php
// Mencegah output teks sebelum JSON
ob_start();
header('Content-Type: application/json');

// 1. Koneksi & Session
include 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. SET TIMEZONE & TANGGAL (PENTING!)
$q_set = mysqli_query($koneksi, "SELECT zona_waktu FROM pengaturan LIMIT 1");
$s = mysqli_fetch_assoc($q_set);
$tz = ($s && !empty($s['zona_waktu'])) ? $s['zona_waktu'] : 'Asia/Jakarta';
date_default_timezone_set($tz);

$tgl_skrg = date('Y-m-d'); // Gunakan variabel ini, jangan CURDATE()
$jam_skrg = date('H:i:s');
$hari_list = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$hari_ini  = $hari_list[date('w')];

// 3. VALIDASI SESI & ROLE
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['status' => 'error', 'pesan' => 'Sesi habis atau akses ditolak.']);
    exit();
}

// 4. TANGKAP DATA
$id_guru    = $_SESSION['id'];
$kode_qr    = mysqli_real_escape_string($koneksi, $_POST['kode_qr'] ?? '');
$latitude   = $_POST['latitude'] ?? null;
$longitude  = $_POST['longitude'] ?? null;

if (empty($kode_qr)) {
    echo json_encode(['status' => 'error', 'pesan' => 'QR Code tidak terbaca.']);
    exit();
}

// 5. CARI RUANGAN
$query_ruangan = "SELECT * FROM ruangan WHERE kode_qr = '$kode_qr' LIMIT 1";
$res_ruangan   = mysqli_query($koneksi, $query_ruangan);
if (mysqli_num_rows($res_ruangan) == 0) {
    echo json_encode(['status' => 'error', 'pesan' => '❌ Ruangan tidak terdaftar.']);
    exit();
}
$ruangan = mysqli_fetch_assoc($res_ruangan);
$id_ruangan = $ruangan['id_ruangan'];

// 6. VALIDASI GPS
$lokasi_valid = 'no_gps';
$jarak_meter = null;
if ($latitude && $longitude) {
    $q_lokasi = "SELECT * FROM lokasi_ruangan WHERE id_ruangan = $id_ruangan AND status = 'active' LIMIT 1";
    $res_lokasi = mysqli_query($koneksi, $q_lokasi);
    if (mysqli_num_rows($res_lokasi) > 0) {
        $lok_target = mysqli_fetch_assoc($res_lokasi);
        $jarak = calculateDistance($latitude, $longitude, $lok_target['latitude'], $lok_target['longitude']);
        $jarak_meter = round($jarak, 2);
        if ($jarak <= $lok_target['radius_meter']) {
            $lokasi_valid = 'valid';
        } else {
            echo json_encode(['status' => 'error', 'pesan' => "❌ Luar Radius! Jarak: {$jarak_meter}m (Maks: {$lok_target['radius_meter']}m)"]);
            exit();
        }
    }
}

// 7. CEK JADWAL (Menggunakan jam dan hari dari PHP)
$query_jadwal = "SELECT * FROM jadwal 
                 WHERE id_guru = $id_guru 
                 AND hari = '$hari_ini' 
                 AND jam_mulai <= '$jam_skrg' 
                 AND jam_selesai >= '$jam_skrg' 
                 AND id_ruangan = $id_ruangan 
                 LIMIT 1";
$res_jadwal = mysqli_query($koneksi, $query_jadwal);

if (mysqli_num_rows($res_jadwal) == 0) {
    echo json_encode(['status' => 'error', 'pesan' => "❌ Tidak ada jadwal di {$ruangan['nama_ruangan']} saat ini ($jam_skrg)."]);
    exit();
}
$jadwal = mysqli_fetch_assoc($res_jadwal);
$id_jadwal = $jadwal['id_jadwal'];

// 8. CEK DOUBLE ABSEN (Gunakan $tgl_skrg)
$q_cek = "SELECT id_absensi FROM absensi WHERE id_jadwal = $id_jadwal AND tanggal = '$tgl_skrg' LIMIT 1";
if (mysqli_num_rows(mysqli_query($koneksi, $q_cek)) > 0) {
    echo json_encode(['status' => 'error', 'pesan' => '❌ Anda sudah absen di sesi ini hari ini.']);
    exit();
}

// 9. STATUS HADIR/TELAT
$selisih = (strtotime($jam_skrg) - strtotime($jadwal['jam_mulai'])) / 60;
$status = ($selisih > 15) ? 'Telat' : 'Hadir';

// 10. SIMPAN (Gunakan $tgl_skrg)
$sql_ins = "INSERT INTO absensi (id_jadwal, tanggal, waktu_scan, status, latitude, longitude, jarak_meter, lokasi_valid) 
            VALUES ($id_jadwal, '$tgl_skrg', '$jam_skrg', '$status', 
            ".($latitude ? "'$latitude'" : "NULL").", 
            ".($longitude ? "'$longitude'" : "NULL").", 
            ".($jarak_meter ? "'$jarak_meter'" : "NULL").", 
            '$lokasi_valid')";

if (mysqli_query($koneksi, $sql_ins)) {
    echo json_encode([
        'status' => 'success', 
        'pesan' => "✅ Absensi Berhasil!<br>Status: $status" . ($status == 'Telat' ? " (".round($selisih)." mnt)" : "")
    ]);
} else {
    echo json_encode(['status' => 'error', 'pesan' => 'Gagal DB: ' . mysqli_error($koneksi)]);
}

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $r = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    return $r * (2 * atan2(sqrt($a), sqrt(1-$a)));
}
ob_end_flush();