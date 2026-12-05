<?php
require_once __DIR__ . '/env.php';

// Uses your .env: MAIL_HOST, MAIL_PORT, MAIL_USER, MAIL_PASS, MAIL_FROM
// PHPMailer is loaded from the PHPMailer/src folder (or vendor/ if you used Composer).
function sendMail(string $to, string $subject, string $body): bool {
    $user = getenv('MAIL_USER') ?: getenv('SMTP_USER');
    $pass = str_replace(' ', '', getenv('MAIL_PASS') ?: (getenv('SMTP_PASS') ?: ''));
    $from = getenv('MAIL_FROM') ?: ($user ?: 'no-reply@localhost');

    $root = __DIR__ . '/../';
    $loaded = class_exists('PHPMailer\PHPMailer\PHPMailer', false);
    if (!$loaded && is_file($root . 'PHPMailer/src/PHPMailer.php')) {
        require_once $root . 'PHPMailer/src/Exception.php';
        require_once $root . 'PHPMailer/src/PHPMailer.php';
        require_once $root . 'PHPMailer/src/SMTP.php';
        $loaded = true;
    } elseif (!$loaded && is_file($root . 'vendor/autoload.php')) {
        require_once $root . 'vendor/autoload.php';
        $loaded = true;
    }

    if ($loaded && $user && $pass) {
        try {
            $m = new PHPMailer\PHPMailer\PHPMailer(true);
            $m->isSMTP();
            $m->Host       = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
            $m->SMTPAuth   = true;
            $m->Username   = $user;
            $m->Password   = $pass;
            $m->SMTPSecure = 'tls';
            $m->Port       = (int)(getenv('MAIL_PORT') ?: 587);
            $m->CharSet    = 'UTF-8';
            $m->setFrom($from, 'ACLC Smart Campus');
            $m->addAddress($to);
            $m->Subject = $subject;
            $m->Body    = $body;
            $m->send();
            return true;
        } catch (Throwable $e) {
            error_log('PHPMailer failed, trying mail(): ' . $e->getMessage());
        }
    }

    $ok = @mail($to, $subject, $body,
        "From: ACLC Smart Campus <$from>\r\nContent-Type: text/plain; charset=UTF-8");
    if (!$ok) error_log('mail() failed for ' . $to);
    return $ok;
}