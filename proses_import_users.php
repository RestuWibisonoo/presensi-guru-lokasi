<?php
session_start();
include 'koneksi.php';

// Gunakan path absolut agar PHP tidak tersesat mencari folder lobs
$lib_read = dirname(__FILE__) . '/libs/SimpleXLSX.php';

if (file_exists($lib_read)) {
    require_once $lib_read;
} else {
    die("Gagal memuat library! File <b>SimpleXLSX.php</b> tidak ditemukan di: " . $lib_read);
}

// Gunakan Namespace dari pembuat library-nya
use Shuchkin\SimpleXLSX;

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if (isset($_POST['import'])) {
    $file = $_FILES['file_excel']['tmp_name'];
    
    // Proses membaca file Excel
    if ($xlsx = SimpleXLSX::parse($file)) {
        $rows = $xlsx->rows();
        $berhasil = 0;
        $duplikat = 0;
        
        // Looping data (Mulai baris ke-2 / Index 1)
        for ($i = 1; $i < count($rows); $i++) {
            $username     = mysqli_real_escape_string($koneksi, $rows[$i][0] ?? '');
            $nama_lengkap = mysqli_real_escape_string($koneksi, $rows[$i][1] ?? '');
            $role         = strtolower(mysqli_real_escape_string($koneksi, $rows[$i][2] ?? ''));
            $password_raw = $rows[$i][3] ?? '';
            $password     = md5($password_raw);

            if (empty($username)) continue;

            // Cek apakah username sudah ada di database
            $cek = mysqli_query($koneksi, "SELECT username FROM users WHERE username = '$username'");
            
            if (mysqli_num_rows($cek) == 0) {
                $query = "INSERT INTO users (username, password, nama_lengkap, role) 
                          VALUES ('$username', '$password', '$nama_lengkap', '$role')";
                if (mysqli_query($koneksi, $query)) {
                    $berhasil++;
                }
            } else {
                $duplikat++;
            }
        }

        $_SESSION['pesan_status'] = [
            'status' => 'success',
            'pesan'  => "Import Selesai! Berhasil: $berhasil, Duplikat diabaikan: $duplikat."
        ];
    } else {
        $_SESSION['pesan_status'] = [
            'status' => 'danger',
            'pesan'  => "Gagal membaca Excel: " . SimpleXLSX::parseError()
        ];
    }
}

header("Location: users.php");
exit();