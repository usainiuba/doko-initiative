<?php
/*
============================================
DOKO INA MAFITA
Language resolver

Priority order for which language to load:
  1. A logged-in user's saved preference (users.language_preference),
     cached into $_SESSION['language_preference'] at login so we
     don't need a DB query on every page.
  2. A "doko_lang" cookie (set for visitors, and as a fallback for
     logged-in users too).
  3. Default: English

Include this AFTER includes/db.php and session_start() have already
run, alongside includes/functions.php. It defines $lang (an array of
translation strings) and $currentLang ('en' or 'ha').
============================================
*/

$currentLang = 'en';

if (isset($_SESSION['user_id']) && isset($_SESSION['language_preference'])) {
    $currentLang = $_SESSION['language_preference'];
} elseif (isset($_COOKIE['doko_lang'])) {
    $currentLang = $_COOKIE['doko_lang'];
}

if (!in_array($currentLang, ['en', 'ha'], true)) {
    $currentLang = 'en';
}

require __DIR__ . '/../languages/' . $currentLang . '.php';
// $lang is now defined by the file required above
?>
