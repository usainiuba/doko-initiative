<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";
require_once "includes/events.php";
$events = getEvents();
$evUi   = eventUi($currentLang);
require_once "includes/stats.php";
$publicStats = getPublicStats($conn);

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    redirectByRole($_SESSION['role']);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Doko Ina Mafita</title>
  <meta name="description" content="Doko Ina Mafita — a community initiative dedicated to empowering communities and improving people's lives through cooperation and mutual support.">
  <link rel="icon" href="assets/images/logo.jpg?v=3"> 
  <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/assets/css/style.css'); ?>" />
<link rel="stylesheet" href="assets/css/home.css?v=<?php echo filemtime(__DIR__ . '/assets/css/home.css'); ?>" />
<link rel="stylesheet" href="assets/css/effects.css?v=<?php echo filemtime(__DIR__ . '/assets/css/effects.css'); ?>" />
    <link rel="stylesheet" href="assets/css/events.css" />
  <?php include __DIR__ . "/includes/pwa_head.php"; ?>
</head>
<body>

<!-- Header / Nav -->
<header>

  <div class="logo">
    <img src="assets/images/logo.jpg?v=2" alt="Doko Ina Mafita logo">
    Doko Ina Mafita
  </div>

  <nav class="main-nav">
    <a href="#home"><?php echo e($lang['nav_home']); ?></a>
    <a href="#about"><?php echo e($lang['nav_about']); ?></a>
    <a href="#how"><?php echo e($lang['nav_how']); ?></a>
    <a href="#contact"><?php echo e($lang['nav_contact']); ?></a>
        <a href="faq.php"><?php echo e($lang['nav_faq']); ?></a>
    <a href="card/"><?php echo e($lang['nav_card']); ?></a>
    <div class="lang-switch">
      🌐
      <a href="language_switch.php?lang=en" class="<?php echo $currentLang === 'en' ? 'active' : ''; ?>">EN</a>
      |
      <a href="language_switch.php?lang=ha" class="<?php echo $currentLang === 'ha' ? 'active' : ''; ?>">HA</a>
    </div>
    <button type="button" class="theme-toggle" onclick="toggleDarkMode()" title="<?php echo e($lang['toggle_theme']); ?>" aria-label="<?php echo e($lang['toggle_theme']); ?>"><span class="dark-mode-icon">🌙</span></button>
    <a href="login.php" class="btn-outline"><?php echo e($lang['nav_login']); ?></a>
    <a href="login.php?tab=register" class="btn-primary"><?php echo e($lang['nav_join']); ?></a>
  </nav>

  <button class="menu-btn" id="menuBtn" aria-label="Toggle menu" aria-expanded="false">
    <span class="bar"></span>
    <span class="bar"></span>
    <span class="bar"></span>
</button>

  <div class="mobile-menu" id="mobileMenu">
    <a href="#home"><?php echo e($lang['nav_home']); ?></a>
    <a href="#about"><?php echo e($lang['nav_about']); ?></a>
    <a href="#how"><?php echo e($lang['nav_how']); ?></a>
    <a href="#contact"><?php echo e($lang['nav_contact']); ?></a>
        <a href="faq.php"><?php echo e($lang['nav_faq']); ?></a>
    <a href="card/"><?php echo e($lang['nav_card']); ?></a>
    <button type="button" class="mobile-theme-toggle" onclick="toggleDarkMode()"><span class="dark-mode-icon">🌙</span> <?php echo e($lang['toggle_theme']); ?></button>
    <div class="lang-switch-mobile">
      <a href="language_switch.php?lang=en" class="<?php echo $currentLang === 'en' ? 'active' : ''; ?>">🌐 <?php echo e($lang['english_label']); ?></a>
      <a href="language_switch.php?lang=ha" class="<?php echo $currentLang === 'ha' ? 'active' : ''; ?>">🌐 <?php echo e($lang['hausa_label']); ?></a>
    </div>
    <a href="login.php"><?php echo e($lang['nav_login']); ?></a>
    <a href="login.php?tab=register"><?php echo e($lang['nav_join']); ?></a>
  </div>

