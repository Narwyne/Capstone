<?php
session_start();
include "includes/otherDB.php";
require_once "includes/auth_layout.php";

if (isset($_SESSION['user'])) { header("Location: dashboard.php"); exit(); }

ensureResetTable($conn);
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// ── Validate token (stored as sha256, single-use, not expired) ────
$token = $_POST['token'] ?? $_GET['token'] ?? '';
$token = is_string($token) ? $token : '';
$row   = null;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $hash = hash('sha256', $token);
    $s = $conn->prepare("SELECT id, user_id FROM password_resets WHERE token_hash=? AND used=0 AND expires_at > NOW() LIMIT 1");
    $s->bind_param("s", $hash);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();
}

$error = '';

if ($row && isset($_POST['reset'])) {
    $pw  = $_POST['password'] ?? '';
    $pw2 = $_POST['confirm_password'] ?? '';

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Session expired. Please refresh the page and try again.";
    } elseif (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        $error = "Password must be at least 8 characters and include a letter and a number.";
    } elseif ($pw !== $pw2) {
        $error = "Passwords do not match.";
    } else {
        $conn->begin_transaction();

        // Burn the token first; affected_rows guards against double use
        $u = $conn->prepare("UPDATE password_resets SET used=1 WHERE id=? AND used=0");
        $u->bind_param("i", $row['id']);
        $u->execute();

        if ($u->affected_rows === 1) {
            $newHash = password_hash($pw, PASSWORD_DEFAULT);
            $p = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $p->bind_param("si", $newHash, $row['user_id']);
            $p->execute();

            $o = $conn->prepare("UPDATE password_resets SET used=1 WHERE user_id=? AND used=0");
            $o->bind_param("i", $row['user_id']);
            $o->execute();

            // Clear any login lockout so they can sign in right away
            try {
                $e = $conn->prepare("SELECT email FROM users WHERE id=?");
                $e->bind_param("i", $row['user_id']);
                $e->execute();
                $email = strtolower($e->get_result()->fetch_column() ?? '');
                $d = $conn->prepare("DELETE FROM login_attempts WHERE email=?");
                $d->bind_param("s", $email);
                $d->execute();
            } catch (mysqli_sql_exception $ex) { /* login_attempts not created yet */ }

            $conn->commit();
            header("Location: login.php?reset=1");
            exit();
        }
        $conn->rollback();
        $row = null; // someone else just used it
    }
}

authHeader('Reset Password', 'Choose a new password for your account');

if (!$row) {
    authAlert("This reset link is invalid or has expired.");
    echo '<a href="forgot_password.php" class="block text-center text-sm font-semibold text-white py-2.5 rounded-xl" style="background:linear-gradient(90deg,#152875,#b91c1c);">Request a new link</a>';
} else {
    if ($error) authAlert($error); ?>
      <form method="POST" class="space-y-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="password" name="password" id="pw" placeholder="New password" minlength="8" required oninput="chk()" class="<?= AUTH_INPUT ?>">
        <div>
          <input type="password" name="confirm_password" id="pw2" placeholder="Confirm new password" required oninput="chk()" class="<?= AUTH_INPUT ?>">
          <p id="matchLabel" class="text-[11px] mt-1 text-gray-400">At least 8 characters, with a letter and a number</p>
        </div>
        <button name="reset" class="w-full text-white font-semibold text-sm py-2.5 rounded-xl mt-2 shadow-md transition hover:opacity-90"
                style="background:linear-gradient(90deg,#152875,#b91c1c);">Update Password</button>
      </form>
      <script>
      function chk(){
        const a=pw.value,b=pw2.value,l=matchLabel;
        if(!b){l.textContent='At least 8 characters, with a letter and a number';l.style.color='';return;}
        l.textContent=a===b?'✓ Passwords match':'✗ Passwords do not match';
        l.style.color=a===b?'#059669':'#ef4444';
      }
      </script>
<?php }
authFooter();
