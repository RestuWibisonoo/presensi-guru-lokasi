<?php 
include 'koneksi.php'; 

// Memastikan session dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// LOGIKA REDIRECT JIKA SUDAH LOGIN
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: index.php');
    } elseif ($_SESSION['role'] == 'guru') {
        // --- CEK APAKAH GURU INI PIKET HARI INI ---
        $id_user = $_SESSION['id']; // Pastikan session ID tersimpan saat login
        $hari_ini_en = date('l');
        $hari_map = [
            'Monday'    => 'Senin', 
            'Tuesday'   => 'Selasa', 
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis', 
            'Friday'    => 'Jumat', 
            'Saturday'  => 'Sabtu', 
            'Sunday'    => 'Minggu'
        ];
        $nama_hari = $hari_map[$hari_ini_en];

        $cek_piket = mysqli_query($koneksi, "SELECT id_piket FROM jadwal_piket WHERE id_guru = '$id_user' AND hari = '$nama_hari'");
        
        if (mysqli_num_rows($cek_piket) > 0) {
            header('Location: index.php'); // Jika piket, ke monitoring
        } else {
            header('Location: scan.php');  // Jika tidak, ke halaman scan
        }
    }
    exit();
}

// Ambil data nama sekolah & logo dari database (Gunakan fallback jika tidak ada)
$nama_app = isset($nama_sekolah) ? $nama_sekolah : "SMK NEGERI 1 CONTOH";
$logo_app = isset($logo_sekolah) ? "assets/img/" . $logo_sekolah : "assets/img/logo.png";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?= $nama_app; ?></title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #4CAF50, #2e7d32);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: #fff;
            width: 100%;
            max-width: 380px;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 12px 25px rgba(0,0,0,0.2);
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Styling Logo & Nama Sekolah */
        .header-login {
            text-align: center;
            margin-bottom: 25px;
        }

        .header-login img {
            width: 80px;
            height: auto;
            margin-bottom: 10px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .header-login h1 {
            font-size: 18px;
            color: #2e7d32;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 5px;
            line-height: 1.2;
        }

        .header-login p {
            font-size: 13px;
            color: #666;
            font-weight: 500;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 18px;
            font-size: 16px;
            font-weight: 600;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }

        label {
            font-size: 14px;
            color: #444;
            font-weight: 600;
            display: block;
            margin-bottom: 5px;
        }

        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.3s;
            background: #f9f9f9;
        }

        input[type="text"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: #4CAF50;
            background: #fff;
            box-shadow: 0 0 8px rgba(76,175,80,0.2);
        }

        button {
            width: 100%;
            padding: 12px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            text-transform: uppercase;
        }

        button:hover {
            background: #388E3C;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .error {
            color: #d32f2f;
            background: #ffebee;
            border: 1px solid #ffcdd2;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 15px;
            font-size: 13px;
            font-weight: 500;
        }

        .footer {
            margin-top: 25px;
            font-size: 12px;
            text-align: center;
            color: #888;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }

        .footer b {
            color: #2e7d32;
        }

        .footer a {
            text-decoration: none;
            color: inherit;
        }

        @media (max-width: 360px) {
            .container { padding: 20px; }
            .header-login h1 { font-size: 16px; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header-login">
            <img src="<?= $logo_app; ?>" alt="Logo Sekolah">
            <h1><?= $nama_app; ?></h1>
            <p>Sistem Absensi Guru & Staff</p>
        </div>

        <h2>SILAKAN LOGIN</h2>

        <?php if (isset($_SESSION['pesan_error'])): ?>
            <div class="error">
                <?php echo $_SESSION['pesan_error']; unset($_SESSION['pesan_error']); ?>
            </div>
        <?php endif; ?>

        <form action="autentikasi.php" method="POST">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Masukkan Username" autocomplete="off" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Masukkan Password" required>

            <button type="submit">Masuk ke Sistem</button>
        </form>

        <div class="footer">
            <a href="https://lynk.id/sq-frh" target="_blank">
                Support By : <b>Asofa</b>
            </a>
        </div>
    </div>

</body>
</html>