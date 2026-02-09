<?php
include 'header.php'; 

// Cek hak akses Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Ambil semua data user
$query = "SELECT id, username, nama_lengkap, role FROM users ORDER BY role ASC, nama_lengkap ASC";
$result = mysqli_query($koneksi, $query);

$pesan_status = $_SESSION['pesan_status'] ?? null;
unset($_SESSION['pesan_status']);

$role_options = ['guru', 'admin'];
?>

<style>
/* WRAPPER & GENERAL */
.wrapper { padding:0 15px 15px 15px; }
.content-card {
    background:white; border-radius:12px; padding:15px;
    box-shadow:0 6px 20px rgba(0,0,0,0.1); margin-bottom:20px;
}
.content-card h2 {
    margin-top:0; margin-bottom:15px; color:#333; font-size:16px;
    border-bottom:1px solid #eee; padding-bottom:10px;
}

/* FORM STYLING */
.form-row { display:flex; gap:15px; flex-wrap:wrap; margin-bottom:10px; }
.form-group { flex:1; min-width:200px; }
.form-group label { display:block; margin-bottom:5px; font-weight:600; color:#555; font-size:14px; }
.form-group input, .form-group select {
    width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;
    font-size:14px; background:#f9f9f9; box-sizing: border-box;
}

/* IMPORT CARD MINIMALIS */
.import-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 20px;
}
@media (max-width: 768px) { .import-section { grid-template-columns: 1fr; } }

