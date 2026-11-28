<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff();
$me = current_staff();

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$batchId = isset($_GET['batch_id']) ? (int) $_GET['batch_id'] : null;

$where = ['1=1'];
$params = [];

if ($me['role'] === 'instructor') {
    $where[] = 'EXISTS (SELECT 1 FROM enrollments e JOIN batches b ON b.id = e.batch_id WHERE e.student_id = s.id AND b.instructor_staff_id = ?)';
    $params[] = $me['id'];
}
if ($batchId) {
    $where[] = 'EXISTS (SELECT 1 FROM enrollments e WHERE e.student_id = s.id AND e.batch_id = ?)';
    $params[] = $batchId;
}
if ($search !== '') {
    $where[] = '(s.first_name LIKE ? OR s.last_name LIKE ? OR s.phone LIKE ? OR s.email LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($status, ['waiting', 'started', 'completed', 'cancelled'], true)) {
    $where[] = 's.status = ?';
    $params[] = $status;
}

$sql = "SELECT s.*, st.full_name AS assigned_name FROM students s
        LEFT JOIN staff st ON st.id = s.assigned_staff_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY s.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$activeNav = 'students';
$pageTitle = 'Students — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1>Students</h1>
    <?php if (in_array($me['role'], ['admin', 'secretary'], true)): ?>
        <a href="/app/student-form" class="btn btn-primary btn-sm">+ Register Student</a>
    <?php endif; ?>
</div>

<div class="panel">
    <form method="GET" style="display:flex; gap:12px; margin-bottom:18px; flex-wrap:wrap; align-items:flex-end;">
        <div class="field" style="margin:0; flex:1; min-width:220px;">
            <label for="q">Search</label>
            <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Name, phone, or email">
        </div>
        <div class="field" style="margin:0;">
            <label for="status">Status</label>
            <select id="status" name="status" style="width:auto;">
                <option value="">All</option>
                <option value="waiting" <?= $status === 'waiting' ? 'selected' : '' ?>>Waiting</option>
                <option value="started" <?= $status === 'started' ? 'selected' : '' ?>>Started</option>
                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <button type="submit" class="btn btn-outline">Filter</button>
    </form>

    <?php if (!$students): ?>
        <p class="text-muted" style="margin:0;">No students found.</p>
    <?php else: ?>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Phone</th><th>Status</th><th>Assigned To</th><th>Registered</th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td><a href="/app/student-detail?id=<?= (int) $s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></a></td>
                    <td class="text-muted"><?= e($s['phone']) ?></td>
                    <td><span class="status-<?= e($s['status']) ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                    <td class="text-muted"><?= e($s['assigned_name'] ?: '—') ?></td>
                    <td class="text-muted"><?= format_date($s['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
