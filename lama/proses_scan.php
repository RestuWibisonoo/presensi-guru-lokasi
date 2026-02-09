<?php
include 'koneksi.php';

// Cek session
if (!isset($_SESSION['id_user'])) {
    echo json_encode(['status' => 'error', 'pesan' => 'Sesi habis, silakan login ulang.']);
    exit();
}

// Cek role guru
if ($_SESSION['role'] !== 'guru') {
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak.']);
    exit();
}

$kode_qr = mysqli_real_escape_string($koneksi, $_POST['kode_qr'] ?? '');
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;

if (empty($kode_qr)) {
    echo json_encode(['status' => 'error', 'pesan' => 'QR Code tidak valid.']);
    exit();
}

// 1. Cari ruangan berdasarkan QR Code
$query_ruangan = "SELECT r.* FROM ruangan r WHERE r.kode_qr = '$kode_qr' LIMIT 1";
$result_ruangan = mysqli_query($koneksi, $query_ruangan);

if (mysqli_num_rows($result_ruangan) == 0) {
    echo json_encode(['status' => 'error', 'pesan' => 'QR Code tidak terdaftar.']);
    exit();
}

$ruangan = mysqli_fetch_assoc($result_ruangan);
$id_ruangan = $ruangan['id_ruangan'];
$nama_ruangan = $ruangan['nama_ruangan'];

// 2. VALIDASI LOKASI GPS (jika ada)
$lokasi_valid = 'no_gps';
$jarak_meter = null;
$lokasi_required = false;

if ($latitude && $longitude) {
    // Cek apakah ruangan punya lokasi terdaftar
    $query_lokasi = "SELECT * FROM lokasi_ruangan 
                     WHERE id_ruangan = $id_ruangan AND status = 'active' 
                     ORDER BY tanggal_dibuat DESC LIMIT 1";
    $result_lokasi = mysqli_query($koneksi, $query_lokasi);
    
    if (mysqli_num_rows($result_lokasi) > 0) {
        $lokasi_ruangan = mysqli_fetch_assoc($result_lokasi);
        $lokasi_required = true;
        
        // Hitung jarak
        $jarak = calculateDistance($latitude, $longitude, 
                                  $lokasi_ruangan['latitude'], 
                                  $lokasi_ruangan['longitude']);
        
        $jarak_meter = round($jarak, 2);
        
        // Cek dalam radius
        if ($jarak <= $lokasi_ruangan['radius_meter']) {
            $lokasi_valid = 'valid';
        } else {
            $lokasi_valid = 'invalid';
            echo json_encode([
                'status' => 'error', 
                'pesan' => '❌ Anda berada di luar radius!<br>' . 
                          'Jarak: ' . $jarak_meter . 'm (maks: ' . $lokasi_ruangan['radius_meter'] . 'm)<br>' .
                          '<small><a href="#" onclick="window.location.reload()">Coba Lagi</a> atau hubungi admin.</small>'
            ]);
            exit();
        }
    }
}

// 3. CEK JADWAL GURU
$id_guru = $_SESSION['id_user'];
$hari_ini = date('N'); // 1=Senin, 7=Minggu
$jam_sekarang = date('H:i:s');

$nama_hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$hari_indonesia = $nama_hari[$hari_ini % 7];

$query_jadwal = "SELECT j.* FROM jadwal j
                WHERE j.id_guru = $id_guru 
                AND j.hari = '$hari_indonesia'
                AND j.jam_mulai <= '$jam_sekarang'
                AND j.jam_selesai >= '$jam_sekarang'
                AND j.id_ruangan = $id_ruangan
                LIMIT 1";

$result_jadwal = mysqli_query($koneksi, $query_jadwal);

if (mysqli_num_rows($result_jadwal) == 0) {
    echo json_encode([
        'status' => 'error', 
        'pesan' => '❌ Tidak ada jadwal mengajar di ' . $nama_ruangan . ' pada jam ini.'
    ]);
    exit();
}

$jadwal = mysqli_fetch_assoc($result_jadwal);

// 4. CEK SUDAH ABSEN HARI INI DI JADWAL INI
$query_cek = "SELECT * FROM absensi 
              WHERE id_jadwal = {$jadwal['id_jadwal']} 
              AND tanggal = CURDATE() 
              LIMIT 1";

if (mysqli_num_rows(mysqli_query($koneksi, $query_cek)) > 0) {
    echo json_encode(['status' => 'error', 'pesan' => '❌ Anda sudah absen di ruangan ini hari ini.']);
    exit();
}

// 5. TENTUKAN STATUS (HADIR/TELAT)
$jam_mulai = strtotime($jadwal['jam_mulai']);
$jam_sekarang_time = strtotime($jam_sekarang);
$selisih = ($jam_sekarang_time - $jam_mulai) / 60; // dalam menit

if ($selisih > 15) { // Telat jika > 15 menit
    $status = 'Telat';
    $keterangan_telat = ' (Telat ' . round($selisih) . ' menit)';
} else {
    $status = 'Hadir';
    $keterangan_telat = '';
}

// 6. SIMPAN ABSENSI
$query_insert = "INSERT INTO absensi 
                 (id_jadwal, tanggal, waktu_scan, status, 
                  latitude, longitude, jarak_meter, lokasi_valid) 
                 VALUES (
                    {$jadwal['id_jadwal']},
                    CURDATE(),
                    '$jam_sekarang',
                    '$status',
                    " . ($latitude ? "'$latitude'" : "NULL") . ",
                    " . ($longitude ? "'$longitude'" : "NULL") . ",
                    " . ($jarak_meter ? "'$jarak_meter'" : "NULL") . ",
                    '$lokasi_valid'
                 )";

if (mysqli_query($koneksi, $query_insert)) {
    $pesan_sukses = "✅ Absensi berhasil!<br>";
    $pesan_sukses .= "Ruangan: <strong>" . $nama_ruangan . "</strong><br>";
    $pesan_sukses .= "Status: <strong>" . $status . $keterangan_telat . "</strong><br>";
    $pesan_sukses .= "Waktu: " . date('H:i:s') . "<br>";
    
    if ($lokasi_valid === 'valid') {
        $pesan_sukses .= "📍 Lokasi: <strong>Valid</strong> (" . $jarak_meter . "m dari ruangan)";
    } elseif ($lokasi_valid === 'invalid') {
        $pesan_sukses .= "📍 Lokasi: <strong>Tidak Valid</strong>";
    } else {
        $pesan_sukses .= "📍 Lokasi: <strong>Tanpa GPS</strong>";
    }
    
    echo json_encode(['status' => 'success', 'pesan' => $pesan_sukses]);
} else {
    echo json_encode(['status' => 'error', 'pesan' => '❌ Gagal menyimpan absensi.']);
}

// FUNGSI HITUNG JARAK
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371000; // Radius bumi dalam meter
    
    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);
    
    $delta_lat = $lat2 - $lat1;
    $delta_lon = $lon2 - $lon1;
    
    $a = sin($delta_lat/2) * sin($delta_lat/2) + 
         cos($lat1) * cos($lat2) * sin($delta_lon/2) * sin($delta_lon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earth_radius * $c;
}
?>