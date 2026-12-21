<?php
/*
============================================
DOKO INA MAFITA
Authenticated voice streaming / download.
The ONLY way to get a voice file. Checks login + permission first.
Supports HTTP Range (needed by Safari/iOS and for seeking).
============================================
*/
session_start();
include "includes/db.php";
include "includes/functions.php";
require_once "includes/voice.php";

$user = voiceCurrentUser($conn);
session_write_close();

function mediaFail(int $code): void
{
    http_response_code($code);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    echo $code === 401 ? 'Unauthorized' : 'Not found';
    exit;
}

if (!$user) {
    mediaFail(401);
}

$id = (int) ($_GET['id'] ?? 0);
$msg = $id > 0 ? voiceFetchMessage($conn, $id) : null;

// Same answer for "missing" and "not yours" (no information leak / IDOR-safe)
if (!$msg || !voiceCanAccess($user, $msg)) {
    mediaFail(404);
}

$path = voiceStoragePath($msg['file_name']);
if ($path === '' || !is_file($path) || !is_readable($path)) {
    mediaFail(404);
}

$download = isset($_GET['download']) && $_GET['download'] === '1';
$size = filesize($path);
$start = 0;
$end = $size - 1;
$status = 200;

if (!$download && isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $m)) {
    if ($m[1] === '' && $m[2] !== '') {
        $start = max(0, $size - (int) $m[2]);
    } elseif ($m[1] !== '') {
        $start = (int) $m[1];
        if ($m[2] !== '') {
            $end = min((int) $m[2], $size - 1);
        }
    }
    if ($start > $end || $start >= $size) {
        header("Content-Range: bytes */$size");
        mediaFail(416);
    }
    $status = 206;
}

$length = $end - $start + 1;
$ext = voiceExtForMime($msg['mime_type']);

http_response_code($status);
header('Content-Type: ' . $msg['mime_type']);
header('Content-Length: ' . $length);
header('Accept-Ranges: bytes');
if ($status === 206) {
    header("Content-Range: bytes $start-$end/$size");
}
if ($download) {
    header('Content-Disposition: attachment; filename="DokoInaMafita-voice-' . (int) $msg['id'] . '.' . $ext . '"');
} else {
    header('Content-Disposition: inline; filename="voice-' . (int) $msg['id'] . '.' . $ext . '"');
}
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header("Content-Security-Policy: default-src 'none'; sandbox");

if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    exit;
}
while (ob_get_level() > 0) {
    ob_end_clean();
}

$fh = fopen($path, 'rb');
if ($fh === false) {
    exit;
}
fseek($fh, $start);
$remaining = $length;
while ($remaining > 0 && !feof($fh) && !connection_aborted()) {
    $chunk = fread($fh, min(8192, $remaining));
    if ($chunk === false) {
        break;
    }
    echo $chunk;
    $remaining -= strlen($chunk);
    flush();
}
fclose($fh);
exit;