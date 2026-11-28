<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role([]); // empty list = no non-admin role ever matches, so only admin passes
$me = current_staff();

$staffList = db()->query("SELECT * FROM staff ORDER BY full_name ASC")->fetchAll();

$roleLabels = ['admin' => 'Admin / CEO', 'manager' => 'Manager', 'secretary' => 'Secretary', 'instructor' => 'Instructor'];

$activeNav = 'staff';
$pageTitle = 'Staff — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1>Staff</h1>
    <a href="/app/staff-form" class="btn btn-primary btn-sm">+ New Staff</a>
</div>

<div class="panel">
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($staffList as $s): ?>
                <tr>
                    <td><?= e($s['full_name']) ?></td>
                    <td class="text-muted"><?= e($s['email']) ?></td>
                    <td><?= e($roleLabels[$s['role']] ?? $s['role']) ?></td>
                    <td><span class="status-<?= $s['status'] === 'active' ? 'active' : 'suspended' ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                    <td class="actions"><a href="/app/staff-form?id=<?= (int) $s['id'] ?>" class="btn btn-outline btn-sm">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
