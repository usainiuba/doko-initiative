<?php
/*
============================================
DOKO INA MAFITA
"Events & Honours" section of the home page.
Included from index.php with one line (see the instructions):
require __DIR__ . '/includes/events_section.php';
The text and photos come from includes/events.php.
============================================
*/
require_once __DIR__ . '/events.php';

$events = getEvents();
$evUi   = eventUi($currentLang);

if (empty($events)) {
    return;
}
?>
<!-- Events & Honours -->
<section id="events" class="events-section">

  <div class="section-title">
    <span class="ev-label"><span class="ev-spark" aria-hidden="true">✦</span> <?php echo e($evUi['label']); ?></span>
    <h2><?php echo e($evUi['heading']); ?></h2>
  </div>

  <?php foreach ($events as $ev):
      $slug     = $ev['slug'];
      $photos   = eventPhotos($ev['folder']);
      $cover    = $photos[0] ?? 'assets/images/logo.jpg';
      $title    = eventText($ev['title'], $currentLang);
      $dateText = eventText($ev['date'], $currentLang);
      $cats     = eventText($ev['category'], $currentLang);
      $excerpt  = eventText($ev['excerpt'], $currentLang);
      $body     = eventText($ev['body'], $currentLang);
      $facts    = eventText($ev['facts'], $currentLang);
      $slogans  = $ev['slogans'] ?? [];
      $support  = isset($ev['support']) ? eventText($ev['support'], $currentLang) : '';
      $samples  = !empty($ev['samples']) ? eventPhotos($ev['samples']['folder']) : [];
  ?>

  <div class="ev-group">

    <article class="ev-card">
      <div class="ev-media">
        <img src="<?php echo e($cover); ?>" alt="<?php echo e($title); ?>">
        <span class="ev-date"><?php echo e($dateText); ?></span>
      </div>
      <div class="ev-body">
        <p class="ev-cats"><?php echo e($cats); ?></p>
        <h3 class="ev-title"><?php echo e($title); ?></h3>
        <p class="ev-excerpt"><?php echo e($excerpt); ?></p>
        <?php if (!empty($slogans)): ?>
        <p class="ev-slogans">
          <?php foreach ($slogans as $slogan): ?><span><?php echo e($slogan); ?></span><?php endforeach; ?>
        </p>
        <?php endif; ?>
        <button type="button" class="ev-more" data-ev-open="<?php echo e($slug); ?>" aria-haspopup="dialog"><?php echo e($evUi['read_more']); ?></button>
      </div>
    </article>

    <?php if (count($photos) > 1): ?>
    <div class="ev-slider" data-ev-slider aria-label="<?php echo e($evUi['photos']); ?>">
      <div class="ev-viewport">
        <div class="ev-track">
          <?php foreach ($photos as $n => $photo): ?>
          <figure class="ev-slide">
            <img src="<?php echo e($photo); ?>" alt="<?php echo e($evUi['photo'] . ' ' . ($n + 1)); ?>" decoding="async"<?php echo $n > 0 ? ' loading="lazy"' : ''; ?>>
          </figure>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="ev-dots" role="group" aria-label="<?php echo e($evUi['photos']); ?>"></div>
    </div>
    <?php endif; ?>

    <?php if (!empty($samples)): ?>
    <div class="ev-samples" data-ev-samples data-close-label="<?php echo e($evUi['close']); ?>">
      <h4 class="ev-samples-title"><?php echo e(eventText($ev['samples']['title'], $currentLang)); ?></h4>
      <div class="ev-samples-grid">
        <?php foreach ($samples as $n => $photo): ?>
        <button type="button" class="ev-sample" aria-label="<?php echo e($evUi['photo'] . ' ' . ($n + 1)); ?>">
          <img src="<?php echo e($photo); ?>" alt="" loading="lazy" decoding="async">
        </button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Details: opens when "Read More" is tapped -->
    <div class="ev-modal" id="ev-modal-<?php echo e($slug); ?>" hidden role="dialog" aria-modal="true" aria-labelledby="ev-title-<?php echo e($slug); ?>">
      <div class="ev-backdrop" data-ev-close></div>
      <div class="ev-sheet" tabindex="-1">
        <button type="button" class="ev-close" data-ev-close aria-label="<?php echo e($evUi['close']); ?>">✕</button>
        <img class="ev-sheet-img" src="<?php echo e($cover); ?>" alt="">
        <div class="ev-sheet-body">
          <p class="ev-cats"><?php echo e($dateText); ?> · <?php echo e($cats); ?></p>
          <h3 id="ev-title-<?php echo e($slug); ?>"><?php echo e($title); ?></h3>
          <?php foreach ($body as $paragraph): ?>
          <p><?php echo e($paragraph); ?></p>
          <?php endforeach; ?>
          <?php if ($support !== ''): ?>
          <div class="ev-support">
            <p class="ev-support-line"><?php echo e($support); ?></p>
            <?php if (!empty($slogans)): ?>
            <p class="ev-slogans">
              <?php foreach ($slogans as $slogan): ?><span><?php echo e($slogan); ?></span><?php endforeach; ?>
            </p>
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <ul class="ev-facts">
            <?php foreach ($facts as $fact): ?>
            <li><strong><?php echo e($fact[0]); ?></strong><span><?php echo e($fact[1]); ?></span></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>

  </div>

  <?php endforeach; ?>

</section>