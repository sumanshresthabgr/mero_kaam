<?php
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$hostName   = $_SERVER['HTTP_HOST'] ?? '';

$isLocal = in_array($remoteAddr, ['127.0.0.1', '::1'], true)
    || str_starts_with($hostName, 'localhost')
    || str_ends_with($hostName, '.local');

if ($isLocal) {
    // LOCAL SETTINGS (XAMPP)
    $host   = 'localhost';
    $user   = 'root';
    $pass   = '';
    $dbname = 'wage_tracker';
} else {
    // ONLINE SETTINGS (InfinityFree)
    $host   = 'sql101.infinityfree.com';
    $user   = 'if0_40860685';
    $pass   = 'Y4z6AE2xtGmtdNN'; // Rotate this after confirming it works
    $dbname = 'if0_40860685_payroll';
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $dbname);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    die('Database connection failed.');
}