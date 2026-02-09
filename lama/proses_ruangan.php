<?php
include 'koneksi.php';

// Cek hak akses Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$aksi = $_REQUEST['aksi'] ?? ''; // Ambil aksi dari POST atau GET

if ($aksi == 'tambah' || $aksi == 'edit') {
    $nama_ruangan = mysqli_real_escape_string($koneksi, $_POST['nama_ruangan']);
    $kode_qr = mysqli_real_escape_string($koneksi, $_POST['kode_qr']);
    $id_ruangan = $_POST['id_ruangan'] ?? null;

    if ($aksi == 'tambah') {
        // Cek duplikasi kode QR
        $check = mysqli_query($koneksi, "SELECT id_ruangan FROM ruangan WHERE kode_qr = '$kode_qr'");
        if (mysqli_num_rows($check) > 0) {
            $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Kode QR sudah digunakan. Gunakan kode unik lain.'];
            header('Location: ruangan.php');
            exit();
        }

        $query = "INSERT INTO ruangan (nama_ruangan, kode_qr) VALUES ('$nama_ruangan', '$kode_qr')";
        $pesan_sukses = 'Ruangan berhasil ditambahkan!';
        $pesan_gagal = 'Gagal menambahkan ruangan.';
    } elseif ($aksi == 'edit' && $id_ruangan) {

    $nama_ruangan = mysqli_real_escape_string($koneksi, $_POST['nama_ruangan']);

    $query = "UPDATE ruangan SET 
                nama_ruangan = '$nama_ruangan'
              WHERE id_ruangan = " . (int)$id_ruangan;

    $pesan_sukses = 'Ruangan berhasil diupdate!';
    $pesan_gagal = 'Gagal mengupdate ruangan.';
}

    // } elseif ($aksi == 'edit' && $id_ruangan) {
    //     $query = "UPDATE ruangan SET nama_ruangan = '$nama_ruangan' WHERE id_ruangan = " . (int)$id_ruangan;
    //     $pesan_sukses = 'Ruangan berhasil diupdate!';
    //     $pesan_gagal = 'Gagal mengupdate ruangan.';
    // }

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan_status'] = ['status' => 'success', 'pesan' => $pesan_sukses];
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => $pesan_gagal . " Error: " . mysqli_error($koneksi)];
    }

} elseif ($aksi == 'hapus') {
    $id_ruangan = $_GET['id'] ?? 0;
    
    // Karena kita menggunakan FOREIGN KEY, hapus ruangan akan menghapus jadwal terkait secara otomatis
    $query = "DELETE FROM ruangan WHERE id_ruangan = " . (int)$id_ruangan;
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan_status'] = ['status' => 'success', 'pesan' => 'Ruangan dan jadwal terkait berhasil dihapus!'];
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal menghapus ruangan. Error: ' . mysqli_error($koneksi)];
    }
}

header('Location: ruangan.php');
exit();
?>