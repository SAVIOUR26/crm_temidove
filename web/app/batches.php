<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff();
$me = current_staff();

$activeNav = 'batches';
$pageTitle = 'Classes — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';

$where = '';
$params = [];
if ($me['role'] === 'instructor') {
    $where = 'WHERE b.instructor_staff_id = ?';
    $params[] = $me['id'];
}

$stmt = db()->prepare(
    "SELECT b.*, d.name AS department_name, s.full_name AS instructor_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.batch_id = b.id) AS student_count
     FROM batches b
     JOIN departments d ON d.id = b.department_id
     LEFT JOIN staff s ON s.id = b.instructor_staff_id
     $where
     ORDER BY b.cycle_start DESC"
);
$stmt->execute($params);
$batches = $stmt->fetchAll();
?>

<div class="app-topbar">
    <h1>Classes</h1>
    <?php if (in_array($me['role'], ['admin', 'manager', 'secretary'], true)): ?>
        <a href="/app/batch-form" class="btn btn-primary btn-sm">+ New Class</a>
    <?php endif; ?>
</div>

<div class="panel">
    <?php if (!$batches): ?>
        <p class="text-muted" style="margin:0;">No classes yet.</p>
    <?php else: ?>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Class</th><th>Course</th><th>Level</th><th>Instructor</th><th>Monthly Fee</th><th>Students</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($batches as $b): ?>
                <tr>
                    <td><?= e($b['label'] ?: ('Batch #' . $b['id'])) ?></td>
                    <td><?= e($b['department_name']) ?></td>
                    <td class="text-muted"><?= e($b['level'] ?: '—') ?></td>
                    <td class="text-muted"><?= e($b['instructor_name'] ?: 'Unassigned') ?></td>
                    <td><?= format_ugx($b['monthly_fee']) ?></td>
                    <td><a href="/app/students?batch_id=<?= (int) $b['id'] ?>"><?= (int) $b['student_count'] ?></a></td>
                    <td><span class="status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                    <td class="actions">
                        <?php if (in_array($me['role'], ['admin', 'manager', 'secretary'], true)): ?>
                            <a href="/app/batch-form?id=<?= (int) $b['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
