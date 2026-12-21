<?php
/*
============================================
DOKO INA MAFITA
PWA <head> block — include once inside <head> of every page.

Adds: manifest link, theme-color, iOS "web app" meta, icons,
the splash boot flag, translated UI strings, pwa.js and (for logged-in
users, when VAPID keys are configured) the phone-notification client push.js.
All asset paths are RELATIVE (like the rest of the project), so
the PWA works in the domain root or in a sub-folder.
Requires $lang (includes/lang.php) to be loaded first.
============================================
*/
$pwaStrings = [
    'installTitle'   => $lang['pwa_install_title']   ?? 'Install Doko Ina Mafita',
    'installSub'     => $lang['pwa_install_sub']     ?? 'Add the app to your home screen for quick access.',
    'installBtn'     => $lang['pwa_install_btn']     ?? 'Install',
    'notNow'         => $lang['pwa_not_now']         ?? 'Not now',
    'iosSub'         => $lang['pwa_ios_sub']         ?? 'Tap Share, then "Add to Home Screen".',
    'gotIt'          => $lang['pwa_got_it']          ?? 'Got it',
    'updateMsg'      => $lang['pwa_update_msg']      ?? 'A new version of Doko Ina Mafita is available.',
    'updateBtn'      => $lang['pwa_update_btn']      ?? 'Update now',
    'later'          => $lang['pwa_later']           ?? 'Later',
    'offline'        => $lang['pwa_offline']         ?? "You're offline",
    'tagline'        => $lang['pwa_tagline']         ?? 'Ilimi • Taimako • Haɗin Kai',
    'pushTitle'      => $lang['pwa_push_title']      ?? 'Turn on notifications',
    'pushSub'        => $lang['pwa_push_sub']        ?? 'Get an alert on your phone when you get a new message or reply.',
    'pushBtn'        => $lang['pwa_push_btn']        ?? 'Turn on',
];

// Phone notifications are only offered to logged-in users, and only if VAPID keys exist in .env
$pushPublicKey = function_exists('env') ? (string) env('VAPID_PUBLIC_KEY', '') : '';
$pushEnabledForPage = $pushPublicKey !== ''
    && session_status() === PHP_SESSION_ACTIVE
    && !empty($_SESSION['user_id'])
    && function_exists('csrfToken');
?>
<meta name="theme-color" content="#007b55">
<meta name="application-name" content="Doko Ina Mafita">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Doko Ina Mafita">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="format-detection" content="telephone=no">
<link rel="manifest" href="manifest.json" crossorigin="use-credentials">
<link rel="icon" type="image/png" sizes="32x32" href="assets/pwa/favicon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="assets/pwa/favicon-16.png">
<link rel="shortcut icon" href="assets/pwa/favicon.ico">
<link rel="apple-touch-icon" href="assets/pwa/apple-touch-icon.png">
<link rel="stylesheet" href="assets/css/pwa.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/pwa.css'); ?>">
<script>
/* Show the branded splash only when launched as an installed app, once per session. */
(function () {
  try {
    var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
    if (standalone && !sessionStorage.getItem('dokoSplashShown')) {
      document.documentElement.classList.add('pwa-booting');
      setTimeout(function () { document.documentElement.classList.remove('pwa-booting'); }, 4000); /* failsafe */
    }
  } catch (e) {}
})();
window.DOKO_PWA = <?php echo json_encode($pwaStrings, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
<?php if ($pushEnabledForPage): ?>
window.DOKO_PUSH = <?php echo json_encode(['key' => $pushPublicKey, 'csrf' => csrfToken(), 'api' => 'push_api.php'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
<?php endif; ?>
</script>
<script src="assets/js/pwa.js?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/js/pwa.js'); ?>" defer></script>
<?php if ($pushEnabledForPage): ?>
<script src="assets/js/push.js?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/js/push.js'); ?>" defer></script>
<?php endif; ?>