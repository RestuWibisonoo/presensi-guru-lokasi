<?php
include 'koneksi.php';
// include 'config.php'; // Tambah ini

// Cek hak akses Guru
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: login.php');
    exit();
}

$nama_guru = $_SESSION['nama_lengkap'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Absensi Guru - Scan QR Code</title>

    <script src="js/html5-qrcode.js"></script>
    <!-- Leaflet CSS & JS -->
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

        /* GPS STATUS BOX */
        .gps-status {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 5px solid #6c757d;
            text-align: left;
        }
        
        .gps-status.valid {
            background: #d4edda;
            border-left-color: #28a745;
        }
        
        .gps-status.invalid {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        
        .gps-status .status-icon {
            font-size: 24px;
            float: right;
            margin-top: -5px;
        }
        
        .gps-status .status-text {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .gps-status .status-info {
            font-size: 12px;
            color: #666;
        }

        #reader {
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        /* MAP CONTAINER */
        #mapContainer {
            display: none;
            height: 200px;
            border-radius: 10px;
            margin-bottom: 15px;
            border: 2px solid #dee2e6;
            overflow: hidden;
        }
        
        #map {
            height: 100%;
            width: 100%;
        }

        /* MODE SWITCH */
        .mode-switch {
            background: #e9ecef;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .switch-label {
            font-size: 14px;
            color: #495057;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #2196F3;
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }

        /* PESAN */
        .pesan {
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 10px;
            text-align: left;
        }

        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #e3f2fd; color: #0d47a1; border: 1px solid #90caf9; }

        /* BUTTONS */
        .btn-logout {
            background: #d32f2f;
            color: #fff;
            display: inline-block;
            padding: 10px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            margin-top: 10px;
            transition: .2s;
        }

        .btn-logout:hover { background: #b71c1c; }
        
        .btn-retry {
            background: #007bff;
            color: #fff;
            display: inline-block;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            margin-top: 8px;
            transition: .2s;
        }
        
        .btn-retry:hover { background: #0056b3; }

        .footer {
            margin-top: 15px;
            font-size: 12px;
            color: #666;
        }

        .footer b { color: #2e7d32; }

        @media (max-width: 360px) {
            .container { padding: 18px; }
            .info-user { font-size: 15px; }
        }
        
        .accuracy-info {
            font-size: 11px;
            color: #6c757d;
            text-align: center;
            margin-top: 5px;
        }
    </style>
</head>
<body>

    <div class="container">

        <p class="info-user">Selamat Bertugas, <?php echo $nama_guru; ?>.</p>
        <p class="subtext">Silakan scan QR Code Ruangan untuk absen masuk.</p>
        
        <!-- MODE GPS SWITCH -->
        <div class="mode-switch">
            <span class="switch-label">Validasi GPS:</span>
            <label class="switch">
                <input type="checkbox" id="gpsToggle">
                <span class="slider"></span>
            </label>
        </div>
        
        <!-- GPS STATUS -->
        <div id="gpsStatus" class="gps-status">
            <div class="status-icon"><i class="fas fa-satellite-dish fa-spin"></i></div>
            <div class="status-text">Mendeteksi GPS...</div>
            <div class="status-info">
                Latitude: <span id="currentLat">-</span><br>
                Longitude: <span id="currentLng">-</span><br>
                Akurasi: <span id="accuracy">-</span> meter
            </div>
        </div>
        
        <!-- MAP -->
        <div id="mapContainer">
            <div id="map"></div>
            <div class="accuracy-info">
                <i class="fas fa-info-circle"></i> Lingkaran menunjukkan akurasi GPS
            </div>
        </div>

        <!-- QR SCANNER -->
        <div id="reader"></div>
        
        <!-- RESULT -->
        <div id="result" class="pesan info">Menunggu Scan QR Code...</div>
        
        <!-- ACTION BUTTONS -->
        <div style="display: flex; gap: 10px; justify-content: center;">
            <a href="javascript:void(0)" onclick="resetScanner()" class="btn-retry">
                <i class="fas fa-redo"></i> Scan Ulang
            </a>
            <a href="logout.php" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <div class="footer">
            Support by : <b>Asofa Network</b>
        </div>

    </div>

    <!-- FONT AWESOME -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>

    <script>
        // VARIABLES
        let currentLat = null;
        let currentLng = null;
        let currentAccuracy = null;
        let gpsEnabled = false;
        let gpsAvailable = false;
        let map = null;
        let marker = null;
        let circle = null;
        let html5QrcodeScanner = null;
        
        // ELEMENTS
        const gpsToggle = document.getElementById('gpsToggle');
        const gpsStatus = document.getElementById('gpsStatus');
        const mapContainer = document.getElementById('mapContainer');
        
        // ==================== GPS FUNCTIONS ====================
        
        // Cek apakah browser support GPS
        function checkGPSSupport() {
            if (navigator.geolocation) {
                gpsAvailable = true;
                gpsToggle.disabled = false;
                updateGPSStatus('Mendeteksi GPS...', 'info', 'fa-satellite-dish fa-spin');
            } else {
                gpsAvailable = false;
                gpsToggle.disabled = true;
                updateGPSStatus('Browser tidak mendukung GPS', 'error', 'fa-exclamation-triangle');
            }
        }
        
        // Update GPS Status Display
        function updateGPSStatus(text, type, icon) {
            const statusText = gpsStatus.querySelector('.status-text');
            const statusIcon = gpsStatus.querySelector('.status-icon');
            
            statusText.innerHTML = text;
            gpsStatus.className = 'gps-status ' + type;
            
            // Update icon
            let iconHtml = '';
            if (icon.includes('fa-spin')) {
                iconHtml = `<i class="fas ${icon}"></i>`;
            } else {
                iconHtml = `<i class="fas ${icon}"></i>`;
            }
            statusIcon.innerHTML = iconHtml;
            
            // Update info
            document.getElementById('currentLat').textContent = currentLat ? currentLat.toFixed(6) : '-';
            document.getElementById('currentLng').textContent = currentLng ? currentLng.toFixed(6) : '-';
            document.getElementById('accuracy').textContent = currentAccuracy ? currentAccuracy.toFixed(1) : '-';
        }
        
        // Get GPS Location
        function getGPSLocation() {
            if (!navigator.geolocation) return;
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    currentLat = position.coords.latitude;
                    currentLng = position.coords.longitude;
                    currentAccuracy = position.coords.accuracy;
                    
                    // Update status
                    updateGPSStatus(
                        `GPS Aktif | Akurasi: ${currentAccuracy.toFixed(1)}m`,
                        'valid',
                        'fa-check-circle'
                    );
                    
                    // Show map if GPS enabled
                    if (gpsEnabled) {
                        showMap();
                    }
                    
                    // Play success sound
                    playSound('success');
                },
                function(error) {
                    let errorMsg = '';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg = 'Izin GPS ditolak. Aktifkan di browser settings.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg = 'Lokasi tidak tersedia.';
                            break;
                        case error.TIMEOUT:
                            errorMsg = 'Timeout deteksi GPS.';
                            break;
                        default:
                            errorMsg = 'Error deteksi GPS.';
                    }
                    
                    updateGPSStatus(errorMsg, 'invalid', 'fa-exclamation-circle');
                    gpsToggle.checked = false;
                    gpsEnabled = false;
                    
                    // Play error sound
                    playSound('error');
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }
        
        // Show Map with Location
        function showMap() {
            mapContainer.style.display = 'block';
            
            if (!map) {
                // Initialize map
                map = L.map('map').setView([currentLat, currentLng], 18);
                
                // Add tile layer
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);
            } else {
                map.setView([currentLat, currentLng], 18);
            }
            
            // Remove old marker and circle
            if (marker) map.removeLayer(marker);
            if (circle) map.removeLayer(circle);
            
            // Add new marker
            marker = L.marker([currentLat, currentLng]).addTo(map)
                .bindPopup('Lokasi Anda')
                .openPopup();
            
            // Add accuracy circle
            circle = L.circle([currentLat, currentLng], {
                color: '#007bff',
                fillColor: '#007bff',
                fillOpacity: 0.2,
                radius: currentAccuracy
            }).addTo(map);
        }
        
        // ==================== QR SCANNER FUNCTIONS ====================
        
        // Initialize QR Scanner
        function initQRScanner() {
            html5QrcodeScanner = new Html5QrcodeScanner(
                "reader", 
                { 
                    fps: 10, 
                    qrbox: 250,
                    rememberLastUsedCamera: true
                }, 
                false
            );
            
            html5QrcodeScanner.render(onScanSuccess, onScanError);
        }
        
        // Reset Scanner
        function resetScanner() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear();
                initQRScanner();
            }
            document.getElementById('result').className = 'pesan info';
            document.getElementById('result').innerHTML = 'Menunggu Scan QR Code...';
        }
        
        // On Scan Success
        function onScanSuccess(decodedText, decodedResult) {
            html5QrcodeScanner.clear();
            
            const resultDiv = document.getElementById('result');
            resultDiv.className = 'pesan info';
            resultDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> QR Code terdeteksi... Memproses absensi...';
            
            // Prepare form data
            const formData = new FormData();
            formData.append('kode_qr', decodedText);
            
            // Add GPS data if enabled and available
            if (gpsEnabled && currentLat && currentLng) {
                formData.append('latitude', currentLat);
                formData.append('longitude', currentLng);
            }
            
            // Send to server
            fetch('proses_scan.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                resultDiv.innerHTML = data.pesan;
                resultDiv.className = 'pesan ' + (data.status === 'success' ? 'success' : 'error');
                
                // Play sound based on result
                playSound(data.status === 'success' ? 'success' : 'error');
                
                // Auto reset if error
                if (data.status === 'error') {
                    setTimeout(resetScanner, 3000);
                }
            })
            .catch(error => {
                resultDiv.className = 'pesan error';
                resultDiv.innerHTML = '❌ Terjadi kesalahan jaringan.';
                playSound('error');
                setTimeout(resetScanner, 3000);
            });
        }
        
        function onScanError(errorMessage) {
            console.log('Scan error:', errorMessage);
        }
        
        // ==================== UTILITY FUNCTIONS ====================
        
        // Play Sound
        function playSound(type) {
            try {
                const audio = new Audio(type === 'success' ? 'success.mp3' : 'error.mp3');
                audio.play();
            } catch (e) {
                console.log('Audio error:', e);
            }
        }
        
        // ==================== EVENT LISTENERS ====================
        
        // GPS Toggle Event
        gpsToggle.addEventListener('change', function() {
            gpsEnabled = this.checked;
            
            if (gpsEnabled) {
                if (!gpsAvailable) {
                    alert('GPS tidak tersedia di browser ini.');
                    this.checked = false;
                    return;
                }
                
                if (!currentLat || !currentLng) {
                    getGPSLocation();
                } else {
                    updateGPSStatus(
                        `GPS Aktif | Akurasi: ${currentAccuracy.toFixed(1)}m`,
                        'valid',
                        'fa-check-circle'
                    );
                    showMap();
                }
                
                // Update map container visibility
                mapContainer.style.display = 'block';
            } else {
                mapContainer.style.display = 'none';
                updateGPSStatus('GPS Dinonaktifkan', 'info', 'fa-location-slash');
            }
        });
        
        // ==================== INITIALIZATION ====================
        
        window.onload = function() {
            // Check GPS support
            checkGPSSupport();
            
            // Initialize QR Scanner
            initQRScanner();
            
            // Try to get initial location (for faster response when enabled)
            if (gpsAvailable) {
                getGPSLocation();
                
                // Refresh location every 30 seconds
                setInterval(function() {
                    if (gpsEnabled) {
                        getGPSLocation();
                    }
                }, 30000);
            }
        };
    </script>

</body>
</html>