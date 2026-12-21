<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";
require_once "includes/EmailService.php";

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    redirectByRole($_SESSION['role']);
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrfCheck();

    $email = trim($_POST['email']);

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $stmt = $conn->prepare("SELECT id, fullname FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Only actually create a token + send an email if the account
        // exists, but ALWAYS show the same message either way below —
        // this prevents visitors from using this form to find out which
        // email addresses are registered on the platform.
        if ($user) {

            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            $ins = $conn->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
            $ins->bind_param("iss", $user['id'], $tokenHash, $expiresAt);
            $ins->execute();
            $ins->close();

            $resetUrl = appUrl("reset_password.php?token=" . $token);

            $emailService = new EmailService($conn);
            $emailService->sendPasswordResetEmail($email, $user['fullname'], $resetUrl);
        }
    }

    $message = "<div class='success'>" . e($lang['reset_link_sent']) . "</div>";
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo e($lang['forgot_password_title']); ?> | Doko Ina Mafita</title>
  <link rel="icon" href="assets/images/logo.jpg">
  <link rel="stylesheet" href="assets/css/style.css" />
  <?php include __DIR__ . "/includes/pwa_head.php"; ?>
</head>
<body>

<section class="auth-section">
  <div class="auth-container">
    <h2><?php echo e($lang['forgot_password_title']); ?></h2>
    <h3><?php echo e($lang['forgot_password_subtitle']); ?></h3>

    <?php echo $message; ?>

    <?php if (empty($message)): ?>
    <form method="POST">
      <?php echo csrfField(); ?>
      <label><?php echo e($lang['email_label']); ?></label>
      <input type="email" name="email" required />
      <button type="submit" class="btn-primary full"><?php echo e($lang['send_reset_link']); ?></button>
    </form>
    <?php endif; ?>

    <a href="login.php" class="auth-back"><?php echo e($lang['back_to_login']); ?></a>
  </div>
</section>

<script src="assets/js/script.js"></script>
</body>
</html>
