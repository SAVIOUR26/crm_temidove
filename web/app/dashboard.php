<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$activeNav = 'dashboard';
$pageTitle = 'Dashboard — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';

$role = $me['role'];

$totalStudents  = (int) db()->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalInstructors = (int) db()->query("SELECT COUNT(*) FROM staff WHERE role = 'instructor' AND status = 'active'")->fetchColumn();
$activeBatches  = (int) db()->query("SELECT COUNT(*) FROM batches WHERE status = 'active'")->fetchColumn();

$monthCollected = (float) db()->query(
    "SELECT COALESCE(SUM(paid_amount),0) FROM payments WHERE MONTH(date_paid) = MONTH(NOW()) AND YEAR(date_paid) = YEAR(NOW())"
)->fetchColumn();
$lastMonthCollected = (float) db()->query(
    "SELECT COALESCE(SUM(paid_amount),0) FROM payments WHERE date_paid >= DATE_SUB(DATE_FORMAT(NOW(),'%Y-%m-01'), INTERVAL 1 MONTH) AND date_paid < DATE_FORMAT(NOW(),'%Y-%m-01')"
)->fetchColumn();
$revenueTrend = $lastMonthCollected > 0 ? (($monthCollected - $lastMonthCollected) / $lastMonthCollected) * 100 : null;

$pendingPayments = (int) db()->query(
    "SELECT COUNT(*) FROM payments WHERE status != 'paid'"
)->fetchColumn();
$overduePayments = (int) db()->query(
    "SELECT COUNT(*) FROM payments WHERE status != 'paid' AND due_date < CURDATE()"
)->fetchColumn();

function stat_trend(?float $pct): string
{
    if ($pct === null) return '';
    $dir = $pct >= 0 ? 'up' : 'down';
    $arrow = $pct >= 0 ? '<path d="M18 15l-6-6-6 6"/>' : '<path d="M6 9l6 6 6-6"/>';
    return '<span class="trend ' . $dir . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' . $arrow . '</svg> ' . number_format(abs($pct), 0) . '%</span>';
}
?>

<div class="app-topbar">
    <h1>Dashboard</h1>
    <?php if (in_array($role, ['admin', 'secretary'], true)): ?>
        <a href="/app/student-form" class="btn btn-primary btn-sm">+ Register Student</a>
    <?php endif; ?>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="label">Total Students</div>
        <div class="value"><?= number_format($totalStudents) ?></div>
    </div>
    <?php if (in_array($role, ['admin', 'manager'], true)): ?>
    <div class="stat-card">
        <div class="label">Instructors</div>
        <div class="value"><?= number_format($totalInstructors) ?></div>
    </div>
    <?php endif; ?>
    <?php if ($role === 'admin'): ?>
    <div class="stat-card">
        <div class="label">Revenue This Month</div>
        <div class="value"><?= format_ugx($monthCollected) ?></div>
        <?= stat_trend($revenueTrend) ?>
    </div>
    <?php endif; ?>
    <?php if (in_array($role, ['admin', 'manager', 'secretary'], true)): ?>
    <div class="stat-card">
        <div class="label"><?= $role === 'secretary' ? "Today's Payments" : 'Pending Payments' ?></div>
        <div class="value"><?= number_format($pendingPayments) ?></div>
        <?php if ($overduePayments > 0): ?><span class="status-overdue" style="margin-top:6px;"><?= $overduePayments ?> overdue</span><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($role === 'instructor'): ?>
    <div class="stat-card">
        <div class="label">Active Classes</div>
        <div class="value"><?= number_format($activeBatches) ?></div>
    </div>
    <?php endif; ?>
</div>

