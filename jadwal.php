<?php

include 'header.php'; // Otomatis include koneksi.php, session_start, timezone, dan nama_hari_id

// Cek hak akses Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Ambil data Guru -> simpan ke array agar pointer mysqli tidak bermasalah
$guru_query = "SELECT id, nama_lengkap FROM users WHERE role = 'guru' ORDER BY nama_lengkap ASC";
$guru_result = mysqli_query($koneksi, $guru_query);
$gurus = [];
if ($guru_result) {
    while ($g = mysqli_fetch_assoc($guru_result)) $gurus[] = $g;
}

// Ambil data Ruangan -> simpan ke array
$ruangan_query = "SELECT id_ruangan, nama_ruangan FROM ruangan ORDER BY nama_ruangan ASC";
$ruangan_result = mysqli_query($koneksi, $ruangan_query);
$ruangans = [];
if ($ruangan_result) {
    while ($r = mysqli_fetch_assoc($ruangan_result)) $ruangans[] = $r;
}

// Ambil data jadwal (lengkap)
$jadwal_query = "
    SELECT 
        j.id_jadwal, 
        j.id_guru,
        j.id_ruangan,
        u.nama_lengkap AS nama_guru, 
        r.nama_ruangan, 
        j.hari, 
        j.jam_mulai, 
        j.jam_selesai,
        COALESCE(j.mapel, '') AS mapel
    FROM 
        jadwal j
    JOIN 
        users u ON j.id_guru = u.id
    JOIN 
        ruangan r ON j.id_ruangan = r.id_ruangan
    ORDER BY 
        FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), 
        j.jam_mulai ASC
";
$jadwal_result = mysqli_query($koneksi, $jadwal_query);

// Status pesan (dari proses_jadwal.php)
$pesan_status = $_SESSION['pesan_status'] ?? null;
unset($_SESSION['pesan_status']);

$hari_options = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
?>

<style>
/* Style khusus untuk halaman jadwal */
.wrapper { padding:0 15px 15px 15px; }

.content-card {
    background:white;
    border-radius:12px;
    padding:15px;
    box-shadow:0 6px 20px rgba(0,0,0,0.1);
    margin-bottom:20px;
}

.content-card h2 {
    margin-top:0; margin-bottom:15px; color:#333; font-size:16px;
    border-bottom:1px solid #eee; padding-bottom:10px;
}

