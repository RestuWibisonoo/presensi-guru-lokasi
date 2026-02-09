<?php
// export_pdf.php (printable page, user dapat Save as PDF via browser)
// same params and query logic as rekap.php
include 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit();
}

$jenis = $_GET['jenis'] ?? 'hari';
$jenis = in_array($jenis, ['hari','minggu','bulan']) ? $jenis : 'hari';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$minggu_awal = $_GET['minggu_awal'] ?? date('Y-m-d', strtotime('monday this week'));
$minggu_akhir = $_GET['minggu_akhir'] ?? date('Y-m-d', strtotime('sunday this week'));
$bulan = $_GET['bulan'] ?? date('Y-m');
$guru = $_GET['guru'] ?? '';

$esc_tanggal = mysqli_real_escape_string($koneksi,$tanggal);
$esc_minggu_awal = mysqli_real_escape_string($koneksi,$minggu_awal);
$esc_minggu_akhir = mysqli_real_escape_string($koneksi,$minggu_akhir);
$esc_bulan = mysqli_real_escape_string($koneksi,$bulan);
$esc_guru = mysqli_real_escape_string($koneksi,$guru);

$where = [];
if ($jenis === 'hari') $where[] = "a.tanggal = '$esc_tanggal'";
elseif ($jenis === 'minggu') $where[] = "a.tanggal BETWEEN '$esc_minggu_awal' AND '$esc_minggu_akhir'";
else $where[] = "DATE_FORMAT(a.tanggal, '%Y-%m') = '$esc_bulan'";
if ($esc_guru !== '') $where[] = "j.id_guru = " . (int)$esc_guru;
$where_sql = implode(' AND ', $where);

$sql = "
    SELECT a.tanggal, a.waktu_scan, a.status, u.nama_lengkap
    FROM absensi a
    JOIN jadwal j ON a.id_jadwal = j.id_jadwal
    JOIN users u ON j.id_guru = u.id
    WHERE $where_sql
    ORDER BY a.tanggal ASC, u.nama_lengkap ASC
";
$res = mysqli_query($koneksi, $sql);
if ($res === false) {
    die("Query error: " . mysqli_error($koneksi));
}

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Print Rekap Absensi</title>
<style>
body{font-family:Arial, Helvetica, sans-serif;margin:20px;color:#111}
h2{margin:0 0 8px 0}
.table{width:100%;border-collapse:collapse;margin-top:12px}
.table th, .table td{border:1px solid #ddd;padding:8px;text-align:left;font-size:13px}
.table th{background:#eee}
@media print{
    .no-print{display:none}
}
button{padding:8px 12px;border-radius:6px;background:#0d6efd;color:#fff;border:none;cursor:pointer}
</style>
</head>
<body>
    <div style="display:flex;justify-content:space-between;align-items:center">
        <div>
            <h2>Rekap Absensi</h2>
            <div style="color:#666;font-size:13px">
                Filter: <?= htmlspecialchars($jenis) ?> 
                <?php if ($jenis==='hari') echo " | Tanggal: ".htmlspecialchars($esc_tanggal);
                      elseif ($jenis==='minggu') echo " | Periode: ".htmlspecialchars($esc_minggu_awal)." s/d ".htmlspecialchars($esc_minggu_akhir);
                      else echo " | Bulan: ".htmlspecialchars($esc_bulan);
                ?>
                <?= $esc_guru ? " | Guru ID: ".htmlspecialchars($esc_guru) : "" ?>
            </div>
        </div>
        <div class="no-print">
            <button onclick="window.print()">Print / Save as PDF</button>
        </div>
    </div>

    <table class="table">
        <thead>
            <tr><th>No</th><th>Nama Guru</th><th>Tanggal</th><th>Waktu Scan</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php $no=1; while($r = mysqli_fetch_assoc($res)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($r['nama_lengkap']) ?></td>
                <td><?= htmlspecialchars($r['tanggal']) ?></td>
                <td><?= $r['waktu_scan'] ? htmlspecialchars($r['waktu_scan']) : '-' ?></td>
                <td><?= htmlspecialchars($r['status']) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
