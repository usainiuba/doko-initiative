<?php
/*
============================================
DOKO INA MAFITA
Voice message helpers (WhatsApp-style)

Rule enforced on every insert: exactly ONE side is a chairman and the
other side is a member  =>  MEMBER <-> CHAIRMAN only.
============================================
*/

if (!defined('VOICE_STORAGE_DIR')) {
    define('VOICE_STORAGE_DIR', dirname(__DIR__) . '/storage/voice');
}
if (!defined('VOICE_MAX_BYTES')) {
    define('VOICE_MAX_BYTES', 5 * 1024 * 1024);   // 5 MB
}
if (!defined('VOICE_MAX_SECONDS')) {
    define('VOICE_MAX_SECONDS', 180);             // 3 minutes
}
if (!defined('VOICE_DELETE_WINDOW_SECONDS')) {
    define('VOICE_DELETE_WINDOW_SECONDS', 48 * 3600);   // "Delete for everyone" allowed for 48 hours
}

function voiceJson(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function voiceCsrfOk(): bool
{
    $submitted = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return !empty($_SESSION['csrf_token']) && is_string($submitted)
        && hash_equals($_SESSION['csrf_token'], $submitted);
}

// The role is re-read from the database (never trusted from the session alone).
function voiceCurrentUser($conn): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $id = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, fullname, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $user ?: null;
}

