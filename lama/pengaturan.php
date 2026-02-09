<?php
// File ini akan otomatis menyertakan koneksi.php dan session_start dari header.php
include 'header.php';

// Proteksi: Hanya admin yang boleh masuk ke halaman ini
if ($_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Anda bukan Admin.'); window.location='redirect.php?to=dashboard';</script>";
    exit();
}

// ==========================================
// 1. LOGIKA ASLI: PROSES UPDATE PENGATURAN
// ==========================================
if (isset($_POST['simpan'])) {
    $nama_sekolah_baru = mysqli_real_escape_string($koneksi, $_POST['nama_sekolah']);
    $zona_waktu_baru   = mysqli_real_escape_string($koneksi, $_POST['zona_waktu']);
    
    $target_dir = "assets/img/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if ($_FILES['logo']['name'] != "") {
        $file_name = $_FILES['logo']['name'];
        $file_size = $_FILES['logo']['size'];
        $file_tmp  = $_FILES['logo']['tmp_name'];
        $file_type = pathinfo($file_name, PATHINFO_EXTENSION);
        
        $allowed_ext = array("jpg", "jpeg", "png", "svg");
        $new_file_name = "logo_" . time() . "." . $file_type;

        if (in_array(strtolower($file_type), $allowed_ext)) {
            if ($file_size < 2000000) { 
                if ($logo_sekolah != "default_logo.png" && file_exists($target_dir . $logo_sekolah)) {
                    unlink($target_dir . $logo_sekolah);
                }
                
                move_uploaded_file($file_tmp, $target_dir . $new_file_name);
                $query = "UPDATE pengaturan SET nama_sekolah='$nama_sekolah_baru', zona_waktu='$zona_waktu_baru', logo='$new_file_name' WHERE id=1";
            } else {
                echo "<script>alert('Gagal: Ukuran file terlalu besar (Max 2MB)');</script>";
            }
        } else {
            echo "<script>alert('Gagal: Ekstensi file tidak didukung');</script>";
        }
    } else {
        $query = "UPDATE pengaturan SET nama_sekolah='$nama_sekolah_baru', zona_waktu='$zona_waktu_baru' WHERE id=1";
    }

    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Pengaturan Berhasil Diperbarui!'); window.location='pengaturan.php';</script>";
    }
}

// ==========================================
// 2. LOGIKA BARU: PROSES HAPUS KESELURUHAN
// ==========================================
if (isset($_POST['reset_data'])) {
    if (!empty($_POST['kategori_hapus'])) {
        $categories = $_POST['kategori_hapus'];
        $pesan = "";

        foreach ($categories as $cat) {
            if ($cat == 'users') {
                // Hapus semua user KECUALI admin
                mysqli_query($koneksi, "DELETE FROM users WHERE role != 'admin'");
                $pesan .= "- Data User (Kecuali Admin) berhasil dihapus\\n";
            } elseif ($cat == 'ruangan') {
                mysqli_query($koneksi, "DELETE FROM ruangan");
                $pesan .= "- Semua Data Ruangan berhasil dihapus\\n";
            } elseif ($cat == 'lokasi') {
                mysqli_query($koneksi, "DELETE FROM lokasi_ruangan");
                $pesan .= "- Semua Data Lokasi berhasil dihapus\\n";
            } elseif ($cat == 'jadwal') {
                mysqli_query($koneksi, "DELETE FROM jadwal");
                $pesan .= "- Semua Data Jadwal berhasil dihapus\\n";
            } elseif ($cat == 'absensi') {
                mysqli_query($koneksi, "DELETE FROM absensi");
                $pesan .= "- Semua Data Riwayat Absensi berhasil dihapus\\n";
            }
        }
        echo "<script>alert('Hasil Operasi:\\n$pesan'); window.location='pengaturan.php';</script>";
    } else {
        echo "<script>alert('Silahkan pilih minimal satu kategori untuk dihapus!');</script>";
    }
}
?>

