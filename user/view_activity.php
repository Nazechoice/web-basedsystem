<?php

require_once __DIR__ . '/bootstrap.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $conn->prepare("
    SELECT id, title, description, category, department, created_at, status, event_date, event_time, location, capacity, allow_registration, image
    FROM activities
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    user_page_start('Activity Details', 'activities', 'Review the full details of a selected activity.');
    render_empty_state('The activity you requested could not be found.');
    echo '<div class="mt-4"><a href="activities.php" class="text-sm font-semibold text-emerald-700">Back to activities</a></div>';
    user_page_end();
    exit();
}

$feedback = '';
$feedbackType = 'success';
$userId = portal_user_id() ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'register' && (int) ($data['allow_registration'] ?? 1) === 1) {
        $registrationStmt = $conn->prepare("
            INSERT INTO activity_registrations (activity_id, user_id, status, cancelled_at)
            VALUES (?, ?, 'pending', NULL)
            ON DUPLICATE KEY UPDATE status = IF(status = 'approved', 'approved', 'pending'), cancelled_at = NULL
        ");
        $registrationStmt->bind_param('ii', $id, $userId);
        $registrationStmt->execute();
        $registrationStmt->close();

        portal_log_audit($conn, 'registration.create', 'activity', $id, 'Registered for an activity.', ['activity_title' => $data['title']]);
        $feedback = 'Registration submitted successfully. Await admin approval if required.';
    }

    if ($action === 'cancel_registration') {
        $cancelStmt = $conn->prepare("
            UPDATE activity_registrations
            SET status = 'cancelled', cancelled_at = NOW()
            WHERE activity_id = ? AND user_id = ?
        ");
        $cancelStmt->bind_param('ii', $id, $userId);
        $cancelStmt->execute();
        $cancelStmt->close();

        portal_log_audit($conn, 'registration.cancel_self', 'activity', $id, 'Cancelled an activity registration.', ['activity_title' => $data['title']]);
        $feedback = 'Your registration has been cancelled.';
    }
}

$registrationStmt = $conn->prepare("
    SELECT id, status, registered_at, approved_at
    FROM activity_registrations
    WHERE activity_id = ? AND user_id = ?
    LIMIT 1
");
$registrationStmt->bind_param('ii', $id, $userId);
$registrationStmt->execute();
$registration = $registrationStmt->get_result()->fetch_assoc();
$registrationStmt->close();

$attendanceStmt = $conn->prepare("
    SELECT marked_at
    FROM activity_attendance
    WHERE activity_id = ? AND user_id = ?
    LIMIT 1
");
$attendanceStmt->bind_param('ii', $id, $userId);
$attendanceStmt->execute();
$attendance = $attendanceStmt->get_result()->fetch_assoc();
$attendanceStmt->close();

user_page_start('Activity Details', 'activities', 'Review the full details of a selected activity and manage your event registration.');

$status = $data['status'] ?? 'upcoming';
$statusClass = 'bg-sky-100 text-sky-700';
if ($status === 'ongoing') {
    $statusClass = 'bg-amber-100 text-amber-700';
} elseif ($status === 'completed') {
    $statusClass = 'bg-emerald-100 text-emerald-700';
}
$registrationStatus = $registration['status'] ?? '';
$registrationLabel = $registrationStatus !== '' ? ucfirst($registrationStatus) : 'Not registered';
$registrationClass = 'bg-slate-100 text-slate-700';
if ($registrationStatus === 'pending') {
    $registrationClass = 'bg-amber-100 text-amber-700';
} elseif ($registrationStatus === 'approved') {
    $registrationClass = 'bg-emerald-100 text-emerald-700';
} elseif ($registrationStatus === 'cancelled') {
    $registrationClass = 'bg-rose-100 text-rose-700';
}
?>

<?php if ($feedback !== ''): ?>
    <div class="mb-6 rounded-2xl border px-4 py-3 text-sm <?= $feedbackType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' ?>">
        <?= e($feedback) ?>
    </div>
<?php endif; ?>

<section class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card overflow-hidden">
        <?php if (!empty($data['image'])): ?>
            <img src="<?= e(portal_upload_url((string) $data['image'])) ?>" alt="<?= e($data['title']) ?>" class="h-72 w-full object-cover">
        <?php endif; ?>
        <div class="p-7 lg:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="portal-badge <?= e($statusClass) ?>"><?= e(ucfirst($status)) ?></span>
                <span class="portal-badge bg-emerald-100 text-emerald-700"><?= e($data['category'] ?: 'General') ?></span>
                <?php if (!empty($data['department'])): ?>
                    <span class="portal-badge bg-slate-100 text-slate-600"><?= e($data['department']) ?></span>
                <?php endif; ?>
            </div>

            <h2 class="mt-5 text-3xl font-bold text-slate-900"><?= e($data['title']) ?></h2>
            <p class="mt-4 text-sm leading-7 text-slate-600"><?= nl2br(e($data['description'])) ?></p>

            <div class="mt-6 grid gap-3 rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600 sm:grid-cols-2">
                <div><span class="font-semibold text-slate-900">Posted:</span> <?= e(format_app_datetime($data['created_at'])) ?></div>
                <div><span class="font-semibold text-slate-900">Event Date:</span> <?= e($data['event_date'] ?: 'TBA') ?></div>
                <div><span class="font-semibold text-slate-900">Event Time:</span> <?= e($data['event_time'] ?: 'TBA') ?></div>
                <div><span class="font-semibold text-slate-900">Venue:</span> <?= e($data['location'] ?: 'TBA') ?></div>
                <div><span class="font-semibold text-slate-900">Capacity:</span> <?= e(!empty($data['capacity']) ? (string) $data['capacity'] : 'Open') ?></div>
                <div><span class="font-semibold text-slate-900">Registration:</span> <?= e($registrationLabel) ?></div>
            </div>
        </div>
    </article>

    <aside class="space-y-6">
        <article class="portal-card p-7">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Registration status</p>
            <h3 class="mt-2 text-2xl font-bold text-slate-900"><?= e($registrationLabel) ?></h3>
            <span class="mt-3 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= e($registrationClass) ?>"><?= e($registrationLabel) ?></span>

            <?php if (!empty($registration['registered_at'])): ?>
                <p class="mt-4 text-sm text-slate-500">Registered <?= e(portal_format_datetime($registration['registered_at'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($registration['approved_at'])): ?>
                <p class="mt-2 text-sm text-slate-500">Approved <?= e(portal_format_datetime($registration['approved_at'])) ?></p>
            <?php endif; ?>
            <?php if ($attendance): ?>
                <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    Attendance recorded on <?= e(portal_format_datetime($attendance['marked_at'])) ?>.
                </div>
            <?php endif; ?>

            <div class="mt-5 flex flex-wrap gap-3">
                <?php if ((int) ($data['allow_registration'] ?? 1) === 1 && ($registrationStatus === '' || $registrationStatus === 'cancelled')): ?>
                    <form method="POST">
                        <?= portal_csrf_field() ?>
                        <input type="hidden" name="action" value="register">
                        <button type="submit" class="portal-btn-primary px-5 py-3 text-sm font-semibold">Register for event</button>
                    </form>
                <?php endif; ?>
                <?php if (in_array($registrationStatus, ['pending', 'approved'], true)): ?>
                    <form method="POST" onsubmit="return confirm('Cancel your registration for this event?');">
                        <?= portal_csrf_field() ?>
                        <input type="hidden" name="action" value="cancel_registration">
                        <button type="submit" class="portal-btn-secondary px-5 py-3 text-sm font-semibold text-rose-700">Cancel registration</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>

        <article class="portal-card portal-soft-gradient p-7 text-white">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-100">Attendance</p>
            <h3 class="mt-2 text-2xl font-bold">QR check-in ready</h3>
            <p class="mt-3 text-sm leading-7 text-emerald-50/85">
                Once the admin displays the event QR code, scan it with your phone to record attendance automatically. Duplicate attendance is blocked for accuracy.
            </p>
            <?php if ($registrationStatus === ''): ?>
                <p class="mt-4 text-sm text-amber-100">Register first so your check-in can be accepted at the event venue.</p>
            <?php endif; ?>
        </article>
    </aside>
</section>

<div class="mt-6">
    <a href="activities.php" class="text-sm font-semibold text-emerald-700">Back to activities</a>
</div>

<?php user_page_end(); ?>
