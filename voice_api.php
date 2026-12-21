<?php
/*
============================================
DOKO INA MAFITA
Voice message JSON API

  GET  voice_api.php?action=convos                chairman: list of members + unread
  GET  voice_api.php?action=thread[&with=ID]      one conversation
  POST voice_api.php  action=send   audio, duration, waveform [, receiver_id (chairman)]
  POST voice_api.php  action=read   id
  POST voice_api.php  action=delete id scope(me|everyone)
Every call needs a logged-in user; every POST needs the CSRF token.
============================================
*/
session_start();
include "includes/db.php";
include "includes/functions.php";
require_once "includes/voice.php";

$user = voiceCurrentUser($conn);
if (!$user) {
    voiceJson(['ok' => false, 'error' => 'auth'], 401);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !voiceCsrfOk()) {
    voiceJson(['ok' => false, 'error' => 'csrf'], 403);
}
session_write_close(); // release the session lock (uploads can be slow)

$isChairman = $user['role'] === 'chairman';
$uid = (int) $user['id'];
$action = $_REQUEST['action'] ?? '';

/* ------------------------------------------------ chairman: conversation list */
if ($action === 'convos' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$isChairman) {
        voiceJson(['ok' => false, 'error' => 'forbidden'], 403);
    }
    $res = $conn->query("
        SELECT u.id, u.fullname,
          (SELECT MAX(vm.created_at) FROM voice_messages vm
             WHERE vm.status='sent' AND (vm.sender_id=u.id OR vm.receiver_id=u.id)
               AND NOT EXISTS (SELECT 1 FROM voice_message_hidden h WHERE h.message_id=vm.id AND h.user_id=$uid)) AS last_at,
          (SELECT COUNT(*) FROM voice_messages vm
             WHERE vm.status='sent' AND vm.sender_id=u.id AND vm.is_read=0
               AND NOT EXISTS (SELECT 1 FROM voice_message_hidden h WHERE h.message_id=vm.id AND h.user_id=$uid)) AS unread
        FROM users u WHERE u.role='member'
        ORDER BY last_at IS NULL, last_at DESC, u.fullname ASC LIMIT 300");
    $items = [];
    $today = date('Y-m-d');
    while ($res && ($r = $res->fetch_assoc())) {
        $last = '';
        if ($r['last_at']) {
            $t = strtotime($r['last_at']);
            $last = date('Y-m-d', $t) === $today ? date('h:i A', $t) : date('d M', $t);
        }
        $items[] = ['id' => (int) $r['id'], 'name' => $r['fullname'], 'unread' => (int) $r['unread'],
                    'last' => $last, 'has_chat' => $r['last_at'] !== null];
    }
    voiceJson(['ok' => true, 'members' => $items]);
}

