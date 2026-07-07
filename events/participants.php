<?php

require_once __DIR__ . '/../includes/admin_bootstrap.php';

$activityId = isset($_GET['activity_id']) ? (int) $_GET['activity_id'] : 0;
$activityStmt = $conn->prepare("
    SELECT id, title, category, department, status, event_date, event_time, location, qr_token
    FROM activities
    WHERE id = ?
    LIMIT 1
");
$activityStmt->bind_param('i', $activityId);
$activityStmt->execute();
$activity = $activityStmt->get_result()->fetch_assoc();
$activityStmt->close();

if (!$activity) {
    admin_page_start('Participants', 'activities', 'Activity not found.');
    echo '<div class="rounded-[2rem] bg-white p-8 text-center text-sm text-slate-500 shadow-sm ring-1 ring-emerald-100">The selected activity could not be found.</div>';
    admin_page_end();
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $registrationId = (int) ($_POST['registration_id'] ?? 0);

    if ($registrationId > 0 && in_array($action, ['approve', 'cancel'], true)) {
        if ($action === 'approve') {
            $stmt = $conn->prepare("
                UPDATE activity_registrations
                SET status = 'approved', approved_at = NOW(), approved_by = ?, cancelled_at = NULL
                WHERE id = ? AND activity_id = ?
            ");
            $adminId = portal_user_id();
            $stmt->bind_param('iii', $adminId, $registrationId, $activityId);
            $stmt->execute();
            $stmt->close();

            portal_log_audit($conn, 'registration.approve', 'activity_registration', $registrationId, 'Approved an event registration.', ['activity_id' => $activityId]);
        } else {
            $stmt = $conn->prepare("
                UPDATE activity_registrations
                SET status = 'cancelled', cancelled_at = NOW()
                WHERE id = ? AND activity_id = ?
            ");
            $stmt->bind_param('ii', $registrationId, $activityId);
            $stmt->execute();
            $stmt->close();

            portal_log_audit($conn, 'registration.cancel', 'activity_registration', $registrationId, 'Cancelled an event registration.', ['activity_id' => $activityId]);
        }
    }
}

if (isset($_GET['export']) && in_array($_GET['export'], ['participants', 'attendance'], true)) {
    $mode = (string) $_GET['export'];
    $filename = ($mode === 'attendance' ? 'attendance' : 'participants') . '_activity_' . $activityId . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');
    if ($mode === 'attendance') {
        fputcsv($output, ['Name', 'Reg No', 'Department', 'Level', 'Attendance Time']);
    } else {
        fputcsv($output, ['Name', 'Reg No', 'Department', 'Level', 'Status', 'Registered At', 'Approved At', 'Attendance Time']);
    }

    $exportQuery = "
        SELECT
            u.name,
            u.reg_no,
            u.department,
            u.level,
            ar.status,
            ar.registered_at,
            ar.approved_at,
            att.marked_at
        FROM activity_registrations ar
        INNER JOIN users u ON u.id = ar.user_id
        LEFT JOIN activity_attendance att ON att.registration_id = ar.id
        WHERE ar.activity_id = ?
    ";
    if ($mode === 'attendance') {
        $exportQuery .= " AND att.id IS NOT NULL";
    }
    $exportQuery .= " ORDER BY u.name ASC";

    $exportStmt = $conn->prepare($exportQuery);
    $exportStmt->bind_param('i', $activityId);
    $exportStmt->execute();
    $exportRows = $exportStmt->get_result();
    while ($row = $exportRows->fetch_assoc()) {
        if ($mode === 'attendance') {
            fputcsv($output, [
                $row['name'],
                $row['reg_no'],
                $row['department'],
                $row['level'],
                $row['marked_at'],
            ]);
        } else {
            fputcsv($output, [
                $row['name'],
                $row['reg_no'],
                $row['department'],
                $row['level'],
                $row['status'],
                $row['registered_at'],
                $row['approved_at'],
                $row['marked_at'],
            ]);
        }
    }
    fclose($output);
    exit();
}

$participants = portal_fetch_all($conn->query("
    SELECT
        ar.id,
        ar.status,
        ar.registered_at,
        ar.approved_at,
        u.name,
        u.reg_no,
        u.department,
        u.level,
        att.marked_at
    FROM activity_registrations ar
    INNER JOIN users u ON u.id = ar.user_id
    LEFT JOIN activity_attendance att ON att.registration_id = ar.id
    WHERE ar.activity_id = {$activityId}
    ORDER BY ar.registered_at DESC, ar.id DESC
"));

$summary = ['pending' => 0, 'approved' => 0, 'cancelled' => 0, 'attendance' => 0];
foreach ($participants as $participant) {
    $status = (string) ($participant['status'] ?? 'pending');
    if (array_key_exists($status, $summary)) {
        $summary[$status]++;
    }
    if (!empty($participant['marked_at'])) {
        $summary['attendance']++;
    }
}

$checkInUrl = portal_absolute_url('attendance/checkin.php?token=' . urlencode((string) $activity['qr_token']));

admin_page_start('Participants', 'activities', 'Approve event registrations, review attendance, and export participant reports.');
?>
<section class="grid gap-6 xl:grid-cols-[0.75fr,1.25fr]">
    <article class="rounded-[2rem] bg-white p-6 shadow-sm ring-1 ring-emerald-100">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Event Overview</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900"><?= e($activity['title']) ?></h2>
        <div class="mt-4 grid gap-3 text-sm text-slate-600">
            <div class="rounded-2xl bg-slate-50 p-4"><span class="block text-xs uppercase tracking-wide text-slate-400">Category</span><span class="mt-1 block font-semibold text-slate-900"><?= e($activity['category'] ?: 'General') ?></span></div>
            <div class="rounded-2xl bg-slate-50 p-4"><span class="block text-xs uppercase tracking-wide text-slate-400">Department</span><span class="mt-1 block font-semibold text-slate-900"><?= e($activity['department'] ?: 'Open') ?></span></div>
            <div class="rounded-2xl bg-slate-50 p-4"><span class="block text-xs uppercase tracking-wide text-slate-400">Schedule</span><span class="mt-1 block font-semibold text-slate-900"><?= e($activity['event_date'] ?: 'TBA') ?><?= !empty($activity['event_time']) ? ' • ' . e($activity['event_time']) : '' ?></span></div>
            <div class="rounded-2xl bg-slate-50 p-4"><span class="block text-xs uppercase tracking-wide text-slate-400">Venue</span><span class="mt-1 block font-semibold text-slate-900"><?= e($activity['location'] ?: 'TBA') ?></span></div>
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-emerald-50 p-4">
                <p class="text-xs uppercase tracking-wide text-emerald-700">Pending</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($summary['pending']) ?></p>
            </div>
            <div class="rounded-2xl bg-emerald-50 p-4">
                <p class="text-xs uppercase tracking-wide text-emerald-700">Approved</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($summary['approved']) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-wide text-slate-500">Attendance</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($summary['attendance']) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-wide text-slate-500">Cancelled</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($summary['cancelled']) ?></p>
            </div>
        </div>
        <div class="mt-5 rounded-[1.75rem] border border-emerald-200 bg-emerald-50 p-4">
            <img src="../attendance/qr.php?activity_id=<?= e($activityId) ?>" alt="Attendance QR code" class="mx-auto w-full max-w-xs rounded-2xl bg-white p-4">
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-emerald-700">Check-in URL</p>
            <p class="mt-2 break-all text-sm text-slate-700"><?= e($checkInUrl) ?></p>
        </div>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="?activity_id=<?= e($activityId) ?>&export=participants" class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Export Participants</a>
            <a href="?activity_id=<?= e($activityId) ?>&export=attendance" class="rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700">Export Attendance</a>
        </div>
    </article>

    <article class="rounded-[2rem] bg-white p-6 shadow-sm ring-1 ring-emerald-100">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Participant Register</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900">Registrations and attendance</h2>
            </div>
            <a href="../admin/activities.php" class="text-sm font-semibold text-emerald-700">Back to activities</a>
        </div>
        <div class="mt-5 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-slate-500">
                        <th class="px-3 py-3 font-semibold">Member</th>
                        <th class="px-3 py-3 font-semibold">Status</th>
                        <th class="px-3 py-3 font-semibold">Registered</th>
                        <th class="px-3 py-3 font-semibold">Attendance</th>
                        <th class="px-3 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($participants !== []): ?>
                        <?php foreach ($participants as $participant): ?>
                            <?php
                            $status = (string) ($participant['status'] ?? 'pending');
                            $statusClass = 'bg-amber-100 text-amber-700';
                            if ($status === 'approved') {
                                $statusClass = 'bg-emerald-100 text-emerald-700';
                            } elseif ($status === 'cancelled') {
                                $statusClass = 'bg-rose-100 text-rose-700';
                            }
                            ?>
                            <tr class="border-b border-slate-100 align-top">
                                <td class="px-3 py-3">
                                    <div class="font-semibold text-slate-900"><?= e($participant['name']) ?></div>
                                    <div class="text-xs text-slate-500"><?= e($participant['reg_no']) ?></div>
                                    <div class="text-xs text-slate-400"><?= e($participant['department'] ?: 'Department not set') ?><?= !empty($participant['level']) ? ' • ' . e($participant['level']) : '' ?></div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= e($statusClass) ?>"><?= e(ucfirst($status)) ?></span>
                                </td>
                                <td class="px-3 py-3 text-slate-600">
                                    <div><?= e(portal_format_datetime($participant['registered_at'])) ?></div>
                                    <?php if (!empty($participant['approved_at'])): ?>
                                        <div class="mt-1 text-xs text-slate-400">Approved <?= e(portal_format_datetime($participant['approved_at'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 text-slate-600">
                                    <?= !empty($participant['marked_at']) ? e(portal_format_datetime($participant['marked_at'])) : 'Not checked in' ?>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <?php if ($status !== 'approved'): ?>
                                            <form method="POST">
                                                <?= portal_csrf_field() ?>
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="registration_id" value="<?= e((int) $participant['id']) ?>">
                                                <button type="submit" class="rounded-full bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Approve</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($status !== 'cancelled'): ?>
                                            <form method="POST">
                                                <?= portal_csrf_field() ?>
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="registration_id" value="<?= e((int) $participant['id']) ?>">
                                                <button type="submit" class="rounded-full bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-slate-500">No members have registered for this activity yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<?php admin_page_end(); ?>
