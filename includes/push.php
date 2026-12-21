<?php
/*
============================================
DOKO INA MAFITA
Web Push (phone notifications that make the app icon show an alert)

How it works (privacy-friendly "empty push"):
  1. The server sends an EMPTY, VAPID-signed push to the phone's push service.
  2. The service worker wakes up, asks push_api.php?action=count for the
     unread count (using the user's own login cookie), and shows a
     generic notification. No message text ever travels through the push service.

Needs in .env:  VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT (optional)
Needs PHP extensions: curl, openssl (both are normally enabled on InfinityFree).
============================================
*/

function pushConfigured(): bool
{
    return function_exists('curl_init') && function_exists('openssl_sign')
        && (string) env('VAPID_PUBLIC_KEY', '') !== ''
        && (string) env('VAPID_PRIVATE_KEY', '') !== '';
}

function pushB64uEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function pushB64uDecode(string $s): string
{
    return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4));
}

// Build the EC private key (PEM) from the raw 32-byte key + 65-byte public key.
function pushPrivateKeyPem(): ?string
{
    static $pem = false;
    if ($pem !== false) {
        return $pem;
    }
    $d = pushB64uDecode((string) env('VAPID_PRIVATE_KEY', ''));
    $pub = pushB64uDecode((string) env('VAPID_PUBLIC_KEY', ''));
    if (strlen($d) !== 32 || strlen($pub) !== 65) {
        return $pem = null;
    }
    $der = hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $pub;
    return $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
}

// OpenSSL returns an ASN.1 DER signature; JWT ES256 needs raw R||S (64 bytes).
function pushDerToRaw(string $der): string
{
    $pos = 2;
    if (ord($der[1]) & 0x80) {
        $pos = 2 + (ord($der[1]) & 0x7F);
    }
    $rLen = ord($der[$pos + 1]);
    $r = substr($der, $pos + 2, $rLen);
    $pos += 2 + $rLen;
    $sLen = ord($der[$pos + 1]);
    $s = substr($der, $pos + 2, $sLen);
    $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
    $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    return $r . $s;
}

function pushJwt(string $audience): ?string
{
    static $cache = [];
    if (isset($cache[$audience]) && $cache[$audience][1] > time() + 300) {
        return $cache[$audience][0];
    }
    $pem = pushPrivateKeyPem();
    if ($pem === null) {
        return null;
    }
    $subject = (string) env('VAPID_SUBJECT', '');
    if ($subject === '') {
        $subject = 'mailto:' . (defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : 'admin@example.com');
    }
    $exp = time() + 12 * 3600;
    $h = pushB64uEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $p = pushB64uEncode(json_encode(['aud' => $audience, 'exp' => $exp, 'sub' => $subject]));
    $der = '';
    if (!openssl_sign($h . '.' . $p, $der, $pem, OPENSSL_ALGO_SHA256)) {
        return null;
    }
    $jwt = $h . '.' . $p . '.' . pushB64uEncode(pushDerToRaw($der));
    $cache[$audience] = [$jwt, $exp];
    return $jwt;
}

// SSRF protection: we only ever POST to the real browser push services.
function pushEndpointAllowed(string $endpoint): bool
{
    $p = parse_url($endpoint);
    if (!$p || ($p['scheme'] ?? '') !== 'https' || empty($p['host'])) {
        return false;
    }
    if (isset($p['port']) && (int) $p['port'] !== 443) {
        return false;
    }
    $host = strtolower($p['host']);
    foreach (['fcm.googleapis.com', 'push.services.mozilla.com', 'notify.windows.com', 'push.apple.com'] as $suffix) {
        if ($host === $suffix || substr($host, -strlen('.' . $suffix)) === '.' . $suffix) {
            return true;
        }
    }
    return false;
}

// Returns the HTTP status of the push service (0 = could not send).
function pushSendOne(string $endpoint): int
{
    $p = parse_url($endpoint);
    if (!$p || empty($p['scheme']) || empty($p['host'])) {
        return 0;
    }
    $jwt = pushJwt($p['scheme'] . '://' . $p['host']);
    if ($jwt === null) {
        return 0;
    }
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Authorization: vapid t=' . $jwt . ', k=' . env('VAPID_PUBLIC_KEY', ''),
            'TTL: 86400',
            'Urgency: high',
            'Content-Length: 0',
        ],
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

// Send a wake-up push to every phone this user has registered.
function pushNotifyUser($conn, int $userId): void
{
    if (!pushConfigured()) {
        return;
    }
    $stmt = $conn->prepare("SELECT id, endpoint FROM push_subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 5");
    if (!$stmt) {
        return;
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $subs = [];
    while ($row = $res->fetch_assoc()) {
        $subs[] = $row;
    }
    $stmt->close();

    foreach ($subs as $sub) {
        $dead = false;
        if (!pushEndpointAllowed($sub['endpoint'])) {
            $dead = true;
        } else {
            $code = pushSendOne($sub['endpoint']);
            if ($code === 404 || $code === 410) {
                $dead = true;                       // the phone unsubscribed / app removed
            } elseif ($code >= 200 && $code < 300) {
                $u = $conn->prepare("UPDATE push_subscriptions SET last_ok_at = NOW() WHERE id = ?");
                $u->bind_param("i", $sub['id']);
                $u->execute();
                $u->close();
            }
        }
        if ($dead) {
            $d = $conn->prepare("DELETE FROM push_subscriptions WHERE id = ?");
            $d->bind_param("i", $sub['id']);
            $d->execute();
            $d->close();
        }
    }
}
?>