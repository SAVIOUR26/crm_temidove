<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_student();
$student = current_student();

$enrollments = db()->prepare(
    "SELECT en.*, b.label, b.level, d.name AS department_name
     FROM enrollments en
     JOIN batches b ON b.id = en.batch_id
     JOIN departments d ON d.id = b.department_id
     WHERE en.student_id = ? ORDER BY en.enrolled_on DESC"
);
$enrollments->execute([$student['id']]);
$enrollments = $enrollments->fetchAll();

foreach ($enrollments as &$en) {
    $pStmt = db()->prepare('SELECT * FROM payments WHERE enrollment_id = ? ORDER BY due_date ASC');
    $pStmt->execute([$en['id']]);
    $en['payments'] = $pStmt->fetchAll();
}
unset($en);

$pageTitle = 'My Portal — Temidove';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body style="background:var(--mist);">
<div class="container" style="padding:30px 24px; max-width:900px;">
    <div class="app-topbar" style="margin-bottom:22px;">
        <h1>Hi, <?= e($student['first_name']) ?></h1>
        <a href="/logout" class="btn btn-outline btn-sm">Log out</a>
    </div>

    <?php foreach (flash_get() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>

    <?php if (!$enrollments): ?>
        <div class="panel"><p class="text-muted" style="margin:0;">You're not enrolled in any class yet — speak to the office.</p></div>
    <?php endif; ?>

    <?php foreach ($enrollments as $en): ?>
    <div class="panel">
        <div class="panel-head">
            <h2><?= e($en['department_name']) ?><?= $en['label'] ? ' — ' . e($en['label']) : ($en['level'] ? ' — ' . e($en['level']) : '') ?></h2>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Due</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($en['payments'] as $p): $status = payment_effective_status($p); ?>
                    <tr>
                        <td><?= format_date($p['due_date']) ?></td>
                        <td><?= format_ugx($p['expected_amount']) ?></td>
                        <td><span class="status-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
</div>
</body>
</html>
