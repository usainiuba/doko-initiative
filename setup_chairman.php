<?php
/*
============================================
DOKO INA MAFITA
First-Chairman Setup

Run this ONCE after importing database.sql to create
the first Chairman account, then delete this file — leaving
a public "create an admin" form on the server is a security risk.
============================================
*/

session_start();
include "includes/db.php";
include "includes/functions.php";

$existing = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='chairman'")->fetch_assoc();

if ($existing['total'] > 0) {
    die("A Chairman account already exists. For security, please delete setup_chairman.php.");
}

$message = "";

if (isset($_POST['create_chairman'])) {

    csrfCheck();

    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if ($fullname === '' || $email === '' || $password === '' || $confirm === '') {

        $message = "<div class='error'>All fields are required.</div>";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "<div class='error'>Please enter a valid email address.</div>";

    } elseif (strlen($password) < 8) {

        $message = "<div class='error'>Password must be at least 8 characters.</div>";

    } elseif ($password !== $confirm) {

        $message = "<div class='error'>Passwords do not match.</div>";

    } else {

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, 'chairman')");
        $stmt->bind_param("sss", $fullname, $email, $hashed);

        if ($stmt->execute()) {
            $message = "<div class='success'>
            Chairman account created.<br>
            <strong>Please delete setup_chairman.php now, then <a href='login.php'>login</a>.</strong>
            </div>";
        } else {
            $message = "<div class='error'>Could not create the account. That email may already be in use.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>First-Time Setup | Doko Ina Mafita</title>
<link rel="icon" href="assets/images/logo.jpg">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<section class="auth-section">
<div class="auth-container">

<h2>Doko Ina Mafita</h2>
<h3>Create the first Chairman account</h3>

<?php echo $message; ?>

<?php if (empty($message) || strpos($message, 'error') !== false): ?>
<form method="POST" class="form active">
<?php echo csrfField(); ?>
<label>Full Name</label>
<input type="text" name="fullname" required>
<label>Email Address</label>
<input type="email" name="email" required>
<label>Password</label>
<input type="password" name="password" required minlength="8">
<label>Confirm Password</label>
<input type="password" name="confirm_password" required minlength="8">
<button type="submit" name="create_chairman" class="btn-primary full">Create Chairman Account</button>
</form>
<?php endif; ?>

</div>
</section>

</body>
</html>
