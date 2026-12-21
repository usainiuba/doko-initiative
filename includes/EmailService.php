<?php
/*
============================================
DOKO INA MAFITA
Email Service (PHPMailer wrapper)

Every public method here is designed to NEVER throw or crash the
calling page. Registration, message submission, and replies must
always succeed even if email delivery fails — the failure is logged
to the email_logs table and (optionally) surfaced as a friendly
one-line notice, never as a raw error.

Requires PHPMailer, loaded from whichever location is available:
  1. Composer:      vendor/autoload.php        (recommended)
  2. Manual install: vendor/PHPMailer/src/*.php  (see README.md)

If neither is present, every send*() method simply logs
"PHPMailer not installed" and returns false — it does not crash.
============================================
*/

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

class EmailService
{
    private $conn;
    private static $phpMailerAvailable = null;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /**
     * Locate and load PHPMailer from either a Composer install or a
     * manual (no-Composer) install. Returns true/false, cached after
     * the first call so we don't repeat the file_exists() checks.
     */
    private static function ensurePhpMailerLoaded(): bool
    {
        if (self::$phpMailerAvailable !== null) {
            return self::$phpMailerAvailable;
        }

        $composerAutoload = PROJECT_ROOT . '/vendor/autoload.php';
        if (file_exists($composerAutoload)) {
            require_once $composerAutoload;
            self::$phpMailerAvailable = class_exists(PHPMailer::class);
            return self::$phpMailerAvailable;
        }

        // Manual (no-Composer) install: download PHPMailer's "without
        // composer" release from GitHub and place its src/ folder at
        // vendor/PHPMailer/src/ — see README.md for exact steps.
        $manualBase = PROJECT_ROOT . '/vendor/PHPMailer/src/';
        $manualFiles = ['Exception.php', 'PHPMailer.php', 'SMTP.php'];

        $allPresent = true;
        foreach ($manualFiles as $file) {
            if (!file_exists($manualBase . $file)) {
                $allPresent = false;
                break;
            }
        }

        if ($allPresent) {
            require_once $manualBase . 'Exception.php';
            require_once $manualBase . 'PHPMailer.php';
            require_once $manualBase . 'SMTP.php';
            self::$phpMailerAvailable = class_exists(PHPMailer::class);
            return self::$phpMailerAvailable;
        }

        self::$phpMailerAvailable = false;
        return false;
    }

