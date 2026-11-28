<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['secretary']);
$me = current_staff();

$studentId = (int) ($_POST['student_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    fail('/app/student-detail?id=' . $studentId, 'Something went wrong — please try again.');
}

$stmt = db()->prepare('SELECT * FROM students WHERE id = ?');
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student || !$student['email']) {
    fail('/app/student-detail?id=' . $studentId, 'This student needs an email address on file first.');
}

$rawToken = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $rawToken);
$expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));

db()->prepare('INSERT INTO password_resets (actor_type, actor_id, token_hash, expires_at) VALUES (?, ?, ?, ?)')
    ->execute(['student', $studentId, $tokenHash, $expiresAt]);

$inviteUrl = SITE_URL . '/student/set-password?sid=' . $studentId . '&token=' . $rawToken;

log_activity((int) $me['id'], 'Portal invite generated for ' . $student['first_name'] . ' ' . $student['last_name']);
flash_set('success', 'Portal invite link (valid 7 days) — share this with the student yourself (WhatsApp, SMS, etc), there is no automated email yet: ' . $inviteUrl);
redirect('/app/student-detail?id=' . $studentId);
