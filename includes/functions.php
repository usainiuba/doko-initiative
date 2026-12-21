<?php
/*
============================================
DOKO INA MAFITA
Shared helper functions
============================================
*/

// Shorthand for safe HTML output
function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// ---------- URLs & redirects ----------

// Absolute URL for a path inside this application (used in emails,
// where relative links cannot work). Always built from APP_URL so the
// logic lives in one place and works in a root or sub-directory install.
function appUrl($path = '')
{
    return APP_URL . '/' . ltrim((string) $path, '/');
}

// The only pages a ?redirect= value may ever point to. Anything else
// (external URLs, other files, paths, protocol-relative URLs...) is
// rejected, so the login redirect cannot be abused as an open redirect.
function allowedRedirectTargets()
{
    return ['dashboard.php', 'chairman.php', 'notifications.php', 'faq_manage.php'];
}

// Returns the value only if it exactly matches an allowed page, otherwise null
function safeRedirectTarget($target)
{
    if (!is_string($target)) {
        return null;
    }

    $target = trim($target);

    return in_array($target, allowedRedirectTargets(), true) ? $target : null;
}

// Relative login URL that remembers where the visitor was headed
function loginUrlFor($target = null)
{
    $safe = safeRedirectTarget($target);

    return $safe !== null ? 'login.php?redirect=' . urlencode($safe) : 'login.php';
}

// Decide where an authenticated user should land. A requested target is
// honoured only when the role is allowed to see it; otherwise the user
// is sent to the dashboard that matches their role.
function postLoginDestination($role, $target = null)
{
    $home = $role === 'chairman' ? 'chairman.php' : 'dashboard.php';
    $target = safeRedirectTarget($target);

    if ($target === null) {
        return $home;
    }

    // Members must never be sent to chairman-only pages
    if (in_array($target, ['chairman.php', 'faq_manage.php'], true) && $role !== 'chairman') {
        return $home;
    }

    // The chairman's home is chairman.php, not the member dashboard
    if ($target === 'dashboard.php' && $role === 'chairman') {
        return $home;
    }

    return $target;
}

// Send a user to the right page for their role (or to a validated target)
function redirectByRole($role, $target = null)
{
    header("Location: " . postLoginDestination($role, $target));
    exit;
}

// Guard for private pages. Visitors who are not logged in are sent to the
// login page with this page remembered; logged-in users with the wrong
// role are sent to their own dashboard (no access, no login loop).
function requireAuth($currentPage, $requiredRole = null)
{
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        header("Location: " . loginUrlFor($currentPage));
        exit;
    }

    if ($requiredRole !== null && $_SESSION['role'] !== $requiredRole) {
        redirectByRole($_SESSION['role']);
    }
}

// Create a notification row for one user
function notify($conn, $user_id, $text, $message_id = null)
{
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message_id, text) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $message_id, $text);
    $stmt->execute();
    $stmt->close();

    // Phone notification (Web Push). Must never break the page that called notify().
    try {
        if (is_file(__DIR__ . '/push.php')) {
            require_once __DIR__ . '/push.php';
            pushNotifyUser($conn, (int) $user_id);
        }
    } catch (Throwable $e) {
        error_log('[Doko Ina Mafita] Push failed: ' . $e->getMessage());
    }
}

// Notify every chairman (there may be more than one)
function notifyAllChairmen($conn, $text, $message_id = null)
{
    $result = $conn->query("SELECT id FROM users WHERE role='chairman'");
    while ($row = $result->fetch_assoc()) {
        notify($conn, $row['id'], $text, $message_id);
    }
}

// Count of unread notifications for the badge next to the bell icon
function unreadCount($conn, $user_id)
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) $row['total'];
}

// Mark every notification belonging to a user as read
function markAllRead($conn, $user_id)
{
    $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

// Resolve the avatar to show for the logged-in user, falling back to a default
function currentAvatar()
{
    $photo = $_SESSION['photo'] ?? null;

    if (!empty($photo) && file_exists(__DIR__ . "/../assets/uploads/" . $photo)) {
        return "assets/uploads/" . $photo;
    }

    return "assets/images/default-avatar.png";
}

// Securely handle a profile picture upload.
// Returns ['success' => true, 'filename' => '...'] or ['success' => false, 'message' => '...']
function uploadProfilePhoto($file, $uploadDir)
{
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedMimeTypes  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSizeBytes      = 2 * 1024 * 1024; // 2MB

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed. Please try again.'];
    }

    if ($file['size'] > $maxSizeBytes) {
        return ['success' => false, 'message' => 'Image must be smaller than 2MB.'];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        return ['success' => false, 'message' => 'Only JPG, PNG, GIF or WEBP images are allowed.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedMimeTypes, true)) {
        return ['success' => false, 'message' => 'The uploaded file is not a valid image.'];
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'Could not save the uploaded file.'];
    }

    return ['success' => true, 'filename' => $filename];
}

// Friendly relative time for notifications ("5 minutes ago")
function timeAgo($datetime)
{
    $diff = time() - strtotime($datetime);

    if ($diff < 60) return "just now";
    if ($diff < 3600) return floor($diff / 60) . "m ago";
    if ($diff < 86400) return floor($diff / 3600) . "h ago";
    if ($diff < 604800) return floor($diff / 86400) . "d ago";

    return date("d M Y", strtotime($datetime));
}

// ---------- CSRF protection ----------
// Call csrfField() inside every POST <form>, and csrfCheck() at the
// top of the handler that processes that form's submission.

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// For state-changing links (GET), e.g. delete/toggle buttons
function csrfCheckGet()
{
    $submitted = $_GET['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !is_string($submitted) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        die("Your session has expired or this request could not be verified. Please go back, refresh the page, and try again.");
    }
}

function csrfCheck()
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !is_string($submitted) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        die("Your session has expired or this request could not be verified. Please go back, refresh the page, and try again.");
    }
}
?>