</header>

<!-- Hero -->
<section id="home" class="hero">
  <div class="hero-content">
    <h1><?php echo e($lang['hero_title']); ?></h1>
    <p>
      <?php echo e($lang['hero_subtitle']); ?>
      <br><br>
      <marquee behavior="scroll" direction="left"><?php echo e($lang['hero_marquee']); ?></marquee>
    </p>
    <div class="hero-buttons">
      <a href="login.php?tab=register" class="btn-primary"><?php echo e($lang['join_now']); ?></a>
      <a href="#about" class="btn-outline"><?php echo e($lang['learn_more']); ?></a>
    </div>
  </div>
</section>

<!-- About -->
<section id="about" class="about-section">

  <div class="section-title">
    <h2><?php echo e($lang['about_title']); ?></h2>
    <p><?php echo e($lang['about_subtitle']); ?></p>
  </div>

  <div class="cards">
    <div class="card">
      <div class="icon">👥</div>
      <h3><?php echo e($lang['about_community_title']); ?></h3>
      <p><?php echo e($lang['about_community_text']); ?></p>
    </div>
    <div class="card">
      <div class="icon">💡</div>
      <h3><?php echo e($lang['about_activities_title']); ?></h3>
      <p><?php echo e($lang['about_activities_text']); ?></p>
    </div>
    <div class="card">
      <div class="icon">🎯</div>
      <h3><?php echo e($lang['about_mission_title']); ?></h3>
      <p><?php echo e($lang['about_mission_text']); ?></p>
    </div>
  </div>

  <h3 class="leaders-heading"><?php echo e($lang['our_leadership']); ?></h3>
  <div class="leaders">

    <div class="leader">
      <figure><img src="assets/images/leaders/chairman.jpg?v=3" alt="Chairman"></figure>
      <h4>Mutawakkilu Gambo</h4>
      <p>Chairman</p>
    </div>

    <div class="leader">
    <figure><img src="assets/images/leaders/patron-1.jpg?v=2" alt="Patron" style="object-position: center top;"></figure>
      <h4>Prof. Umar Ali</h4>
      <p>Patron</p>
    </div>

    <div class="leader">
      <figure><img src="assets/images/leaders/patron-2.jpg" alt="Patron"></figure>
      <h4>Sale Amadu</h4>
      <p>Patron</p>
    </div>

    <div class="leader">
      <figure><img src="assets/images/leaders/patron-3.jpg" alt="Patron"></figure>
      <h4>Alhaji Muhammad Sunusi Sayyadi</h4>
      <p>Patron</p>
    </div>

    <div class="leader">
      <figure><img src="assets/images/leaders/patron-4.jpg" alt="Patron"></figure>
      <h4>Shawwal Uba Ali</h4>
      <p>Patron</p>
    </div>

    <div class="leader">
      <figure><img src="assets/images/leaders/special-senior-adviser.jpg" alt="Special Senior Adviser"></figure>
      <h4>Amir Abdurrahman</h4>
      <p>Special Senior Adviser</p>
    </div>

    <div class="leader">
      <figure><img src="assets/images/leaders/director-social-media.jpg" alt="Director Social Media"></figure>
      <h4>Amadu Ahmad</h4>
      <p>Director Social Media</p>
    </div>

    <div class="leader">
      <figure><img src="assets/images/leaders/secretary-2.jpg" alt="Secretary"></figure>
      <h4>Abubakar Muhammad</h4>
      <p>Secretary 2</p>
    </div>

    <div class="leader">
      <figure><img src="assets/images/leaders/pro-1.jpg" alt="P.R.O"></figure>
      <h4>Tajo Umar</h4>
      <p>P.R.O 1</p>
    </div>

  </div>

  <div class="gallery">
    <img src="assets/images/community-1.png" alt="Community coming together">
    <img src="assets/images/community-2.png" alt="Community support">
    <img src="assets/images/community-3.png" alt="Community values">
    <img src="assets/images/community-4.png" alt="Community network">
    <img src="assets/images/community-5.png" alt="Community engagement">
  </div>

  <div class="leaders" style="margin-top:40px;">
    <div class="leader">
      <figure><img src="assets/images/usaini.png" alt="Usaini Uba"></figure>
      <h4>Usaini Uba</h4>
      <p>Full-Stack Developer | AI Enthusiast</p>
    </div>
  </div>

