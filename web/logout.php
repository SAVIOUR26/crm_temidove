<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$wasStudent = is_student_logged_in();
auth_logout();
redirect($wasStudent ? '/student/login' : '/login');
