<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";
require_once "includes/EmailService.php";

requireAuth('chairman.php', 'chairman');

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

// ---------- Reply to a message ----------
if (isset($_POST['message_id']) && isset($_POST['reply'])) {

    csrfCheck();

    $message_id = (int) $_POST['message_id'];
    $reply = trim($_POST['reply']);

    if ($reply !== '') {

        $stmt = $conn->prepare("UPDATE messages SET reply=?, replied_by=?, replied_at=NOW() WHERE id=?");
        $stmt->bind_param("sii", $reply, $user_id, $message_id);

        if ($stmt->execute()) {

            // Fetch the message owner's details for both the in-app
            // notification and the new email notification.
            $owner = $conn->prepare("
                SELECT messages.user_id, messages.type, users.fullname, users.email
                FROM messages
                JOIN users ON messages.user_id = users.id
                WHERE messages.id = ?
            ");
            $owner->bind_param("i", $message_id);
            $owner->execute();
            $ownerRow = $owner->get_result()->fetch_assoc();
            $owner->close();

            if ($ownerRow) {
                // In-app notification, unchanged from before
                notify($conn, $ownerRow['user_id'], "The chairman replied to your message.", $message_id);

                // New: email notification to the member
                $emailService = new EmailService($conn);
                $emailService->sendReplyNotification($ownerRow['email'], $ownerRow['fullname'], $ownerRow['type']);
            }

            $message = "<div class='success'>" . e($lang['success_reply_sent']) . "</div>";

        } else {
            $message = "<div class='error'>" . e($lang['err_reply_failed']) . "</div>";
        }

        $stmt->close();
    }
}

$pageTitle = $lang['chairman_dashboard_title'];
$pageIcon = "👨‍💼";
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
<span class="role-tag"><?php echo e($lang['role_chairman']); ?></span>
</div>
<form method="POST" enctype="multipart/form-data">
<?php echo csrfField(); ?>
<input type="file" name="photo" accept="image/*" required>
<button type="submit" name="upload_photo"><?php echo e($lang['update_photo_button']); ?></button>
</form>
</div>

<!-- FAQ management shortcut -->
<div class="dash-card">
<h3><?php echo e($lang['nav_faq']); ?></h3>
<a href="faq_manage.php" class="btn-primary" style="display:inline-block;padding:10px 20px;border-radius:8px;">⚙️ Manage FAQ</a>
</div>

<!-- Voice messages -->
<?php include __DIR__ . "/includes/voice_card.php"; ?>

<!-- Messages -->
<div class="dash-card">
<h3><?php echo e($lang['chairman_messages_title']); ?></h3>
<?php
$sql = "SELECT messages.*, users.fullname FROM messages
        JOIN users ON messages.user_id = users.id
        ORDER BY messages.created_at DESC";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {

        $typeLabel = $row['type'] === 'suggestion' ? $lang['type_suggestion'] : $lang['type_complaint'];

        echo "<div class='message-box'>";
        echo "<span class='type-tag " . e($row['type']) . "'>" . e($typeLabel) . "</span>";
        echo "<h4>" . e($lang['from_label']) . ": " . e($row['fullname']) . "</h4>";
        echo "<p>" . nl2br(e($row['message'])) . "</p>";
        echo "<div class='message-meta'>" . e($lang['sent_on_label']) . " " . date("d M Y, h:i A", strtotime($row['created_at'])) . "</div>";

        if (!empty($row['reply'])) {
            echo "<div class='reply-box'><strong>" . e($lang['your_reply_label']) . "</strong><br>" . nl2br(e($row['reply'])) . "</div>";
        } else {
            echo "<form method='POST' style='margin-top:10px;'>"
                . csrfField()
                . "<textarea name='reply' rows='3' placeholder='" . e($lang['write_reply_placeholder']) . "' required></textarea>
                    <input type='hidden' name='message_id' value='" . (int) $row['id'] . "'>
                    <button type='submit' class='btn-send'>" . e($lang['send_reply_button']) . "</button>
                  </form>";
        }

        echo "</div>";
    }
} else {
    echo "<p>" . e($lang['no_messages_yet']) . "</p>";
}
?>
</div>

<?php include "includes/dash_footer.php"; ?>
