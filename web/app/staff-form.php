<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role([]); // admin only
$me = current_staff();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$staffRow = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'secretary', 'status' => 'active'];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM staff WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('error', 'Staff member not found.'); redirect('/app/staff'); }
    $staffRow = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired — please try again.';
    }
    $staffRow['full_name'] = trim($_POST['full_name'] ?? '');
    $staffRow['email']     = trim($_POST['email'] ?? '');
    $staffRow['phone']     = trim($_POST['phone'] ?? '');
    $staffRow['role']      = in_array($_POST['role'] ?? '', ['admin', 'manager', 'secretary', 'instructor'], true)
        ? $_POST['role'] : 'secretary';
    $staffRow['status']    = $_POST['status'] === 'suspended' ? 'suspended' : 'active';
    $password = $_POST['password'] ?? '';

    if ($staffRow['full_name'] === '' || $staffRow['email'] === '') {
        $errors[] = 'Enter a full name and email.';
    }
    if (!filter_var($staffRow['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!$id && strlen($password) < 8) {
        $errors[] = 'Set a password of at least 8 characters for this new account.';
    }
    if ($id && (int) $staffRow['id'] === (int) $me['id'] && $staffRow['role'] !== 'admin') {
        $errors[] = "You can't remove your own admin role.";
    }

    if (!$errors) {
        try {
            if ($id) {
                if ($password !== '') {
                    $stmt = db()->prepare('UPDATE staff SET full_name=?, email=?, phone=?, role=?, status=?, password_hash=? WHERE id=?');
                    $stmt->execute([$staffRow['full_name'], $staffRow['email'], $staffRow['phone'], $staffRow['role'], $staffRow['status'], password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    $stmt = db()->prepare('UPDATE staff SET full_name=?, email=?, phone=?, role=?, status=? WHERE id=?');
                    $stmt->execute([$staffRow['full_name'], $staffRow['email'], $staffRow['phone'], $staffRow['role'], $staffRow['status'], $id]);
                }
                flash_set('success', 'Staff member updated.');
            } else {
                $stmt = db()->prepare('INSERT INTO staff (full_name, email, phone, role, status, password_hash) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$staffRow['full_name'], $staffRow['email'], $staffRow['phone'], $staffRow['role'], $staffRow['status'], password_hash($password, PASSWORD_DEFAULT)]);
                log_activity((int) $me['id'], 'New staff account added: ' . $staffRow['full_name']);
                flash_set('success', 'Staff account created.');
            }
            redirect('/app/staff');
        } catch (PDOException $e) {
            $errors[] = str_contains($e->getMessage(), 'Duplicate')
                ? 'A staff account with that email already exists.'
                : 'Could not save — please try again.';
        }
    }
}

$activeNav = 'staff';
$pageTitle = ($id ? 'Edit Staff' : 'New Staff') . ' — Temidove CRM';
require_once __DIR__ . '/../includes/app-header.php';
?>

<div class="app-topbar">
    <h1><?= $id ? 'Edit Staff' : 'New Staff' ?></h1>
    <a href="/app/staff" class="btn btn-outline btn-sm">&larr; Back to Staff</a>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="panel" style="max-width:600px;">
    <form method="POST">
        <?= csrf_field() ?>
        <div class="field">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($staffRow['full_name']) ?>" required>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($staffRow['email']) ?>" required>
            </div>
            <div class="field">
                <label for="phone">Phone <span class="text-muted">(optional)</span></label>
                <input type="text" id="phone" name="phone" value="<?= e($staffRow['phone'] ?? '') ?>">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <option value="admin" <?= $staffRow['role'] === 'admin' ? 'selected' : '' ?>>Admin / CEO</option>
                    <option value="manager" <?= $staffRow['role'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                    <option value="secretary" <?= $staffRow['role'] === 'secretary' ? 'selected' : '' ?>>Secretary</option>
                    <option value="instructor" <?= $staffRow['role'] === 'instructor' ? 'selected' : '' ?>>Instructor</option>
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" <?= $staffRow['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= $staffRow['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
            </div>
        </div>
        <div class="field">
            <label for="password"><?= $id ? 'Reset password' : 'Password' ?> <?= $id ? '<span class="text-muted">(leave blank to keep current)</span>' : '' ?></label>
            <input type="password" id="password" name="password" <?= $id ? '' : 'required minlength="8"' ?>>
        </div>
        <button type="submit" class="btn btn-primary"><?= $id ? 'Save Changes' : 'Create Account' ?></button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/app-footer.php'; ?>
