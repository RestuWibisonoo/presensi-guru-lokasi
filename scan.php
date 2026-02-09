<?php
include 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- SET TIMEZONE BERDASARKAN PENGATURAN ---
$q_set = mysqli_query($koneksi, "SELECT zona_waktu FROM pengaturan LIMIT 1");
$s = mysqli_fetch_assoc($q_set);
if ($s) {
    date_default_timezone_set($s['zona_waktu']);
}

// Cek hak akses Guru
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: login.php');
    exit();
}

$nama_guru = $_SESSION['nama_lengkap'];

// ==========================================
// LOGIKA JADWAL HARI INI
// ==========================================

// 1. Ambil ID Guru berdasarkan nama
$query_user = mysqli_query($koneksi, "SELECT id FROM users WHERE nama_lengkap = '$nama_guru'");
$user_data = mysqli_fetch_assoc($query_user);
$id_guru = $user_data['id'];

// 2. Konversi Hari
$hari_inggris = date('l');
$map_hari = [
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu'
];
$hari_ini = $map_hari[$hari_inggris];
$tanggal_hari_ini = date('Y-m-d');
$waktu_sekarang_str = date('H:i:s');

// 3. Query Jadwal Guru Hari Ini
$query_jadwal = "SELECT 
                    j.id_jadwal,
                    j.jam_mulai, 
                    j.jam_selesai, 
                    j.mapel, 
                    r.nama_ruangan 
                 FROM jadwal j
                 JOIN ruangan r ON j.id_ruangan = r.id_ruangan
                 WHERE j.id_guru = '$id_guru' 
                   AND j.hari = '$hari_ini'
                 ORDER BY j.jam_mulai ASC";

