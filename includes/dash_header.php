<?php
/*
Shared dashboard header.
Expects $conn, $_SESSION['user_id'/'fullname'/'role'] to already be set,
and $pageTitle / $pageIcon to optionally be defined by the including page.
*/

require_once __DIR__ . '/lang.php';

$unread = unreadCount($conn, $_SESSION['user_id']);
$avatar = currentAvatar();
$title = $pageTitle ?? 'Dashboard';
$icon = $pageIcon ?? '👋';
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?php echo e($title); ?> | Doko Ina Mafita</title>
<link rel="icon" href="assets/images/logo.jpg">
<link rel="stylesheet" href="assets/css/style.css" />
<link rel="stylesheet" href="assets/css/dash.css" />
<?php include __DIR__ . "/pwa_head.php"; ?>
</head>
<body>

<header class="dash-header">

<h2><?php echo $icon; ?> <span><?php echo e($title); ?></span></h2>

<div class="dash-header-right">

<div class="dash-lang-switch">
🌐
<a href="language_switch.php?lang=en" class="<?php echo $currentLang === 'en' ? 'active' : ''; ?>">EN</a>
|
<a href="language_switch.php?lang=ha" class="<?php echo $currentLang === 'ha' ? 'active' : ''; ?>">HA</a>
</div>

<a href="faq.php" class="icon-btn" title="<?php echo e($lang['nav_faq']); ?>">❓</a>

<button class="icon-btn" onclick="toggleDarkMode()" title="<?php echo e($lang['toggle_theme']); ?>">
<span id="darkModeIcon" class="dark-mode-icon">🌙</span>
</button>

<button class="icon-btn" onclick="window.location='notifications.php'" title="<?php echo e($lang['notifications_label']); ?>">
🔔
<?php if ($unread > 0): ?>
<span class="notif-badge"><?php echo $unread; ?></span>
<?php endif; ?>
</button>

<div class="dash-profile">
<img src="<?php echo e($avatar); ?>" alt="Profile photo">
<span><?php echo e($_SESSION['fullname']); ?></span>
</div>

<a href="logout.php" class="logout"><?php echo e($lang['nav_logout']); ?></a>

</div>

</header>

<div class="dash-container">
