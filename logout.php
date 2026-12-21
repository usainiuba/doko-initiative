<?php
session_start();

// Stop phone notifications for this user on this phone
if (!empty($_SESSION['push_endpoint_hash']) && !empty($_SESSION['user_id'])) {
    try {
        include "includes/db.php";
        $pushHash = $_SESSION['push_endpoint_hash'];
        $pushUid = (int) $_SESSION['user_id'];
        $pstmt = $conn->prepare("DELETE FROM push_subscriptions WHERE endpoint_hash = ? AND user_id = ?");
        $pstmt->bind_param("si", $pushHash, $pushUid);
        $pstmt->execute();
        $pstmt->close();
    } catch (Throwable $e) {
        // logging out must always work
    }
}
if (session_status() === PHP_SESSION_ACTIVE) {

    $_SESSION = [];

    // Remove the session cookie itself, not just the server-side data
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    session_destroy();
}

header("Location: index.php?message=logout_success");
exit;
?>
