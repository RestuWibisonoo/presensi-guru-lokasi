<?php
include 'header.php';

echo "<h3>Diagnostic Check Guru Piket</h3>";
echo "ID User di Session: " . ($_SESSION['id'] ?? 'KOSONG') . "<br>";
echo "Role Anda: " . ($_SESSION['role'] ?? 'KOSONG') . "<br>";
echo "Hari ini (Server): " . $nama_hari_id . "<br>";

$id_cari = $_SESSION['id'];
$hari_cari = $nama_hari_id;

$sql = "SELECT * FROM jadwal_piket WHERE id_guru = '$id_cari' AND hari = '$hari_cari'";
$query = mysqli_query($koneksi, $sql);

if (mysqli_num_rows($query) > 0) {
    echo "<b style='color:green'>BERHASIL: Data ditemukan di tabel jadwal_piket!</b>";
} else {
    echo "<b style='color:red'>GAGAL: Data TIDAK ditemukan di tabel jadwal_piket untuk ID $id_cari pada hari $hari_cari.</b>";
    echo "<br>Silakan cek tabel jadwal_piket di phpMyAdmin, pastikan id_guru dan nama hari sudah tepat.";
}
?>