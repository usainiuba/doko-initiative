<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";

requireAuth('notifications.php');

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result();

// Mark everything as read now that the member/chairman has viewed the list
markAllRead($conn, $user_id);

$pageTitle = $lang['notifications_title'];
$pageIcon = "🔔";
include "includes/dash_header.php";
?>

<div class="dash-card">
<h3><?php echo e($lang['notifications_title']); ?></h3>

<?php if ($notifications->num_rows > 0): ?>
<ul class="notif-list">
<?php while ($row = $notifications->fetch_assoc()): ?>
<li class="notif-item <?php echo $row['is_read'] ? 'read' : ''; ?>">
<span class="dot"></span>
<div>
<p><?php echo e($row['text']); ?></p>
<small><?php echo timeAgo($row['created_at']); ?></small>
</div>
</li>
<?php endwhile; ?>
</ul>
<?php else: ?>
<p><?php echo e($lang['no_notifications_yet']); ?></p>
<?php endif; ?>

</div>

<a href="<?php echo $_SESSION['role'] === 'chairman' ? 'chairman.php' : 'dashboard.php'; ?>" class="auth-back"><?php echo e($lang['back_to_dashboard']); ?></a>

<?php include "includes/dash_footer.php"; ?>
