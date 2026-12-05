<?php
session_start();
include "includes/otherDB.php";
require_once "includes/auth_layout.php";
require_once "includes/verify_helper.php";

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$msg = $err = $devLink = '';

if (isset($_POST['send'])) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $err = "Session expired. Refresh and try again.";
    } else {
        $q = $conn->prepare("SELECT id,name,email_verified,verify_sent_at,
                TIMESTAMPDIFF(SECOND, verify_sent_at, NOW()) AS ago FROM users WHERE email=? LIMIT 1");
        $q->bind_param("s", $email);
        $q->execute();
        $u = $q->get_result()->fetch_assoc();
        // 60s cooldown; same message whether or not the email exists
        if ($u && !$u['email_verified'] && ($u['ago'] === null || (int)$u['ago'] >= 60)) {
            $devLink = sendVerification($conn, (int)$u['id'], $email, $u['name']);
        }
        $msg = "If that account exists and is unverified, a new link has been sent.";
    }
}

authHeader('Resend Verification', 'Enter the email you registered with');
if ($err) authAlert($err);
if ($msg) authAlert($msg, 'ok');
if ($devLink) echo '<a href="' . htmlspecialchars($devLink) . '" class="text-xs underline text-amber-700">Dev only: open link</a>';
?>
<form method="POST" class="space-y-3">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
  <input type="email" name="email" required placeholder="you@email.com" class="<?= AUTH_INPUT ?>">
  <button name="send" class="w-full text-white font-semibold text-sm py-2.5 rounded-xl" style="background:linear-gradient(90deg,#152875,#b91c1c);">Send Link</button>
</form>
<?php authFooter();