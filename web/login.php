<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_staff_logged_in()) {
    redirect('/app/dashboard');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired — please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = 'Enter your email and password.';
        } else {
            $stmt = db()->prepare('SELECT * FROM staff WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $staff = $stmt->fetch();

            if (!$staff || !password_verify($password, $staff['password_hash'])) {
                $errors[] = 'That email and password don\'t match our records.';
            } elseif ($staff['status'] !== 'active') {
                $errors[] = 'Your account has been suspended. Contact an administrator.';
            } else {
                auth_login_staff($staff);
                log_activity((int) $staff['id'], e($staff['full_name']) . ' logged in');
                redirect('/app/dashboard');
            }
        }
    }
}

$pageTitle = 'Log In — Temidove CRM';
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
        <h1 style="font-size:1.5rem; margin-bottom:6px; font-family:var(--font-display); color:var(--ink);">Temidove CRM</h1>
        <p class="text-muted" style="margin-bottom:24px;">Staff sign in.</p>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="POST" action="/login">
            <?= csrf_field() ?>
            <div class="field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>

        <p class="auth-foot">Are you a student? <a href="/student/login" style="color:var(--sky); font-weight:600;">Log in to your student portal</a></p>
    </div>
</div>
</body>
</html>
