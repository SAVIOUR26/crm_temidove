<?php
/**
 * Staff app shell header. Expects $pageTitle and optionally $activeNav
 * to be set before this file is required. Enforces staff login.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

require_staff('/login');

$pageTitle = $pageTitle ?? 'Temidove CRM';
$activeNav = $activeNav ?? '';
$me = current_staff();
$flashes = flash_get();

$roleLabels = [
    'admin'      => 'Admin / CEO',
    'manager'    => 'Manager',
    'secretary'  => 'Secretary',
    'instructor' => 'Instructor',
];

// Nav items, gated by role. 'roles' empty = every role can see it.
$allNavItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/app/dashboard', 'roles' => [],
        'icon' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'],
    ['key' => 'students', 'label' => 'Students', 'href' => '/app/students', 'roles' => [],
        'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/>'],
    ['key' => 'batches', 'label' => 'Classes', 'href' => '/app/batches', 'roles' => [],
        'icon' => '<path d="M4 19V5a2 2 0 0 1 2-2h9l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/><path d="M14 3v5h5"/>'],
    ['key' => 'departments', 'label' => 'Courses', 'href' => '/app/departments', 'roles' => ['admin', 'manager'],
        'icon' => '<path d="M12 2l2.9 6.6 7.1.6-5.4 4.7 1.7 7-6.3-3.8L5.7 21l1.7-7-5.4-4.7 7.1-.6z"/>'],
    ['key' => 'payments', 'label' => 'Payments', 'href' => '/app/payments', 'roles' => ['admin', 'manager', 'secretary'],
        'icon' => '<rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
    ['key' => 'staff', 'label' => 'Staff', 'href' => '/app/staff', 'roles' => ['admin'],
        'icon' => '<circle cx="9" cy="8" r="3.2"/><path d="M2.5 20c0-3.5 3-5.6 6.5-5.6s6.5 2.1 6.5 5.6"/><circle cx="18" cy="8" r="2.4"/><path d="M15.5 14.8c2.8.4 5 2.3 5 5.2"/>'],
];

$navItems = array_values(array_filter($allNavItems, function ($item) use ($me) {
    return empty($item['roles']) || in_array($me['role'], $item['roles'], true);
}));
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
<div class="app-shell">
    <aside class="app-sidebar">
        <div class="brand"><strong style="font-family: var(--font-display); font-size:1.1rem; color:#fff;">Temidove CRM</strong></div>
        <nav class="app-nav">
            <div class="group-label">Manage</div>
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e($item['href']) ?>" class="<?= $activeNav === $item['key'] ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><?= $item['icon'] ?></svg>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
            <div class="group-label">Account</div>
            <a href="/logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                Log out
            </a>
        </nav>
    </aside>

    <main class="app-main">
        <div class="app-topbar" style="margin-bottom:10px;">
            <div></div>
            <div class="app-user">
                <div class="avatar"><?= e(strtoupper(substr($me['full_name'], 0, 1))) ?></div>
                <div>
                    <div style="font-weight:700; font-size:0.9rem;"><?= e($me['full_name']) ?></div>
                    <div style="font-size:0.78rem; color:var(--text-muted);"><?= e($roleLabels[$me['role']] ?? $me['role']) ?></div>
                </div>
            </div>
        </div>
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
