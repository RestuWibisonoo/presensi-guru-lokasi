<?php
include 'koneksi.php';

// Generate QR Code untuk URL Ngrok
require_once 'phpqrcode/qrlib.php';

$ngrok_url = "https://intuitionally-abatable-vince.ngrok-free.dev";
$qrFile = 'temp_qr/ngrok_qr.png';

// Generate QR Code
// Pastikan folder temp_qr ada dan writable
if (!file_exists('temp_qr')) {
    mkdir('temp_qr', 0777, true);
}
QRcode::png($ngrok_url, $qrFile, QR_ECLEVEL_L, 10);
?>
<!DOCTYPE html>
<html>

<head>
    <title>QR Code Akses HP</title>
    <style>
        body {
            font-family: Arial;
            text-align: center;
            padding: 50px;
        }

        .qr-container {
            margin: 20px auto;
            max-width: 300px;
        }

        .url-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 20px auto;
            word-break: break-all;
            max-width: 500px;
        }

        .instruction {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 10px;
            margin: 20px auto;
            max-width: 500px;
            text-align: left;
        }
    </style>
</head>

<body>
    <h1>📱 Akses Aplikasi dari HP</h1>

    <div class="qr-container">
        <h3>Scan QR Code Ini:</h3>
        <img src="<?php echo $qrFile; ?>" alt="QR Code" style="width: 250px; height: 250px;">
    </div>

    <div class="url-box">
        <strong>Atau buka URL:</strong><br>
        <a href="<?php echo $ngrok_url; ?>" target="_blank">
            <?php echo $ngrok_url; ?>
        </a>
    </div>

    <div class="instruction">
        <h3>📋 Cara Akses:</h3>
        <ol>
            <li><strong>Pastikan:</strong> Komputer masih menjalankan Ngrok</li>
            <li><strong>Scan QR code</strong> dengan kamera HP</li>
            <li><strong>Login</strong> dengan akun guru/admin</li>
            <li><strong>Izinkan akses</strong> kamera & lokasi jika diminta</li>
            <li><strong>Scan QR ruangan</strong> untuk absensi</li>
        </ol>

        <p style="color: #d32f2f; font-weight: bold;">
            ⚠️ JANGAN TUTUP CMD NGROK!<br>
            URL hanya aktif selama Ngrok berjalan.
        </p>
    </div>

    <div style="margin-top: 30px;">
        <a href="index.php"
            style="background: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
            ← Kembali ke Dashboard
        </a>
    </div>
</body>

</html>