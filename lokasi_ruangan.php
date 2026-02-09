<?php

ob_start(); 
include 'header.php'; 

// Cek admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$success = $_SESSION['success_message'] ?? null;
$error = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message'], $_SESSION['error_message']);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_ruangan'])) {
    $id_ruangan = (int)$_POST['id_ruangan'];
    $latitude = mysqli_real_escape_string($koneksi, $_POST['latitude']);
    $longitude = mysqli_real_escape_string($koneksi, $_POST['longitude']);
    $radius = (int)($_POST['radius_meter'] ?? 50);
    
    if (empty($latitude) || empty($longitude)) {
        $_SESSION['error_message'] = "Koordinat tidak boleh kosong!";
    } else {
        mysqli_query($koneksi, "UPDATE lokasi_ruangan SET status = 'inactive' WHERE id_ruangan = $id_ruangan");
        $insert = "INSERT INTO lokasi_ruangan (id_ruangan, latitude, longitude, radius_meter, status) 
                   VALUES ($id_ruangan, '$latitude', '$longitude', $radius, 'active')";
        
        if (mysqli_query($koneksi, $insert)) {
            $_SESSION['success_message'] = "Lokasi ruangan berhasil diperbarui!";
            header("Location: lokasi_ruangan.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Gagal menyimpan lokasi: " . mysqli_error($koneksi);
        }
    }
}

$query_ruangan = "SELECT r.*, l.latitude, l.longitude, l.radius_meter as radius, l.status as lokasi_status
                  FROM ruangan r 
                  LEFT JOIN lokasi_ruangan l ON r.id_ruangan = l.id_ruangan AND l.status = 'active'
                  ORDER BY r.nama_ruangan ASC";
$ruangan = mysqli_query($koneksi, $query_ruangan);
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
    .wrapper { padding: 0 15px 15px 15px; }
    .content-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); margin-bottom: 20px; }
    .content-card h2 { margin-top: 0; font-size: 1.1rem; border-bottom: 1px solid #eee; padding-bottom: 10px; color: #1e293b; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #f8fafc; color: #64748b; padding: 12px; font-size: 13px; text-align: left; border-bottom: 2px solid #e2e8f0; }
    td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
    .coordinate-badge { font-family: monospace; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 12px; }
    .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .status-active { background: #dcfce7; color: #15803d; }
    .status-inactive { background: #fee2e2; color: #b91c1c; }
    .map-container { height: 400px; width: 100%; border-radius: 12px; border: 1px solid #e2e8f0; margin: 15px 0; }
    .info-bar { background: linear-gradient(135deg,#4CAF50,#8BC34A); margin-bottom: 20px; padding: 15px; border-radius: 12px; color: white; display: flex; justify-content: space-between; align-items: center; }
    .btn-set { background: #4f46e5; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; }
    #editForm { display: none; scroll-margin-top: 80px; }
</style>

<div class="info-bar">
    <span><i class="fas fa-calendar-day"></i> <?= $nama_hari_id . ", " . date('d M Y'); ?></span>
    <span id="jamRealtime" style="font-weight: bold; font-size: 1.1rem;">--:--:--</span>
</div>

<div class="wrapper">
    <?php if($success): ?>
        <div style="background:#dcfce7; color:#15803d; padding:15px; border-radius:8px; margin-bottom:20px; border-left:5px solid #22c55e;">
            <i class="fas fa-check-circle"></i> <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="content-card">
        <h2><i class="fas fa-list"></i> Daftar Koordinat Ruangan</h2>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Nama Ruangan</th>
                        <th>Koordinat (Lat, Lng)</th>
                        <th>Radius</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($ruangan)): 
                        $hasLoc = !empty($row['latitude']); ?>
                    <tr>
                        <td><b><?= htmlspecialchars($row['nama_ruangan']) ?></b></td>
                        <td>
                            <?php if($hasLoc): ?>
                                <span class="coordinate-badge"><?= $row['latitude'] ?></span><br>
                                <span class="coordinate-badge"><?= $row['longitude'] ?></span>
                            <?php else: ?>
                                <small style="color: #94a3b8;">Belum diset</small>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['radius'] ?? 50 ?>m</td>
                        <td>
                            <span class="status-badge <?= $hasLoc ? 'status-active' : 'status-inactive' ?>">
                                <?= $hasLoc ? 'Aktif' : 'Non-Aktif' ?>
                            </span>
                        </td>
                        <td>
                            <button onclick="editRuangan(<?= $row['id_ruangan'] ?>, '<?= addslashes($row['nama_ruangan']) ?>', '<?= $row['latitude'] ?>', '<?= $row['longitude'] ?>', <?= $row['radius'] ?? 50 ?>)" class="btn-set">
                                <i class="fas fa-map-marker-alt"></i> Atur Lokasi
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="editForm" class="content-card">
        <h2><i class="fas fa-crosshairs"></i> Konfigurasi Lokasi: <span id="namaRuanganLabel" style="color: #4f46e5;"></span></h2>
        <form method="POST" id="lokasiForm">
            <input type="hidden" name="id_ruangan" id="id_ruangan_input">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div>
                    <label style="font-size: 13px; font-weight: 600; color: #64748b;">Latitude</label>
                    <input type="text" name="latitude" id="lat_input" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;" readonly required>
                </div>
                <div>
                    <label style="font-size: 13px; font-weight: 600; color: #64748b;">Longitude</label>
                    <input type="text" name="longitude" id="lng_input" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;" readonly required>
                </div>
                <div>
                    <label style="font-size: 13px; font-weight: 600; color: #64748b;">Radius (Meter)</label>
                    <input type="number" name="radius_meter" id="radius_input" value="50" min="10" max="500" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                </div>
            </div>

            <div id="map" class="map-container"></div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" onclick="getCurrentLocation()" style="background:#10b981; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:600;">
                    <i class="fas fa-location-arrow"></i> Gunakan Lokasi Saya
                </button>
                <button type="submit" style="background:#4f46e5; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:600;">
                    <i class="fas fa-save"></i> Simpan Lokasi
                </button>
                <button type="button" onclick="document.getElementById('editForm').style.display='none'" style="background:#94a3b8; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:600;">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let map, marker, circle;
    let serverTime = new Date("<?= date('Y-m-d H:i:s') ?>").getTime();

    // Jam Server
    setInterval(() => {
        serverTime += 1000;
        let date = new Date(serverTime);
        document.getElementById("jamRealtime").innerHTML = date.toLocaleTimeString('id-ID', {hour12:false});
    }, 1000);

    // Definisi Layer Map
    const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    });

    const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles © Esri — Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
    });

    function editRuangan(id, nama, lat, lng, radius) {
        document.getElementById('editForm').style.display = 'block';
        document.getElementById('namaRuanganLabel').innerText = nama;
        document.getElementById('id_ruangan_input').value = id;
        document.getElementById('lat_input').value = lat;
        document.getElementById('lng_input').value = lng;
        document.getElementById('radius_input').value = radius;

        let centerLat = lat ? parseFloat(lat) : -6.2088;
        let centerLng = lng ? parseFloat(lng) : 106.8456;

        if (!map) {
            // Inisialisasi Map dengan layer default OSM
            map = L.map('map', {
                center: [centerLat, centerLng],
                zoom: 17,
                layers: [osm] // Layer awal
            });

            // Tambahkan Kontrol Pilihan Layer (Standard / Satelit)
            const baseMaps = {
                "Peta Standar": osm,
                "Satelit": satellite
            };
            L.control.layers(baseMaps).addTo(map);

            map.on('click', function(e) {
                updateMarker(e.latlng.lat, e.latlng.lng);
            });
        } else {
            map.setView([centerLat, centerLng], 17);
        }

        updateMarker(centerLat, centerLng, radius);
        document.getElementById('editForm').scrollIntoView({ behavior: 'smooth' });
    }

    function updateMarker(lat, lng, radius = null) {
        if (!radius) radius = document.getElementById('radius_input').value;
        document.getElementById('lat_input').value = lat.toFixed(8);
        document.getElementById('lng_input').value = lng.toFixed(8);

        if (marker) map.removeLayer(marker);
        if (circle) map.removeLayer(circle);

        marker = L.marker([lat, lng]).addTo(map);
        circle = L.circle([lat, lng], { radius: radius, color: '#4f46e5', fillOpacity: 0.1 }).addTo(map);
    }

    function getCurrentLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(position => {
                updateMarker(position.coords.latitude, position.coords.longitude);
                map.setView([position.coords.latitude, position.coords.longitude], 17);
            }, () => alert("Gagal mendapatkan lokasi GPS."));
        }
    }

    document.getElementById('radius_input').addEventListener('input', function() {
        let lat = parseFloat(document.getElementById('lat_input').value);
        let lng = parseFloat(document.getElementById('lng_input').value);
        if (lat && lng) updateMarker(lat, lng, this.value);
    });
</script>

<?php 
include 'footer.php'; 
ob_end_flush();
?>