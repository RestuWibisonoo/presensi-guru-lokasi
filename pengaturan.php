<?php

include 'header.php';

if ($_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit();
}

$q_set = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1");
$s = mysqli_fetch_assoc($q_set);
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    body { background-color: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; }
    .settings-container { max-width: 900px; margin: 40px auto; padding: 0 20px; }
    .section-card { background: white; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); padding: 30px; margin-bottom: 30px; border: 1px solid #e2e8f0; }
    
    .section-title { font-size: 1.25rem; font-weight: 700; color: #1e293b; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
    .section-title i { padding: 10px; border-radius: 12px; font-size: 1rem; }
    
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-size: 0.875rem; font-weight: 600; color: #64748b; margin-bottom: 8px; }
    .form-control { width: 100%; padding: 12px 16px; border-radius: 12px; border: 1px solid #e2e8f0; font-size: 0.95rem; transition: all 0.2s; box-sizing: border-box; }
    .form-control:focus { outline: none; border-color: #4f46e5; box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
    
    .btn { cursor: pointer; padding: 12px 24px; border-radius: 12px; font-weight: 600; font-size: 0.95rem; border: none; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; }
    .btn-primary { background: #4f46e5; color: white; width: 100%; justify-content: center; }
    .btn-primary:hover { background: #4338ca; transform: translateY(-1px); }
    
    /* Tabel Libur yang Dirapikan */
    .holiday-table { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 10px; border: 1px solid #f1f5f9; border-radius: 12px; overflow: hidden; }
    .holiday-table th { background: #f8fafc; padding: 12px 15px; text-align: left; font-size: 0.75rem; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; border-bottom: 1px solid #f1f5f9; }
    .holiday-table td { padding: 14px 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; color: #1e293b; }
    .holiday-table tr:last-child td { border-bottom: none; }
    .holiday-table tr:hover { background-color: #fcfdfe; }

    .danger-card { border-top: 4px solid #ef4444; }
    .reset-option { display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 12px; border: 1px solid #f1f5f9; margin-bottom: 10px; cursor: pointer; transition: 0.2s; }
    .reset-option:hover { background: #fff1f2; }
    .password-box { background: #fff1f2; padding: 20px; border-radius: 16px; border: 1px solid #fecaca; margin-top: 20px; }
    .btn-danger { background: #ef4444; color: white; width: 100%; justify-content: center; }
</style>

<div class="settings-container">
    
    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-university" style="background: #e0e7ff; color: #4f46e5;"></i>
            Identitas Sekolah
        </div>
        <form method="POST" action="proses_pengaturan.php?aksi=update_umum" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nama Sekolah / Instansi</label>
                <input type="text" name="nama_sekolah" class="form-control" value="<?= $s['nama_sekolah'] ?>" required>
            </div>
            <div class="form-group">
                <label>Zona Waktu (Timezone)</label>
                <select name="zona_waktu" class="form-control">
                    <option value="Asia/Jakarta" <?= ($s['zona_waktu'] == 'Asia/Jakarta' ? 'selected' : '') ?>>WIB - Asia/Jakarta</option>
                    <option value="Asia/Makassar" <?= ($s['zona_waktu'] == 'Asia/Makassar' ? 'selected' : '') ?>>WITA - Asia/Makassar</option>
                    <option value="Asia/Jayapura" <?= ($s['zona_waktu'] == 'Asia/Jayapura' ? 'selected' : '') ?>>WIT - Asia/Jayapura</option>
                </select>
            </div>
            <div class="form-group">
                <label>Logo Instansi</label>
                <div style="display:flex; align-items:center; gap:20px;">
                    <img src="assets/img/<?= $s['logo'] ?>" style="width:70px; height:70px; object-fit:contain; border-radius:12px; border:1px solid #eee;">
                    <input type="file" name="logo" class="form-control">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
        </form>
    </div>

    <div class="section-card">
        <div class="section-title">
            <i class="fas fa-calendar-times" style="background: #f3e8ff; color: #a855f7;"></i>
            Hari Libur Manual
        </div>
        <form action="proses_pengaturan.php?aksi=tambah_libur" method="POST" style="display:flex; gap:10px; margin-bottom:20px;">
            <input type="date" name="tanggal" class="form-control" style="flex:1;" required>
            <input type="text" name="keterangan" class="form-control" placeholder="Keterangan Libur" style="flex:2;" required>
            <button type="submit" class="btn" style="background:#a855f7; color:white;"><i class="fas fa-plus"></i></button>
        </form>
        
        <table class="holiday-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th style="text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $q_libur = mysqli_query($koneksi, "SELECT * FROM hari_libur ORDER BY tanggal DESC");
                if(mysqli_num_rows($q_libur) == 0) echo "<tr><td colspan='3' style='text-align:center; color:#94a3b8; padding:20px;'>Belum ada hari libur yang didaftarkan.</td></tr>";
                while($l = mysqli_fetch_assoc($q_libur)):
                ?>
                <tr>
                    <td style="font-weight:600;"><?= date('d M Y', strtotime($l['tanggal'])) ?></td>
                    <td><?= $l['keterangan'] ?></td>
                    <td style="text-align:center;">
                        <a href="proses_pengaturan.php?aksi=hapus_libur&id=<?= $l['id_libur'] ?>" style="color:#ef4444;" onclick="return confirm('Hapus hari libur ini?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="section-card danger-card">
        <div class="section-title">
            <i class="fas fa-exclamation-triangle" style="background: #fee2e2; color: #ef4444;"></i>
            Reset Data Aplikasi
        </div>
        <form method="POST" action="proses_pengaturan.php?aksi=reset_data" onsubmit="return confirm('PERHATIAN! Data yang dihapus tidak dapat dikembalikan. Lanjutkan?')">
            <label class="reset-option"><input type="checkbox" name="kategori_hapus[]" value="users"><span>Hapus Seluruh Guru (Kecuali Admin)</span></label>
            <label class="reset-option"><input type="checkbox" name="kategori_hapus[]" value="jadwal"><span>Hapus Semua Jadwal Pelajaran</span></label>
            <label class="reset-option"><input type="checkbox" name="kategori_hapus[]" value="absensi"><span>Hapus Semua Riwayat Absensi (Log)</span></label>
            <label class="reset-option"><input type="checkbox" name="kategori_hapus[]" value="ruangan"><span>Hapus Semua Data Ruangan & Lokasi</span></label>

            <div class="password-box">
                <label style="color:#991b1b; font-weight:700; margin-bottom:10px; display:block;">Konfirmasi Password Admin</label>
                <input type="password" name="password_konfirmasi" class="form-control" placeholder="Masukkan password Anda" required>
            </div>
            <button type="submit" class="btn btn-danger" style="margin-top:20px;"><i class="fas fa-fire"></i> Hapus Data Terpilih</button>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>