    /**
     * Core send method. Always logs the attempt to email_logs.
     * Returns true on success, false on any failure — never throws.
     */
    private function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $emailType): bool
    {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            $this->logEmail($toEmail, $toName, $emailType, $subject, 'failed', 'Invalid recipient email address.');
            return false;
        }

        if (!MAIL_IS_CONFIGURED) {
            $this->logEmail($toEmail, $toName, $emailType, $subject, 'failed', 'SMTP is not configured (.env is missing SMTP_HOST/SMTP_USERNAME/SMTP_PASSWORD).');
            return false;
        }

        if (!self::ensurePhpMailerLoaded()) {
            $this->logEmail($toEmail, $toName, $emailType, $subject, 'failed', 'PHPMailer is not installed. See README.md for setup instructions.');
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_ENCRYPTION;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';

            // The "From" address always comes from our own configuration —
            // never from user input — so nobody can spoof outgoing mail
            // headers through this system.
            $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody)));

            $mail->send();

            $this->logEmail($toEmail, $toName, $emailType, $subject, 'sent', null);
            return true;

        } catch (PHPMailerException $e) {
            // Log the real reason for developers, but never let it reach the user.
            error_log('[Doko Ina Mafita] Email send failed: ' . $mail->ErrorInfo);
            $this->logEmail($toEmail, $toName, $emailType, $subject, 'failed', $mail->ErrorInfo);
            return false;
        } catch (\Throwable $e) {
            error_log('[Doko Ina Mafita] Email send exception: ' . $e->getMessage());
            $this->logEmail($toEmail, $toName, $emailType, $subject, 'failed', 'Unexpected error while sending.');
            return false;
        }
    }

    private function logEmail(string $email, string $name, string $type, string $subject, string $status, ?string $error): void
    {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO email_logs (recipient_email, recipient_name, email_type, subject, status, error_message)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssss", $email, $name, $type, $subject, $status, $error);
            $stmt->execute();
            $stmt->close();
        } catch (\Throwable $e) {
            // If even logging fails (e.g. table missing), don't let that
            // crash the page either — just record it in the PHP error log.
            error_log('[Doko Ina Mafita] Could not write to email_logs: ' . $e->getMessage());
        }
    }

    // ---------- Shared HTML email shell ----------

    private function wrap(string $title, string $bodyHtml, ?string $buttonText = null, ?string $buttonUrl = null): string
    {
        $button = '';
        if ($buttonText && $buttonUrl) {
            $button = '
            <tr>
              <td align="center" style="padding: 28px 0 8px;">
                <a href="' . htmlspecialchars($buttonUrl, ENT_QUOTES) . '"
                   style="background:#007b55;color:#ffffff;text-decoration:none;
                          padding:14px 32px;border-radius:8px;font-weight:600;
                          font-family:Arial,sans-serif;font-size:15px;display:inline-block;">
                  ' . htmlspecialchars($buttonText, ENT_QUOTES) . '
                </a>
              </td>
            </tr>';
        }

        return '
        <!DOCTYPE html>
        <html>
        <body style="margin:0;padding:0;background:#f4f7fe;font-family:Arial,sans-serif;">
          <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fe;padding:30px 0;">
            <tr>
              <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:14px;overflow:hidden;">
                  <tr>
                    <td style="background:#007b55;padding:22px 30px;">
                      <span style="color:#ffffff;font-size:20px;font-weight:700;">Doko Ina Mafita</span>
                    </td>
                  </tr>
                  <tr>
                    <td style="padding:30px;color:#1e1b2e;font-size:15px;line-height:1.6;">
                      <h2 style="margin-top:0;color:#005c3e;font-size:19px;">' . htmlspecialchars($title, ENT_QUOTES) . '</h2>
                      ' . $bodyHtml . '
                    </td>
                  </tr>
                  ' . $button . '
                  <tr>
                    <td style="padding:20px 30px;background:#f8fafc;color:#666;font-size:12px;text-align:center;">
                      Doko Ina Mafita &middot; This is an automated message, please do not reply directly to this email.
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
          </table>
        </body>
        </html>';
    }

    // ---------- Public email-sending methods ----------

    public function sendWelcomeEmail(string $memberEmail, string $memberName): bool
    {
        $safeName = htmlspecialchars($memberName, ENT_QUOTES);

        $body = "
            <p>Dear {$safeName},</p>
            <p>Welcome to <strong>Doko Ina Mafita</strong>.</p>
            <p>We are pleased to welcome you as a member of our community platform.
            Your participation, suggestions, and constructive complaints can help
            contribute to positive community development.</p>
            <p>Your account has been successfully created. You can now log in and
            participate by submitting suggestions or complaints.</p>
            <p>Thank you for joining Doko Ina Mafita.</p>
            <p style='margin-bottom:0;'>Best regards,<br>Doko Ina Mafita Team</p>
        ";

        $html = $this->wrap('Welcome to Doko Ina Mafita', $body, 'Login to Your Account', appUrl(loginUrlFor('dashboard.php')));

        return $this->send($memberEmail, $memberName, 'Welcome to Doko Ina Mafita', $html, 'welcome');
    }

    /**
     * Notifies every chairman (or a configured ADMIN_NOTIFICATION_EMAIL,
     * if set) that a member submitted a new suggestion or complaint.
     * $type is 'suggestion' or 'complaint'.
     */
    public function sendAdminNotification(string $type, string $memberName, string $memberEmail, string $messagePreview): void
    {
        $typeLabel = ucfirst($type);
        $safeName = htmlspecialchars($memberName, ENT_QUOTES);
        $safeEmail = htmlspecialchars($memberEmail, ENT_QUOTES);
        $preview = htmlspecialchars(mb_strimwidth($messagePreview, 0, 160, '…'), ENT_QUOTES);
        $when = date('d M Y, h:i A');

        $body = "
            <p>A member has submitted a new <strong>{$typeLabel}</strong> on Doko Ina Mafita.</p>
            <table cellpadding='6' cellspacing='0' style='width:100%;font-size:14px;margin:16px 0;'>
              <tr><td style='color:#666;'>Member</td><td><strong>{$safeName}</strong></td></tr>
              <tr><td style='color:#666;'>Email</td><td>{$safeEmail}</td></tr>
              <tr><td style='color:#666;'>Type</td><td>{$typeLabel}</td></tr>
              <tr><td style='color:#666;'>Date</td><td>{$when}</td></tr>
            </table>
            <p style='background:#f8fafc;border-left:4px solid #007b55;padding:10px 14px;border-radius:6px;'>{$preview}</p>
            <p>Please log in to your Chairman dashboard to view and respond to the full message.</p>
        ";

        $subject = "New {$typeLabel} Submitted - Doko Ina Mafita";
        $html = $this->wrap($subject, $body, 'Open Chairman Dashboard', appUrl(loginUrlFor('chairman.php')));

        $recipients = $this->resolveAdminRecipients();

        foreach ($recipients as $recipient) {
            $this->send($recipient['email'], $recipient['fullname'], $subject, $html, 'admin_notification');
        }
    }

    public function sendReplyNotification(string $memberEmail, string $memberName, string $type): bool
    {
        $typeLabel = ucfirst($type);
        $safeName = htmlspecialchars($memberName, ENT_QUOTES);

        $body = "
            <p>Dear {$safeName},</p>
            <p>The Chairman/Admin has responded to your <strong>{$typeLabel}</strong>.</p>
            <p>Please log in to your Doko Ina Mafita account to view the complete response.</p>
            <p>Thank you for using Doko Ina Mafita.</p>
            <p style='margin-bottom:0;'>Best regards,<br>Doko Ina Mafita Team</p>
        ";

        $subject = 'Doko Ina Mafita - You Have Received a Response';
        $html = $this->wrap($subject, $body, 'View Response', appUrl(loginUrlFor('dashboard.php')));

        return $this->send($memberEmail, $memberName, $subject, $html, 'reply_notification');
    }

    public function sendPasswordResetEmail(string $memberEmail, string $memberName, string $resetUrl): bool
    {
        $safeName = htmlspecialchars($memberName, ENT_QUOTES);

        $body = "
            <p>Dear {$safeName},</p>
            <p>We received a request to reset your Doko Ina Mafita password. Click the
            button below to choose a new password. This link will expire in 1 hour.</p>
            <p>If you did not request this, you can safely ignore this email — your
            password will not be changed.</p>
            <p style='margin-bottom:0;'>Best regards,<br>Doko Ina Mafita Team</p>
        ";

        $subject = 'Doko Ina Mafita - Password Reset Request';
        $html = $this->wrap($subject, $body, 'Reset Password', $resetUrl);

        return $this->send($memberEmail, $memberName, $subject, $html, 'password_reset');
    }
