<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Current User: " . get_current_user() . "\n";
echo "Current Script: " . __FILE__ . "\n";
echo "CWD: " . getcwd() . "\n";

require_once 'phpqrcode/qrlib.php';

$text = 'DEBUG_QR_CODE_TEST';
$file = 'debug_test.png';

if (file_exists($file)) {
    unlink($file);
}

echo "Attempting to generate QR code to $file...\n";

try {
    QRcode::png($text, $file, QR_ECLEVEL_L, 3);
}
catch (Exception $e) {
    echo "Exception caught: " . $e->getMessage() . "\n";
}

if (file_exists($file)) {
    echo "SUCCESS: File created. Size: " . filesize($file) . " bytes.\n";
}
else {
    echo "FAILURE: File not created.\n";
    // Check if writable
    if (is_writable('.')) {
        echo "Directory is writable.\n";
    }
    else {
        echo "Directory is NOT writable.\n";
    }
}
?>
