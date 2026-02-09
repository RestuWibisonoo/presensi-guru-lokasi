<?php
include 'koneksi.php';

// --- 1. AMBIL PENGATURAN DARI DATABASE ---
$query_set = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1");
$s = mysqli_fetch_assoc($query_set);

if ($s) {
    // Set zona waktu PHP sesuai database (Contoh: Asia/Jayapura untuk WIT)
    date_default_timezone_set($s['zona_waktu']);
    
    // Simpan variabel agar bisa dipakai di semua halaman
    $nama_sekolah = $s['nama_sekolah'];
    $logo_sekolah = $s['logo'];
} else {
    // Default jika pengaturan belum diisi
    date_default_timezone_set('Asia/Jakarta');
    $nama_sekolah = "Sistem Absensi";
    $logo_sekolah = "default.png";
}

// Memastikan session dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Logika Nama Hari (Sekarang sudah mengikuti WIT)
$hari_ini_en = date('l');
$hari_map = [
    'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'
];
$nama_hari_id = $hari_map[$hari_ini_en] ?? 'Minggu';


// 2. LOGIKA GURU PIKET: Cek apakah guru yang login bertugas hari ini
$is_piket_hari_ini = false;
if ($_SESSION['role'] == 'guru') {
    $id_user = $_SESSION['id']; // ID dari session saat login
    $query_piket = "SELECT id_piket FROM jadwal_piket WHERE id_guru = '$id_user' AND hari = '$nama_hari_id'";
    $cek_piket = mysqli_query($koneksi, $query_piket);
    
    if ($cek_piket && mysqli_num_rows($cek_piket) > 0) {
        $is_piket_hari_ini = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="shortcut icon" href="assets/img/asofa.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $nama_sekolah; ?> - Panel Absensi</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --bg-body: #f8fafc;
            --text-dark: #1e293b;
            --text-light: #64748b;
        }

        body { 
            font-family: 'Inter', sans-serif; 
            background: var(--bg-body); 
            margin: 0; color: var(--text-dark);
        }

        /* Modern Topbar */
        .navbar {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 0.75rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }

        .brand { display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; }
        .brand img { height: 40px; border-radius: 8px; }
        .brand h1 { font-size: 1.1rem; font-weight: 700; margin: 0; letter-spacing: -0.5px; }

        /* Menu Links */
        .nav-links { display: flex; gap: 8px; align-items: center; }
        .nav-item {
            text-decoration: none;
            color: var(--text-light);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .nav-item i { font-size: 1rem; }
        .nav-item:hover { background: #f1f5f9; color: var(--primary); }
        .nav-item.active { background: #e0e7ff; color: var(--primary); }
        .nav-item.logout { color: #ef4444; }
        .nav-item.logout:hover { background: #fef2f2; }

        /* Mobile Menu */
        .menu-toggle { display: none; font-size: 1.5rem; cursor: pointer; }

        @media (max-width: 992px) {
            .nav-links {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 100%; left: 0; right: 0;
                background: white;
                padding: 1rem;
                box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            }
            .nav-links.show { display: flex; }
            .menu-toggle { display: block; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="redirect.php?to=dashboard" class="brand">
        <img src="assets/img/<?= $logo_sekolah; ?>" alt="Logo">
        <h1><?= $nama_sekolah; ?></h1>
    </a>

    <div class="menu-toggle" onclick="toggleMobileMenu()">
        <i class="fas fa-bars"></i>
    </div>

    <div class="nav-links" id="navLinks">
        <a href="redirect.php?to=dashboard" class="nav-item">
            <i class="fas fa-chart-pie"></i> Dashboard
        </a>
        
        <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="redirect.php?to=users" class="nav-item">
                <i class="fas fa-users"></i> Kelola User
            </a>
            <a href="jadwal_piket.php" class="nav-item">
                <i class="fas fa-calendar-check"></i> Jadwal Piket
            </a>
            <a href="redirect.php?to=ruangan" class="nav-item">
                <i class="fas fa-door-open"></i> Ruangan
            </a>
            <a href="lokasi_ruangan.php" class="nav-item">
                <i class="fas fa-map-marker-alt"></i> Lokasi
            </a>
            <a href="redirect.php?to=jadwal" class="nav-item">
                <i class="fas fa-calendar-alt"></i> Jadwal
            </a>
            <a href="redirect.php?to=rekap" class="nav-item">
                <i class="fas fa-file-invoice"></i> Rekap
            </a>
            <a href="pengaturan.php" class="nav-item">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
        <?php endif; ?>

        <?php if($is_piket_hari_ini): ?>
            <a href="index.php" class="nav-item" style="color: #e67e22; font-weight: bold;">
                <i class="fas fa-desktop"></i> Monitoring Piket
            </a>
        <?php endif; ?>

        <a href="redirect.php?to=logout" class="nav-item logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</nav>

<script>
function toggleMobileMenu() {
    document.getElementById('navLinks').classList.toggle('show');
}
</script>

<script>
// Menjalankan auto_alpha di latar belakang tanpa mengganggu user
fetch('auto_alpha.php')
    .then(response => response.text())
    .then(data => console.log('Sync Alpha Success'));
</script>

<div style="padding: 2rem; max-width: 1200px; margin: 0 auto;">