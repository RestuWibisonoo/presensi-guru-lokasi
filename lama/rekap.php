<?php
include 'header.php'; 

// Cek otorisasi
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// --- INISIALISASI FILTER ---
$jenis = $_GET['jenis'] ?? 'hari';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$minggu_awal = $_GET['minggu_awal'] ?? date('Y-m-d', strtotime('monday this week'));
$minggu_akhir = $_GET['minggu_akhir'] ?? date('Y-m-d', strtotime('sunday this week'));
$bulan = $_GET['bulan'] ?? date('Y-m');
$filter_guru = $_GET['guru'] ?? '';

$esc_guru = mysqli_real_escape_string($koneksi, $filter_guru);

// --- QUERY FILTER ---
$where_parts = [];
if ($jenis === 'hari') {
    $where_parts[] = "a.tanggal = '" . mysqli_real_escape_string($koneksi, $tanggal) . "'";
} elseif ($jenis === 'minggu') {
    $where_parts[] = "a.tanggal BETWEEN '" . mysqli_real_escape_string($koneksi, $minggu_awal) . "' AND '" . mysqli_real_escape_string($koneksi, $minggu_akhir) . "'";
} else { 
    $where_parts[] = "DATE_FORMAT(a.tanggal, '%Y-%m') = '" . mysqli_real_escape_string($koneksi, $bulan) . "'";
}

if ($filter_guru !== '') {
    $where_parts[] = "j.id_guru = " . (int)$esc_guru;
}
$where_sql = implode(' AND ', $where_parts);

// PERBAIKAN UTAMA: Tambahkan j.id_guru ke dalam SELECT
$sql = "SELECT a.*, j.id_guru, j.jam_mulai, j.jam_selesai, j.mapel, r.nama_ruangan, 
               u.nama_lengkap, pg.nama_lengkap as pengganti
        FROM absensi a
        JOIN jadwal j ON a.id_jadwal = j.id_jadwal
        JOIN users u ON j.id_guru = u.id
        JOIN ruangan r ON j.id_ruangan = r.id_ruangan
        LEFT JOIN users pg ON a.id_guru_pengganti = pg.id
        WHERE $where_sql
        ORDER BY a.tanggal ASC, j.jam_mulai ASC";

$result = mysqli_query($koneksi, $sql);
$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
}

// --- LOGIKA ANALITIK ---
$summary = ['hadir' => 0, 'telat' => 0, 'izin' => 0, 'sakit' => 0, 'dinas keluar' => 0, 'alpha' => 0, 'ganti' => 0];
$analisis_guru = [];

foreach ($rows as $r) {
    $st = strtolower($r['status']);
    $id_g = $r['id_guru']; // Sekarang sudah tidak error karena sudah dipanggil di SQL
    
    if (isset($summary[$st])) { $summary[$st]++; } else { $summary['alpha']++; }

    if (!isset($analisis_guru[$id_g])) {
        $analisis_guru[$id_g] = [
            'nama' => $r['nama_lengkap'], 'total_masuk' => 0, 'menit_telat' => 0,
            'h' => 0, 't' => 0, 'i' => 0, 's' => 0, 'd' => 0, 'a' => 0, 'g' => 0
        ];
    }

    if (in_array($st, ['hadir', 'telat', 'ganti'])) { $analisis_guru[$id_g]['total_masuk']++; }

    if ($st === 'telat' && !empty($r['waktu_scan'])) {
        $awal = strtotime($r['jam_mulai']);
        $scan = strtotime($r['waktu_scan']);
        $diff = round(($scan - $awal) / 60);
        if ($diff > 0) $analisis_guru[$id_g]['menit_telat'] += $diff;
    }

    if($st == 'hadir') $analisis_guru[$id_g]['h']++;
    elseif($st == 'telat') $analisis_guru[$id_g]['t']++;
    elseif($st == 'izin') $analisis_guru[$id_g]['i']++;
    elseif($st == 'sakit') $analisis_guru[$id_g]['s']++;
    elseif($st == 'dinas keluar') $analisis_guru[$id_g]['d']++;
    elseif($st == 'ganti') $analisis_guru[$id_g]['g']++;
    else $analisis_guru[$id_g]['a']++;
}
?>

