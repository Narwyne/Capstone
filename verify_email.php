<?php
session_start();
include "includes/otherDB.php";
require_once "includes/auth_layout.php";
require_once "includes/verify_helper.php";

ensurePendingTable($conn);
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$err = $msg = '';
$csrfOk = fn() => hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '');

function findPending(mysqli $c, string $email): ?array {
    $q = $c->prepare("SELECT *, (expires_at > NOW()) AS valid, TIMESTAMPDIFF(SECOND, sent_at, NOW()) AS ago
                      FROM pending_registrations WHERE email=? LIMIT 1");
    $q->bind_param("s", $email);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
}

// No pending email in session -> let them type it to get a fresh code
if (isset($_POST['set_email'])) {
    $e = strtolower(trim($_POST['email'] ?? ''));
    if (!$csrfOk()) $err = "Session expired. Refresh and try again.";
    else {
        $p = findPending($conn, $e);
        if ($p) {
            $_SESSION['pending_email'] = $e;
            if ($p['ago'] === null || (int)$p['ago'] >= 60) {
                $dev = sendPendingCode($conn, $e, $p['name']);
                if ($dev) $_SESSION['dev_code'] = $dev;
            }
        } else $err = "No pending sign-up for that email. Please register again.";
    }
}

$email = $_SESSION['pending_email'] ?? '';

if ($email && isset($_POST['verify'])) {
    $code = preg_replace('/\D/', '', $_POST['code'] ?? '');
    $p = findPending($conn, $email);
    if (!$csrfOk()) $err = "Session expired. Refresh and try again.";
    elseif (!$p) $err = "Sign-up expired. Please register again.";
    elseif ((int)$p['attempts'] >= VERIFY_MAX_ATTEMPTS) $err = "Too many wrong codes. Please request a new code.";
    elseif (!$p['valid'] || !$p['code_hash']) $err = "This code has expired. Please request a new one.";
    elseif (strlen($code) !== 6 || !hash_equals($p['code_hash'], hash_hmac('sha256', $code, $email))) {
        $conn->query("UPDATE pending_registrations SET attempts = attempts + 1 WHERE id=" . (int)$p['id']);
        $err = "Wrong code. Please try again.";
    } else {
        // Code is right: NOW create the real account
        $x = $conn->prepare("SELECT id FROM users WHERE email=?");
        $x->bind_param("s", $email);
        $x->execute();
        $taken = $x->get_result()->num_rows > 0;
        $x->close();

        if ($taken) {
            $err = "This email is already registered. Please log in.";
        } else {
            $ins = $conn->prepare("INSERT INTO users (name, first_name, middle_name, last_name, email, password, phone, department, student_id, email_verified) VALUES (?,?,?,?,?,?,?,?,?,1)");
            $ins->bind_param("sssssssss", $p['name'], $p['first_name'], $p['middle_name'], $p['last_name'],
                             $email, $p['password_hash'], $p['phone'], $p['department'], $p['student_id']);
            if ($ins->execute()) {
                $conn->query("DELETE FROM pending_registrations WHERE id=" . (int)$p['id']);
                unset($_SESSION['pending_email'], $_SESSION['dev_code']);
                header("Location: login.php?verified=1");
                exit();
            }
            $err = "Could not create your account. Please try again.";
        }
    }
}

if ($email && isset($_POST['resend'])) {
    $p = findPending($conn, $email);
    if (!$csrfOk()) $err = "Session expired. Refresh and try again.";
    elseif (!$p) $err = "Sign-up expired. Please register again.";
    elseif ($p['ago'] !== null && (int)$p['ago'] < 60) $err = "Please wait a minute before requesting another code.";
    else {
        $dev = sendPendingCode($conn, $email, $p['name']);
        if ($dev) $_SESSION['dev_code'] = $dev;
        $msg = "A new code has been sent.";
    }
}

authHeader('Verify Email', $email ? "Enter the 6-digit code sent to $email" : 'Enter your email to get a new code');
if ($err) authAlert($err);
if ($msg) authAlert($msg, 'ok');
$csrf = htmlspecialchars($_SESSION['csrf_token']);

if (!$email): ?>
<form method="POST" class="space-y-3">
  <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
  <input type="email" name="email" required placeholder="you@email.com" class="<?= AUTH_INPUT ?>">
  <button name="set_email" class="w-full text-white font-semibold text-sm py-2.5 rounded-xl" style="background:linear-gradient(90deg,#152875,#b91c1c);">Send Code</button>
</form>
<?php else:
    if (!empty($_SESSION['dev_code'])): ?>
<div class="text-xs bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3 mb-3">Dev only (email failed on localhost): code is <b><?= htmlspecialchars($_SESSION['dev_code']) ?></b></div>
<?php endif; ?>
<form method="POST" class="space-y-3">
  <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
  <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus
         placeholder="••••••" class="<?= AUTH_INPUT ?> text-center text-2xl tracking-[0.5em] font-bold">
  <button name="verify" class="w-full text-white font-semibold text-sm py-2.5 rounded-xl" style="background:linear-gradient(90deg,#152875,#b91c1c);">Verify</button>
</form>
<form method="POST" class="mt-3 text-center">
  <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
  <button name="resend" class="text-xs text-gray-400 hover:underline">Didn't get it? Resend code</button>
</form>
<?php endif;
authFooter();
