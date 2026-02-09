<?php
// export_excel.php
include 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit();
}

// same params as rekap.php
$jenis = $_GET['jenis'] ?? 'hari';
$jenis = in_array($jenis, ['hari','minggu','bulan']) ? $jenis : 'hari';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$minggu_awal = $_GET['minggu_awal'] ?? date('Y-m-d', strtotime('monday this week'));
$minggu_akhir = $_GET['minggu_akhir'] ?? date('Y-m-d', strtotime('sunday this week'));
$bulan = $_GET['bulan'] ?? date('Y-m');
$guru = $_GET['guru'] ?? '';

$esc_tanggal = mysqli_real_escape_string($koneksi, $tanggal);
$esc_minggu_awal = mysqli_real_escape_string($koneksi, $minggu_awal);
$esc_minggu_akhir = mysqli_real_escape_string($koneksi, $minggu_akhir);
$esc_bulan = mysqli_real_escape_string($koneksi, $bulan);
$esc_guru = mysqli_real_escape_string($koneksi, $guru);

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

// set headers untuk excel (xls)
$filename = "rekap_absensi_" . date('Ymd_Hi') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// print simple HTML table (Excel bisa membaca)
echo "<table border='1'>";
echo "<tr><th>No</th><th>Nama Guru</th><th>Tanggal</th><th>Waktu Scan</th><th>Status</th></tr>";
$no = 1;
while ($r = mysqli_fetch_assoc($res)) {
    echo "<tr>";
    echo "<td>" . $no++ . "</td>";
    echo "<td>" . htmlspecialchars($r['nama_lengkap']) . "</td>";
    echo "<td>" . htmlspecialchars($r['tanggal']) . "</td>";
    echo "<td>" . ($r['waktu_scan'] ? htmlspecialchars($r['waktu_scan']) : '-') . "</td>";
    echo "<td>" . htmlspecialchars($r['status']) . "</td>";
    echo "</tr>";
}
echo "</table>";
exit();
