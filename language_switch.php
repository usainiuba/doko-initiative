<?php
session_start();
include "includes/db.php";

$requested = $_GET['lang'] ?? 'en';

if (!in_array($requested, ['en', 'ha'], true)) {
    $requested = 'en';
}

// Persist to the database for logged-in users, so their preference
// follows them across devices/browsers, not just this one cookie.
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("UPDATE users SET language_preference=? WHERE id=?");
    $stmt->bind_param("si", $requested, $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();

    $_SESSION['language_preference'] = $requested;
}

// Cookie for everyone (visitors included), valid for a year.
setcookie('doko_lang', $requested, time() + (365 * 24 * 60 * 60), '/');

// Send the user back to whichever page they switched language from.
$redirectTo = 'index.php';
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// Only go back to a page on this same site. The Referer's host must match
// this site's host exactly (a substring check could be fooled by URLs such
// as https://evil.example/?doko.free.nf).
if ($referer !== '') {
    $parts = parse_url($referer);
    $refHost = strtolower($parts['host'] ?? '');
    $ownHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));

    if ($refHost !== '' && $refHost === $ownHost && in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
        $redirectTo = $referer;
    }
}

header("Location: $redirectTo");
exit;
?>
