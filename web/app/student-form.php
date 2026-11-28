<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['secretary']);
$me = current_staff();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$student = ['first_name' => '', 'last_name' => '', 'phone' => '', 'email' => '', 'status' => 'waiting', 'assigned_staff_id' => '', 'notes' => ''];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('error', 'Student not found.'); redirect('/app/students'); }
    $student = $found;
}

$staffList = db()->query("SELECT id, full_name, role FROM staff WHERE status = 'active' ORDER BY full_name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired — please try again.';
    }
    $student['first_name']        = trim($_POST['first_name'] ?? '');
    $student['last_name']         = trim($_POST['last_name'] ?? '');
    $student['phone']             = trim($_POST['phone'] ?? '');
    $student['email']             = trim($_POST['email'] ?? '') ?: null;
    $student['status']            = in_array($_POST['status'] ?? '', ['waiting', 'started', 'completed', 'cancelled'], true)
        ? $_POST['status'] : 'waiting';
    $student['assigned_staff_id'] = $_POST['assigned_staff_id'] !== '' ? (int) $_POST['assigned_staff_id'] : null;
    $student['notes']             = trim($_POST['notes'] ?? '');

    if ($student['first_name'] === '' || $student['last_name'] === '') {
        $errors[] = 'Enter the student\'s first and last name.';
    }
    if ($student['phone'] === '') {
        $errors[] = 'Enter a phone number.';
    }
    if ($student['email'] && !filter_var($student['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address, or leave it blank.';
    }

    if (!$errors) {
        try {
            if ($id) {
                $stmt = db()->prepare('UPDATE students SET first_name=?, last_name=?, phone=?, email=?, status=?, assigned_staff_id=?, notes=? WHERE id=?');
                $stmt->execute([
                    $student['first_name'], $student['last_name'], $student['phone'], $student['email'],
                    $student['status'], $student['assigned_staff_id'], $student['notes'], $id,
                ]);
                flash_set('success', 'Student updated.');
                redirect('/app/student-detail?id=' . $id);
            } else {
                $stmt = db()->prepare('INSERT INTO students (first_name, last_name, phone, email, status, assigned_staff_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $student['first_name'], $student['last_name'], $student['phone'], $student['email'],
                    $student['status'], $student['assigned_staff_id'], $student['notes'],
                ]);
                $newId = (int) db()->lastInsertId();
                log_activity((int) $me['id'], 'New student registered: ' . $student['first_name'] . ' ' . $student['last_name']);
                flash_set('success', 'Student registered. Enroll them in a class to set up their payment schedule.');
                redirect('/app/student-detail?id=' . $newId);
            }
        } catch (PDOException $e) {
            $errors[] = str_contains($e->getMessage(), 'Duplicate')
                ? 'A student with that email already exists.'
                : 'Could not save the student — please try again.';
        }
    }
}

$activeNav = 'students';
$pageTitle = ($id ? 'Edit Student' : 'Register Student') . ' — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1><?= $id ? 'Edit Student' : 'Register Student' ?></h1>
    <a href="/app/students" class="btn btn-outline btn-sm">&larr; Back to Students</a>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="panel" style="max-width:640px;">
    <form method="POST">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label for="first_name">First name</label>
                <input type="text" id="first_name" name="first_name" value="<?= e($student['first_name']) ?>" required autofocus>
            </div>
            <div class="field">
                <label for="last_name">Last name</label>
                <input type="text" id="last_name" name="last_name" value="<?= e($student['last_name']) ?>" required>
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?= e($student['phone']) ?>" placeholder="07XXXXXXXX" required>
            </div>
            <div class="field">
                <label for="email">Email <span class="text-muted">(optional — needed for portal access)</span></label>
                <input type="email" id="email" name="email" value="<?= e($student['email'] ?? '') ?>">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="waiting" <?= $student['status'] === 'waiting' ? 'selected' : '' ?>>Waiting</option>
                    <option value="started" <?= $student['status'] === 'started' ? 'selected' : '' ?>>Started</option>
                    <option value="completed" <?= $student['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $student['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="field">
                <label for="assigned_staff_id">Assigned to <span class="text-muted">(optional)</span></label>
                <select id="assigned_staff_id" name="assigned_staff_id">
                    <option value="">Unassigned</option>
                    <?php foreach ($staffList as $st): ?>
                        <option value="<?= (int) $st['id'] ?>" <?= (int) $student['assigned_staff_id'] === (int) $st['id'] ? 'selected' : '' ?>><?= e($st['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="field">
            <label for="notes">Notes <span class="text-muted">(optional)</span></label>
            <textarea id="notes" name="notes" rows="3"><?= e($student['notes']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?= $id ? 'Save Changes' : 'Register Student' ?></button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
