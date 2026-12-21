<?php
/*
============================================
DOKO INA MAFITA
Database Connection

Credentials now come from config/config.php (which reads them from
.env) instead of being hardcoded here.
============================================
*/

require_once __DIR__ . '/../config/config.php';

mysqli_report(MYSQLI_REPORT_OFF);

$conn = mysqli_connect(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

if (!$conn) {
    error_log('[Doko Ina Mafita] Database connection failed: ' . mysqli_connect_error());
    http_response_code(503);
    die("We're experiencing a technical issue. Please try again shortly.");
}

mysqli_set_charset($conn, "utf8mb4");

// Force this database connection to use Nigeria's time (WAT, UTC+1),
// since the hosting server's own MySQL clock is not in Nigeria and
// was causing timestamps (message times, reply times, notifications)
// to be off by several hours.
mysqli_query($conn, "SET time_zone = '+01:00'");

date_default_timezone_set("Africa/Lagos");
?>