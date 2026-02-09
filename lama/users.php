<?php
include 'header.php'; // Otomatis include koneksi.php, session_start, dan setting timezone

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

// $role_options = ['guru', 'admin'];
$role_options = ['guru', 'admin', 'piket'];

// Data waktu (nama_hari_id sudah ada di header.php, kita gunakan saja)
?>

<style>
/* WRAPPER */
.wrapper {
    padding:0 15px 15px 15px;
}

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
.form-row {
    display:flex;
    gap:15px;
    flex-wrap:wrap;
    margin-bottom:10px;
}

.form-group {
    flex:1;
    min-width:200px;
}

.form-group label {
    display:block;
    margin-bottom:5px;
    font-weight:600;
    color:#555;
    font-size:14px;
}

.form-group input[type="text"],
.form-group input[type="password"],
.form-group select {
    width:100%;
    padding:10px;
    border:1px solid #ddd;
    border-radius:8px;
    font-size:14px;
    background:#f9f9f9;
    box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus {
    outline:none;
    border-color:#3498db;
    background:#fff;
}

.form-actions {
    margin-top:15px;
    display:flex;
    gap:10px;
}

.btn-primary {
    background:#3498db;
    color:white;
    border:none;
    padding:10px 20px;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
    font-size:14px;
}

.btn-primary:hover { background:#2980b9; }

.btn-cancel {
    background:#e0e0e0;
    color:#333;
    border:none;
    padding:10px 20px;
    border-radius:8px;
    cursor:pointer;
    text-decoration:none;
    font-size:14px;
    display:inline-block;
    font-weight:600;
}

/* TABLE STYLE */
table{ width:100%; border-collapse:collapse; }
th{ background:#3498db; color:white; padding:10px; font-size:14px; text-align:left; }
td{ padding:9px; border-bottom:1px solid #eee; font-size:14px; }

.edit-btn { background:#f1c40f; color:#000; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:600;}
.hapus-btn { background:#e74c3c; color:white; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:600;}
.reset-btn { background:#e67e22; color:white; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:600;}

/* ROLE BADGE */
.role-badge { padding:4px 10px; border-radius:12px; font-size:12px; font-weight:600; }
.role-admin { background:#3498db; color:white; }
.role-guru { background:#2ecc71; color:white; }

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
            <?php echo $pesan_status['pesan']; ?>
        </div>
    <?php endif; ?>

    <div class="content-card">
        <h2><?php echo isset($_GET['edit']) ? '✏️ Edit User' : '👤 Tambah User Baru'; ?></h2>
        
        <?php
        $id_edit = $_GET['id'] ?? null;
        $username_edit = '';
        $nama_lengkap_edit = '';
        $role_edit = '';

        if ($id_edit) {
            $query_edit = "SELECT id, username, nama_lengkap, role FROM users WHERE id = " . (int)$id_edit;
            $data_edit = mysqli_fetch_assoc(mysqli_query($koneksi, $query_edit));
            if ($data_edit) {
                $username_edit = $data_edit['username'];
                $nama_lengkap_edit = $data_edit['nama_lengkap'];
                $role_edit = $data_edit['role'];
            }
        }
        ?>
        
        <form action="proses_users.php" method="POST">
            <input type="hidden" name="id" value="<?php echo $id_edit; ?>">
            <input type="hidden" name="aksi" value="<?php echo $id_edit ? 'edit' : 'tambah'; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($username_edit); ?>" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" value="<?php echo htmlspecialchars($nama_lengkap_edit); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" required>
                        <?php foreach ($role_options as $role): ?>
                            <option value="<?php echo $role; ?>" <?php echo ($role_edit == $role) ? 'selected' : ''; ?>>
                                <?php echo ucfirst($role); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?php echo $id_edit ? "Password (kosongkan jika tidak diubah)" : "Password Awal"; ?></label>
                    <input type="password" name="password" <?php echo $id_edit ? "" : "required"; ?>>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?php echo $id_edit ? "Simpan Perubahan" : "Tambah User"; ?></button>
                <?php if ($id_edit): ?>
                    <a href="users.php" class="btn-cancel">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <div class="content-card">
        <h2>👥 Daftar Semua User</h2>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width:60px">No</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th style="width:220px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($result, 0);
                    $no = 1;
                    while($data = mysqli_fetch_assoc($result)): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($data['username']); ?></td>
                        <td><?php echo htmlspecialchars($data['nama_lengkap']); ?></td>
                        <td>
                            <span class="role-badge <?php echo 'role-' . $data['role']; ?>">
                                <?php echo ucfirst($data['role']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="users.php?edit=true&id=<?php echo $data['id']; ?>" class="edit-btn">Edit</a>
                            <a href="proses_users.php?aksi=hapus&id=<?php echo $data['id']; ?>" class="hapus-btn" onclick="return confirm('Hapus user ini?')">Hapus</a>
                            <a href="proses_users.php?aksi=reset&id=<?php echo $data['id']; ?>" class="reset-btn" onclick="return confirm('Reset password user ini?')">Reset</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// PERBAIKAN JAM: Ambil waktu dari Server (PHP)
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