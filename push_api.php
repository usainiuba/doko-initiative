<?php
/*
============================================
DOKO INA MAFITA
Phone-notification API

  GET  push_api.php?action=count        -> unread count + text (used by the service worker and the app)
  POST push_api.php action=subscribe    endpoint, p256dh, auth
  POST push_api.php action=unsubscribe  endpoint
Needs a logged-in user; POSTs need the CSRF token.
============================================
*/
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";
require_once "includes/push.php";

function pushOut(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id'])) {
    pushOut(['ok' => false, 'error' => 'auth'], 401);
}
$uid = (int) $_SESSION['user_id'];
$action = $_REQUEST['action'] ?? '';

/* ---------------- unread count ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'count') {
    $n = unreadCount($conn, $uid);
    pushOut([
        'ok'    => true,
        'count' => $n,
        'title' => $lang['push_title'] ?? 'Doko Ina Mafita',
        'body'  => sprintf($lang['push_body'] ?? 'You have new notifications (%d)', $n),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pushOut(['ok' => false, 'error' => 'method'], 405);
}

$submitted = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($submitted) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
    pushOut(['ok' => false, 'error' => 'csrf'], 403);
}

$endpoint = trim((string) ($_POST['endpoint'] ?? ''));
if ($endpoint === '' || strlen($endpoint) > 1000 || !pushEndpointAllowed($endpoint)) {
    pushOut(['ok' => false, 'error' => 'endpoint'], 400);
}
$hash = hash('sha256', $endpoint);

/* ---------------- subscribe ---------------- */
if ($action === 'subscribe') {
    $p256dh = substr(trim((string) ($_POST['p256dh'] ?? '')), 0, 255);
    $auth = substr(trim((string) ($_POST['auth'] ?? '')), 0, 100);
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $stmt = $conn->prepare("INSERT INTO push_subscriptions (user_id, endpoint_hash, endpoint, p256dh, auth, user_agent)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), endpoint = VALUES(endpoint),
            p256dh = VALUES(p256dh), auth = VALUES(auth), user_agent = VALUES(user_agent)");
    $stmt->bind_param("isssss", $uid, $hash, $endpoint, $p256dh, $auth, $ua);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        $_SESSION['push_endpoint_hash'] = $hash;   // so logout can remove it
    }
    pushOut(['ok' => (bool) $ok]);
}

/* ---------------- unsubscribe ---------------- */
if ($action === 'unsubscribe') {
    $stmt = $conn->prepare("DELETE FROM push_subscriptions WHERE endpoint_hash = ? AND user_id = ?");
    $stmt->bind_param("si", $hash, $uid);
    $stmt->execute();
    $stmt->close();
    unset($_SESSION['push_endpoint_hash']);
    pushOut(['ok' => true]);
}

pushOut(['ok' => false, 'error' => 'action'], 400);