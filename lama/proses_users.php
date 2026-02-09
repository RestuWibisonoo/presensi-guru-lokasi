<?php
session_start();
include 'koneksi.php';

// Cek hak akses Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Ambil aksi dari POST atau GET
$aksi = $_REQUEST['aksi'] ?? '';
$id = $_REQUEST['id'] ?? null;

// Pastikan koneksi tersedia
if (!$koneksi) {
    $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Koneksi database gagal.'];
    header('Location: users.php');
    exit();
}

// ------------------------------------
// LOGIKA TAMBAH USER
// ------------------------------------
if ($aksi == 'tambah') {
    $username = mysqli_real_escape_string($koneksi, $_POST['username'] ?? '');
    $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap'] ?? '');
    $role = mysqli_real_escape_string($koneksi, $_POST['role'] ?? '');
    $password_plain = $_POST['password'] ?? '';

    if (empty($username) || empty($nama_lengkap) || empty($role) || empty($password_plain)) {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Semua kolom wajib diisi.'];
        header('Location: users.php');
        exit();
    }

    // Hash MD5
    $password_hash = md5($password_plain);

    // Cek duplikasi username
    $check = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Username sudah digunakan.'];
        header('Location: users.php');
        exit();
    }

    $query = "INSERT INTO users (username, password, nama_lengkap, role)
              VALUES ('$username', '$password_hash', '$nama_lengkap', '$role')";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan_status'] = ['status' => 'success', 'pesan' => 'User berhasil ditambahkan!'];
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal menambahkan user.'];
    }

// ------------------------------------
// LOGIKA EDIT USER
// ------------------------------------
} elseif ($aksi == 'edit' && $id) {

    $username = mysqli_real_escape_string($koneksi, $_POST['username'] ?? '');
    $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap'] ?? '');
    $role = mysqli_real_escape_string($koneksi, $_POST['role'] ?? '');
    $password_baru = $_POST['password'] ?? '';

    if (empty($username) || empty($nama_lengkap) || empty($role)) {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Username, Nama, dan Role wajib diisi.'];
        header('Location: users.php');
        exit();
    }

    // Cek duplikasi username selain dirinya sendiri
    $check = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username' AND id != " . (int)$id);
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Username sudah digunakan user lain.'];
        header('Location: users.php');
        exit();
    }

    // Update dasar
    $query = "UPDATE users SET username = '$username', nama_lengkap = '$nama_lengkap', role = '$role' ";
    $pesan_password = "";

    // Jika password baru diisi
    if (!empty($password_baru)) {
        $hashed_password = md5($password_baru);
        $query .= ", password = '$hashed_password' ";
        $pesan_password = " termasuk password";
    }

    $query .= " WHERE id = " . (int)$id;

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan_status'] = ['status' => 'success', 'pesan' => "User berhasil diupdate$pesan_password."];
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal mengupdate user.'];
    }

// ------------------------------------
// LOGIKA HAPUS USER
// ------------------------------------
} elseif ($aksi == 'hapus' && $id) {

    $query = "DELETE FROM users WHERE id = " . (int)$id;

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan_status'] = ['status' => 'success', 'pesan' => 'User berhasil dihapus!'];
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal menghapus user.'];
    }

// ------------------------------------
// LOGIKA RESET PASSWORD
// ------------------------------------
} elseif ($aksi == 'reset' && $id) {

    // Ambil role user
    $user_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT role FROM users WHERE id = " . (int)$id));

    if ($user_data) {

        $default_role = $user_data['role'] ?? 'user';
        $password_default = $default_role . "123"; // contoh: guru123
        $password_hash = md5($password_default);

        $query = "UPDATE users SET password = '$password_hash' WHERE id = " . (int)$id;

        if (mysqli_query($koneksi, $query)) {
            $_SESSION['pesan_status'] = [
                'status' => 'success',
                'pesan' => "Password berhasil direset menjadi <b>$password_default</b>"
            ];
        } else {
            $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Gagal mereset password.'];
        }
    } else {
        $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'User tidak ditemukan.'];
    }

} else {
    $_SESSION['pesan_status'] = ['status' => 'error', 'pesan' => 'Aksi tidak valid.'];
}

header('Location: users.php');
exit();
?>
