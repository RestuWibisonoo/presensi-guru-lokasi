<?php
include 'koneksi.php';
session_start();

if ($_SESSION['role'] !== 'admin')
    exit();

$aksi = $_GET['aksi'] ?? '';

// 1. Update Pengaturan Umum
if ($aksi == 'update_umum') {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_sekolah']);
    $zona = mysqli_real_escape_string($koneksi, $_POST['zona_waktu']);

    if (!empty($_FILES['logo']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $file_name = "logo_" . time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['logo']['name']);
            $target = "assets/img/" . $file_name;

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target)) {
                mysqli_query($koneksi, "UPDATE pengaturan SET nama_sekolah='$nama', zona_waktu='$zona', logo='$file_name' WHERE id=1");
            }
            else {
                // Debugging: Tampilkan alasan gagal
                $error_msg = "Gagal Upload! ";
                if (!is_dir("assets/img"))
                    $error_msg .= "Folder assets/img tidak ditemukan. ";
                if (!is_writable("assets/img"))
                    $error_msg .= "Folder assets/img tidak bisa ditulisi (Permission Denied). ";
                echo "<script>alert('$error_msg'); window.history.back();</script>";
                exit;
            }
        }
        else {
            echo "<script>alert('Format file tidak valid! Gunakan JPG, PNG, atau GIF.'); window.history.back();</script>";
            exit;
        }
    }
    else {
        mysqli_query($koneksi, "UPDATE pengaturan SET nama_sekolah='$nama', zona_waktu='$zona' WHERE id=1");
    }
    echo "<script>alert('Pengaturan diperbarui!'); window.l o cation = 'pengaturan.php';</script>";
}

// 2. Tambah Libur
if ($aksi == 'tambah_libur') {
    $tgl = $_POST['tanggal'];
    $ket = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    mysqli_query($koneksi, "INSERT INTO hari_libur (tanggal, keterangan) VALUES ('$tgl', '$ket')");
    header("Location: pengaturan.php");
}

// 3. Hapus Libur
if ($aksi == 'hapus_libur') {
    $id = $_GET['id'];
    mysqli_query($koneksi, "DELETE FROM hari_libur WHERE id_libur='$id'");
    header("Location: pengaturan.php");
}

// 4. Reset Data dengan Password
if ($aksi == 'reset_data') {
    $password_input = $_POST['password_konfirmasi'];
    $admin_id = $_SESSION['id'];

    $cek_admin = mysqli_query($koneksi, "SELECT password FROM users WHERE id = '$admin_id'");
    $data_admin = mysqli_fetch_assoc($cek_admin);

    if (md5($password_input) === $data_admin['password']) {
        if (!empty($_POST['kategori_hapus'])) {
            foreach ($_POST['kategori_hapus'] as $cat) {
                if ($cat == 'users')
                    mysqli_query($koneksi, "DELETE FROM users WHERE role != 'admin'");
                elseif ($cat == 'ruangan')
                    mysqli_query($koneksi, "DELETE FROM ruangan");
                elseif ($cat == 'lokasi')
                    mysqli_query($koneksi, "DELETE FROM lokasi_ruangan");
                elseif ($cat == 'jadwal')
                    mysqli_query($koneksi, "DELETE FROM jadwal");
                elseif ($cat == 'absensi')
                    mysqli_query($koneksi, "DELETE FROM absensi");
            }
            echo "<script>alert('Reset Berhasil!'); w i ndow.location = 'pengaturan.php';</script>";
        }
        else {
            echo "<script>alert('Pilih kategori dulu!'); window.location = 'pengaturan.php';</script>";
        }
    }
    else {
        echo "<script>alert('Gagal! Password Salah . '); window.location 'pengaturan.php';</script>";
    }
}
?>