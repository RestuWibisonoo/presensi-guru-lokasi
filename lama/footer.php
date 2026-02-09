<footer style="background: #fff; text-align: center; padding: 20px; margin-top: 30px; border-top: 1px solid #ddd; color: #666;">
    <div class="container">
        <p style="margin: 0; font-weight: bold;"><?= $nama_sekolah; ?></p>
        <p style="margin: 5px 0; font-size: 13px;">Sistem Absensi Guru &copy; <?= date('Y'); ?>
| Support by : <a href="https://lynk.id/sq-frh" target="_blank" style="color: #1e88e5; text-decoration: none; font-weight: bold;">Asofa</a>
        </p>

        <!-- <div style="margin: 10px 0; display: flex; justify-content: center; gap: 15px;">
            <a href="https://tiktok.com/@solah_ayubih" target="_blank" style="color: #000; text-decoration: none; font-size: 20px;" title="TikTok">
                <i class="fab fa-tiktok"></i>
            </a>
            <a href="https://t.me/sq_frh" target="_blank" style="color: #0088cc; text-decoration: none; font-size: 20px;" title="Telegram">
                <i class="fab fa-telegram"></i>
            </a>
        </div> -->

        <small style="color: #999;">Zona Waktu: <?= $timezone; ?> | <?= date('d M Y H:i'); ?></small>
    </div>
</footer>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

</body>
</html>