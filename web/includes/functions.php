<?php
/**
 * Shared utility functions.
 */

require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function format_ugx($amount): string
{
    return 'UGX ' . number_format((float) $amount, 0);
}

function format_date(?string $datetime, string $format = 'd M Y'): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '';
}

/** Simple redirect-back-with-error helper for form handlers. */
function fail(string $redirectTo, string $message): never
{
    flash_set('error', $message);
    redirect($redirectTo);
}

function log_activity(?int $staffId, string $action): void
{
    $stmt = db()->prepare('INSERT INTO activity_log (staff_id, action) VALUES (?, ?)');
    $stmt->execute([$staffId, $action]);
}

function recent_activity(int $limit = 8): array
{
    $stmt = db()->prepare(
        "SELECT al.*, s.full_name AS staff_name
         FROM activity_log al
         LEFT JOIN staff s ON s.id = al.staff_id
         ORDER BY al.created_at DESC
         LIMIT " . (int) $limit
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * True payment status accounting for the passage of time - 'overdue' is
 * derived, never stored, so a row doesn't need a background job to
 * "become" overdue. Mirrors the Flutter app's PaymentDao.effectiveStatus.
 */
function payment_effective_status(array $payment): string
{
    if ($payment['status'] === 'paid') {
        return 'paid';
    }
    if ((float) $payment['paid_amount'] > 0 && (float) $payment['paid_amount'] < (float) $payment['expected_amount']) {
        return 'partial';
    }
    if (strtotime($payment['due_date']) < strtotime('today')) {
        return 'overdue';
    }
    return 'pending';
}

/**
 * Generates the payment schedule for a fresh enrollment: one row per
 * month of the batch's duration, due on the same day-of-month as the
 * cycle start (clamped to the last valid day of a shorter month - e.g.
 * a 31st cycle start due in February lands on the 28th/29th, not
 * overflowed into March). Mirrors
 * PaymentDao.generateScheduleForEnrollment in the Flutter app.
 */
function generate_payment_schedule(
    int $enrollmentId,
    string $cycleStart,
    int $durationMonths,
    float $monthlyFee,
    ?float $feeOverride = null
): void {
    $amount = $feeOverride ?? $monthlyFee;
    [$year, $month, $day] = array_map('intval', explode('-', $cycleStart));

    $stmt = db()->prepare(
        'INSERT INTO payments (enrollment_id, due_date, expected_amount) VALUES (?, ?, ?)'
    );

    for ($i = 0; $i < $durationMonths; $i++) {
        $targetMonthIndex = $month - 1 + $i;
        $targetYear = $year + intdiv($targetMonthIndex, 12);
        $targetMonth = ($targetMonthIndex % 12) + 1;
        $lastDayOfMonth = (int) date('t', mktime(0, 0, 0, $targetMonth, 1, $targetYear));
        $dueDay = min($day, $lastDayOfMonth);
        $dueDate = sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $dueDay);

        $stmt->execute([$enrollmentId, $dueDate, $amount]);
    }
}
