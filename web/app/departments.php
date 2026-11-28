<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['manager']);

$activeNav = 'departments';
$pageTitle = 'Courses — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';

$departments = db()->query(
    "SELECT d.*, (SELECT COUNT(*) FROM batches b WHERE b.department_id = d.id) AS batch_count
     FROM departments d ORDER BY d.name ASC"
)->fetchAll();
?>

<div class="app-topbar">
    <h1>Courses</h1>
    <a href="/app/department-form" class="btn btn-primary btn-sm">+ New Course</a>
</div>

<div class="panel">
    <?php if (!$departments): ?>
        <p class="text-muted" style="margin:0;">No courses yet.</p>
    <?php else: ?>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Standard Price</th><th>Duration</th><th>Classes</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($departments as $d): ?>
                <tr>
                    <td><?= e($d['name']) ?></td>
                    <td><?= format_ugx($d['standard_price']) ?></td>
                    <td class="text-muted"><?= $d['duration_weeks'] ? (int) $d['duration_weeks'] . ' weeks' : '—' ?></td>
                    <td><?= (int) $d['batch_count'] ?></td>
                    <td><span class="status-<?= $d['is_active'] ? 'active' : 'cancelled' ?>"><?= $d['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td class="actions"><a href="/app/department-form?id=<?= (int) $d['id'] ?>" class="btn btn-outline btn-sm">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