<style>
    /* DESAIN MODERN */
    .rekap-container { max-width: 1200px; margin: auto; padding: 10px; }
    .card-filter { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 25px; border-left: 5px solid #4CAF50; }
    .stat-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; margin-bottom: 25px; }
    .stat-card { background: white; padding: 15px; border-radius: 12px; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-bottom: 4px solid #ddd; }
    .stat-card h3 { margin: 5px 0; font-size: 24px; color: #333; }
    .stat-card p { margin: 0; font-size: 12px; color: #888; font-weight: bold; text-transform: uppercase; }
    
    /* Warna Stat */
    .border-hadir { border-bottom-color: #2ecc71; } .text-hadir { color: #2ecc71; }
    .border-telat { border-bottom-color: #f1c40f; } .text-telat { color: #f1c40f; }
    .border-izin { border-bottom-color: #3498db; } .text-izin { color: #3498db; }
    .border-alpha { border-bottom-color: #e74c3c; } .text-alpha { color: #e74c3c; }

    .table-section { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 25px; }
    .table-section h4 { margin-top: 0; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; color: #444; }
    
    table { width: 100%; border-collapse: collapse; }
    th { background: #f8f9fa; color: #666; font-size: 13px; text-align: left; padding: 12px; border-bottom: 2px solid #eee; }
    td { padding: 12px; border-bottom: 1px solid #f1f1f1; font-size: 14px; color: #555; }
    tr:hover { background: #fcfcfc; }

    .badge { padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: bold; }
    .bg-hadir { background: #e8f5e9; color: #2e7d32; }
    .bg-telat { background: #fffde7; color: #f57f17; }
    .bg-izin { background: #e3f2fd; color: #1565c0; }
    .bg-alpha { background: #ffebee; color: #c62828; }

    .btn-print { background: #4CAF50; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: bold; display: flex; align-items: center; gap: 8px; }
</style>

<div class="rekap-container">
    <div class="card-filter">
        <h3 style="margin-top:0;"><i class="fas fa-filter"></i> Filter Rekapitulasi</h3>
        <form method="GET" class="filter-row" style="display:flex; gap:15px; flex-wrap:wrap; align-items:flex-end;">
            <div class="field">
                <label class="form-label">Mode</label>
                <select name="jenis" class="form-control" onchange="this.form.submit()">
                    <option value="hari" <?= $jenis==='hari'?'selected':'' ?>>Harian</option>
                    <option value="minggu" <?= $jenis==='minggu'?'selected':'' ?>>Mingguan</option>
                    <option value="bulan" <?= $jenis==='bulan'?'selected':'' ?>>Bulanan</option>
                </select>
            </div>
            <?php if ($jenis === 'hari'): ?>
                <div class="field"><label class="form-label">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?= $tanggal ?>"></div>
            <?php elseif ($jenis === 'minggu'): ?>
                <div class="field"><label class="form-label">Mulai</label><input type="date" name="minggu_awal" class="form-control" value="<?= $minggu_awal ?>"></div>
                <div class="field"><label class="form-label">Selesai</label><input type="date" name="minggu_akhir" class="form-control" value="<?= $minggu_akhir ?>"></div>
            <?php else: ?>
                <div class="field"><label class="form-label">Bulan</label><input type="month" name="bulan" class="form-control" value="<?= $bulan ?>"></div>
            <?php endif; ?>
            <div class="field" style="flex:1;">
                <label class="form-label">Nama Guru</label>
                <select name="guru" class="form-control">
                    <option value="">-- Semua Guru --</option>
                    <?php 
                    $q_g = mysqli_query($koneksi, "SELECT id, nama_lengkap FROM users WHERE role='guru' ORDER BY nama_lengkap");
                    while($g = mysqli_fetch_assoc($q_g)) echo "<option value='{$g['id']}' ".($filter_guru==$g['id']?'selected':'').">{$g['nama_lengkap']}</option>";
                    ?>
                </select>
            </div>
            <button class="btn-print" style="background:#4f46e5;"><i class="fas fa-search"></i> Cari</button>
        </form>
    </div>

    <div class="stat-row">
        <div class="stat-card border-hadir"><p>Hadir</p><h3 class="text-hadir"><?= $summary['hadir'] ?></h3></div>
        <div class="stat-card border-telat"><p>Telat</p><h3 class="text-telat"><?= $summary['telat'] ?></h3></div>
        <div class="stat-card border-izin"><p>Izin/Sakit</p><h3 class="text-izin"><?= $summary['izin'] + $summary['sakit'] ?></h3></div>
        <div class="stat-card border-alpha"><p>Tanpa Ket</p><h3 class="text-alpha"><?= $summary['alpha'] ?></h3></div>
        <div class="stat-card" style="border-bottom-color:#8e44ad;"><p>Total Log</p><h3 style="color:#8e44ad;"><?= count($rows) ?></h3></div>
    </div>

    <div class="table-section">
        <h4><i class="fas fa-list-ul"></i> Log Kehadiran Terperinci</h4>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Tgl / Waktu</th>
                        <th>Guru & Mapel</th>
                        <th>Ruang</th>
                        <th>Scan</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($rows)) echo "<tr><td colspan='6' style='text-align:center; padding:30px;'>Tidak ada data ditemukan.</td></tr>"; ?>
                    <?php foreach($rows as $r): 
                        $st = strtolower($r['status']);
                        $badge = ($st == 'hadir') ? 'bg-hadir' : (($st == 'telat') ? 'bg-telat' : (($st == 'alpha') ? 'bg-alpha' : 'bg-izin'));
                    ?>
                    <tr>
                        <td><?= date('d/m/y', strtotime($r['tanggal'])) ?><br><small style="color:#999"><?= substr($r['jam_mulai'],0,5) ?>-<?= substr($r['jam_selesai'],0,5) ?></small></td>
                        <td><b><?= $r['nama_lengkap'] ?></b><br><small style="color:#666"><?= $r['mapel'] ?></small></td>
                        <td><span style="color:#2980b9; font-weight:600;"><?= $r['nama_ruangan'] ?></span></td>
                        <td><b><?= $r['waktu_scan'] ?: '--:--' ?></b></td>
                        <td><span class="badge <?= $badge ?>"><?= strtoupper($r['status']) ?></span></td>
                        <td><small><?= $r['pengganti'] ? "Diganti: ".$r['pengganti'] : "-" ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if($jenis === 'bulan'): ?>
    <div class="table-section" style="border-top: 5px solid #8e44ad;">
        <h4><i class="fas fa-user-chart"></i> Analisis Performa Guru</h4>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Nama Guru</th>
                        <th>Masuk</th>
                        <th>Telat (Min)</th>
                        <th>H</th><th>T</th><th>I/S</th><th>A</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($analisis_guru as $ag): ?>
                    <tr>
                        <td><b><?= $ag['nama'] ?></b></td>
                        <td><span class="badge" style="background:#f3e5f5; color:#7b1fa2;"><?= $ag['total_masuk'] ?> Sesi</span></td>
                        <td style="color:<?= $ag['menit_telat'] > 0 ? '#e74c3c' : '#2ecc71' ?>; font-weight:bold;"><?= $ag['menit_telat'] ?> m</td>
                        <td><?= $ag['h'] ?></td><td><?= $ag['t'] ?></td><td><?= $ag['i'] + $ag['s'] ?></td><td><?= $ag['a'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>