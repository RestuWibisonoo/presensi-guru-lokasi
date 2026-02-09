<?php
echo "User: " . get_current_user() . "<br>";
echo "Exec User: " . exec('whoami') . "<br>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Current Dir: " . getcwd() . "<br>";
echo "Is Writable (Current): " . (is_writable(getcwd()) ? 'YES' : 'NO') . "<br>";
echo "Is Writable (temp_qr): " . (is_writable(getcwd() . '/temp_qr') ? 'YES' : 'NO') . "<br>";
?>