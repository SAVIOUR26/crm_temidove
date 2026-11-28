<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['manager', 'secretary']);
$me = current_staff();

$filter = $_GET['filter'] ?? 'due';
$where = "p.status != 'paid'";
if ($filter === 'overdue') {
    $where .= ' AND p.due_date < CURDATE()';
} elseif ($filter === 'paid') {
    $where = "p.status = 'paid'";
}

$payments = db()->query(
    "SELECT p.*, s.id AS student_id, s.first_name, s.last_name, s.phone,
            d.name AS department_name, b.label, b.level
     FROM payments p
     JOIN enrollments en ON en.id = p.enrollment_id
     JOIN students s ON s.id = en.student_id
     JOIN batches b ON b.id = en.batch_id
     JOIN departments d ON d.id = b.department_id
     WHERE $where
     ORDER BY p.due_date ASC
     LIMIT 200"
)->fetchAll();

$activeNav = 'payments';
$pageTitle = 'Payments — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1>Payments</h1>
</div>

<div class="cat-strip" style="margin-bottom:18px;">
    <a href="/app/payments?filter=due" class="cat-pill <?= $filter === 'due' ? 'active' : '' ?>">Due / Pending</a>
    <a href="/app/payments?filter=overdue" class="cat-pill <?= $filter === 'overdue' ? 'active' : '' ?>">Overdue</a>
    <a href="/app/payments?filter=paid" class="cat-pill <?= $filter === 'paid' ? 'active' : '' ?>">Paid</a>
</div>

<div class="panel">
    <?php if (!$payments): ?>
        <p class="text-muted" style="margin:0;">Nothing here.</p>
    <?php else: ?>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Student</th><th>Class</th><th>Due</th><th>Expected</th><th>Paid</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): $status = payment_effective_status($p); ?>
                <tr>
                    <td><a href="/app/student-detail?id=<?= (int) $p['student_id'] ?>"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></a></td>
                    <td class="text-muted"><?= e($p['department_name']) ?><?= $p['label'] ? ' — ' . e($p['label']) : '' ?></td>
                    <td><?= format_date($p['due_date']) ?></td>
                    <td><?= format_ugx($p['expected_amount']) ?></td>
                    <td><?= format_ugx($p['paid_amount']) ?></td>
                    <td><span class="status-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span></td>
                    <td class="actions"><a href="/app/student-detail?id=<?= (int) $p['student_id'] ?>" class="btn btn-outline btn-sm">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
