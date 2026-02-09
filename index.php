<?php
ob_start();

include 'header.php'; // Otomatis menyertakan koneksi.php, session_start, dan setting timezone

// 1. CEK OTORISASI & HAK AKSES
// Jika belum login sama sekali, lempar ke login.php
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

// Jika sudah login tapi BUKAN admin DAN BUKAN guru piket, lempar ke login.php (atau scan.php) secara diam-diam
if ($_SESSION['role'] !== 'admin' && (!isset($is_piket_hari_ini) || $is_piket_hari_ini === false)) {
    header("Location: login.php");
    exit();
}

// 2. DATA WAKTU
$tanggal_hari_ini = date('Y-m-d');
$waktu_sekarang = date('H:i:s');

// 3. AMBIL DAFTAR GURU (Untuk pilihan Guru Pengganti di Modal)
$list_guru = mysqli_query($koneksi, "SELECT id, nama_lengkap FROM users WHERE role = 'guru' ORDER BY nama_lengkap ASC");
?>

<style>
    /* --- CSS LAYOUT ASLI --- */
    .info {
        background: linear-gradient(135deg, #4CAF50, #8BC34A);
        margin: 15px;
        padding: 14px;
        border-radius: 14px;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .wrapper {
        display: flex;
        gap: 15px;
        padding: 0 15px 15px 15px;
    }

    .column {
        flex: 1;
        background: white;
        border-radius: 12px;
        padding: 15px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
    }

    h3 {
        margin-top: 0;
        font-size: 16px;
        border-bottom: 2px solid #f1f1f1;
        padding-bottom: 10px;
    }

    /* --- CSS TABEL --- */
    .table-responsive {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        background: #3498db;
        color: white;
        padding: 10px;
        font-size: 13px;
        text-align: left;
        white-space: nowrap;
    }

    td {
        padding: 10px;
        border-bottom: 1px solid #eee;
        font-size: 13px;
        vertical-align: middle;
    }

    /* --- BADGE STATUS --- */
    .status-badge {
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: bold;
        color: white;
        display: inline-block;
    }

    .status-hadir {
        background: #27ae60 !important;
    }

    .status-telat {
        background: #f1c40f !important;
        color: black !important;
    }

    .status-alpha {
        background: #e74c3c !important;
    }

    .status-belum {
        background: #2980b9 !important;
    }

    .status-menunggu {
        background: #7f8c8d !important;
    }

    .status-izin {
        background: #9b59b6 !important;
    }

    /* --- CSS MODAL --- */
    .modal {
        display: none;
        position: fixed;
        z-index: 2000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
    }

    .modal-content {
        background: white;
        margin: 10% auto;
        padding: 25px;
        border-radius: 12px;
        width: 90%;
        max-width: 400px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        font-weight: bold;
        margin-bottom: 5px;
        font-size: 13px;
    }

    .form-group select {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #ccc;
        font-size: 14px;
    }

    .btn-simpan {
        background: #27ae60;
        color: white;
        border: none;
        padding: 12px;
        width: 100%;
        border-radius: 6px;
        cursor: pointer;
        font-weight: bold;
        font-size: 14px;
        margin-top: 10px;
    }

    .btn-batal {
        background: #95a5a6;
        color: white;
        border: none;
        padding: 10px;
        width: 100%;
        border-radius: 6px;
        cursor: pointer;
        margin-top: 8px;
    }

    @media(max-width:1024px) {
        .wrapper {
            flex-direction: column;
        }
    }
</style>

<div class="info">
    <div>
        <div style="font-size:12px; opacity:0.9;"><i class="fas fa-calendar-day"></i>
            <?= $nama_hari_id?>,
            <?= date('d M Y')?>
        </div>
        <div style="font-size:22px; font-weight:bold;" id="jamRealtime">00:00:00</div>
    </div>
    <div style="text-align:right;">
        <div style="font-size:12px; opacity:0.9;">Petugas Aktif:</div>
        <div style="font-size:14px; font-weight:600;">
            <?= $_SESSION['nama_lengkap']?>
        </div>
    </div>
</div>

<div class="wrapper">
    <div class="column">
        <h3 style="color:#e74c3c;"><i class="fas fa-user-clock"></i> Belum Masuk & Alpha</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Waktu</th>
                        <th>Guru / Mapel</th>
                        <th>Ruangan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
$query = "SELECT j.*, u.nama_lengkap, r.nama_ruangan, a.status AS status_absen, a.waktu_scan 
                          FROM jadwal j
                          JOIN users u ON j.id_guru = u.id
                          JOIN ruangan r ON j.id_ruangan = r.id_ruangan
                          LEFT JOIN absensi a ON j.id_jadwal = a.id_jadwal AND a.tanggal = '$tanggal_hari_ini'
                          WHERE j.hari = '$nama_hari_id'
                          ORDER BY j.jam_mulai ASC";

$result = mysqli_query($koneksi, $query);
$no_kiri = 1;

while ($d = mysqli_fetch_assoc($result)) {
    $st_db = $d['status_absen'];

    if (!$st_db || $st_db == 'Alpha') {
        $jam_mulai = strtotime($d['jam_mulai']);
        $jam_selesai = strtotime($d['jam_selesai']);
        $now = strtotime($waktu_sekarang);

        if ($now < $jam_mulai) {
            $status_txt = "Menunggu";
            $cls = "status-menunggu";
        }
        elseif ($now >= $jam_mulai && $now <= $jam_selesai) {
            $status_txt = "Belum Masuk";
            $cls = "status-belum";
        }
        else {
            $status_txt = "Alpha";
            $cls = "status-alpha";
        }

        echo "<tr>
                            <td>$no_kiri</td>
                            <td style='white-space:nowrap;'>" . substr($d['jam_mulai'], 0, 5) . " - " . substr($d['jam_selesai'], 0, 5) . "</td>
                            <td><b>{$d['nama_lengkap']}</b><br><small style='color:#666'>{$d['mapel']}</small></td>
                            <td><span style='color:#2980b9; font-weight:600;'>{$d['nama_ruangan']}</span></td>
                            <td><span class='status-badge $cls'>$status_txt</span></td> <td>
                                <button onclick='bukaModalPiket({$d['id_jadwal']}, \"{$d['nama_lengkap']}\")' 
                                        style='background:#f39c12; color:white; border:none; padding:6px 10px; border-radius:5px; cursor:pointer;'>
                                    <i class='fas fa-edit'></i> Absen
                                </button>
                            </td>
                        </tr>";
        $no_kiri++;
    }
}
?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="column">
        <h3 style="color:#27ae60;"><i class="fas fa-check-circle"></i> Terkonfirmasi</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Waktu</th>
                        <th>Guru / Mapel</th>
                        <th>Ruangan</th>
                        <th>Status</th>
                        <th>Scan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
mysqli_data_seek($result, 0);
$no_kanan = 1;

while ($d = mysqli_fetch_assoc($result)) {
    $st = $d['status_absen'];

    if ($st && $st != 'Alpha') {
        $cls = 'status-hadir';
        if ($st == 'Telat')
            $cls = 'status-telat';
        if (in_array($st, ['Izin', 'Sakit', 'Dinas Keluar', 'Ganti']))
            $cls = 'status-izin';

        $jam_scan = !empty($d['waktu_scan']) ? substr($d['waktu_scan'], 0, 5) : "--:--";

        echo "<tr>
                            <td>$no_kanan</td>
                            <td style='white-space:nowrap;'>" . substr($d['jam_mulai'], 0, 5) . " - " . substr($d['jam_selesai'], 0, 5) . "</td>
                            <td>{$d['nama_lengkap']}<br><small>{$d['mapel']}</small></td>
                            <td><b style='color:#2980b9;'>{$d['nama_ruangan']}</b></td>
                            <td><span class='status-badge $cls'>$st</span></td>
                            <td>$jam_scan</td>
                        </tr>";
        $no_kanan++;
    }
}
?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalPiket" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle" style="margin-top:0; color:#333;">Absen Manual</h3>
        <hr style="border:0; border-top:1px solid #eee;">

        <form action="proses_piket.php" method="POST">
            <input type="hidden" name="id_jadwal" id="modal_id_jadwal">

            <div class="form-group">
                <label>Keterangan Absensi:</label>
                <select name="status" id="selectStatus" onchange="togglePengganti()" required>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Dinas Keluar">Dinas Keluar</option>
                    <option value="Ganti">Ganti (Ada Pengganti)</option>
                </select>
            </div>

            <div class="form-group" id="divPengganti" style="display:none;">
                <label>Pilih Guru Pengganti:</label>
                <select name="id_pengganti">
                    <option value="">-- Cari Nama Guru --</option>
                    <?php
mysqli_data_seek($list_guru, 0);
while ($rg = mysqli_fetch_assoc($list_guru)) {
    echo "<option value='{$rg['id']}'>{$rg['nama_lengkap']}</option>";
}
?>
                </select>
            </div>

            <button type="submit" class="btn-simpan">Simpan Data</button>
            <button type="button" class="btn-batal" onclick="tutupModal()">Batal</button>
        </form>
    </div>
</div>

<script>

    let serverTime = <?= time() * 1000?>;
    function updateClock() {
        serverTime += 1000;
        let date = new Date(serverTime);
        let h = String(date.getHours()).padStart(2, '0');
        let m = String(date.getMinutes()).padStart(2, '0');
        let s = String(date.getSeconds()).padStart(2, '0');
        document.getElementById("jamRealtime").innerHTML = h + ":" + m + ":" + s;
    }
    setInterval(updateClock, 1000);
    updateClock();

    function bukaModalPiket(id, nama) {
        document.getElementById('modal_id_jadwal').value = id;
        document.getElementById('modalTitle').innerText = "Absen: " + nama;
        document.getElementById('modalPiket').style.display = 'block';
    }

    function tutupModal() {
        document.getElementById('modalPiket').style.display = 'none';
    }

    function togglePengganti() {
        const status = document.getElementById('selectStatus').value;
        const div = document.getElementById('divPengganti');
        div.style.display = (status === 'Ganti') ? 'block' : 'none';
    }

    window.onclick = function (event) {

        let modal = document.getElementById('modalPiket');
        if (event.target == modal) { tutupModal(); }
    }

    setInterval(() => {
        fetch("auto_alpha.php")
            .then(res => res.text())
            .then(txt => console.log("System Sync: OK"));
    }, 60000);
</script>

<?php include 'footer.php'; ?>