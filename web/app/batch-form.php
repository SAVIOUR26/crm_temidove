<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['manager', 'secretary']);
$me = current_staff();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$batch = [
    'department_id' => '', 'instructor_staff_id' => '', 'label' => '', 'level' => '',
    'cycle_start' => '', 'duration_months' => 3, 'monthly_fee' => 0, 'status' => 'upcoming',
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM batches WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('error', 'Class not found.'); redirect('/app/batches'); }
    $batch = $found;
}

$departments = db()->query("SELECT * FROM departments WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
$instructors = db()->query("SELECT * FROM staff WHERE role = 'instructor' AND status = 'active' ORDER BY full_name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired — please try again.';
    }
    $batch['department_id']       = (int) ($_POST['department_id'] ?? 0);
    $batch['instructor_staff_id'] = $_POST['instructor_staff_id'] !== '' ? (int) $_POST['instructor_staff_id'] : null;
    $batch['label']               = trim($_POST['label'] ?? '');
    $batch['level']               = trim($_POST['level'] ?? '');
    $batch['cycle_start']         = trim($_POST['cycle_start'] ?? '');
    $batch['duration_months']     = max(1, (int) ($_POST['duration_months'] ?? 3));
    $batch['monthly_fee']         = (float) ($_POST['monthly_fee'] ?? 0);
    $batch['status']              = in_array($_POST['status'] ?? '', ['upcoming', 'active', 'completed', 'cancelled'], true)
        ? $_POST['status'] : 'upcoming';

    if (!$batch['department_id']) {
        $errors[] = 'Choose a course.';
    }
    if ($batch['monthly_fee'] <= 0) {
        $errors[] = 'Set a monthly fee greater than zero.';
    }
    if ($batch['cycle_start'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $batch['cycle_start'])) {
        $errors[] = 'Enter a valid start date.';
    }

    if (!$errors) {
        $cycleStart = $batch['cycle_start'] !== '' ? $batch['cycle_start'] : null;
        if ($id) {
            $stmt = db()->prepare(
                'UPDATE batches SET department_id=?, instructor_staff_id=?, label=?, level=?, cycle_start=?, duration_months=?, monthly_fee=?, status=? WHERE id=?'
            );
            $stmt->execute([
                $batch['department_id'], $batch['instructor_staff_id'], $batch['label'], $batch['level'],
                $cycleStart, $batch['duration_months'], $batch['monthly_fee'], $batch['status'], $id,
            ]);
            flash_set('success', 'Class updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO batches (department_id, instructor_staff_id, label, level, cycle_start, duration_months, monthly_fee, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $batch['department_id'], $batch['instructor_staff_id'], $batch['label'], $batch['level'],
                $cycleStart, $batch['duration_months'], $batch['monthly_fee'], $batch['status'],
            ]);
            log_activity((int) $me['id'], 'New class added: ' . ($batch['label'] ?: 'Batch'));
            flash_set('success', 'Class added.');
        }
        redirect('/app/batches');
    }
}

$activeNav = 'batches';
$pageTitle = ($id ? 'Edit Class' : 'New Class') . ' — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1><?= $id ? 'Edit Class' : 'New Class' ?></h1>
    <a href="/app/batches" class="btn btn-outline btn-sm">&larr; Back to Classes</a>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="panel" style="max-width:720px;">
    <form method="POST">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label for="department_id">Course</label>
                <select id="department_id" name="department_id" required>
                    <option value="">Choose a course</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= (int) $batch['department_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="instructor_staff_id">Instructor <span class="text-muted">(optional)</span></label>
                <select id="instructor_staff_id" name="instructor_staff_id">
                    <option value="">Unassigned</option>
                    <?php foreach ($instructors as $i): ?>
                        <option value="<?= (int) $i['id'] ?>" <?= (int) $batch['instructor_staff_id'] === (int) $i['id'] ? 'selected' : '' ?>><?= e($i['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="label">Class name <span class="text-muted">(optional)</span></label>
                <input type="text" id="label" name="label" value="<?= e($batch['label']) ?>" placeholder="e.g. English Level 2 - Morning">
            </div>
            <div class="field">
                <label for="level">Level <span class="text-muted">(optional)</span></label>
                <input type="text" id="level" name="level" value="<?= e($batch['level']) ?>" placeholder="e.g. Level 2">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="cycle_start">Start date</label>
                <input type="date" id="cycle_start" name="cycle_start" value="<?= e($batch['cycle_start']) ?>">
                <div class="field-hint">Used to generate each student's monthly payment due dates.</div>
            </div>
            <div class="field">
                <label for="duration_months">Duration (months)</label>
                <input type="number" id="duration_months" name="duration_months" value="<?= (int) $batch['duration_months'] ?>" min="1" required>
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="monthly_fee">Monthly fee (UGX)</label>
                <input type="number" id="monthly_fee" name="monthly_fee" value="<?= e((string) $batch['monthly_fee']) ?>" min="0" step="1000" required>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="upcoming" <?= $batch['status'] === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                    <option value="active" <?= $batch['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="completed" <?= $batch['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $batch['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $id ? 'Save Changes' : 'Add Class' ?></button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
