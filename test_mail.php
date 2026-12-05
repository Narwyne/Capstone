<?php
// Open http://localhost/Capstone/test_mail.php  -  DELETE this file afterwards.
require_once 'includes/env.php';
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

$m = new PHPMailer\PHPMailer\PHPMailer(true);
try {
    $m->SMTPDebug  = 2;
    $m->isSMTP();
    $m->Host       = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
    $m->SMTPAuth   = true;
    $m->Username   = getenv('MAIL_USER');
    $m->Password   = str_replace(' ', '', getenv('MAIL_PASS'));
    $m->SMTPSecure = 'tls';
    $m->Port       = (int)(getenv('MAIL_PORT') ?: 587);
    $m->setFrom(getenv('MAIL_FROM') ?: getenv('MAIL_USER'), 'Test');
    $m->addAddress('johnnarwood@gmail.com');
    $m->Subject = 'Test';
    $m->Body    = 'It works';
    $m->send();
    echo '<h2>SENT</h2>';
} catch (Throwable $e) {
    echo '<h2>ERROR: ' . htmlspecialchars($e->getMessage()) . '</h2>';
}
