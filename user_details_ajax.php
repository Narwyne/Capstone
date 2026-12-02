<?php
// user_details_ajax.php — admin-only: returns one user's details + last 5 reports
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit();
}

require_once 'includes/db.php';
if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit();
}

$id = (int)($_POST['id'] ?? 0);
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid user']);
    exit();
}

try {
    // Never select the password hash
    $u = $pdo->prepare("
        SELECT id, name, first_name, middle_name, last_name, email, role, is_banned,
               created_at, phone, department, student_id, bio, avatar
        FROM users WHERE id = ?
    ");
    $u->execute([$id]);
    $user = $u->fetch();
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }

    $c = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE reported_by_user_id = ?");
    $c->execute([$id]);
    $count = (int)$c->fetchColumn();

    $r = $pdo->prepare("
        SELECT i.id, i.incident_type, i.severity, i.status, i.reported_at,
               COALESCE(loc.name, i.location) AS location
        FROM incidents i
        LEFT JOIN locations loc ON loc.id = i.location_id
        WHERE i.reported_by_user_id = ?
        ORDER BY i.reported_at DESC
        LIMIT 5
    ");
    $r->execute([$id]);

    echo json_encode([
        'success'      => true,
        'user'         => $user,
        'report_count' => $count,
        'reports'      => $r->fetchAll(),
    ]);
} catch (PDOException $e) {
    error_log('user_details_ajax: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