<style>
    /* Style Asli */
    .settings-card {
        background: white; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        padding: 30px; max-width: 800px; margin: 20px auto;
    }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #475569; }
    .form-control { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
    .preview-logo { width: 100px; height: 100px; object-fit: contain; border: 2px dashed #e2e8f0; padding: 10px; border-radius: 10px; margin-bottom: 10px; }
    .btn-save {
        background: #4f46e5; color: white; border: none; padding: 12px 25px; border-radius: 8px;
        font-weight: 600; cursor: pointer; width: 100%; font-size: 1rem; display: flex; justify-content: center; align-items: center; gap: 10px; margin-bottom: 10px;
    }
    .btn-save:hover { background: #4338ca; }

    /* Style Baru Reset Data */
    .reset-section { margin-top: 30px; padding-top: 20px; border-top: 2px solid #f1f5f9; }
    .reset-item {
        display: flex; align-items: center; justify-content: space-between;
        padding: 12px; border: 1px solid #f1f5f9; border-radius: 8px; margin-bottom: 10px;
        transition: background 0.2s;
    }
    .reset-item:hover { background: #fff1f2; border-color: #fecaca; }
    .reset-item label { cursor: pointer; display: flex; align-items: center; gap: 10px; width: 100%; font-weight: 500; color: #334155; }
    .btn-danger { background: #ef4444; }
    .btn-danger:hover { background: #dc2626; }
</style>

<div class="settings-card">
    <h2 style="margin-top:0; color: #1e293b;"><i class="fas fa-tools"></i> Pengaturan Sistem</h2>
    <p style="color: #64748b; margin-bottom: 25px;">Kelola identitas sekolah dan konfigurasi waktu global aplikasi.</p>
    
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Nama Sekolah / Instansi</label>
            <input type="text" name="nama_sekolah" class="form-control" value="<?= $nama_sekolah; ?>" required>
        </div>

        <div class="form-group">
            <label>Zona Waktu (Timezone)</label>
            <select name="zona_waktu" class="form-control">
                <option value="Asia/Jakarta" <?= ($timezone == 'Asia/Jakarta') ? 'selected' : ''; ?>>WIB - Asia/Jakarta (GMT+7)</option>
                <option value="Asia/Makassar" <?= ($timezone == 'Asia/Makassar') ? 'selected' : ''; ?>>WITA - Asia/Makassar (GMT+8)</option>
                <option value="Asia/Jayapura" <?= ($timezone == 'Asia/Jayapura') ? 'selected' : ''; ?>>WIT - Asia/Jayapura (GMT+9)</option>
            </select>
        </div>

        <div class="form-group">
            <label>Logo Sekolah</label>
            <img src="assets/img/<?= $logo_sekolah; ?>" alt="Logo Saat Ini" class="preview-logo">
            <input type="file" name="logo" class="form-control" style="padding: 8px;">
        </div>

        <button type="submit" name="simpan" class="btn-save">
            <i class="fas fa-save"></i> Simpan Perubahan
        </button>
    </form>

    <div class="reset-section">
        <h3 style="color: #e11d48;"><i class="fas fa-exclamation-triangle"></i> Reset Data Aplikasi</h3>
        <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 20px;">
            Centang kategori yang ingin dihapus seluruh isinya secara permanen.
        </p>

        <form method="POST" onsubmit="return confirm('PERINGATAN! Data yang dicentang akan dihapus selamanya. Lanjutkan?')">
            
            <div class="reset-item">
                <label>
                    <input type="checkbox" name="kategori_hapus[]" value="users">
                    <span>Hapus Seluruh User (Guru) <small style="color: #ef4444;">*Kecuali Admin</small></span>
                </label>
            </div>

            <div class="reset-item">
                <label>
                    <input type="checkbox" name="kategori_hapus[]" value="ruangan">
                    <span>Hapus Seluruh Data Ruangan</span>
                </label>
            </div>

            <div class="reset-item">
                <label>
                    <input type="checkbox" name="kategori_hapus[]" value="lokasi">
                    <span>Hapus Seluruh Data Lokasi Scan</span>
                </label>
            </div>

            <div class="reset-item">
                <label>
                    <input type="checkbox" name="kategori_hapus[]" value="jadwal">
                    <span>Hapus Seluruh Jadwal Pelajaran</span>
                </label>
            </div>

            <div class="reset-item">
                <label>
                    <input type="checkbox" name="kategori_hapus[]" value="absensi">
                    <span>Hapus Seluruh Riwayat Absensi (Log)</span>
                </label>
            </div>

            <button type="submit" name="reset_data" class="btn-save btn-danger" style="margin-top: 15px;">
                <i class="fas fa-trash-alt"></i> Hapus Data Terpilih
            </button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>