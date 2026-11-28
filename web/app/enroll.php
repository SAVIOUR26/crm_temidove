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

$batchId = (int) ($_POST['batch_id'] ?? 0);
$startDate = trim($_POST['start_date'] ?? '');
$customFee = $_POST['custom_fee'] !== '' ? (float) $_POST['custom_fee'] : null;

if (!$studentId || !$batchId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    fail('/app/student-detail?id=' . $studentId, 'Choose a class and a valid start date.');
}

$stmt = db()->prepare('SELECT * FROM batches WHERE id = ?');
$stmt->execute([$batchId]);
$batch = $stmt->fetch();
if (!$batch) {
    fail('/app/student-detail?id=' . $studentId, 'That class no longer exists.');
}

$stmt = db()->prepare(
    'INSERT INTO enrollments (student_id, batch_id, custom_fee, enrolled_on, start_date) VALUES (?, ?, ?, CURDATE(), ?)'
);
$stmt->execute([$studentId, $batchId, $customFee, $startDate]);
$enrollmentId = (int) db()->lastInsertId();

generate_payment_schedule(
    $enrollmentId,
    $startDate,
    (int) $batch['duration_months'],
    (float) $batch['monthly_fee'],
    $customFee
);

// A student who enrolls has, by definition, started.
db()->prepare("UPDATE students SET status = 'started' WHERE id = ? AND status = 'waiting'")->execute([$studentId]);

log_activity((int) $me['id'], 'Student enrolled in a class');
flash_set('success', 'Student enrolled — payment schedule generated.');
redirect('/app/student-detail?id=' . $studentId);
