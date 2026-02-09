<?php
include 'koneksi.php';

// Cek jika session belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Ambil data hari untuk pengecekan akses piket
$hari_ini_en = date('l');
$hari_map = [
    'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'
];
$nama_hari_id = $hari_map[$hari_ini_en] ?? 'Minggu';

// 2. Logika Cek Izin Akses (Otorisasi)
$is_boleh_akses = false;

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') {
        $is_boleh_akses = true; // Admin selalu boleh
    } elseif ($_SESSION['role'] == 'guru') {
        // Cek apakah guru ini piket hari ini
        $id_user = $_SESSION['id'];
        $cek_piket = mysqli_query($koneksi, "SELECT id_piket FROM jadwal_piket 
                                             WHERE id_guru = '$id_user' 
                                             AND hari = '$nama_hari_id'");
        if (mysqli_num_rows($cek_piket) > 0) {
            $is_boleh_akses = true;
        }
    }
}

// Jika tidak punya akses, hentikan script
if (!$is_boleh_akses) {
    die("Akses ditolak: Anda tidak memiliki wewenang untuk melakukan aksi ini.");
}

// 3. Proses Data Jika Form Dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_jadwal = mysqli_real_escape_string($koneksi, $_POST['id_jadwal']);
    $status    = mysqli_real_escape_string($koneksi, $_POST['status']);
    $tanggal   = date('Y-m-d');
    $waktu     = date('H:i:s');
    
    // Ambil id_pengganti jika ada, jika kosong set NULL
    $id_pengganti = !empty($_POST['id_pengganti']) ? "'" . mysqli_real_escape_string($koneksi, $_POST['id_pengganti']) . "'" : "NULL";

    // Cek apakah data absensi sudah ada untuk jadwal & tanggal ini
    $cek_absen = mysqli_query($koneksi, "SELECT id_absensi FROM absensi 
                                         WHERE id_jadwal = '$id_jadwal' 
                                         AND tanggal = '$tanggal'");

    if (mysqli_num_rows($cek_absen) > 0) {
        // Jika sudah ada (misal status Alpha mau diubah ke Izin oleh Piket)
        $query = "UPDATE absensi SET 
                    status = '$status', 
                    id_guru_pengganti = $id_pengganti, 
                    waktu_scan = '$waktu' 
                  WHERE id_jadwal = '$id_jadwal' AND tanggal = '$tanggal'";
    } else {
        // Jika belum ada data absensi sama sekali
        $query = "INSERT INTO absensi (id_jadwal, tanggal, waktu_scan, status, id_guru_pengganti, lokasi_valid) 
                  VALUES ('$id_jadwal', '$tanggal', '$waktu', '$status', $id_pengganti, 'no_gps')";
    }

    if (mysqli_query($koneksi, $query)) {
        // Redirect kembali ke index.php dengan status sukses
        header("Location: index.php?status=success");
    } else {
        echo "Error database: " . mysqli_error($koneksi);
    }
} else {
    header("Location: index.php");
}
?>