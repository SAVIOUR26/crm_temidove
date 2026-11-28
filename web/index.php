<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_staff_logged_in()) {
    redirect('/app/dashboard');
}
if (is_student_logged_in()) {
    redirect('/student/dashboard');
}
redirect('/login');
