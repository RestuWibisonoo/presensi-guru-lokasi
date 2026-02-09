<?php

include 'header.php';

// Proteksi: Hanya Admin yang bisa buka halaman ini
if ($_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Ambil daftar guru untuk dropdown
$list_guru = mysqli_query($koneksi, "SELECT id, nama_lengkap FROM users WHERE role = 'guru' ORDER BY nama_lengkap ASC");

// Ambil data jadwal piket yang sudah ada
$query_piket = "SELECT p.*, u.nama_lengkap 
                FROM jadwal_piket p 
                JOIN users u ON p.id_guru = u.id 
                ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')";
$result_piket = mysqli_query($koneksi, $query_piket);
?>

<style>
    .card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 20px; }
    .form-inline { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }
    .form-group { display: flex; flex-direction: column; gap: 5px; }
    select, button { padding: 10px; border-radius: 6px; border: 1px solid #ddd; }
    .btn-add { background: #4f46e5; color: white; border: none; cursor: pointer; font-weight: 600; }
    .btn-delete { background: #ef4444; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; }
    th { background: #f8fafc; }
</style>

<div class="card">
    <h2><i class="fas fa-calendar-check"></i> Tambah Petugas Piket</h2>
    <form action="proses_jadwal_piket.php?aksi=tambah" method="POST" class="form-inline">
        <div class="form-group">
            <label>Pilih Guru</label>
            <select name="id_guru" required>
                <option value="">-- Pilih Guru --</option>
                <?php while($g = mysqli_fetch_assoc($list_guru)): ?>
                    <option value="<?= $g['id'] ?>"><?= $g['nama_lengkap'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Hari Piket</label>
            <select name="hari" required>
                <option value="Senin">Senin</option>
                <option value="Selasa">Selasa</option>
                <option value="Rabu">Rabu</option>
                <option value="Kamis">Kamis</option>
                <option value="Jumat">Jumat</option>
                <option value="Sabtu">Sabtu</option>
                <option value="Minggu">Minggu</option>
            </select>
        </div>
        <button type="submit" class="btn-add">Simpan Jadwal</button>
    </form>
</div>

<div class="card">
    <h2><i class="fas fa-list"></i> Daftar Jadwal Piket</h2>
    <table>
        <thead>
            <tr>
                <th>Hari</th>
                <th>Nama Guru</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if(mysqli_num_rows($result_piket) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($result_piket)): ?>
                <tr>
                    <td><strong><?= $row['hari'] ?></strong></td>
                    <td><?= $row['nama_lengkap'] ?></td>
                    <td>
                        <a href="proses_jadwal_piket.php?aksi=hapus&id=<?= $row['id_piket'] ?>" 
                           class="btn-delete" onclick="return confirm('Hapus petugas ini?')">
                           <i class="fas fa-trash"></i> Hapus
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="3" style="text-align:center;">Belum ada jadwal piket.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>