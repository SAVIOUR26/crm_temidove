<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['manager']);
$me = current_staff();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$dept = ['name' => '', 'description' => '', 'standard_price' => 0, 'duration_weeks' => '', 'is_active' => 1];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM departments WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('error', 'Course not found.'); redirect('/app/departments'); }
    $dept = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired — please try again.';
    }
    $dept['name']           = trim($_POST['name'] ?? '');
    $dept['description']    = trim($_POST['description'] ?? '');
    $dept['standard_price'] = (float) ($_POST['standard_price'] ?? 0);
    $dept['duration_weeks'] = $_POST['duration_weeks'] !== '' ? (int) $_POST['duration_weeks'] : null;
    $dept['is_active']      = !empty($_POST['is_active']) ? 1 : 0;

    if ($dept['name'] === '') {
        $errors[] = 'Give the course a name.';
    }

    if (!$errors) {
        if ($id) {
            $stmt = db()->prepare('UPDATE departments SET name=?, description=?, standard_price=?, duration_weeks=?, is_active=? WHERE id=?');
            $stmt->execute([$dept['name'], $dept['description'], $dept['standard_price'], $dept['duration_weeks'], $dept['is_active'], $id]);
            flash_set('success', 'Course updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO departments (name, description, standard_price, duration_weeks, is_active) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$dept['name'], $dept['description'], $dept['standard_price'], $dept['duration_weeks'], $dept['is_active']]);
            log_activity((int) $me['id'], 'New course added: ' . $dept['name']);
            flash_set('success', 'Course added.');
        }
        redirect('/app/departments');
    }
}

$activeNav = 'departments';
$pageTitle = ($id ? 'Edit Course' : 'New Course') . ' — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1><?= $id ? 'Edit Course' : 'New Course' ?></h1>
    <a href="/app/departments" class="btn btn-outline btn-sm">&larr; Back to Courses</a>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="panel" style="max-width:640px;">
    <form method="POST">
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Course name</label>
            <input type="text" id="name" name="name" value="<?= e($dept['name']) ?>" required>
        </div>
        <div class="field">
            <label for="description">Description <span class="text-muted">(optional)</span></label>
            <textarea id="description" name="description" rows="3"><?= e($dept['description']) ?></textarea>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="standard_price">Standard monthly fee (UGX)</label>
                <input type="number" id="standard_price" name="standard_price" value="<?= e((string) $dept['standard_price']) ?>" min="0" step="1000" required>
            </div>
            <div class="field">
                <label for="duration_weeks">Duration (weeks) <span class="text-muted">(optional)</span></label>
                <input type="number" id="duration_weeks" name="duration_weeks" value="<?= e((string) $dept['duration_weeks']) ?>" min="1">
            </div>
        </div>
        <div class="field">
            <label class="checkbox-row">
                <input type="checkbox" name="is_active" value="1" <?= $dept['is_active'] ? 'checked' : '' ?>>
                Active (visible when creating new classes)
            </label>
        </div>
        <button type="submit" class="btn btn-primary"><?= $id ? 'Save Changes' : 'Add Course' ?></button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
