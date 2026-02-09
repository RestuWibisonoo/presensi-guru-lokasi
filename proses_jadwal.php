<?php
include 'koneksi.php';

// Cek hak akses Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$aksi = $_REQUEST['aksi'] ?? ''; 

if ($aksi == 'tambah' || $aksi == 'edit') {
    $id_guru = (int)$_POST['id_guru'];
    $id_ruangan = (int)$_POST['id_ruangan'];
    $hari = mysqli_real_escape_string($koneksi, $_POST['hari']);
    $jam_mulai = mysqli_real_escape_string($koneksi, $_POST['jam_mulai']);
    $jam_selesai = mysqli_real_escape_string($koneksi, $_POST['jam_selesai']);
    $id_jadwal = $_POST['id_jadwal'] ?? null;

    // --- Validasi Waktu ---
    if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Jam Mulai harus lebih awal dari Jam Selesai.'];
        header('Location: jadwal.php' . ($id_jadwal ? "?edit=true&id=" . $id_jadwal : ''));
        exit();
    }
    
    // Pengecekan tabrakan jadwal untuk Guru dan Ruangan
    // Mencari jadwal yang sudah ada pada hari yang sama dan memiliki overlap waktu
    $id_jadwal_condition = $id_jadwal ? "AND id_jadwal != " . (int)$id_jadwal : "";
    
    // Cek tabrakan Guru: Guru tidak boleh mengajar dua tempat berbeda di waktu yang sama
    $check_guru = mysqli_query($koneksi, "
        SELECT id_jadwal FROM jadwal 
        WHERE id_guru = $id_guru 
        AND hari = '$hari'
        AND (
            ('$jam_mulai' < jam_selesai AND '$jam_selesai' > jam_mulai)
        )
        $id_jadwal_condition
    ");
    
    // Cek tabrakan Ruangan: Ruangan tidak boleh digunakan dua guru berbeda di waktu yang sama
    $check_ruangan = mysqli_query($koneksi, "
        SELECT id_jadwal FROM jadwal 
        WHERE id_ruangan = $id_ruangan
        AND hari = '$hari'
        AND (
            ('$jam_mulai' < jam_selesai AND '$jam_selesai' > jam_mulai)
        )
        $id_jadwal_condition
    ");

    if (mysqli_num_rows($check_guru) > 0) {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal: Guru ini sudah memiliki jadwal lain yang bertabrakan pada hari dan waktu tersebut.'];
        header('Location: jadwal.php' . ($id_jadwal ? "?edit=true&id=" . $id_jadwal : ''));
        exit();
    }

    if (mysqli_num_rows($check_ruangan) > 0) {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal: Ruangan ini sudah digunakan oleh guru lain pada hari dan waktu tersebut.'];
        header('Location: jadwal.php' . ($id_jadwal ? "?edit=true&id=" . $id_jadwal : ''));
        exit();
    }


    // --- Proses Simpan/Update ---
    // ... bagian awal kode ...

if ($aksi == 'tambah') {
    $mapel = mysqli_real_escape_string($koneksi, $_POST['mapel']); // <--- TAMBAHKAN INI
    
    // ... validasi lain ...

    $query = "INSERT INTO jadwal (id_guru, id_ruangan, hari, jam_mulai, jam_selesai, mapel) 
              VALUES ('$id_guru', '$id_ruangan', '$hari', '$jam_mulai', '$jam_selesai', '$mapel')";
    // ...
} elseif ($aksi == 'edit' && $id_jadwal) {
    $mapel = mysqli_real_escape_string($koneksi, $_POST['mapel']); // <--- TAMBAHKAN INI
    
    $query = "UPDATE jadwal SET 
                id_guru = '$id_guru', 
                id_ruangan = '$id_ruangan', 
                hari = '$hari', 
                jam_mulai = '$jam_mulai', 
                jam_selesai = '$jam_selesai',
                mapel = '$mapel' /* <--- TAMBAHKAN INI */
              WHERE id_jadwal = " . (int)$id_jadwal;
    // ...
}

// ... bagian akhir kode ...

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan_status'] = ['status' => 'success', 'pesan' => $pesan_sukses];
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => $pesan_gagal . " Error: " . mysqli_error($koneksi)];
    }

} elseif ($aksi == 'hapus') {
    $id_jadwal = $_GET['id'] ?? 0;
    
    $query = "DELETE FROM jadwal WHERE id_jadwal = " . (int)$id_jadwal;
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan_status'] = ['status' => 'success', 'pesan' => 'Jadwal berhasil dihapus!'];
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal menghapus jadwal. Error: ' . mysqli_error($koneksi)];
    }
}

header('Location: jadwal.php');
exit();
?>