<div class="grid grid-2" style="align-items:start;">
    <div class="panel">
        <?php if ($role === 'admin'): ?>
            <div class="panel-head"><h2>Courses</h2><a href="/app/departments" class="btn btn-outline btn-sm">Manage</a></div>
            <?php
            $deptCounts = db()->query(
                "SELECT d.name, COUNT(DISTINCT e.student_id) AS student_count
                 FROM departments d
                 LEFT JOIN batches b ON b.department_id = d.id
                 LEFT JOIN enrollments e ON e.batch_id = b.id
                 WHERE d.is_active = 1
                 GROUP BY d.id ORDER BY student_count DESC LIMIT 8"
            )->fetchAll();
            ?>
            <?php if (!$deptCounts): ?>
                <p class="text-muted" style="margin:0;">No courses yet.</p>
            <?php else: ?>
                <?php foreach ($deptCounts as $d): $max = max(1, $deptCounts[0]['student_count']); ?>
                <div class="progress-row">
                    <div class="pr-label"><?= e($d['name']) ?></div>
                    <div class="pr-track"><div class="pr-fill" style="width: <?= (int) (($d['student_count'] / $max) * 100) ?>%"></div></div>
                    <div class="pr-pct"><?= (int) $d['student_count'] ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

        <?php elseif ($role === 'manager'): ?>
            <div class="panel-head"><h2>Payment Collection by Class</h2></div>
            <p class="text-muted" style="margin-top:-10px; font-size:0.84rem;">Collected vs. expected so far, per active class.</p>
            <?php
            $batchProgress = db()->query(
                "SELECT b.id, COALESCE(b.label, CONCAT(d.name, ' - ', COALESCE(b.level,''))) AS name,
                        COALESCE(SUM(p.paid_amount),0) AS collected, COALESCE(SUM(p.expected_amount),0) AS expected
                 FROM batches b
                 JOIN departments d ON d.id = b.department_id
                 LEFT JOIN enrollments e ON e.batch_id = b.id
                 LEFT JOIN payments p ON p.enrollment_id = e.id
                 WHERE b.status = 'active'
                 GROUP BY b.id LIMIT 8"
            )->fetchAll();
            ?>
            <?php if (!$batchProgress): ?>
                <p class="text-muted" style="margin:0;">No active classes yet.</p>
            <?php else: ?>
                <?php foreach ($batchProgress as $b): $pct = $b['expected'] > 0 ? (int) round(($b['collected'] / $b['expected']) * 100) : 0; ?>
                <div class="progress-row">
                    <div class="pr-label"><?= e($b['name']) ?></div>
                    <div class="pr-track"><div class="pr-fill" style="width: <?= $pct ?>%"></div></div>
                    <div class="pr-pct"><?= $pct ?>%</div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

        <?php elseif ($role === 'secretary'): ?>
            <div class="panel-head"><h2>Recent Registrations</h2><a href="/app/students" class="btn btn-outline btn-sm">View all</a></div>
            <?php $recentStudents = db()->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 6")->fetchAll(); ?>
            <?php if (!$recentStudents): ?>
                <p class="text-muted" style="margin:0;">No students registered yet.</p>
            <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Name</th><th>Phone</th><th>Status</th><th>Registered</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentStudents as $s): ?>
                        <tr>
                            <td><a href="/app/student-detail?id=<?= (int) $s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></a></td>
                            <td class="text-muted"><?= e($s['phone']) ?></td>
                            <td><span class="status-<?= e($s['status']) ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                            <td class="text-muted"><?= format_date($s['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

        <?php else: // instructor ?>
            <div class="panel-head"><h2>My Classes</h2><a href="/app/batches" class="btn btn-outline btn-sm">View all</a></div>
            <?php $myBatches = db()->prepare("SELECT b.*, d.name AS department_name, (SELECT COUNT(*) FROM enrollments e WHERE e.batch_id = b.id) AS student_count FROM batches b JOIN departments d ON d.id = b.department_id WHERE b.instructor_staff_id = ? ORDER BY b.cycle_start DESC LIMIT 8"); ?>
            <?php $myBatches->execute([$me['id']]); $myBatches = $myBatches->fetchAll(); ?>
            <?php if (!$myBatches): ?>
                <p class="text-muted" style="margin:0;">No classes assigned to you yet.</p>
            <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Class</th><th>Level</th><th>Students</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($myBatches as $b): ?>
                        <tr>
                            <td><?= e($b['label'] ?: $b['department_name']) ?></td>
                            <td class="text-muted"><?= e($b['level'] ?: '—') ?></td>
                            <td><?= (int) $b['student_count'] ?></td>
                            <td><span class="status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="panel">
        <?php if (in_array($role, ['admin', 'secretary'], true)): ?>
            <div class="panel-head"><h2>Quick Actions</h2></div>
            <div class="quick-actions">
                <a href="/app/student-form" class="btn btn-primary">Register Student</a>
                <a href="/app/payments" class="btn btn-outline">Record Payment</a>
                <a href="/app/batches" class="btn btn-outline">Manage Classes</a>
            </div>
            <div class="divider" style="margin:20px 0;"></div>
        <?php endif; ?>
        <div class="panel-head"><h2>Recent Activity</h2></div>
        <?php $activity = $role === 'instructor' ? [] : recent_activity(8); ?>
        <?php if (!$activity): ?>
            <p class="text-muted" style="margin:0;">Nothing yet.</p>
        <?php else: ?>
        <div class="activity-feed">
            <?php foreach ($activity as $a): ?>
                <div class="item">
                    <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
                    <div>
                        <div class="text"><?= e($a['action']) ?></div>
                        <span class="time"><?= format_date($a['created_at'], 'd M, H:i') ?><?= $a['staff_name'] ? ' · ' . e($a['staff_name']) : '' ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