$result_jadwal = mysqli_query($koneksi, $query_jadwal);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Absensi Guru - Scan QR Code</title>

    <script src="js/html5-qrcode.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Segoe UI", sans-serif; }

        body {
            background: linear-gradient(135deg, #4CAF50, #2e7d32);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: #fff;
            width: 100%;
            max-width: 480px;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            text-align: center;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .info-user {
            font-size: 17px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        p.subtext {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }

        /* --- STYLE JADWAL --- */
        .jadwal-container {
            background: #f1f8e9;
            border: 1px solid #c5e1a5;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: left;
        }

        .jadwal-header {
            font-size: 14px;
            font-weight: bold;
            color: #33691e;
            margin-bottom: 10px;
            border-bottom: 2px solid #a5d6a7;
            padding-bottom: 5px;
            display: flex;
            justify-content: space-between;
        }

        .jadwal-item {
            display: flex;
            align-items: center; 
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px dashed #ccc;
        }

        .jadwal-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .jam-badge {
            background: #2e7d32;
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 10px;
            min-width: 90px;
            text-align: center;
        }

        .mapel-info {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .mapel-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .mapel-nama {
            font-weight: bold;
            font-size: 14px;
            color: #333;
        }

        .ruangan-nama {
            font-size: 12px;
            color: #555;
            margin-top: 2px;
        }

        .status-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            color: white;
            white-space: nowrap;
        }
        .status-hadir    { background: #27ae60 !important; }
        .status-telat    { background: #f1c40f !important; color: black !important; }
        .status-alpha    { background: #e74c3c !important; }
        .status-belum    { background: #2980b9 !important; }
        .status-menunggu { background: #7f8c8d !important; }

        .no-jadwal {
            text-align: center;
            font-style: italic;
            color: #888;
            font-size: 13px;
            padding: 10px;
        }

        .gps-status {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 5px solid #6c757d;
            text-align: left;
        }
        
        .gps-status.valid { background: #d4edda; border-left-color: #28a745; }
        .gps-status.invalid { background: #f8d7da; border-left-color: #dc3545; }
        .gps-status.warning { background: #fff3cd; border-left-color: #ffc107; }
        
        .gps-status .status-icon { font-size: 24px; float: right; margin-top: -5px; }
        .gps-status .status-text { font-weight: 600; margin-bottom: 5px; }
        .gps-status .status-info { font-size: 12px; color: #666; }

        #reader {
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .pesan {
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 10px;
            text-align: left;
            min-height: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .info { background: #e3f2fd; color: #0d47a1; border: 1px solid #90caf9; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        .btn-logout {
            background: #d32f2f; color: #fff; padding: 10px 16px; border-radius: 8px;
            text-decoration: none; font-size: 14px; margin-top: 10px; transition: .2s; border: none; cursor: pointer;
        }
        
        .btn-retry {
            background: #007bff; color: #fff; padding: 8px 12px; border-radius: 6px;
            text-decoration: none; font-size: 13px; margin-top: 8px; transition: .2s; border: none; cursor: pointer;
        }

        .footer { margin-top: 15px; font-size: 12px; color: #666; }
        .footer b { color: #2e7d32; }

        .modal-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;
        }
        
        .modal {
            background: white; padding: 25px; border-radius: 12px; max-width: 400px;
            width: 90%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>

    <div class="container">
        <p class="info-user">Selamat Bertugas, <?php echo $nama_guru; ?>.</p>
        <p class="subtext">Silakan scan QR Code Ruangan untuk absen masuk.</p>
        
        <div class="jadwal-container">
            <div class="jadwal-header">
                <span><i class="fas fa-calendar-day"></i> Jadwal Hari Ini</span>
                <span><?php echo $hari_ini; ?>, <?php echo date('d-m-Y'); ?></span>
            </div>

            <?php 
            $now_ts = strtotime($waktu_sekarang_str);
            if (mysqli_num_rows($result_jadwal) > 0): 
                while ($row = mysqli_fetch_assoc($result_jadwal)): 
                    $id_jadwal = $row['id_jadwal'];
                    $jam_mulai_ts = strtotime($row['jam_mulai']);
                    $jam_selesai_ts = strtotime($row['jam_selesai']);

                    $cek_absensi = mysqli_query($koneksi, "SELECT status FROM absensi WHERE id_jadwal = '$id_jadwal' AND tanggal = '$tanggal_hari_ini'");
                    $data_absen = mysqli_fetch_assoc($cek_absensi);

                    if ($data_absen) {
                        $st_teks = $data_absen['status'];
                        $st_class = ($st_teks == 'Hadir') ? 'status-hadir' : 'status-telat';
                    } elseif ($now_ts < $jam_mulai_ts) {
                        $st_teks = "Menunggu"; $st_class = "status-menunggu";
                    } elseif ($now_ts >= $jam_mulai_ts && $now_ts <= $jam_selesai_ts) {
                        $st_teks = "Belum Masuk"; $st_class = "status-belum";
                    } else {
                        $st_teks = "Alpha"; $st_class = "status-alpha";
                    }
            ?>
                    <div class="jadwal-item">
                        <div class="jam-badge">
                            <?php echo date('H:i', $jam_mulai_ts) . ' - ' . date('H:i', $jam_selesai_ts); ?>
                        </div>
                        <div class="mapel-info">
                            <div class="mapel-row">
                                <span class="mapel-nama"><?php echo $row['mapel']; ?></span>
                                <span class="status-badge <?php echo $st_class; ?>"><?php echo $st_teks; ?></span>
                            </div>
                            <span class="ruangan-nama"><i class="fas fa-door-open"></i> <?php echo $row['nama_ruangan']; ?></span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-jadwal"><i class="fas fa-mug-hot"></i> Tidak ada jadwal mengajar hari ini.</div>
            <?php endif; ?>
        </div>

        <div id="gpsStatus" class="gps-status warning">
            <div class="status-icon"><i class="fas fa-location-dot fa-spin"></i></div>
            <div class="status-text">GPS WAJIB DIHIDUPKAN</div>
            <div class="status-info">
                Latitude: <span id="currentLat">-</span><br>
                Longitude: <span id="currentLng">-</span><br>
                Akurasi: <span id="accuracy">-</span> meter
            </div>
        </div>

        <div id="reader"></div>
        
        <div id="result" class="pesan info">
            <div class="pesan-content">Menunggu Scan QR Code...</div>
        </div>
        
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button onclick="resetScanner()" class="btn-retry"><i class="fas fa-redo"></i> Scan Ulang</button>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="footer">Support by : <b>Asofa Network</b></div>
    </div>

    <div id="gpsModal" class="modal-overlay">
        <div class="modal">
            <h3><i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i> GPS WAJIB DIHIDUPKAN</h3>
            <p>Untuk melanjutkan absensi, Anda harus mengaktifkan GPS/lokasi pada browser Anda.</p>
            <button class="btn-retry" onclick="requestGPSPermission()">Izinkan GPS</button>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        let currentLat = null, currentLng = null, currentAccuracy = null, gpsEnabled = false, html5QrcodeScanner = null;

        const gpsStatus = document.getElementById('gpsStatus');
        const resultDiv = document.getElementById('result');

        function updateGPSStatus(text, type, icon) {
            const statusText = gpsStatus.querySelector('.status-text');
            const statusIcon = gpsStatus.querySelector('.status-icon');
            statusText.innerHTML = text;
            gpsStatus.className = 'gps-status ' + type;
            statusIcon.innerHTML = `<i class="fas ${icon}"></i>`;
            document.getElementById('currentLat').textContent = currentLat ? currentLat.toFixed(6) : '-';
            document.getElementById('currentLng').textContent = currentLng ? currentLng.toFixed(6) : '-';
            document.getElementById('accuracy').textContent = currentAccuracy ? currentAccuracy.toFixed(1) : '-';
        }

        function requestGPSPermission() {
            if (navigator.geolocation) {
                updateGPSStatus('Meminta izin lokasi...', 'warning', 'fa-location-dot fa-spin');
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        currentLat = position.coords.latitude;
                        currentLng = position.coords.longitude;
                        currentAccuracy = position.coords.accuracy;
                        gpsEnabled = true;
                        updateGPSStatus(`GPS Aktif | Akurasi: ${currentAccuracy.toFixed(1)}m`, 'valid', 'fa-check-circle');
                        document.getElementById('gpsModal').style.display = 'none';
                    },
                    function(error) {
                        gpsEnabled = false;
                        updateGPSStatus('Izin GPS ditolak', 'invalid', 'fa-exclamation-circle');
                        document.getElementById('gpsModal').style.display = 'flex';
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            }
        }

        function initQRScanner() {
            html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: 250 });
            html5QrcodeScanner.render(onScanSuccess);
        }

        function onScanSuccess(decodedText) {
            if (!gpsEnabled) return;
            html5QrcodeScanner.clear();
            resultDiv.innerHTML = "Memproses...";
            const formData = new FormData();
            formData.append('kode_qr', decodedText);
            formData.append('latitude', currentLat);
            formData.append('longitude', currentLng);

            // PERBAIKAN: Menggunakan .text() lalu JSON.parse untuk mencegah stuck "Memproses"
            fetch('proses_scan.php', { method: 'POST', body: formData })
            .then(res => res.text()) 
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    resultDiv.className = 'pesan ' + (data.status === 'success' ? 'success' : 'error');
                    resultDiv.innerHTML = `<b>${data.pesan}</b><br><small>Halaman refresh dalam 3 detik...</small>`;
                    setTimeout(() => location.reload(), 3000);
                } catch (e) {
                    // Jika server mengirim error PHP (bukan JSON), tampilkan di sini
                    console.error("Respon server salah:", text);
                    resultDiv.className = 'pesan error';
                    resultDiv.innerHTML = `<b>Sistem Error!</b><br><small>Respon: ${text.substring(0, 100)}...</small>`;
                }
            })
            .catch(err => {
                resultDiv.innerHTML = "Gagal terhubung ke server.";
            });
        }

        function resetScanner() { location.reload(); }

        window.onload = function() {
            requestGPSPermission();
            initQRScanner();
            setInterval(requestGPSPermission, 30000);
        };
    </script>
    <script>
// Menjalankan auto_alpha di latar belakang tanpa mengganggu user
fetch('auto_alpha.php')
    .then(response => response.text())
    .then(data => console.log('Sync Alpha Success'));
</script>
</body>
</html>