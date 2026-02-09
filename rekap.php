<?php
include 'header.php'; 

// 1. CEK OTORISASI (Hanya Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// 2. INISIALISASI FILTER & PARAMETER
$jenis = $_GET['jenis'] ?? 'hari';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$minggu_awal = $_GET['minggu_awal'] ?? date('Y-m-d', strtotime('monday this week'));
$minggu_akhir = $_GET['minggu_akhir'] ?? date('Y-m-d', strtotime('sunday this week'));
$bulan = $_GET['bulan'] ?? date('Y-m');
$filter_guru = $_GET['guru'] ?? '';

$esc_guru = mysqli_real_escape_string($koneksi, $filter_guru);

// Mendapatkan Nama Hari Indonesia untuk filter harian
$hari_inggris = date('l', strtotime($tanggal));
$map_hari = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
$nama_hari_filter = $map_hari[$hari_inggris];

// 3. LOGIKA QUERY DATA
$rows = [];
$summary = ['hadir' => 0, 'telat' => 0, 'izin' => 0, 'sakit' => 0, 'dinas keluar' => 0, 'alpha' => 0, 'ganti' => 0];
$analisis_guru = [];

if ($jenis === 'hari') {
    // MODE HARIAN: LEFT JOIN agar jadwal yang belum absen muncul sebagai Alpha
    $sql = "SELECT j.*, u.nama_lengkap, r.nama_ruangan, a.status, a.waktu_scan, pg.nama_lengkap as pengganti
            FROM jadwal j
            JOIN users u ON j.id_guru = u.id
            JOIN ruangan r ON j.id_ruangan = r.id_ruangan
            LEFT JOIN absensi a ON j.id_jadwal = a.id_jadwal AND a.tanggal = '" . mysqli_real_escape_string($koneksi, $tanggal) . "'
            LEFT JOIN users pg ON a.id_guru_pengganti = pg.id
            WHERE j.hari = '$nama_hari_filter'";
            
    if ($filter_guru !== '') {
        $sql .= " AND j.id_guru = " . (int)$esc_guru;
    }
    $sql .= " ORDER BY j.jam_mulai ASC";
} else {
    // MODE MINGGUAN/BULANAN: Berdasarkan data yang tersimpan di tabel absensi
    $where_parts = [];
    if ($jenis === 'minggu') {
        $where_parts[] = "a.tanggal BETWEEN '" . mysqli_real_escape_string($koneksi, $minggu_awal) . "' AND '" . mysqli_real_escape_string($koneksi, $minggu_akhir) . "'";
    } else { 
        $where_parts[] = "DATE_FORMAT(a.tanggal, '%Y-%m') = '" . mysqli_real_escape_string($koneksi, $bulan) . "'";
    }

    if ($filter_guru !== '') {
        $where_parts[] = "j.id_guru = " . (int)$esc_guru;
    }
    $where_sql = implode(' AND ', $where_parts);

    $sql = "SELECT a.*, j.id_guru, j.jam_mulai, j.jam_selesai, j.mapel, r.nama_ruangan, 
                   u.nama_lengkap, pg.nama_lengkap as pengganti
            FROM absensi a
            JOIN jadwal j ON a.id_jadwal = j.id_jadwal
            JOIN users u ON j.id_guru = u.id
            JOIN ruangan r ON j.id_ruangan = r.id_ruangan
            LEFT JOIN users pg ON a.id_guru_pengganti = pg.id
            WHERE $where_sql
            ORDER BY a.tanggal ASC, j.jam_mulai ASC";
}

