<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff();
$me = current_staff();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM students WHERE id = ?');
$stmt->execute([$id]);
$student = $stmt->fetch();
if (!$student) { flash_set('error', 'Student not found.'); redirect('/app/students'); }

if ($me['role'] === 'instructor') {
    $stmt = db()->prepare(
        'SELECT 1 FROM enrollments e JOIN batches b ON b.id = e.batch_id WHERE e.student_id = ? AND b.instructor_staff_id = ? LIMIT 1'
    );
    $stmt->execute([$id, $me['id']]);
    if (!$stmt->fetch()) {
        flash_set('error', "You don't have access to that student.");
        redirect('/app/students');
    }
}

$enrollments = db()->prepare(
    "SELECT en.*, b.label, b.level, b.monthly_fee, b.duration_months, d.name AS department_name
     FROM enrollments en
     JOIN batches b ON b.id = en.batch_id
     JOIN departments d ON d.id = b.department_id
     WHERE en.student_id = ? ORDER BY en.enrolled_on DESC"
);
$enrollments->execute([$id]);
$enrollments = $enrollments->fetchAll();

foreach ($enrollments as &$en) {
    $pStmt = db()->prepare('SELECT * FROM payments WHERE enrollment_id = ? ORDER BY due_date ASC');
    $pStmt->execute([$en['id']]);
    $en['payments'] = $pStmt->fetchAll();
}
unset($en);

$availableBatches = db()->query(
    "SELECT b.id, b.label, b.level, d.name AS department_name
     FROM batches b JOIN departments d ON d.id = b.department_id
     WHERE b.status IN ('upcoming','active') ORDER BY d.name ASC"
)->fetchAll();

$activeNav = 'students';
$pageTitle = $student['first_name'] . ' ' . $student['last_name'] . ' — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1><?= e($student['first_name'] . ' ' . $student['last_name']) ?></h1>
    <?php if (in_array($me['role'], ['admin', 'secretary'], true)): ?>
        <a href="/app/student-form?id=<?= (int) $student['id'] ?>" class="btn btn-outline btn-sm">Edit Profile</a>
    <?php endif; ?>
</div>

<div class="grid grid-2" style="align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>Profile</h2><span class="status-<?= e($student['status']) ?>"><?= e(ucfirst($student['status'])) ?></span></div>
        <table class="data-table">
            <tbody>
                <tr><th>Phone</th><td><?= e($student['phone']) ?></td></tr>
                <tr><th>Email</th><td><?= e($student['email'] ?: '—') ?></td></tr>
                <tr><th>Registered</th><td><?= format_date($student['created_at']) ?></td></tr>
                <tr><th>Portal access</th><td><?= $student['password_hash'] ? '<span class="status-active">Active</span>' : '<span class="status-pending">Not set up</span>' ?></td></tr>
            </tbody>
        </table>
        <?php if (!$student['password_hash'] && $student['email'] && in_array($me['role'], ['admin', 'secretary'], true)): ?>
        <form method="POST" action="/app/student-portal-invite" style="margin-top:14px;">
            <?= csrf_field() ?>
            <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
            <button type="submit" class="btn btn-outline btn-sm">Generate portal invite link</button>
        </form>
        <?php elseif (!$student['email']) : ?>
            <p class="field-hint" style="margin-top:14px;">Add an email address to this student to enable portal access.</p>
        <?php endif; ?>

        <?php if ($student['notes']): ?>
            <div class="divider" style="margin:16px 0;"></div>
            <h4 style="margin-bottom:6px;">Notes</h4>
            <p class="text-muted" style="margin:0; white-space:pre-wrap;"><?= e($student['notes']) ?></p>
        <?php endif; ?>
    </div>

    <?php if (in_array($me['role'], ['admin', 'secretary'], true)): ?>
    <div class="panel">
        <div class="panel-head"><h2>Enroll in a Class</h2></div>
        <form method="POST" action="/app/enroll">
            <?= csrf_field() ?>
            <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
            <div class="field">
                <label for="batch_id">Class</label>
                <select id="batch_id" name="batch_id" required>
                    <option value="">Choose a class</option>
                    <?php foreach ($availableBatches as $b): ?>
                        <option value="<?= (int) $b['id'] ?>"><?= e($b['department_name']) ?><?= $b['label'] ? ' — ' . e($b['label']) : ($b['level'] ? ' — ' . e($b['level']) : '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="start_date">Start date</label>
                    <input type="date" id="start_date" name="start_date" value="<?= e(date('Y-m-d')) ?>" required>
                </div>
                <div class="field">
                    <label for="custom_fee">Custom monthly fee <span class="text-muted">(optional)</span></label>
                    <input type="number" id="custom_fee" name="custom_fee" min="0" step="1000" placeholder="Use class default">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Enroll</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php foreach ($enrollments as $en): ?>
<div class="panel">
    <div class="panel-head">
        <h2><?= e($en['department_name']) ?><?= $en['label'] ? ' — ' . e($en['label']) : ($en['level'] ? ' — ' . e($en['level']) : '') ?></h2>
        <span class="text-muted" style="font-size:0.84rem;">Enrolled <?= format_date($en['enrolled_on']) ?></span>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Due</th><th>Expected</th><th>Paid</th><th>Status</th><th>Agent</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($en['payments'] as $p): $status = payment_effective_status($p); ?>
                <tr>
                    <td><?= format_date($p['due_date']) ?></td>
                    <td><?= format_ugx($p['expected_amount']) ?></td>
                    <td><?= format_ugx($p['paid_amount']) ?></td>
                    <td><span class="status-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span></td>
                    <td class="text-muted"><?= e($p['agent_name'] ?: '—') ?></td>
                    <td class="actions">
                        <?php if ($status !== 'paid' && in_array($me['role'], ['admin', 'manager', 'secretary'], true)): ?>
                            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('pay-<?= (int) $p['id'] ?>').style.display='flex'">Record Payment</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($status !== 'paid'): ?>
                <tr id="pay-<?= (int) $p['id'] ?>" style="display:none;">
                    <td colspan="6">
                        <form method="POST" action="/app/payment-record" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; padding:10px 0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                            <div class="field" style="margin:0;">
                                <label>Amount Paid</label>
                                <input type="number" name="amount_paid" min="1" step="1000" value="<?= (int) ($p['expected_amount'] - $p['paid_amount']) ?>" required>
                            </div>
                            <div class="field" style="margin:0;">
                                <label>Agent Name</label>
                                <input type="text" name="agent_name" placeholder="e.g. MTN MoMo">
                            </div>
                            <div class="field" style="margin:0;">
                                <label>Agent Phone</label>
                                <input type="text" name="agent_phone">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Save Payment</button>
                        </form>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
