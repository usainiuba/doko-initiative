<?php
/*
============================================
DOKO INA MAFITA
WhatsApp-style voice chat card.
Included from dashboard.php (member) and chairman.php (chairman).
Expects: $conn, $lang, session started.
============================================
*/
require_once __DIR__ . '/voice.php';

$vcIsChairman = ($_SESSION['role'] ?? '') === 'chairman';

$vcKeys = ['chairman','choose_file','cancel','confirm_delete','delete','delete_failed','delete_too_late','delete_for_everyone','delete_for_me','hold_hint','insecure','invalid_audio','load_failed','loading','max_reached','mic_denied','mic_missing','msg_deleted','no_chairman','no_members','no_messages','play_error','rate_limit','record','save','send','sending','sent','slide_cancel','slide_lock','stop','today','too_large','too_short','unsupported','upload_failed','yesterday'];
$vcStrings = [];
foreach ($vcKeys as $k) {
    $vcStrings[$k] = $lang['voice_' . $k] ?? $k;
}

$vcNoChairman = false;
if (!$vcIsChairman) {
    $vcNoChairman = voicePrimaryChairmanId($conn) === null;
}
?>
<link rel="stylesheet" href="assets/css/voice.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/voice.css'); ?>">

<div class="dash-card voice-card" id="voiceCard"
     data-role="<?php echo $vcIsChairman ? 'chairman' : 'member'; ?>"
     data-csrf="<?php echo e(csrfToken()); ?>"
     data-api="voice_api.php"
     data-max-seconds="<?php echo (int) VOICE_MAX_SECONDS; ?>"
     data-max-bytes="<?php echo (int) VOICE_MAX_BYTES; ?>"
     data-strings="<?php echo e(json_encode($vcStrings, JSON_UNESCAPED_UNICODE)); ?>">

    <h3>🎙 <?php echo e($vcIsChairman ? $lang['voice_title_chairman'] : $lang['voice_title_member']); ?></h3>

<?php if (!$vcIsChairman && $vcNoChairman): ?>
    <p class="vm-note"><?php echo e($lang['voice_no_chairman']); ?></p>
<?php else: ?>
    <div class="vm-app">

        <?php if ($vcIsChairman): ?>
        <!-- Chairman: list of members -->
        <div class="vm-list" id="vmList">
            <input type="search" class="vm-search" id="vmSearch" placeholder="<?php echo e($lang['voice_search']); ?>" autocomplete="off">
            <div class="vm-list-items" id="vmListItems"></div>
        </div>
        <?php endif; ?>

        <!-- Chat -->
        <div class="vm-chat" id="vmChat"<?php echo $vcIsChairman ? ' hidden' : ''; ?>>
            <div class="vm-head">
                <?php if ($vcIsChairman): ?>
                <button type="button" class="vm-icon-btn" id="vmBack" aria-label="<?php echo e($lang['voice_back']); ?>"></button>
                <?php endif; ?>
                <div class="vm-avatar" id="vmHeadAvatar"></div>
                <div class="vm-head-name" id="vmHeadName"></div>
            </div>
            <div class="vm-thread" id="vmThread" aria-live="polite"></div>
            <div class="vm-status" id="vmStatus" role="status"></div>
            <div class="vm-composer" id="vmComposer"></div>
        </div>
    </div>
<?php endif; ?>
</div>
<script src="assets/js/voice.js?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/js/voice.js'); ?>" defer></script>