$result = mysqli_query($koneksi, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // 1. Jika mode harian dan status NULL, set ke Alpha
        if ($jenis === 'hari' && $row['status'] === null) {
            $row['status'] = 'Alpha';
        }

        $rows[] = $row;
        $st = strtolower(trim($row['status'])); // Gunakan trim untuk hapus spasi tak terlihat
        $id_g = $row['id_guru'];

        // 2. Hitung Summary untuk Chart (Pastikan kunci array sesuai)
        if ($st == 'hadir') $summary['hadir']++;
        elseif ($st == 'telat') $summary['telat']++;
        elseif (in_array($st, ['izin', 'sakit', 'dinas keluar', 'ganti'])) $summary['izin']++;
        else $summary['alpha']++; // Semua yang tidak terdaftar masuk ke Alpha

        // 3. Hitung Analisis Performa Per Guru
        if (!isset($analisis_guru[$id_g])) {
            $analisis_guru[$id_g] = [
                'nama' => $row['nama_lengkap'], 'total_sesi' => 0, 'menit_telat' => 0,
                'h' => 0, 't' => 0, 'i' => 0, 'a' => 0
            ];
        }

        $analisis_guru[$id_g]['total_sesi']++;

        if ($st == 'hadir') {
            $analisis_guru[$id_g]['h']++;
        } elseif ($st == 'telat') {
            $analisis_guru[$id_g]['t']++;
            // Hitung menit telat
            $w_scan = strtotime($row['waktu_scan']);
            $j_mulai = strtotime($row['jam_mulai']);
            if ($w_scan > $j_mulai) {
                $analisis_guru[$id_g]['menit_telat'] += round(($w_scan - $j_mulai) / 60);
            }
        } elseif (in_array($st, ['izin', 'sakit', 'dinas keluar', 'ganti'])) {
            $analisis_guru[$id_g]['i']++;
        } else {
            $analisis_guru[$id_g]['a']++; // Ini akan menghitung ALPHA di Mingguan/Bulanan
        }
    }
}
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root { 
        --primary: #4f46e5; --success: #10b981; --warning: #f59e0b; --danger: #ef4444; --info: #3b82f6; 
        --bg-body: #f8fafc; --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02);
    }
    body { background-color: var(--bg-body); font-family: 'Plus Jakarta Sans', sans-serif; }
    .rekap-container { max-width: 1280px; margin: auto; padding: 24px; }
    .page-title { font-weight: 700; color: #1e293b; font-size: 1.5rem; letter-spacing: -0.02em; margin-bottom: 20px; }
    .card { background: white; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: var(--card-shadow); padding: 24px; margin-bottom: 24px; }
    .form-label-custom { font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px; display: block; }
    .form-select, .form-control { border-radius: 12px; border: 1px solid #e2e8f0; padding: 10px 14px; font-size: 0.9rem; color: #1e293b; width: 100%; }
    
    .dashboard-grid { display: grid; grid-template-columns: 1fr 380px; gap: 24px; margin-bottom: 24px; }
    .stat-cards-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .stat-mini-card { padding: 20px; border-radius: 18px; position: relative; overflow: hidden; color: white; }
    .stat-mini-card small { font-weight: 600; font-size: 0.75rem; opacity: 0.9; text-transform: uppercase; }
    .stat-mini-card h3 { font-weight: 700; font-size: 1.75rem; margin: 4px 0 0 0; }
    
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e293b; color: #ffffff; font-weight: 600; text-transform: uppercase; font-size: 0.7rem; padding: 16px 24px; text-align: left; }
    td { padding: 16px 24px; border-bottom: 1px solid #f1f5f9; font-size: 0.875rem; vertical-align: middle; }
    .badge-status { padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
    .h-badge { background: #ecfdf5; color: #065f46; }
    .t-badge { background: #fffbeb; color: #92400e; }
    .i-badge { background: #eff6ff; color: #1e40af; }
    .a-badge { background: #fef2f2; color: #991b1b; }
    .btn-primary-custom { background: var(--primary); color: white; border: none; padding: 10px 24px; border-radius: 12px; font-weight: 600; cursor: pointer; }
    .btn-excel { background: var(--success); color: white; padding: 10px 20px; border-radius: 12px; text-decoration: none; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; }

    @media(max-width: 992px) { .dashboard-grid { grid-template-columns: 1fr; } }
</style>

<div class="rekap-container">
    <h1 class="page-title">Rekapitulasi Presensi</h1>

    <div class="card" style="border-top: 4px solid var(--primary);">
        <form method="GET" style="display:flex; gap:18px; flex-wrap:wrap; align-items:flex-end;">
            <div style="flex:1; min-width:160px;">
                <label class="form-label-custom">Jenis Laporan</label>
                <select name="jenis" class="form-select" onchange="this.form.submit()">
                    <option value="hari" <?= $jenis==='hari'?'selected':'' ?>>Harian</option>
                    <option value="minggu" <?= $jenis==='minggu'?'selected':'' ?>>Mingguan</option>
                    <option value="bulan" <?= $jenis==='bulan'?'selected':'' ?>>Bulanan</option>
                </select>
            </div>
            <?php if ($jenis === 'hari'): ?>
                <div style="flex:1;"><label class="form-label-custom">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?= $tanggal ?>"></div>
            <?php elseif ($jenis === 'minggu'): ?>
                <div style="flex:1;"><label class="form-label-custom">Mulai</label><input type="date" name="minggu_awal" class="form-control" value="<?= $minggu_awal ?>"></div>
                <div style="flex:1;"><label class="form-label-custom">Selesai</label><input type="date" name="minggu_akhir" class="form-control" value="<?= $minggu_akhir ?>"></div>
            <?php else: ?>
                <div style="flex:1;"><label class="form-label-custom">Bulan</label><input type="month" name="bulan" class="form-control" value="<?= $bulan ?>"></div>
            <?php endif; ?>
            <div style="flex:2;">
                <label class="form-label-custom">Tenaga Pendidik</label>
                <select name="guru" class="form-select">
                    <option value="">Semua Guru</option>
                    <?php 
                    $q_g = mysqli_query($koneksi, "SELECT id, nama_lengkap FROM users WHERE role='guru' ORDER BY nama_lengkap");
                    while($g = mysqli_fetch_assoc($q_g)) echo "<option value='{$g['id']}' ".($filter_guru==$g['id']?'selected':'').">{$g['nama_lengkap']}</option>";
                    ?>
                </select>
            </div>
            <button type="submit" class="btn-primary-custom">Tampilkan</button>
        </form>
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <h6 style="font-weight:700; color:#475569; margin-bottom:20px;">Ringkasan Data (<?= ucfirst($jenis) ?>)</h6>
            <div class="stat-cards-grid">
                <div class="stat-mini-card" style="background-color: var(--success);"><small>Hadir</small><h3><?= $summary['hadir'] ?></h3></div>
                <div class="stat-mini-card" style="background-color: var(--warning);"><small>Telat</small><h3><?= $summary['telat'] ?></h3></div>
                <div class="stat-mini-card" style="background-color: var(--info);"><small>Izin/Lainnya</small><h3><?= $summary['izin'] + $summary['sakit'] + $summary['dinas keluar'] + $summary['ganti'] ?></h3></div>
                <div class="stat-mini-card" style="background-color: var(--danger);"><small>Alpha</small><h3><?= $summary['alpha'] ?></h3></div>
            </div>
        </div>
        <div class="card" style="display:flex; flex-direction:column; align-items:center; justify-content:center;">
            <div style="position:relative; width: 220px; height: 220px;"><canvas id="absenChart"></canvas></div>
        </div>
    </div>

    <?php if($jenis === 'minggu' || $jenis === 'bulan'): ?>
    <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding: 20px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
            <h5 style="font-weight:700; margin:0;">Evaluasi Performa (<?= ucfirst($jenis) ?>)</h5>
            <a href="export_excel.php?<?= http_build_query($_GET) ?>" class="btn-excel"><i class="fas fa-file-excel"></i> Export ke Excel</a>
        </div>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Nama Guru</th>
                        <th>Total Sesi</th>
                        <th>Akumulasi Telat</th>
                        <th style="text-align:center">H</th>
                        <th style="text-align:center">T</th>
                        <th style="text-align:center">I/S/D</th>
                        <th style="text-align:center">Alpha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($analisis_guru)): ?><tr><td colspan="7" style="text-align:center; padding:40px;">Tidak ada data performa.</td></tr><?php endif; ?>
                    <?php foreach($analisis_guru as $ag): ?>
                    <tr>
                        <td style="font-weight:600;"><?= $ag['nama'] ?></td>
                        <td><?= $ag['total_sesi'] ?> Sesi</td>
                        <td style="color:<?= $ag['menit_telat'] > 0 ? 'var(--danger)' : 'var(--success)' ?>; font-weight:700;"><?= $ag['menit_telat'] ?> menit</td>
                        <td style="text-align:center"><?= $ag['h'] ?></td>
                        <td style="text-align:center"><?= $ag['t'] ?></td>
                        <td style="text-align:center"><?= $ag['i'] ?></td>
                        <td style="text-align:center; font-weight:700; color:var(--danger)"><?= $ag['a'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding: 20px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
            <h5 style="font-weight:700; margin:0;">Log Kehadiran Terperinci</h5>
            <?php if($jenis === 'hari'): ?>
                <a href="export_excel.php?<?= http_build_query($_GET) ?>" class="btn-excel"><i class="fas fa-file-excel"></i> Export ke Excel</a>
            <?php endif; ?>
        </div>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal / Waktu</th>
                        <th>Guru / Mapel</th>
                        <th>Ruangan</th>
                        <th>Status</th>
                        <th>Scan</th>
                        <th>Keterangan</th> 
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($rows)): ?><tr><td colspan="6" style="text-align:center; padding:40px;">Tidak ada log kehadiran ditemukan.</td></tr><?php endif; ?>
                    <?php foreach($rows as $r): 
                        $st = strtolower($r['status']);
                        $badge = ($st == 'hadir') ? 'h-badge' : (($st == 'telat') ? 't-badge' : (($st == 'alpha') ? 'a-badge' : 'i-badge'));
                        $tgl_log = $r['tanggal'] ?? $tanggal;
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:600; color:#1e293b;"><?= date('d M Y', strtotime($tgl_log)) ?></div>
                            <small class="text-muted"><?= substr($r['jam_mulai'],0,5) ?> - <?= substr($r['jam_selesai'],0,5) ?></small>
                        </td>
                        <td><b><?= $r['nama_lengkap'] ?></b><br><small><?= $r['mapel'] ?></small></td>
                        <td><?= $r['nama_ruangan'] ?></td>
                        <td><span class="badge-status <?= $badge ?>"><?= strtoupper($r['status']) ?></span></td>
                        <td style="font-weight:700"><?= $r['waktu_scan'] ?: '--:--' ?></td>
                        <td>
                            <?php if($r['pengganti']): ?>
                                <small style="color:var(--info); font-weight:600;"><i class="fas fa-user-friends"></i> Diganti: <?= $r['pengganti'] ?></small>
                            <?php else: ?>
                                <span style="color:#ccc;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('absenChart').getContext('2d');
    const totalData = [<?= $summary['hadir'] ?>, <?= $summary['telat'] ?>, <?= $summary['izin'] + $summary['sakit'] + $summary['dinas keluar'] + $summary['ganti'] ?>, <?= $summary['alpha'] ?>];
    const totalSum = totalData.reduce((a, b) => a + b, 0);

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Hadir', 'Telat', 'Izin/Lainnya', 'Alpha'],
            datasets: [{
                data: totalData,
                backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#ef4444'],
                borderWidth: 0
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            cutout: '70%', 
            plugins: { 
                legend: { 
                    position: 'bottom', 
                    labels: { usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } 
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.parsed;
                            let percentage = totalSum > 0 ? ((value / totalSum) * 100).toFixed(1) + '%' : '0%';
                            return label + ': ' + value + ' (' + percentage + ')';
                        }
                    }
                }
            } 
        }
    });
</script>

<?php include 'footer.php'; ?>