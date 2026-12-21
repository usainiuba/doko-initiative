<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";
require_once "includes/EmailService.php";

requireAuth('dashboard.php');

$user_id = $_SESSION['user_id'];
$message = "";

// ---------- Profile photo upload ----------
if (isset($_POST['upload_photo'])) {

    csrfCheck();

    $uploadDir = __DIR__ . "/assets/uploads/";
    $upload = uploadProfilePhoto($_FILES['photo'], $uploadDir);

    if ($upload['success']) {

        $filename = $upload['filename'];
        $stmt = $conn->prepare("UPDATE users SET photo=? WHERE id=?");
        $stmt->bind_param("si", $filename, $user_id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['photo'] = $filename;
        $message = "<div class='success'>" . e($lang['success_photo_updated']) . "</div>";

    } else {

        $message = "<div class='error'>" . e($upload['message']) . "</div>";

    }
}

// ---------- Submit a suggestion / complaint ----------
if (isset($_POST['send_message'])) {

    csrfCheck();

    $type = $_POST['type'];
    $text = trim($_POST['message']);

    if (!in_array($type, ['suggestion', 'complaint'], true)) {
        $message = "<div class='error'>" . e($lang['err_invalid_type']) . "</div>";
    } elseif ($text === '') {
        $message = "<div class='error'>" . e($lang['err_message_empty']) . "</div>";
    } else {

        $stmt = $conn->prepare("INSERT INTO messages (user_id, type, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $type, $text);

        if ($stmt->execute()) {

            $message_id = $stmt->insert_id;

            // In-app notification, unchanged from before
            notifyAllChairmen(
                $conn,
                e($_SESSION['fullname']) . " submitted a new " . $type . ".",
                $message_id
            );

            // New: email notification to the chairman(s)
            $emailService = new EmailService($conn);
            $emailService->sendAdminNotification($type, $_SESSION['fullname'], $_SESSION['email'], $text);

            $message = "<div class='success'>" . e($lang['success_message_sent']) . "</div>";

        } else {
            $message = "<div class='error'>" . e($lang['err_message_failed']) . "</div>";
        }

        $stmt->close();
    }
}

$pageTitle = $lang['member_dashboard_title'];
$pageIcon = "👋";
include "includes/dash_header.php";
?>

<?php echo $message; ?>

<!-- Profile card -->
<div class="dash-card profile-card">
<div class="profile-avatar-wrap">
<img src="<?php echo e(currentAvatar()); ?>" class="profile-avatar" alt="Your profile photo">
</div>
<div class="profile-meta">
<h3><?php echo e($_SESSION['fullname']); ?></h3>
<p><?php echo e($_SESSION['email']); ?></p>
<span class="role-tag"><?php echo e($lang['role_member']); ?></span>
</div>
<form method="POST" enctype="multipart/form-data">
<?php echo csrfField(); ?>
<input type="file" name="photo" accept="image/*" required>
<button type="submit" name="upload_photo"><?php echo e($lang['update_photo_button']); ?></button>
</form>
</div>

<!-- Submit message -->
<div class="dash-card">
<h3><?php echo e($lang['submit_message_title']); ?></h3>
<form method="POST">
<?php echo csrfField(); ?>
<label><?php echo e($lang['type_label']); ?></label>
<select name="type" required>
<option value="suggestion"><?php echo e($lang['type_suggestion']); ?></option>
<option value="complaint"><?php echo e($lang['type_complaint']); ?></option>
</select>
<label><?php echo e($lang['message_label']); ?></label>
<textarea name="message" rows="4" placeholder="<?php echo e($lang['message_placeholder']); ?>" required></textarea>
<button type="submit" name="send_message"><?php echo e($lang['send_button']); ?></button>
</form>
</div>

<!-- Voice message to Chairman -->
<?php include __DIR__ . "/includes/voice_card.php"; ?>

<!-- Message history -->
<div class="dash-card">
<h3><?php echo e($lang['previous_messages_title']); ?></h3>
<?php
$stmt = $conn->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $typeLabel = $row['type'] === 'suggestion' ? $lang['type_suggestion'] : $lang['type_complaint'];
        echo "<div class='message-box'>";
        echo "<span class='type-tag " . e($row['type']) . "'>" . e($typeLabel) . "</span>";
        echo "<p>" . nl2br(e($row['message'])) . "</p>";
        echo "<div class='message-meta'>" . e($lang['sent_on_label']) . " " . date("d M Y, h:i A", strtotime($row['created_at'])) . "</div>";

        if (!empty($row['reply'])) {
            echo "<div class='reply-box'><strong>" . e($lang['chairman_reply_label']) . "</strong><br>" . nl2br(e($row['reply'])) . "</div>";
        } else {
            echo "<div class='pending-tag'>" . e($lang['awaiting_reply']) . "</div>";
        }

        echo "</div>";
    }
} else {
    echo "<p>" . e($lang['no_messages_yet']) . "</p>";
}
$stmt->close();
?>
</div>

<?php include "includes/dash_footer.php"; ?>
