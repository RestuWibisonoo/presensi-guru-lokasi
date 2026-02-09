<?php
include 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil data dari form login
$username = mysqli_real_escape_string($koneksi, $_POST['username']);
$password = $_POST['password']; 

// 1. Enkripsi password inputan user ke MD5
$password_md5 = md5($password);

// Cari user berdasarkan username
$query = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
$data  = mysqli_fetch_assoc($query);

if ($data) {
    // 2. Bandingkan MD5 inputan dengan MD5 di database
    if ($password_md5 == $data['password']) {
        
        // Simpan data user ke dalam Session
        $_SESSION['id']           = $data['id'];
        $_SESSION['username']     = $data['username'];
        $_SESSION['nama_lengkap'] = $data['nama_lengkap'];
        $_SESSION['role']         = $data['role'];

        // --- LOGIKA REDIRECT ---
        if ($data['role'] == 'admin') {
            header('Location: index.php');
        } else {
            // Cek apakah hari ini guru tersebut piket
            $id_guru     = $data['id'];
            $hari_ini_en = date('l');
            $hari_map    = [
                'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
                'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'
            ];
            $nama_hari = $hari_map[$hari_ini_en];

            $cek_piket = mysqli_query($koneksi, "SELECT id_piket FROM jadwal_piket 
                                                 WHERE id_guru = '$id_guru' 
                                                 AND hari = '$nama_hari'");

            if (mysqli_num_rows($cek_piket) > 0) {
                header('Location: index.php'); // Guru Piket
            } else {
                header('Location: scan.php');  // Guru Biasa
            }
        }
        exit();

    } else {
        // Jika password salah
        $_SESSION['pesan_error'] = "Password salah! (Pastikan Caps Lock mati)";
        header('Location: login.php');
        exit();
    }
} else {
    // Jika username tidak ditemukan
    $_SESSION['pesan_error'] = "Username tidak ditemukan!";
    header('Location: login.php');
    exit();
}
?>