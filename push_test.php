<?php
/*
TEMPORARY test page. Open it while logged in. DELETE this file when you are done.
*/
session_start();
include "includes/db.php";
include "includes/functions.php";
require_once "includes/push.php";

header('Content-Type: text/plain; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    die("Please log in first, then open this page again.");
}
$uid = (int) $_SESSION['user_id'];

function yn($b) { return $b ? 'YES' : 'NO'; }

$pub = (string) env('VAPID_PUBLIC_KEY', '');
$priv = (string) env('VAPID_PRIVATE_KEY', '');

echo "== Checks ==\n";
echo ".env file exists               : " . yn(is_file(PROJECT_ROOT . '/.env')) . "\n";
echo "curl available                 : " . yn(function_exists('curl_init')) . "\n";
echo "openssl available              : " . yn(function_exists('openssl_sign')) . "\n";
echo "VAPID_PUBLIC_KEY found         : " . yn($pub !== '') . " (length " . strlen($pub) . ", should be 87)\n";
echo "VAPID_PRIVATE_KEY found        : " . yn($priv !== '') . " (length " . strlen($priv) . ", should be 43)\n";
echo "Public key is 65 bytes         : " . yn(strlen(pushB64uDecode($pub)) === 65) . "\n";
echo "Private key is 32 bytes        : " . yn(strlen(pushB64uDecode($priv)) === 32) . "\n";
echo "Signing works                  : " . yn(pushJwt('https://fcm.googleapis.com') !== null) . "\n";
echo "All configured                 : " . yn(pushConfigured()) . "\n\n";

echo "== Sending ==\n";
$stmt = $conn->prepare("SELECT id, endpoint FROM push_subscriptions WHERE user_id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();
$n = 0;
while ($row = $res->fetch_assoc()) {
    $n++;
    $code = pushSendOne($row['endpoint']);
    $host = parse_url($row['endpoint'], PHP_URL_HOST);
    echo "Phone #{$row['id']} ({$host}): HTTP {$code}  ";
    if ($code >= 200 && $code < 300) echo "=> SENT. You should get a notification now.\n";
    elseif ($code === 0) echo "=> COULD NOT CONNECT (hosting blocked the request, or key problem).\n";
    elseif (in_array($code, [400, 401, 403], true)) echo "=> The keys do not match. Re-generate keys and open the app again.\n";
    elseif ($code === 404 || $code === 410) echo "=> This phone subscription expired. Open the app and turn notifications on again.\n";
    else echo "=> Unexpected answer.\n";
}
if ($n === 0) {
    echo "No phone is registered for you yet. Open the INSTALLED app, tap 'Turn on' on the banner, then try again.\n";
}