<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";
require_once "includes/EmailService.php";

// The page the visitor originally wanted (validated against a whitelist).
// It arrives as ?redirect= on the first visit and as a hidden field when
// a form is submitted, so it survives the POST.
$redirectTarget = safeRedirectTarget($_POST['redirect'] ?? ($_GET['redirect'] ?? null));

// Already logged in: never show the form again, go straight to the right page
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    redirectByRole($_SESSION['role'], $redirectTarget);
}

$message = "";
$activeTab = (isset($_GET['tab']) && $_GET['tab'] === 'register') ? 'register' : 'login';

// ---------- Registration ----------
if (isset($_POST['register'])) {

    csrfCheck();

    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $activeTab = 'register';

    if ($fullname === '' || $email === '' || $password === '') {

        $message = "<div class='error'>" . e($lang['err_all_fields_required']) . "</div>";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "<div class='error'>" . e($lang['err_invalid_email']) . "</div>";

    } elseif (strlen($password) < 6) {

        $message = "<div class='error'>" . e($lang['err_password_too_short']) . "</div>";

    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows > 0) {

            $message = "<div class='error'>" . e($lang['err_email_exists']) . "</div>";

        } else {

            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, language_preference) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $fullname, $email, $hashed, $currentLang);

            if ($stmt->execute()) {

                $emailService = new EmailService($conn);
                $emailSent = $emailService->sendWelcomeEmail($email, $fullname);

                $message = "<div class='success'>" . e($lang['success_registration']);
                if (!$emailSent) {
                    $message .= " " . e($lang['email_notice_failed']);
                }
                $message .= "</div>";

                $activeTab = 'login';

            } else {
                $message = "<div class='error'>" . e($lang['err_registration_failed']) . "</div>";
            }

            $stmt->close();
        }

        $check->close();
    }
}

// ---------- Login ----------
if (isset($_POST['login'])) {

    csrfCheck();

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['photo'] = $user['photo'];
            $_SESSION['language_preference'] = $user['language_preference'] ?? 'en';

            redirectByRole($user['role'], $redirectTarget);

        } else {
            $message = "<div class='error'>" . e($lang['err_incorrect_password']) . "</div>";
        }

    } else {
        $message = "<div class='error'>" . e($lang['err_account_not_found']) . "</div>";
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo e($lang['tab_login']); ?> | Doko Ina Mafita</title>
  <link rel="icon" href="assets/images/logo.jpg">
    <link rel="stylesheet" href="assets/css/style.css" />
  <link rel="stylesheet" href="assets/css/auth.css" />
  <?php include __DIR__ . "/includes/pwa_head.php"; ?>
</head>
<body>

<section class="auth-section">
  <div class="auth-container">
    <h2><?php echo e($lang['auth_welcome']); ?></h2>
    <h3><?php echo e($lang['auth_subtitle']); ?></h3>

    <?php echo $message; ?>

    <div class="tabs">
      <button class="tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" data-tab="loginForm"><?php echo e($lang['tab_login']); ?></button>
      <button class="tab <?php echo $activeTab === 'register' ? 'active' : ''; ?>" data-tab="registerForm"><?php echo e($lang['tab_register']); ?></button>
    </div>

    <form id="loginForm" class="form <?php echo $activeTab === 'login' ? 'active' : ''; ?>" method="POST">
      <?php echo csrfField(); ?>
      <?php if ($redirectTarget !== null): ?><input type="hidden" name="redirect" value="<?php echo e($redirectTarget); ?>"><?php endif; ?>
      <label><?php echo e($lang['email_label']); ?></label>
      <input type="email" name="email" required />
      <label><?php echo e($lang['password_label']); ?></label>
      <input type="password" name="password" required />
      <button type="submit" name="login" class="btn-primary full"><?php echo e($lang['login_button']); ?></button>
    </form>

    <form id="registerForm" class="form <?php echo $activeTab === 'register' ? 'active' : ''; ?>" method="POST">
      <?php echo csrfField(); ?>
      <?php if ($redirectTarget !== null): ?><input type="hidden" name="redirect" value="<?php echo e($redirectTarget); ?>"><?php endif; ?>
      <label><?php echo e($lang['full_name_label']); ?></label>
      <input type="text" name="fullname" required />
      <label><?php echo e($lang['email_label']); ?></label>
      <input type="email" name="email" required />
      <label><?php echo e($lang['password_label']); ?></label>
      <input type="password" name="password" required minlength="6" />
      <button type="submit" name="register" class="btn-primary full"><?php echo e($lang['register_button']); ?></button>
    </form>

    <a href="forgot_password.php" class="auth-back"><?php echo e($lang['forgot_password_link']); ?></a>
    <a href="index.php" class="auth-back"><?php echo e($lang['back_to_home']); ?></a>
  </div>
</section>

<script src="assets/js/script.js"></script>
<script src="assets/js/auth.js"></script>
</body>
</html>
