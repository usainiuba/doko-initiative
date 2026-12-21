<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    redirectByRole($_SESSION['role']);
}

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$message = "";
$tokenValid = false;
$resetRow = null;

if ($token !== '') {

    $tokenHash = hash('sha256', $token);

    $stmt = $conn->prepare("
        SELECT password_resets.*, users.fullname
        FROM password_resets
        JOIN users ON password_resets.user_id = users.id
        WHERE token_hash = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $tokenHash);
    $stmt->execute();
    $resetRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$resetRow || (int) $resetRow['used'] === 1) {
        $message = "<div class='error'>" . e($lang['reset_invalid_token']) . "</div>";
    } elseif (strtotime($resetRow['expires_at']) < time()) {
        $message = "<div class='error'>" . e($lang['reset_expired_token']) . "</div>";
    } else {
        $tokenValid = true;
    }
} else {
    $message = "<div class='error'>" . e($lang['reset_invalid_token']) . "</div>";
}

// ---------- Handle the new password submission ----------
if ($tokenValid && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {

    csrfCheck();

    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if (strlen($password) < 6) {

        $message = "<div class='error'>" . e($lang['err_password_too_short']) . "</div>";

    } elseif ($password !== $confirm) {

        $message = "<div class='error'>" . e($lang['err_passwords_mismatch']) . "</div>";

    } else {

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $upd = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $upd->bind_param("si", $hashed, $resetRow['user_id']);
        $upd->execute();
        $upd->close();

        // Mark this token used so it can never be reused, and
        // invalidate any other outstanding reset tokens for this user.
        $markUsed = $conn->prepare("UPDATE password_resets SET used=1 WHERE user_id=?");
        $markUsed->bind_param("i", $resetRow['user_id']);
        $markUsed->execute();
        $markUsed->close();

        $message = "<div class='success'>" . e($lang['reset_success']) . "</div>";
        $tokenValid = false; // hide the form now that it's done
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo e($lang['reset_password_title']); ?> | Doko Ina Mafita</title>
  <link rel="icon" href="assets/images/logo.jpg">
  <link rel="stylesheet" href="assets/css/style.css" />
  <?php include __DIR__ . "/includes/pwa_head.php"; ?>
</head>
<body>

<section class="auth-section">
  <div class="auth-container">
    <h2><?php echo e($lang['reset_password_title']); ?></h2>
    <h3><?php echo e($lang['reset_password_subtitle']); ?></h3>

    <?php echo $message; ?>

    <?php if ($tokenValid): ?>
    <form method="POST">
      <?php echo csrfField(); ?>
      <input type="hidden" name="token" value="<?php echo e($token); ?>">
      <label><?php echo e($lang['new_password_label']); ?></label>
      <input type="password" name="password" required minlength="6" />
      <label><?php echo e($lang['confirm_password_label']); ?></label>
      <input type="password" name="confirm_password" required minlength="6" />
      <button type="submit" name="reset_password" class="btn-primary full"><?php echo e($lang['reset_password_title']); ?></button>
    </form>
    <?php endif; ?>

    <a href="login.php" class="auth-back"><?php echo e($lang['back_to_login']); ?></a>
  </div>
</section>

<script src="assets/js/script.js"></script>
</body>
</html>
