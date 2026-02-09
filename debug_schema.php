<?php
include 'koneksi.php';
$r = mysqli_query($koneksi, "DESCRIBE pengaturan");
while ($row = mysqli_fetch_assoc($r)) {
    print_r($row);
}
?>