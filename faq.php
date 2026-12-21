<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";

$faqs = $conn->query("SELECT * FROM faqs WHERE status='active' ORDER BY category, sort_order, id");
$faqRows = $faqs ? $faqs->fetch_all(MYSQLI_ASSOC) : [];

// Group by category, in the same category order they first appear
$grouped = [];
foreach ($faqRows as $row) {
    $grouped[$row['category']][] = $row;
}

$isLoggedIn = isset($_SESSION['user_id']);
$qKey = $currentLang === 'ha' ? 'question_ha' : 'question_en';
$aKey = $currentLang === 'ha' ? 'answer_ha' : 'answer_en';
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo e($lang['faq_page_title']); ?> | Doko Ina Mafita</title>
  <link rel="icon" href="assets/images/logo.jpg?v=2">
    <link rel="stylesheet" href="assets/css/style.css" />
<link rel="stylesheet" href="assets/css/faq.css?v=<?php echo filemtime(__DIR__ . '/assets/css/faq.css'); ?>" />
  <?php include __DIR__ . "/includes/pwa_head.php"; ?>
    <style>
  footer.site-footer { padding: 12px 16px; }
  footer.site-footer p { font-size: 13px; line-height: 1.45; }
  @media (max-width: 480px) {
    footer.site-footer { padding: 10px 14px; }
    footer.site-footer p { font-size: 12px; }
  }
</style>
</head>
<body class="faq-page">

<header>

  <div class="logo">
    <img src="assets/images/logo.jpg?v=2" alt="Doko Ina Mafita logo">
    Doko Ina Mafita
  </div>

  <nav class="main-nav">
    <a href="index.php#home"><?php echo e($lang['nav_home']); ?></a>
    <a href="index.php#about"><?php echo e($lang['nav_about']); ?></a>
    <a href="index.php#contact"><?php echo e($lang['nav_contact']); ?></a>
        <a href="faq.php" class="active"><?php echo e($lang['nav_faq']); ?></a>
    <a href="card/"><?php echo e($lang['nav_card']); ?></a>
    <div class="lang-switch">
      🌐
      <a href="language_switch.php?lang=en" class="<?php echo $currentLang === 'en' ? 'active' : ''; ?>">EN</a>
      |
      <a href="language_switch.php?lang=ha" class="<?php echo $currentLang === 'ha' ? 'active' : ''; ?>">HA</a>
    </div>
    <button type="button" class="theme-toggle" onclick="toggleDarkMode()" title="<?php echo e($lang['toggle_theme']); ?>" aria-label="<?php echo e($lang['toggle_theme']); ?>"><span class="dark-mode-icon">🌙</span></button>
    <?php if ($isLoggedIn): ?>
      <a href="<?php echo $_SESSION['role'] === 'chairman' ? 'chairman.php' : 'dashboard.php'; ?>" class="btn-primary"><?php echo e($lang['nav_dashboard']); ?></a>
    <?php else: ?>
      <a href="login.php" class="btn-outline"><?php echo e($lang['nav_login']); ?></a>
      <a href="login.php?tab=register" class="btn-primary"><?php echo e($lang['nav_join']); ?></a>
    <?php endif; ?>
  </nav>
    
<button class="menu-btn" id="menuBtn" aria-label="Toggle menu" aria-expanded="false">
    <span class="bar"></span>
    <span class="bar"></span>
    <span class="bar"></span>
</button>

  <div class="mobile-menu" id="mobileMenu">
    <a href="index.php#home"><?php echo e($lang['nav_home']); ?></a>
    <a href="index.php#about"><?php echo e($lang['nav_about']); ?></a>
    <a href="index.php#contact"><?php echo e($lang['nav_contact']); ?></a>
        <a href="faq.php"><?php echo e($lang['nav_faq']); ?></a>
    <a href="card/"><?php echo e($lang['nav_card']); ?></a>
    <button type="button" class="mobile-theme-toggle" onclick="toggleDarkMode()"><span class="dark-mode-icon">🌙</span> <?php echo e($lang['toggle_theme']); ?></button>
    <div class="lang-switch-mobile">
      <a href="language_switch.php?lang=en" class="<?php echo $currentLang === 'en' ? 'active' : ''; ?>">🌐 <?php echo e($lang['english_label']); ?></a>
      <a href="language_switch.php?lang=ha" class="<?php echo $currentLang === 'ha' ? 'active' : ''; ?>">🌐 <?php echo e($lang['hausa_label']); ?></a>
    </div>
    <?php if ($isLoggedIn): ?>
      <a href="<?php echo $_SESSION['role'] === 'chairman' ? 'chairman.php' : 'dashboard.php'; ?>"><?php echo e($lang['nav_dashboard']); ?></a>
    <?php else: ?>
      <a href="login.php"><?php echo e($lang['nav_login']); ?></a>
      <a href="login.php?tab=register"><?php echo e($lang['nav_join']); ?></a>
    <?php endif; ?>
  </div>

</header>

<section class="about-section" style="padding-top:70px;">

  <div class="section-title">
    <h2><?php echo e($lang['faq_page_title']); ?></h2>
    <p><?php echo e($lang['faq_page_subtitle']); ?></p>
  </div>

  <div class="faq-search">
    <input type="text" id="faqSearch" placeholder="<?php echo e($lang['faq_search_placeholder']); ?>" autocomplete="off">
  </div>

  <div style="max-width:800px;margin:0 auto;">

  <?php if (empty($grouped)): ?>
    <p style="text-align:center;color:var(--text-light);"><?php echo e($lang['faq_no_results']); ?></p>
  <?php else: ?>
    <?php foreach ($grouped as $category => $items): ?>
      <div class="faq-category-block">
        <div class="faq-category"><?php echo e($category); ?></div>
        <?php foreach ($items as $item): ?>
          <div class="faq-item" data-question="<?php echo e(mb_strtolower($item[$qKey])); ?>" data-answer="<?php echo e(mb_strtolower($item[$aKey])); ?>">
            <button type="button" class="faq-question">
              <span><?php echo e($item[$qKey]); ?></span>
              <span class="chevron">▼</span>
            </button>
            <div class="faq-answer">
              <p><?php echo nl2br(e($item[$aKey])); ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <p class="faq-empty" id="faqEmpty"><?php echo e($lang['faq_no_results']); ?></p>

  </div>

</section>

<footer class="site-footer">
  <p>&copy; <?php echo date("Y"); ?> Doko Ina Mafita. <?php echo e($lang['footer_rights']); ?></p>
  <p><?php echo e($lang['footer_developed_by']); ?></p>
</footer>

<script src="assets/js/script.js"></script>
<script src="assets/js/faq.js"></script>
<script src="assets/js/faq-anim.js"></script>
</body>
</html>
