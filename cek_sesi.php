<?php
session_start();
echo "<h3>Diagnosa Sesi</h3>";
echo "ID Sesi: " . session_id() . "<br>";
echo "Isi Sesi: <pre>";
print_r($_SESSION);
echo "</pre>";
?>