.mini-import-card {
    background: #fff; border-radius: 12px; padding: 15px;
    border: 1px solid #e1e8ed; display: flex; flex-direction: column; justify-content: space-between;
}
.upload-area {
    border: 2px dashed #cbd5e0; border-radius: 10px; padding: 15px;
    text-align: center; cursor: pointer; position: relative; transition: 0.3s;
}
.upload-area:hover { border-color: #27ae60; background: #f0fff4; }
.upload-area input { position: absolute; width: 100%; height: 100%; top: 0; left: 0; opacity: 0; cursor: pointer; }

/* BUTTONS */
.btn-primary { background:#3498db; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:600; font-size:14px; }
.btn-import { background:#27ae60; width:100%; margin-top:10px; }
.btn-download-mini { 
    text-decoration: none; color: #666; font-size: 13px; font-weight: 600;
    padding: 8px; border: 1px solid #ddd; border-radius: 8px; text-align: center; display: block;
}
.btn-download-mini:hover { background: #f5f5f5; }

/* TABLE & BADGE */
table{ width:100%; border-collapse:collapse; }
th{ background:#3498db; color:white; padding:10px; font-size:14px; text-align:left; }
td{ padding:9px; border-bottom:1px solid #eee; font-size:14px; }
.role-badge { padding:4px 10px; border-radius:12px; font-size:12px; font-weight:600; color:white; }
.role-admin { background:#3498db; }
.role-guru { background:#2ecc71; }
.role-piket { background:#e67e22; }

.edit-btn { background:#f1c40f; color:#000; padding:5px 10px; border-radius:6px; text-decoration:none; font-size:11px; }
.hapus-btn { background:#e74c3c; color:white; padding:5px 10px; border-radius:6px; text-decoration:none; font-size:11px; }

.info { background: linear-gradient(135deg,#4CAF50,#8BC34A); margin: 15px; padding:14px; border-radius:14px; color:white; display:flex; justify-content:space-between; }
</style>

<div class="info">
    <span><?= $nama_hari_id . ", " . date('d M Y'); ?></span>
    <span id="jamRealtime">--:--:--</span>
</div>

<div class="wrapper">
    <?php if ($pesan_status): ?>
        <div style="padding:12px; margin-bottom:15px; border-radius:8px; font-weight:600; <?= ($pesan_status['status'] == 'success') ? 'background:#d4edda; color:#155724;' : 'background:#f8d7da; color:#721c24;'; ?>">
            <?php echo $pesan_status['pesan']; ?>
        </div>
    <?php endif; ?>

    <div class="import-section">
        <div class="content-card" style="margin-bottom:0;">
            <h2>👤 <?php echo isset($_GET['edit']) ? 'Edit User' : 'Tambah User'; ?></h2>
            <?php
            $id_edit = $_GET['id'] ?? null;
            $u_edit = ''; $n_edit = ''; $r_edit = '';
            if ($id_edit) {
                $data_edit = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM users WHERE id = ".(int)$id_edit));
                $u_edit = $data_edit['username']; $n_edit = $data_edit['nama_lengkap']; $r_edit = $data_edit['role'];
            }
            ?>
            <form action="proses_users.php" method="POST">
                <input type="hidden" name="id" value="<?= $id_edit; ?>">
                <input type="hidden" name="aksi" value="<?= $id_edit ? 'edit' : 'tambah'; ?>">
                <div class="form-row">
                    <div class="form-group"><input type="text" name="username" placeholder="Username" value="<?= $u_edit; ?>" required></div>
                    <div class="form-group"><input type="text" name="nama_lengkap" placeholder="Nama Lengkap" value="<?= $n_edit; ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <select name="role">
                            <?php foreach($role_options as $ro): ?>
                            <option value="<?= $ro; ?>" <?= $r_edit == $ro ? 'selected' : ''; ?>><?= ucfirst($ro); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><input type="password" name="password" placeholder="Password"></div>
                </div>
                <button type="submit" class="btn-primary"><?= $id_edit ? 'Update' : 'Simpan'; ?></button>
                <?php if($id_edit): ?><a href="users.php" style="font-size:12px; color:red; margin-left:10px;">Batal</a><?php endif; ?>
            </form>
        </div>

        <div class="mini-import-card">
            <h2 style="font-size:15px; margin:0 0 10px 0; border-bottom:1px solid #eee; padding-bottom:5px;">📥 Import Excel</h2>
            <form action="proses_import_users.php" method="POST" enctype="multipart/form-data">
                <div class="upload-area" id="drop-zone">
                    <span style="font-size:20px;">📁</span>
                    <p id="file-name" style="font-size:12px; margin:5px 0; color:#666;">Pilih File .xlsx</p>
                    <input type="file" name="file_excel" id="file-input" accept=".xlsx" required>
                </div>
                <button type="submit" name="import" class="btn-primary btn-import">Upload Data</button>
            </form>
            <a href="download_template.php" class="btn-download-mini" style="margin-top:10px;">⬇️ Download Template</a>
        </div>
    </div>

    <div class="content-card">
        <h2>👥 Daftar User</h2>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no=1; mysqli_data_seek($result, 0); while($d = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($d['username']); ?></td>
                        <td><?= htmlspecialchars($d['nama_lengkap']); ?></td>
                        <td><span class="role-badge role-<?= $d['role']; ?>"><?= ucfirst($d['role']); ?></span></td>
                        <td>
                            <a href="users.php?edit=true&id=<?= $d['id']; ?>" class="edit-btn">Edit</a>
                            <a href="proses_users.php?aksi=hapus&id=<?= $d['id']; ?>" class="hapus-btn" onclick="return confirm('Hapus?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Jam Realtime
let serverTime = new Date("<?= date('Y-m-d H:i:s') ?>").getTime();
function updateClock(){
    serverTime += 1000;
    let d = new Date(serverTime);
    document.getElementById("jamRealtime").innerHTML = d.getHours().toString().padStart(2,'0') + ":" + d.getMinutes().toString().padStart(2,'0') + ":" + d.getSeconds().toString().padStart(2,'0');
}
setInterval(updateClock, 1000);

// File Input Preview
document.getElementById('file-input').addEventListener('change', function() {
    if (this.files[0]) {
        document.getElementById('file-name').innerHTML = "<strong>" + this.files[0].name + "</strong>";
        document.getElementById('drop-zone').style.borderColor = "#27ae60";
    }
});
</script>
<?php include 'footer.php'; ?>