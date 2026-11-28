<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_student_logged_in()) {
    redirect('/student/dashboard');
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
            $stmt = db()->prepare('SELECT * FROM students WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $student = $stmt->fetch();

            if (!$student || !$student['password_hash'] || !password_verify($password, $student['password_hash'])) {
                $errors[] = 'That email and password don\'t match our records.';
            } else {
                auth_login_student($student);
                redirect('/student/dashboard');
            }
        }
    }
}

$pageTitle = 'Student Portal — Temidove';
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
        <h1 style="font-size:1.5rem; margin-bottom:6px; font-family:var(--font-display); color:var(--ink);">Student Portal</h1>
        <p class="text-muted" style="margin-bottom:24px;">Log in to see your classes and payments.</p>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="POST" action="/student/login">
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

        <p class="auth-foot">Don't have access yet? Ask the office for a portal invite link.</p>
    </div>
</div>
</body>
</html>
