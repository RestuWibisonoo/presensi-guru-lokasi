<?php

include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Filter tanggal
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Rekap Absensi dengan GPS</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { font-family: Arial; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .maps-container { display: flex; gap: 20px; }
        #map { height: 600px; flex: 2; border-radius: 10px; border: 1px solid #ccc; }
        .data-sidebar { flex: 1; background: #f8f9fa; padding: 15px; border-radius: 10px; }
        .filter-box { background: #e9ecef; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .location-marker { cursor: pointer; }
        .location-valid { color: #28a745; }
        .location-invalid { color: #dc3545; }
        .location-no-gps { color: #6c757d; }
        .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table th, .table td { padding: 8px; border: 1px solid #ddd; }
        .table th { background: #2e7d32; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Rekap Absensi dengan Lokasi GPS</h1>
            <a href="rekap.php">← Kembali ke Rekap Biasa</a>
        </div>
        
        <div class="filter-box">
            <form method="GET">
                <label>Pilih Tanggal:</label>
                <input type="date" name="tanggal" value="<?php echo $tanggal; ?>">
                <button type="submit">Filter</button>
            </form>
        </div>
        
        <div class="maps-container">
            <div id="map"></div>
            
            <div class="data-sidebar">
                <h3>Data Absensi <?php echo date('d/m/Y', strtotime($tanggal)); ?></h3>
                
                <?php
                $query = "SELECT a.*, u.nama_lengkap, r.nama_ruangan, j.mapel,
                         CASE 
                            WHEN a.lokasi_valid = 'valid' THEN '📍 Valid'
                            WHEN a.lokasi_valid = 'invalid' THEN '❌ Invalid'
                            ELSE '⚪ No GPS'
                         END as status_lokasi
                  FROM absensi a
                  JOIN users u ON a.id_jadwal IN (SELECT id_jadwal FROM jadwal WHERE id_guru = u.id)
                  JOIN jadwal j ON a.id_jadwal = j.id_jadwal
                  JOIN ruangan r ON j.id_ruangan = r.id_ruangan
                  WHERE a.tanggal = '$tanggal'
                  ORDER BY a.waktu_scan";
                
                $result = mysqli_query($koneksi, $query);
                ?>
                
                <table class="table">
                    <tr><th>Guru</th><th>Ruangan</th><th>Waktu</th><th>Lokasi</th></tr>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['nama_lengkap']; ?></td>
                        <td><?php echo $row['nama_ruangan']; ?></td>
                        <td><?php echo $row['waktu_scan']; ?></td>
                        <td class="<?php 
                            echo $row['lokasi_valid'] == 'valid' ? 'location-valid' : 
                                   ($row['lokasi_valid'] == 'invalid' ? 'location-invalid' : 'location-no-gps');
                        ?>">
                            <?php echo $row['status_lokasi']; ?>
                            <?php if($row['jarak_meter']): ?>
                                (<?php echo $row['jarak_meter']; ?>m)
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Initialize map
        const map = L.map('map').setView([-6.2088, 106.8456], 15);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        
        // Add markers for each attendance with location
        <?php
        mysqli_data_seek($result, 0);
        while($row = mysqli_fetch_assoc($result)):
            if ($row['latitude'] && $row['longitude']):
        ?>
            L.marker([<?php echo $row['latitude']; ?>, <?php echo $row['longitude']; ?>])
                .addTo(map)
                .bindPopup(`
                    <strong><?php echo $row['nama_lengkap']; ?></strong><br>
                    Ruang: <?php echo $row['nama_ruangan']; ?><br>
                    Mapel: <?php echo $row['mapel']; ?><br>
                    Waktu: <?php echo $row['waktu_scan']; ?><br>
                    Status: <?php echo $row['status_lokasi']; ?><br>
                    <?php if($row['jarak_meter']): ?>
                    Jarak: <?php echo $row['jarak_meter']; ?>m
                    <?php endif; ?>
                `);
        <?php
            endif;
        endwhile;
        ?>
    </script>
</body>
</html>