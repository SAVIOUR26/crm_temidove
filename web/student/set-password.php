<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$studentId = (int) ($_GET['sid'] ?? $_POST['sid'] ?? 0);
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$errors = [];
$valid = false;
$reset = null;

if ($studentId && $token) {
    $tokenHash = hash('sha256', $token);
    $stmt = db()->prepare(
        "SELECT * FROM password_resets WHERE actor_type = 'student' AND actor_id = ? AND token_hash = ?
         AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$studentId, $tokenHash]);
    $reset = $stmt->fetch();
    $valid = (bool) $reset;
}

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired — please reload this page and try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db()->prepare('UPDATE students SET password_hash = ? WHERE id = ?')->execute([$hash, $studentId]);
            db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$reset['id']]);
            flash_set('success', 'Password set — you can log in now.');
            redirect('/student/login');
        }
    }
}

$pageTitle = 'Set Your Password — Temidove';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <h1 style="font-size:1.5rem; margin-bottom:6px; font-family:var(--font-display); color:var(--ink);">Set Your Password</h1>

        <?php if (!$valid): ?>
            <div class="alert alert-error">This invite link is invalid or has expired. Ask the office to send you a new one.</div>
            <p class="auth-foot"><a href="/student/login" style="color:var(--sky); font-weight:600;">Back to log in</a></p>
        <?php else: ?>
            <p class="text-muted" style="margin-bottom:24px;">Choose a password for your student portal account.</p>
            <?php foreach ($errors as $err): ?>
                <div class="alert alert-error"><?= e($err) ?></div>
            <?php endforeach; ?>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="sid" value="<?= (int) $studentId ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="field">
                    <label for="password">New password</label>
                    <input type="password" id="password" name="password" required minlength="8" autofocus>
                </div>
                <div class="field">
                    <label for="password_confirm">Confirm password</label>
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Set Password</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