</section>
    
    <?php require __DIR__ . '/includes/events_section.php'; ?>

<!-- Get Involved / Engagement -->
<section id="how" class="how-section">

  <div class="section-title">
    <h2><?php echo e($lang['how_title']); ?></h2>
    <p><?php echo e($lang['how_subtitle']); ?></p>
  </div>

  <div class="steps">
    <div class="step">
      <div class="step-number">1</div>
      <h3><?php echo e($lang['how_step1_title']); ?></h3>
      <p><?php echo e($lang['how_step1_text']); ?></p>
    </div>
    <div class="step">
      <div class="step-number">2</div>
      <h3><?php echo e($lang['how_step2_title']); ?></h3>
      <p><?php echo e($lang['how_step2_text']); ?></p>
    </div>
    <div class="step">
      <div class="step-number">3</div>
      <h3><?php echo e($lang['how_step3_title']); ?></h3>
      <p><?php echo e($lang['how_step3_text']); ?></p>
    </div>
    <div class="step">
      <div class="step-number">4</div>
      <h3><?php echo e($lang['how_step4_title']); ?></h3>
      <p><?php echo e($lang['how_step4_text']); ?></p>
    </div>
  </div>

</section>

<!-- Stats (live numbers from the database) -->
<section id="stats" class="stats-section" data-stats-url="stats_api.php">
  <div class="stat-item">
    <span class="live-dot" aria-hidden="true"></span>
    <h2><span class="stat-number" data-key="members" data-target="<?php echo (int) $publicStats['members']; ?>">0</span></h2>
    <p><?php echo e($lang['stat_members']); ?></p>
  </div>
  <div class="stat-item">
    <span class="live-dot" aria-hidden="true"></span>
    <h2><span class="stat-number" data-key="messages" data-target="<?php echo (int) $publicStats['messages']; ?>">0</span></h2>
    <p><?php echo e($lang['stat_suggestions']); ?></p>
  </div>
  <div class="stat-item">
    <span class="live-dot" aria-hidden="true"></span>
    <h2><span class="stat-number" data-key="replies" data-target="<?php echo (int) $publicStats['replies']; ?>">0</span></h2>
    <p><?php echo e($lang['stat_replies']); ?></p>
  </div>
</section>
 
</section>

<!-- Contact -->
<section id="contact" class="contact-section">

  <div class="section-title">
    <h2><?php echo e($lang['contact_title']); ?></h2>
    <p><?php echo e($lang['contact_subtitle']); ?></p>
  </div>

  <div class="contact-grid">
    <div class="contact-info">
      <p><span>📍</span> Doko, Jigawa State, Nigeria</p>
      <p><span>✉️</span> dokoinamafita@gmail.com</p>
      <p><span>📞</span> +2348168139707</p>
    </div>
  </div>

</section>

<footer class="site-footer">
  <p>&copy; <?php echo date("Y"); ?> Doko Ina Mafita. <?php echo e($lang['footer_rights']); ?></p>
  <p><?php echo e($lang['footer_developed_by']); ?></p>
</footer>

<script src="assets/js/script.js"></script>
<script src="assets/js/home.js"></script>
<script src="assets/js/events.js"></script>
</body>
</html>
