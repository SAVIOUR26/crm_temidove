<?php
/**
 * Session bootstrap + authentication helpers.
 *
 * Two distinct actor types share this one app, each with their own
 * login and session keys so one can't be mistaken for the other:
 *  - staff (admin/manager/secretary/instructor) -> $_SESSION['staff_id']
 *  - students (portal access)                   -> $_SESSION['student_id']
 */

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(defined('SESSION_NAME') ? SESSION_NAME : 'temidove_crm_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Redirect helper. */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// ---------------------------------------------------------------
// Staff auth
// ---------------------------------------------------------------

function auth_login_staff(array $staff): void
{
    session_regenerate_id(true);
    unset($_SESSION['student_id']); // one actor type per session at a time
    $_SESSION['staff_id']   = (int) $staff['id'];
    $_SESSION['staff_role'] = $staff['role'];
    $_SESSION['staff_name'] = $staff['full_name'];
}

function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path']);
    }
    session_destroy();
}

function is_staff_logged_in(): bool
{
    return !empty($_SESSION['staff_id']);
}

function staff_role(): ?string
{
    return $_SESSION['staff_role'] ?? null;
}

function is_admin(): bool
{
    return staff_role() === 'admin';
}

/** Full current staff row, or null. Cached per-request. */
function current_staff(): ?array
{
    static $staff = null;
    static $loaded = false;

    if ($loaded) {
        return $staff;
    }
    $loaded = true;

    if (!is_staff_logged_in()) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM staff WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['staff_id']]);
    $staff = $stmt->fetch() ?: null;

    return $staff;
}

function require_staff(string $redirectTo = '/login'): void
{
    if (!is_staff_logged_in()) {
        redirect($redirectTo);
    }
}

/**
 * Gate a page to specific roles. Call after require_staff(). Admin can
 * always pass, regardless of $roles, since admin has full access by
 * definition.
 */
function require_role(array $roles, string $redirectTo = '/app/dashboard'): void
{
    require_staff();
    if (is_admin()) {
        return;
    }
    if (!in_array(staff_role(), $roles, true)) {
        flash_set('error', "You don't have access to that page.");
        redirect($redirectTo);
    }
}

// ---------------------------------------------------------------
// Student auth
// ---------------------------------------------------------------

function auth_login_student(array $student): void
{
    session_regenerate_id(true);
    unset($_SESSION['staff_id'], $_SESSION['staff_role'], $_SESSION['staff_name']);
    $_SESSION['student_id']   = (int) $student['id'];
    $_SESSION['student_name'] = $student['first_name'] . ' ' . $student['last_name'];
}

function is_student_logged_in(): bool
{
    return !empty($_SESSION['student_id']);
}

function current_student(): ?array
{
    static $student = null;
    static $loaded = false;

    if ($loaded) {
        return $student;
    }
    $loaded = true;

    if (!is_student_logged_in()) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['student_id']]);
    $student = $stmt->fetch() ?: null;

    return $student;
}

function require_student(string $redirectTo = '/student/login'): void
{
    if (!is_student_logged_in()) {
        redirect($redirectTo);
    }
}

// ---------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}
