<?php
// includes/auth_layout.php — shared page shell + helpers for forgot/reset password

const AUTH_INPUT = 'w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#1c3494]/30 focus:border-[#1c3494]';

// One table logs every request (even for unknown emails, so they can't be probed)
// and holds the hashed token + expiry for real accounts.
function ensureResetTable(mysqli $conn): void {
    $conn->query("CREATE TABLE IF NOT EXISTS password_resets (
        id int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
        email varchar(100) NOT NULL,
        ip varchar(45) NOT NULL,
        user_id int(11) DEFAULT NULL,
        token_hash char(64) DEFAULT NULL,
        expires_at datetime DEFAULT NULL,
        used tinyint(1) NOT NULL DEFAULT 0,
        created_at timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (id),
        KEY idx_token (token_hash),
        KEY idx_email_time (email, created_at),
        KEY idx_ip_time (ip, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function authAlert(string $msg, string $type = 'error'): void {
    $c = $type === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-red-50 border-red-200 text-red-700';
    echo "<div class='border $c rounded-xl px-4 py-3 text-sm mb-4'>" . htmlspecialchars($msg) . "</div>";
}

function authHeader(string $title, string $sub): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title) ?> — ACLC Smart Campus</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  body{font-family:'DM Sans',sans-serif;background:radial-gradient(circle at 20% 20%,#1c2b6e 0%,#0d1638 55%,#0a0f28 100%);}
  .dotbg{background-image:radial-gradient(circle,rgba(255,255,255,.08) 1px,transparent 1px);background-size:18px 18px;}
</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-sm">
  <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">
    <div class="relative bg-gradient-to-br from-[#0d1a52] via-[#152875] to-[#1c3494] pt-8 pb-6 text-center dotbg">
      <img src="assets/aclc_logo.webp" alt="ACLC College" class="relative w-20 h-20 mx-auto rounded-full ring-4 ring-white shadow-lg bg-white object-cover">
      <h1 class="relative text-white font-extrabold text-base mt-3 tracking-wide">ACLC COLLEGE</h1>
      <p class="relative text-blue-200 text-[11px] uppercase tracking-[0.25em] mt-0.5">Tacloban City</p>
    </div>
    <div class="h-1.5 bg-gradient-to-r from-red-700 via-red-500 to-red-700"></div>
    <div class="px-7 pt-6 pb-7">
      <h2 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($title) ?></h2>
      <p class="text-xs text-gray-400 mb-5"><?= htmlspecialchars($sub) ?></p>
<?php }

function authFooter(): void { ?>
      <p class="text-xs mt-5 text-center text-gray-400">
        <a href="login.php" class="text-red-600 font-semibold hover:underline">← Back to login</a>
      </p>
    </div>
  </div>
</div>
</body>
</html>
<?php }
