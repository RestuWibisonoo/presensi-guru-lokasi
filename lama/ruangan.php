<?php
include 'header.php'; // Otomatis include koneksi.php, session_start, timezone, dan nama_hari_id

// Cek hak akses Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Ambil data ruangan
$query = "SELECT * FROM ruangan ORDER BY nama_ruangan ASC";
$result = mysqli_query($koneksi, $query);

// Pesan status
$pesan_status = $_SESSION['pesan_status'] ?? null;
unset($_SESSION['pesan_status']);
?>

<style>
.wrapper { padding:0 15px 15px 15px; }

.content-card {
    background:white;
    border-radius:12px;
    padding:15px;
    box-shadow:0 6px 20px rgba(0,0,0,0.1);
    margin-bottom:20px;
}

.content-card h2 {
    margin-top:0;
    margin-bottom:15px;
    color:#333;
    font-size:16px;
    border-bottom:1px solid #eee;
    padding-bottom:10px;
}

/* FORM STYLING */
.form-group { margin-bottom:15px; }
.form-group label {
    display:block;
    margin-bottom:5px;
    font-weight:600;
    color:#555;
    font-size:14px;
}
.form-group input[type="text"] {
    width:100%;
    padding:10px;
    border:1px solid #ddd;
    border-radius:8px;
    font-size:14px;
    background:#f9f9f9;
    box-sizing: border-box;
}
.form-group input:focus {
    outline:none;
    border-color:#3498db;
    background:#fff;
}

.form-actions { margin-top:15px; display:flex; gap:10px; }
.btn-primary {
    background:#3498db; color:white; border:none; padding:10px 20px;
    border-radius:8px; cursor:pointer; font-weight:600; font-size:14px;
}
.btn-cancel {
    background:#e0e0e0; color:#333; border:none; padding:10px 20px;
    border-radius:8px; cursor:pointer; text-decoration:none; font-size:14px;
    display:inline-block; font-weight:600;
}

/* TABLE STYLE */
table{ width:100%; border-collapse:collapse; }
th{ background:#3498db; color:white; padding:10px; font-size:14px; text-align:left; }
td{ padding:9px; border-bottom:1px solid #eee; font-size:14px; }

/* ACTION BUTTONS */
.action-buttons a {
    padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600;
    text-decoration:none; margin-right:5px; display:inline-block;
}
.edit-btn { background:#f1c40f; color:#000; }
.hapus-btn { background:#e74c3c; color:white; }
.download-btn { background:#2ecc71; color:white; }

.info {
    background: linear-gradient(135deg,#4CAF50,#8BC34A);
    margin: 15px;
    padding:14px;
    border-radius:14px;
    color:white;
    display:flex;
    justify-content:space-between;
}
</style>

<div class="info">
    <span><?= $nama_hari_id . ", " . date('d M Y'); ?></span>
    <span id="jamRealtime">--:--:--</span>
</div>

<div class="wrapper">

    <?php if ($pesan_status): ?>
        <div style="padding:12px; margin-bottom:15px; border-radius:8px; font-weight:600; <?= ($pesan_status['status'] == 'success') ? 'background:#d4edda; color:#155724; border-left:4px solid #28a745;' : 'background:#f8d7da; color:#721c24; border-left:4px solid #dc3545;'; ?>">
            <?= $pesan_status['pesan']; ?>
        </div>
    <?php endif; ?>

    <div class="content-card">
        <h2><?= isset($_GET['edit']) ? '✏️ Edit Ruangan' : '➕ Tambah Ruangan Baru'; ?></h2>
        
        <?php
        $id_edit = $_GET['id'] ?? null;
        $nama_ruangan_edit = '';
        $kode_qr_edit = '';

        if ($id_edit) {
            $data_edit = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM ruangan WHERE id_ruangan = " . (int)$id_edit));
            if ($data_edit) {
                $nama_ruangan_edit = $data_edit['nama_ruangan'];
                $kode_qr_edit = $data_edit['kode_qr'];
            }
        }
        ?>
        
        <form action="proses_ruangan.php" method="POST">
            <input type="hidden" name="id_ruangan" value="<?= $id_edit; ?>">
            <input type="hidden" name="aksi" value="<?= $id_edit ? 'edit' : 'tambah'; ?>">
            
            <div class="form-group">
                <label for="nama_ruangan">Nama Ruangan</label>
                <input type="text" id="nama_ruangan" name="nama_ruangan" value="<?= htmlspecialchars($nama_ruangan_edit); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="kode_qr">Kode QR Unik</label>
                <input type="text" id="kode_qr" name="kode_qr" value="<?= htmlspecialchars($kode_qr_edit); ?>" required placeholder="Contoh: R-LAB-001">
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?= $id_edit ? 'Simpan Perubahan' : 'Tambah'; ?></button>
                <?php if ($id_edit): ?>
                    <a href="ruangan.php" class="btn-cancel">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <div class="content-card">
        <h2>🏫 Daftar Ruangan yang Terdaftar</h2>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width:60px">No</th>
                        <th>Nama Ruangan</th>
                        <th>Kode QR</th>
                        <th style="width:250px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    while($data = mysqli_fetch_assoc($result)):
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($data['nama_ruangan']); ?></td>
                        <td><b><?= htmlspecialchars($data['kode_qr']); ?></b></td>
                        <td class="action-buttons">
                            <a href="ruangan.php?edit=true&id=<?= $data['id_ruangan']; ?>" class="edit-btn">Edit</a>
                            <a href="proses_ruangan.php?aksi=hapus&id=<?= $data['id_ruangan']; ?>" class="hapus-btn"
                               onclick="return confirm('Yakin ingin menghapus? Semua jadwal terkait akan terpengaruh.');">
                               Hapus
                            </a>
                            <a href="qr_download.php?kode=<?= urlencode($data['kode_qr']); ?>" class="download-btn">
                               QR
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// PERBAIKAN JAM: Mengambil waktu awal dari Server PHP (WITA/WIB)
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