/**
     * Voice-message notification (fallback alerting only: never contains audio or private paths).
     * Throttled: at most one such email per recipient every 10 minutes.
     */
    public function sendVoiceNotification(bool $toChairman, ?string $memberEmail, string $recipientName, string $senderName): void
    {
        $safeSender = htmlspecialchars($senderName, ENT_QUOTES);

        if ($toChairman) {
            $recipients = $this->resolveAdminRecipients();
            $intro = "<p><strong>{$safeSender}</strong> sent you a voice message on Doko Ina Mafita.</p>";
            $buttonText = 'Open Chairman Dashboard';
            $buttonUrl = appUrl(loginUrlFor('chairman.php'));
        } else {
            $recipients = [['email' => (string) $memberEmail, 'fullname' => $recipientName]];
            $intro = "<p>The Chairman sent you a voice message on Doko Ina Mafita.</p>";
            $buttonText = 'Listen on Doko Ina Mafita';
            $buttonUrl = appUrl(loginUrlFor('dashboard.php'));
        }

        $subject = 'Doko Ina Mafita - New Voice Message';
        $body = $intro . "<p>Please log in to listen to it.</p>";
        $html = $this->wrap($subject, $body, $buttonText, $buttonUrl);

        foreach ($recipients as $recipient) {
            if ($this->recentlyEmailed($recipient['email'], 'voice_notification', 10)) {
                continue;
            }
            $this->send($recipient['email'], $recipient['fullname'], $subject, $html, 'voice_notification');
        }
    }

    private function recentlyEmailed(string $email, string $type, int $minutes): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT id FROM email_logs WHERE recipient_email = ? AND email_type = ? AND status = 'sent'
             AND created_at > (NOW() - INTERVAL ? MINUTE) LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("ssi", $email, $type, $minutes);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $found;
    }
    
    /**
     * Who should receive admin/chairman notifications: either every
     * user with role='chairman', or a single configured override
     * address (ADMIN_NOTIFICATION_EMAIL in .env) if set.
     */
    private function resolveAdminRecipients(): array
    {
        if (ADMIN_NOTIFICATION_EMAIL !== '') {
            return [['email' => ADMIN_NOTIFICATION_EMAIL, 'fullname' => 'Chairman']];
        }

        $recipients = [];
        $result = $this->conn->query("SELECT fullname, email FROM users WHERE role='chairman'");
        while ($row = $result->fetch_assoc()) {
            $recipients[] = ['email' => $row['email'], 'fullname' => $row['fullname']];
        }
        return $recipients;
    }
}
?>
