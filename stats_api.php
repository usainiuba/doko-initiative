<?php
/*
============================================
DOKO INA MAFITA
Live numbers for the home page: stats_api.php
Returns only three counts as JSON. Safe to be public (no names, no messages).
============================================
*/
include "includes/db.php";
require_once "includes/stats.php";

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

echo json_encode(['ok' => true] + getPublicStats($conn));