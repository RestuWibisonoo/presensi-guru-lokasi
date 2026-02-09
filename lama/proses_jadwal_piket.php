<?php
include 'koneksi.php';
session_start();

// Proteksi Admin
if ($_SESSION['role'] !== 'admin') {
    die("Akses ditolak!");
}

$aksi = $_GET['aksi'] ?? '';

if ($aksi == 'tambah') {
    $id_guru = $_POST['id_guru'];
    $hari    = $_POST['hari'];

    // Cek apakah guru sudah dijadwalkan di hari yang sama agar tidak double
    $cek = mysqli_query($koneksi, "SELECT * FROM jadwal_piket WHERE id_guru = '$id_guru' AND hari = '$hari'");
    
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Guru ini sudah terdaftar piket di hari tersebut!'); window.location='jadwal_piket.php';</script>";
    } else {
        $query = "INSERT INTO jadwal_piket (id_guru, hari) VALUES ('$id_guru', '$hari')";
        if (mysqli_query($koneksi, $query)) {
            header("Location: jadwal_piket.php");
        }
    }

} elseif ($aksi == 'hapus') {
    $id = $_GET['id'];
    $query = "DELETE FROM jadwal_piket WHERE id_piket = '$id'";
    if (mysqli_query($koneksi, $query)) {
        header("Location: jadwal_piket.php");
    }
}