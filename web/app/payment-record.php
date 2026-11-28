<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['manager', 'secretary']);
$me = current_staff();

$studentId = (int) ($_POST['student_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    fail('/app/student-detail?id=' . $studentId, 'Something went wrong — please try again.');
}

$paymentId = (int) ($_POST['payment_id'] ?? 0);
$amountPaid = (float) ($_POST['amount_paid'] ?? 0);
$agentName = trim($_POST['agent_name'] ?? '') ?: null;
$agentPhone = trim($_POST['agent_phone'] ?? '') ?: null;

if ($amountPaid <= 0) {
    fail('/app/student-detail?id=' . $studentId, 'Enter an amount greater than zero.');
}

$stmt = db()->prepare('SELECT * FROM payments WHERE id = ?');
$stmt->execute([$paymentId]);
$payment = $stmt->fetch();
if (!$payment) {
    fail('/app/student-detail?id=' . $studentId, 'That payment no longer exists.');
}

$newPaid = (float) $payment['paid_amount'] + $amountPaid;
$newStatus = $newPaid >= (float) $payment['expected_amount'] ? 'paid' : 'partial';

$stmt = db()->prepare(
    'UPDATE payments SET paid_amount=?, status=?, date_paid=NOW(), agent_name=COALESCE(?, agent_name),
     agent_phone=COALESCE(?, agent_phone), recorded_by_staff_id=? WHERE id=?'
);
$stmt->execute([$newPaid, $newStatus, $agentName, $agentPhone, $me['id'], $paymentId]);

log_activity((int) $me['id'], 'Payment of ' . format_ugx($amountPaid) . ' recorded');
flash_set('success', 'Payment recorded.');
redirect('/app/student-detail?id=' . $studentId);
