<?php
include 'koneksi.php'; // Sesuaikan dengan nama file koneksi Anda
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { exit; }

$bulan = $_GET['bulan'] ?? date('Y-m');
$filter_guru = $_GET['guru'] ?? '';
$filename = "Evaluasi_Performa_Guru_" . $bulan . ".xls";

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");

// Logika query yang sama dengan file utama
$where_parts = ["DATE_FORMAT(a.tanggal, '%Y-%m') = '" . mysqli_real_escape_string($koneksi, $bulan) . "'"];
if ($filter_guru !== '') { $where_parts[] = "j.id_guru = " . (int)$filter_guru; }
$where_sql = implode(' AND ', $where_parts);

$sql = "SELECT a.*, j.id_guru, j.jam_mulai, u.nama_lengkap FROM absensi a
        JOIN jadwal j ON a.id_jadwal = j.id_jadwal
        JOIN users u ON j.id_guru = u.id
        WHERE $where_sql";

$result = mysqli_query($koneksi, $sql);
$analisis = [];

while ($r = mysqli_fetch_assoc($result)) {
    $id_g = $r['id_guru'];
    $st = strtolower($r['status']);
    if (!isset($analisis[$id_g])) {
        $analisis[$id_g] = ['nama' => $r['nama_lengkap'], 'total' => 0, 'telat_min' => 0, 'h'=>0, 't'=>0, 'i'=>0, 's'=>0, 'a'=>0, 'g'=>0];
    }
    if (in_array($st, ['hadir', 'telat', 'ganti'])) { $analisis[$id_g]['total']++; }
    if ($st === 'telat' && !empty($r['waktu_scan'])) {
        $diff = round((strtotime($r['waktu_scan']) - strtotime($r['jam_mulai'])) / 60);
        if ($diff > 0) $analisis[$id_g]['telat_min'] += $diff;
    }
    if($st == 'hadir') $analisis[$id_g]['h']++;
    elseif($st == 'telat') $analisis[$id_g]['t']++;
    elseif(in_array($st, ['izin', 'sakit'])) $analisis[$id_g]['i']++;
    else $analisis[$id_g]['a']++;
}
?>

<table border="1">
    <tr>
        <th colspan="7" style="font-size: 16px;">EVALUASI PERFORMA GURU - BULAN <?= $bulan ?></th>
    </tr>
    <tr style="background-color: #f2f2f2;">
        <th>Nama Guru</th>
        <th>Total Sesi Mengajar</th>
        <th>Total Keterlambatan (Menit)</th>
        <th>Hadir (H)</th>
        <th>Telat (T)</th>
        <th>Izin/Sakit (I/S)</th>
        <th>Tanpa Ket (A)</th>
    </tr>
    <?php foreach($analisis as $ag): ?>
    <tr>
        <td><?= $ag['nama'] ?></td>
        <td><?= $ag['total'] ?></td>
        <td><?= $ag['telat_min'] ?></td>
        <td><?= $ag['h'] ?></td>
        <td><?= $ag['t'] ?></td>
        <td><?= $ag['i'] ?></td>
        <td><?= $ag['a'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>