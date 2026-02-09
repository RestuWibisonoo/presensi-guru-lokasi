<?php
include 'koneksi.php';
echo "Server Time: " . date('Y-m-d H:i:s') . "\n";
echo "Timezone: " . date_default_timezone_get() . "\n";
echo "Offset: " . date('P') . "\n";
echo "Timestamp: " . time() . "\n";

$now = new DateTime();
echo "DateTime Offset: " . ($now->getOffset() / 3600) . " hours\n";

$q = mysqli_query($koneksi, "SELECT NOW() as db_time, @@session.time_zone as db_tz");
$r = mysqli_fetch_assoc($q);
echo "DB Time: " . $r['db_time'] . "\n";
echo "DB Timezone: " . $r['db_tz'] . "\n";
?>