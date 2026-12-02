<?php
session_start();
include "includes/otherDB.php";
require_once "includes/env.php";
require_once "includes/auth_layout.php";
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';   // PHPMailer (composer require phpmailer/phpmailer)

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

if (isset($_SESSION['user'])) { header("Location: dashboard.php"); exit(); }

const RESET_EXPIRY_MIN    = 30;  // link lifetime
const RESET_MAX_PER_EMAIL = 3;   // requests per email per hour
const RESET_MAX_PER_IP    = 10;  // requests per IP per hour (campus shares IPs)

ensureResetTable($conn);
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

function resetCount(mysqli $c, string $col, string $val): int {
    $s = $c->prepare("SELECT COUNT(*) FROM password_resets WHERE $col=? AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $s->bind_param("s", $val);
    $s->execute();
    $s->bind_result($n);
    $s->fetch();
    $s->close();
    return (int)$n;
}

// Set APP_URL in .env (e.g. http://192.168.1.5/campus or https://smartcampus.example.com)
function appBaseUrl(): string {
    if ($u = getenv('APP_URL')) return rtrim($u, '/');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
}

// Sends mail through Gmail SMTP. Returns true on success.
function sendResetMail(string $toEmail, string $toName, string $body): bool {
    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host       = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
        $m->SMTPAuth   = true;
        $m->Username   = getenv('MAIL_USER');
        $m->Password   = getenv('MAIL_PASS');
        $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $m->Port       = (int)(getenv('MAIL_PORT') ?: 587);
        $m->CharSet    = 'UTF-8';

        $from = getenv('MAIL_FROM') ?: getenv('MAIL_USER');
        $m->setFrom($from, 'ACLC Smart Campus');
        $m->addAddress($toEmail, $toName);
        $m->Subject = 'Reset your Smart Campus password';
        $m->Body    = $body;
        $m->send();
        return true;
    } catch (MailException $e) {
        error_log('forgot_password mail error: ' . $m->ErrorInfo);
        return false;
    }
}

$error = $success = $devLink = '';

if (isset($_POST['send'])) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $ip    = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $conn->query("DELETE FROM password_resets WHERE created_at < (NOW() - INTERVAL 1 DAY)");

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Session expired. Please refresh the page and try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = "Please enter a valid email address.";
    } elseif (resetCount($conn, 'email', $email) >= RESET_MAX_PER_EMAIL || resetCount($conn, 'ip', $ip) >= RESET_MAX_PER_IP) {
        $error = "Too many requests. Please try again in an hour.";
    } else {
        // Log the request (counts toward rate limit even if the email doesn't exist)
        $log = $conn->prepare("INSERT INTO password_resets (email, ip) VALUES (?, ?)");
        $log->bind_param("ss", $email, $ip);
        $log->execute();
        $logId = $conn->insert_id;
        $log->close();

        $q = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $q->bind_param("s", $email);
        $q->execute();
        $user = $q->get_result()->fetch_assoc();
        $q->close();

        if ($user && empty($user['is_banned'])) {
            $token = bin2hex(random_bytes(32));          // sent to the user
            $hash  = hash('sha256', $token);             // only the hash is stored

            $up = $conn->prepare("UPDATE password_resets SET user_id=?, token_hash=?, expires_at=(NOW() + INTERVAL " . RESET_EXPIRY_MIN . " MINUTE) WHERE id=?");
            $up->bind_param("isi", $user['id'], $hash, $logId);
            $up->execute();
            $up->close();

            // Only the newest link works
            $old = $conn->prepare("UPDATE password_resets SET used=1 WHERE user_id=? AND id<>? AND used=0");
            $old->bind_param("ii", $user['id'], $logId);
            $old->execute();
            $old->close();

            $link = appBaseUrl() . '/reset_password.php?token=' . $token;
            $body = "Hi " . $user['name'] . ",\r\n\r\nWe received a request to reset your Smart Campus password.\r\n"
                  . "Open this link within " . RESET_EXPIRY_MIN . " minutes:\r\n\r\n$link\r\n\r\n"
                  . "If you didn't ask for this, you can ignore this email.";

            $sent = sendResetMail($email, $user['name'], $body);

            // Localhost only: show the link on screen if the email failed to send.
            if (!$sent && in_array($ip, ['127.0.0.1', '::1'], true)) $devLink = $link;
        }
        // Same message whether or not the email exists (no account probing)
        $success = "If that email is registered, a reset link has been sent. It expires in " . RESET_EXPIRY_MIN . " minutes.";
    }
}

authHeader('Forgot Password', "Enter your account email and we'll send you a reset link");
if ($error)   authAlert($error);
if ($success) {
    authAlert($success, 'ok');
    if ($devLink): ?>
      <div class="text-xs bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3 break-all">
        <b>Dev mode (email failed, localhost only):</b><br>
        <a href="<?= htmlspecialchars($devLink) ?>" class="underline">Open reset link</a>
      </div>
    <?php endif;
} else { ?>
      <form method="POST" class="space-y-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <div>
          <label class="block text-xs font-semibold text-gray-500 mb-1">Email</label>
          <input type="email" name="email" required maxlength="100" placeholder="you@aclc.edu.ph"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="<?= AUTH_INPUT ?>">
        </div>
        <button name="send" class="w-full text-white font-semibold text-sm py-2.5 rounded-xl mt-2 shadow-md transition hover:opacity-90"
                style="background:linear-gradient(90deg,#152875,#b91c1c);">Send Reset Link</button>
      </form>
<?php }
authFooter();