.form-row { display:flex; gap:15px; flex-wrap:wrap; margin-bottom:10px; }
.form-group { flex:1; min-width:200px; }
.form-group label { display:block; margin-bottom:5px; font-weight:600; color:#555; font-size:14px; }

.form-group input, .form-group select {
    width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;
    font-size:14px; background:#f9f9f9; box-sizing: border-box;
}

.form-actions { margin-top:15px; display:flex; gap:10px; }

.btn-primary { background:#3498db; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:600; font-size:14px; }
.btn-cancel { background:#e0e0e0; color:#333; padding:10px 20px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:600; display:inline-block; }

table { width:100%; border-collapse:collapse; }
th { background:#3498db; color:white; padding:10px; font-size:14px; text-align:left; }
td { padding:9px; border-bottom:1px solid #eee; font-size:14px; }

.edit-btn { background:#f1c40f; color:#000; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:600; margin-right:5px; display:inline-block; }
.hapus-btn { background:#e74c3c; color:white; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:600; display:inline-block; }

.info {
    background: linear-gradient(135deg,#4CAF50,#8BC34A);
    margin: 15px; padding:14px; border-radius:14px; color:white;
    display:flex; justify-content:space-between;
}
</style>

<div class="info">
    <span><i class="fas fa-calendar-alt"></i> <?= $nama_hari_id . ", " . date('d M Y'); ?></span>
    <span id="jamRealtime">--:--:--</span>
</div>

<div class="wrapper">

    <?php if ($pesan_status): ?>
        <div style="padding:12px; margin-bottom:15px; border-radius:8px; font-weight:600; <?= ($pesan_status['status'] == 'success') ? 'background:#d4edda; color:#155724; border-left:4px solid #28a745;' : 'background:#f8d7da; color:#721c24; border-left:4px solid #dc3545;'; ?>">
            <?php echo $pesan_status['pesan']; ?>
        </div>
    <?php endif; ?>

    <div class="content-card">
        <h2><?php echo isset($_GET['edit']) ? '✏️ Edit Jadwal' : '➕ Tambah Jadwal Baru'; ?></h2>
        
        <?php
        $id_edit = $_GET['id'] ?? null;
        $id_guru_edit = '';
        $id_ruangan_edit = '';
        $hari_edit = '';
        $jam_mulai_edit = '';
        $jam_selesai_edit = '';
        $mapel_edit = '';

        if ($id_edit) {
            $query_edit = "SELECT * FROM jadwal WHERE id_jadwal = " . (int)$id_edit;
            $data_edit = mysqli_fetch_assoc(mysqli_query($koneksi, $query_edit));
            if ($data_edit) {
                $id_guru_edit = $data_edit['id_guru'];
                $id_ruangan_edit = $data_edit['id_ruangan'];
                $hari_edit = $data_edit['hari'];
                $jam_mulai_edit = $data_edit['jam_mulai'];
                $jam_selesai_edit = $data_edit['jam_selesai'];
                $mapel_edit = $data_edit['mapel'];
            }
        }
        ?>
        
        <form action="proses_jadwal.php" method="POST">
            <input type="hidden" name="id_jadwal" value="<?php echo htmlspecialchars($id_edit); ?>">
            <input type="hidden" name="aksi" value="<?php echo $id_edit ? 'edit' : 'tambah'; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Guru</label>
                    <select name="id_guru" required>
                        <option value="">-- Pilih Guru --</option>
                        <?php foreach($gurus as $g): ?>
                            <option value="<?php echo $g['id']; ?>" <?php echo ($id_guru_edit == $g['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['nama_lengkap']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Ruangan</label>
                    <select name="id_ruangan" required>
                        <option value="">-- Pilih Ruangan --</option>
                        <?php foreach($ruangans as $r): ?>
                            <option value="<?php echo $r['id_ruangan']; ?>" <?php echo ($id_ruangan_edit == $r['id_ruangan']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($r['nama_ruangan']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Mata Pelajaran</label>
                    <input name="mapel" type="text" value="<?php echo htmlspecialchars($mapel_edit); ?>" placeholder="Contoh: Matematika" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Hari</label>
                    <select name="hari" required>
                        <option value="">-- Pilih Hari --</option>
                        <?php foreach ($hari_options as $hari): ?>
                            <option value="<?php echo $hari; ?>" <?php echo ($hari_edit == $hari) ? 'selected' : ''; ?>>
                                <?php echo $hari; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Jam Mulai</label>
                    <input name="jam_mulai" type="time" value="<?php echo htmlspecialchars($jam_mulai_edit); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Jam Selesai</label>
                    <input name="jam_selesai" type="time" value="<?php echo htmlspecialchars($jam_selesai_edit); ?>" required>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?php echo $id_edit ? 'Simpan Perubahan' : 'Tambah Jadwal'; ?></button>
                <?php if ($id_edit): ?>
                    <a href="jadwal.php" class="btn-cancel">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <div class="content-card">
        <h2>📋 Daftar Semua Jadwal</h2>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width:60px">No</th>
                        <th>Guru</th>
                        <th>Ruangan</th>
                        <th>Mapel</th>
                        <th>Hari</th>
                        <th>Waktu</th>
                        <th style="width:160px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1; 
                    mysqli_data_seek($jadwal_result, 0); 
                    while($data = mysqli_fetch_assoc($jadwal_result)): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><b><?php echo htmlspecialchars($data['nama_guru']); ?></b></td>
                        <td><?php echo htmlspecialchars($data['nama_ruangan']); ?></td>
                        <td><?php echo htmlspecialchars($data['mapel']); ?></td>
                        <td><?php echo htmlspecialchars($data['hari']); ?></td>
                        <td><?php echo date('H:i', strtotime($data['jam_mulai'])) . ' - ' . date('H:i', strtotime($data['jam_selesai'])); ?></td>
                        <td>
                            <a href="jadwal.php?edit=true&id=<?php echo $data['id_jadwal']; ?>" class="edit-btn">Edit</a>
                            <a href="proses_jadwal.php?aksi=hapus&id=<?php echo $data['id_jadwal']; ?>" class="hapus-btn" onclick="return confirm('Yakin ingin menghapus jadwal ini?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// PERBAIKAN JAM: Ambil waktu awal dari Server PHP (WITA/WIB)
let serverTime = new Date("<?= date('Y-m-d H:i:s') ?>").getTime();

function updateClock(){
    serverTime += 1000;
    let date = new Date(serverTime);
    let h = String(date.getHours()).padStart(2, '0');
    let m = String(date.getMinutes()).padStart(2, '0');
    let s = String(date.getSeconds()).padStart(2, '0');
    document.getElementById("jamRealtime").innerHTML = h + ":" + m + ":" + s;
}
setInterval(updateClock, 1000);
updateClock();
</script>

<?php include 'footer.php'; ?>