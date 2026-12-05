<?php
require_once __DIR__ . '/mailer.php';
const VERIFY_CODE_MINUTES = 10;
const VERIFY_MAX_ATTEMPTS = 5;

function isLocalhost(): bool {
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

// Sign-up data waits here until the email code is confirmed.
function ensurePendingTable(mysqli $conn): void {
    $conn->query("CREATE TABLE IF NOT EXISTS pending_registrations (
        id int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
        email varchar(100) NOT NULL,
        name varchar(100) NOT NULL,
        first_name varchar(80) NOT NULL,
        middle_name varchar(80) DEFAULT NULL,
        last_name varchar(80) NOT NULL,
        password_hash varchar(255) NOT NULL,
        phone varchar(30) DEFAULT NULL,
        department varchar(100) DEFAULT NULL,
        student_id varchar(50) DEFAULT NULL,
        code_hash char(64) DEFAULT NULL,
        expires_at datetime DEFAULT NULL,
        attempts tinyint NOT NULL DEFAULT 0,
        sent_at datetime DEFAULT NULL,
        created_at timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (id),
        UNIQUE KEY uniq_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("DELETE FROM pending_registrations WHERE created_at < (NOW() - INTERVAL 1 DAY)");
}

// Generates + emails a code for a pending sign-up.
// Returns the code ONLY on localhost when the email failed (dev fallback).
function sendPendingCode(mysqli $conn, string $email, string $name): string {
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = hash_hmac('sha256', $code, $email);

    $u = $conn->prepare("UPDATE pending_registrations SET code_hash=?, expires_at=(NOW() + INTERVAL " . VERIFY_CODE_MINUTES . " MINUTE), sent_at=NOW(), attempts=0 WHERE email=?");
    $u->bind_param("ss", $hash, $email);
    $u->execute();
    $u->close();

    $sent = sendMail($email, "Your Smart Campus verification code: $code",
        "Hi $name,\r\n\r\nYour verification code is:\r\n\r\n    $code\r\n\r\nIt expires in " . VERIFY_CODE_MINUTES . " minutes.\r\nIf you didn't sign up, ignore this email.");

    return (!$sent && isLocalhost()) ? $code : '';
}
