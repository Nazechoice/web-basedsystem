<?php

require_once __DIR__ . '/../includes/ui.php';

$token = trim((string) ($_GET['token'] ?? ''));
if ($token === '') {
    http_response_code(400);
    exit('Missing attendance token.');
}

if (!portal_current_user()) {
    header('Location: ../auth/login.php?redirect=' . urlencode('../attendance/checkin.php?token=' . $token));
    exit();
}

$stmt = $conn->prepare("
    SELECT id, title, event_date, event_time, location
    FROM activities
    WHERE qr_token = ?
    LIMIT 1
");
$stmt->bind_param('s', $token);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$activity) {
    http_response_code(404);
    exit('This attendance link is invalid or no longer active.');
}

$userId = portal_user_id() ?? 0;
$registrationStmt = $conn->prepare("
    SELECT id, status
    FROM activity_registrations
    WHERE activity_id = ? AND user_id = ?
    LIMIT 1
");
$registrationStmt->bind_param('ii', $activity['id'], $userId);
$registrationStmt->execute();
$registration = $registrationStmt->get_result()->fetch_assoc();
$registrationStmt->close();

$message = '';
$type = 'success';

if (!$registration || ($registration['status'] ?? '') === 'cancelled') {
    $message = 'You must register for this event before attendance can be recorded.';
    $type = 'error';
} else {
    $attendanceStmt = $conn->prepare("
        SELECT id, marked_at
        FROM activity_attendance
        WHERE activity_id = ? AND user_id = ?
        LIMIT 1
    ");
    $attendanceStmt->bind_param('ii', $activity['id'], $userId);
    $attendanceStmt->execute();
    $attendance = $attendanceStmt->get_result()->fetch_assoc();
    $attendanceStmt->close();

    if ($attendance) {
        $message = 'Attendance was already recorded for you on ' . portal_format_datetime($attendance['marked_at']) . '.';
        $type = 'info';
    } else {
        $insertStmt = $conn->prepare("
            INSERT INTO activity_attendance (activity_id, user_id, registration_id, source, marked_by)
            VALUES (?, ?, ?, 'qr', NULL)
        ");
        $registrationId = (int) ($registration['id'] ?? 0);
        $insertStmt->bind_param('iii', $activity['id'], $userId, $registrationId);
        $insertStmt->execute();
        $insertStmt->close();

        portal_log_audit($conn, 'attendance.checkin', 'activity', (int) $activity['id'], 'Attendance captured through QR check-in.', [
            'activity_title' => $activity['title'],
            'registration_id' => $registrationId,
        ]);
        $message = 'Attendance recorded successfully. Your presence has been logged for this event.';
    }
}

portal_render_document_start(
    'Attendance Check-In | MSSN Connect',
    'min-h-full bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100',
    'QR attendance check-in for MSSN Connect',
    'attendance'
);
?>
<main class="relative min-h-screen overflow-hidden px-4 py-8 sm:px-6 lg:px-8">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,_rgba(16,185,129,0.16),_transparent_28%),radial-gradient(circle_at_bottom_right,_rgba(212,175,55,0.14),_transparent_26%)]"></div>
    <div class="mx-auto max-w-3xl">
        <div class="portal-card overflow-hidden">
            <div class="portal-hero-graphic p-6 text-white sm:p-8">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-100">Attendance Check-In</p>
                <h1 class="mt-3 text-3xl font-bold sm:text-4xl"><?= e($activity['title']) ?></h1>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-emerald-50/85">Secure QR attendance tracking for MSSN events at Al-Qalam University Katsina.</p>
            </div>
            <div class="grid gap-6 p-6 sm:p-8">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <span class="block text-xs uppercase tracking-wide text-slate-400">Date</span>
                        <span class="mt-1 block font-semibold text-slate-950 dark:text-white"><?= e($activity['event_date'] ?: 'TBA') ?></span>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <span class="block text-xs uppercase tracking-wide text-slate-400">Time</span>
                        <span class="mt-1 block font-semibold text-slate-950 dark:text-white"><?= e($activity['event_time'] ?: 'TBA') ?></span>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <span class="block text-xs uppercase tracking-wide text-slate-400">Venue</span>
                        <span class="mt-1 block font-semibold text-slate-950 dark:text-white"><?= e($activity['location'] ?: 'TBA') ?></span>
                    </div>
                </div>

                <div class="rounded-[1.5rem] border px-5 py-4 text-sm <?= $type === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-200' : ($type === 'info' ? 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-200' : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200') ?>">
                    <?= e($message) ?>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="../user/view_activity.php?id=<?= e((int) $activity['id']) ?>" class="portal-btn-primary px-5 py-3 text-sm font-semibold">Open activity page</a>
                    <a href="../user/dashboard.php" class="portal-btn-secondary px-5 py-3 text-sm font-semibold">Back to dashboard</a>
                </div>
            </div>
        </div>
    </div>
</main>
<?php portal_render_document_end(); ?>