function voicePrimaryChairmanId($conn): ?int
{
    $res = $conn->query("SELECT id FROM users WHERE role='chairman' ORDER BY id ASC LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    return $row ? (int) $row['id'] : null;
}

function voiceMemberExists($conn, int $id): bool
{
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'member'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

function voiceFetchMessage($conn, int $id): ?array
{
    $stmt = $conn->prepare("SELECT *, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_s
                            FROM voice_messages WHERE id = ? AND status = 'sent'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

// Same, but also returns messages already deleted for everyone (placeholders)
function voiceFetchAny($conn, int $id): ?array
{
    $stmt = $conn->prepare("SELECT *, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_s
                            FROM voice_messages WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

// A member may only touch messages he/she sent or received.
// A chairman may access the member<->chairman channel (chairmen share one voice inbox).
function voiceCanAccess(array $user, array $msg): bool
{
    if ($user['role'] === 'chairman') {
        return true;
    }
    $uid = (int) $user['id'];
    return $uid === (int) $msg['sender_id'] || $uid === (int) $msg['receiver_id'];
}

// Is this message addressed TO the viewer's side? (used for "listened" marking)
function voiceIsIncoming($conn, array $user, array $msg): bool
{
    if ($user['role'] === 'member') {
        return (int) $msg['receiver_id'] === (int) $user['id'];
    }
    $sid = (int) $msg['sender_id'];
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $sid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row && $row['role'] === 'member';
}

function voiceStoragePath(string $fileName): string
{
    if (!preg_match('/^[a-f0-9]{32}\.voice$/', $fileName)) {
        return '';
    }
    return VOICE_STORAGE_DIR . '/' . $fileName;
}

function voiceEnsureStorage(): bool
{
    if (!is_dir(VOICE_STORAGE_DIR)) {
        if (!@mkdir(VOICE_STORAGE_DIR, 0755, true) && !is_dir(VOICE_STORAGE_DIR)) {
            return false;
        }
    }
    $ht = VOICE_STORAGE_DIR . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "Require all denied\n");
    }
    return is_writable(VOICE_STORAGE_DIR);
}

/**
 * Decide what an upload REALLY is from its content only (never the browser's
 * MIME type, extension or file name). Returns canonical audio MIME or null.
 */
function voiceDetectAudio(string $tmpPath): ?string
{
    $fh = @fopen($tmpPath, 'rb');
    if (!$fh) {
        return null;
    }
    $head = fread($fh, 32);
    fclose($fh);
    if ($head === false || strlen($head) < 12) {
        return null;
    }

    $kind = null;
    if (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
        $kind = 'webm';
    } elseif (substr($head, 0, 4) === 'OggS') {
        $kind = 'ogg';
    } elseif (substr($head, 4, 4) === 'ftyp') {
        $kind = 'mp4';
    } elseif (substr($head, 0, 3) === 'ID3' || (ord($head[0]) === 0xFF && (ord($head[1]) & 0xE0) === 0xE0)) {
        $kind = 'mp3';
    } elseif (substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WAVE') {
        $kind = 'wav';
    }
    if ($kind === null) {
        return null;
    }

    $allowedByKind = [
        'webm' => ['audio/webm', 'video/webm'],
        'ogg'  => ['audio/ogg', 'application/ogg', 'audio/opus'],
        'mp4'  => ['audio/mp4', 'video/mp4', 'audio/x-m4a', 'audio/m4a'],
        'mp3'  => ['audio/mpeg', 'audio/mp3'],
        'wav'  => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
    ];
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : false;
        if ($finfo) {
            finfo_close($finfo);
        }
        if ($mime === false || !in_array($mime, $allowedByKind[$kind], true)) {
            return null;
        }
    }

    $probe = @file_get_contents($tmpPath, false, null, 0, 4096);
    if ($probe !== false && preg_match('/<\?(php|=)|<script/i', $probe)) {
        return null;
    }

    return ['webm' => 'audio/webm', 'ogg' => 'audio/ogg', 'mp4' => 'audio/mp4',
            'mp3' => 'audio/mpeg', 'wav' => 'audio/wav'][$kind];
}

function voiceExtForMime(string $mime): string
{
    return ['audio/webm' => 'webm', 'audio/ogg' => 'ogg', 'audio/mp4' => 'm4a',
            'audio/mpeg' => 'mp3', 'audio/wav' => 'wav'][$mime] ?? 'audio';
}

// Waveform = 20..64 digits (0-9). Anything else is discarded.
function voiceCleanWaveform($raw): string
{
    $raw = is_string($raw) ? trim($raw) : '';
    return preg_match('/^[0-9]{20,64}$/', $raw) ? $raw : '';
}

function voiceFormatRow(array $row, array $viewer, ?int $otherId = null, string $senderName = ''): array
{
    $isChairman = $viewer['role'] === 'chairman';
    $sender = (int) $row['sender_id'];
    $uid = (int) $viewer['id'];
    $mine = $isChairman ? ($otherId !== null && $sender !== $otherId) : ($sender === $uid);
    $ts = strtotime($row['created_at']);
    $deleted = ($row['status'] ?? 'sent') === 'deleted';
    $age = (int) ($row['age_s'] ?? 0);

    $base = [
        'id'                  => (int) $row['id'],
        'mine'                => $mine,
        'deleted'             => $deleted,
        'can_delete'          => $sender === $uid,
        // "Delete for everyone": sender only, and only inside the time window
        'can_delete_everyone' => !$deleted && $sender === $uid && $age <= VOICE_DELETE_WINDOW_SECONDS,
        'from'                => ($isChairman && $mine && $sender !== $uid) ? $senderName : '',
        'time'                => date('h:i A', $ts),
        'day'                 => date('Y-m-d', $ts),
        'day_label'           => date('d M Y', $ts),
    ];

    if ($deleted) {
        // placeholder only: no file, no URL, no waveform
        return $base + ['duration' => 0, 'wave' => '', 'read' => false, 'unread' => false,
                        'url' => '', 'download' => ''];
    }

    return $base + [
        'duration' => (int) $row['duration'],
        'wave'     => (string) $row['waveform'],
        'read'     => (bool) $row['is_read'],
        'unread'   => !$mine && !$row['is_read'],
        'url'      => 'voice_media.php?id=' . (int) $row['id'],
        'download' => 'voice_media.php?id=' . (int) $row['id'] . '&download=1',
    ];
}
?>