/* ------------------------------------------------ one conversation */
if ($action === 'thread' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($isChairman) {
        $with = (int) ($_GET['with'] ?? 0);
        if ($with <= 0 || !voiceMemberExists($conn, $with)) {
            voiceJson(['ok' => false, 'error' => 'member'], 400);
        }
    } else {
        $with = $uid;
    }
    $stmt = $conn->prepare("SELECT vm.*, u.fullname, TIMESTAMPDIFF(SECOND, vm.created_at, NOW()) AS age_s
        FROM voice_messages vm JOIN users u ON u.id = vm.sender_id
        WHERE vm.status IN ('sent','deleted') AND (vm.sender_id = ? OR vm.receiver_id = ?)
          AND NOT EXISTS (SELECT 1 FROM voice_message_hidden h WHERE h.message_id = vm.id AND h.user_id = ?)
        ORDER BY vm.created_at DESC, vm.id DESC LIMIT 60");
    $stmt->bind_param("iii", $with, $with, $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = voiceFormatRow($row, $user, $isChairman ? $with : null, $row['fullname']);
    }
    $stmt->close();
    voiceJson(['ok' => true, 'messages' => array_reverse($items),
               'today' => date('Y-m-d'), 'yesterday' => date('Y-m-d', strtotime('-1 day'))]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    voiceJson(['ok' => false, 'error' => 'method'], 405);
}

/* ------------------------------------------------ mark as listened */
if ($action === 'read') {
    $id = (int) ($_POST['id'] ?? 0);
    $msg = $id > 0 ? voiceFetchMessage($conn, $id) : null;
    if (!$msg || !voiceCanAccess($user, $msg) || !voiceIsIncoming($conn, $user, $msg)) {
        voiceJson(['ok' => false, 'error' => 'not_found'], 404);
    }
    $stmt = $conn->prepare("UPDATE voice_messages SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    voiceJson(['ok' => true]);
}

/* ------------------------------------------------ delete: "for me" or "for everyone" */
if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $scope = (($_POST['scope'] ?? 'everyone') === 'me') ? 'me' : 'everyone';
    $msg = $id > 0 ? voiceFetchAny($conn, $id) : null;
    if (!$msg || !voiceCanAccess($user, $msg)) {
        voiceJson(['ok' => false, 'error' => 'not_found'], 404);
    }

    if ($scope === 'me') {
        // hide it (or its "deleted" placeholder) for THIS user only
        $stmt = $conn->prepare("INSERT IGNORE INTO voice_message_hidden (message_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();
        $stmt->close();
        voiceJson(['ok' => true]);
    }

    // "for everyone": must still exist, must be the sender, must be inside the time window
    if ($msg['status'] !== 'sent') {
        voiceJson(['ok' => false, 'error' => 'not_found'], 404);
    }
    if ((int) $msg['sender_id'] !== $uid) {
        voiceJson(['ok' => false, 'error' => 'forbidden'], 403);
    }
    if ((int) $msg['age_s'] > VOICE_DELETE_WINDOW_SECONDS) {
        voiceJson(['ok' => false, 'error' => 'too_late'], 403);
    }
    $stmt = $conn->prepare("UPDATE voice_messages SET status = 'deleted' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $path = voiceStoragePath($msg['file_name']);
    if ($path !== '' && is_file($path)) {
        @unlink($path);        // the audio is gone for good; the row stays as a "deleted" placeholder
    }
    voiceJson(['ok' => true]);
}

/* ------------------------------------------------ send */
if ($action === 'send') {

    if ($isChairman) {
        $receiverId = (int) ($_POST['receiver_id'] ?? 0);
        if ($receiverId <= 0 || !voiceMemberExists($conn, $receiverId)) {
            voiceJson(['ok' => false, 'error' => 'receiver'], 400);
        }
    } else {
        $receiverId = voicePrimaryChairmanId($conn);
        if ($receiverId === null) {
            voiceJson(['ok' => false, 'error' => 'no_chairman'], 409);
        }
    }

    // anti-flood
    $stmt = $conn->prepare("SELECT
        COALESCE(SUM(created_at > (NOW() - INTERVAL 1 MINUTE)), 0) AS last_minute,
        COALESCE(SUM(created_at > (NOW() - INTERVAL 1 DAY)), 0) AS last_day
        FROM voice_messages WHERE sender_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $rate = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ((int) $rate['last_minute'] >= 8 || (int) $rate['last_day'] >= 200) {
        voiceJson(['ok' => false, 'error' => 'rate_limit'], 429);
    }

    $file = $_FILES['audio'] ?? null;
    if (!$file || !isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $tooBig = $file && isset($file['error']) && in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        voiceJson(['ok' => false, 'error' => $tooBig ? 'too_large' : 'upload'], $tooBig ? 413 : 400);
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        voiceJson(['ok' => false, 'error' => 'upload'], 400);
    }
    $size = (int) $file['size'];
    if ($size < 200) {
        voiceJson(['ok' => false, 'error' => 'empty'], 400);
    }
    if ($size > VOICE_MAX_BYTES) {
        voiceJson(['ok' => false, 'error' => 'too_large'], 413);
    }

    $mime = voiceDetectAudio($file['tmp_name']);
    if ($mime === null) {
        voiceJson(['ok' => false, 'error' => 'invalid_audio'], 415);
    }

    $duration = (int) round((float) ($_POST['duration'] ?? 0));
    $duration = max(1, min($duration, VOICE_MAX_SECONDS));
    $waveform = voiceCleanWaveform($_POST['waveform'] ?? '');

    if (!voiceEnsureStorage()) {
        error_log('[Doko Ina Mafita] Voice storage folder is not writable: ' . VOICE_STORAGE_DIR);
        voiceJson(['ok' => false, 'error' => 'server'], 500);
    }
    $fileName = bin2hex(random_bytes(16)) . '.voice';
    $dest = VOICE_STORAGE_DIR . '/' . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        voiceJson(['ok' => false, 'error' => 'server'], 500);
    }
    @chmod($dest, 0640);

    $stmt = $conn->prepare("INSERT INTO voice_messages
        (sender_id, receiver_id, file_name, mime_type, file_size, duration, waveform)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissiis", $uid, $receiverId, $fileName, $mime, $size, $duration, $waveform);
    if (!$stmt->execute()) {
        @unlink($dest);
        error_log('[Doko Ina Mafita] Voice insert failed: ' . $stmt->error);
        voiceJson(['ok' => false, 'error' => 'server'], 500);
    }
    $newId = (int) $stmt->insert_id;
    $stmt->close();

    // notifications: never allowed to break the send
    try {
        if ($isChairman) {
            notify($conn, $receiverId, "New voice message from the Chairman.", null);
        } else {
            notifyAllChairmen($conn, "New voice message from " . $user['fullname'] . ".", null);
        }
        require_once "includes/EmailService.php";
        if (class_exists('EmailService') && method_exists('EmailService', 'sendVoiceNotification')) {
            $mailer = new EmailService($conn);
            if ($isChairman) {
                $r = $conn->prepare("SELECT fullname, email FROM users WHERE id = ?");
                $r->bind_param("i", $receiverId);
                $r->execute();
                $rcv = $r->get_result()->fetch_assoc();
                $r->close();
                if ($rcv) {
                    $mailer->sendVoiceNotification(false, $rcv['email'], $rcv['fullname'], 'Chairman');
                }
            } else {
                $mailer->sendVoiceNotification(true, null, 'Chairman', $user['fullname']);
            }
        }
    } catch (Throwable $e) {
        error_log('[Doko Ina Mafita] Voice notification failed: ' . $e->getMessage());
    }

    $row = voiceFetchMessage($conn, $newId);
    voiceJson(['ok' => true, 'message' => voiceFormatRow($row, $user, $isChairman ? $receiverId : null, $user['fullname'])], 201);
}

voiceJson(['ok' => false, 'error' => 'action'], 400);