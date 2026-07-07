<?php
require_once __DIR__ . '/bootstrap.php';

function dashboard_has_column(mysqli $conn, string $table, string $column): bool
{
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    if ($safeTable === '' || $safeColumn === '') {
        return false;
    }

    $result = $conn->query("SHOW COLUMNS FROM {$safeTable} LIKE '{$safeColumn}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function dashboard_count(mysqli $conn, string $table): int
{
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if ($safeTable === '') {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM {$safeTable}");
    if (!$result instanceof mysqli_result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int) ($row['total'] ?? 0);
}

function dashboard_fetch_all($result): array
{
    if (!$result instanceof mysqli_result) {
        return [];
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    return $rows;
}

function dashboard_activity_status_class(string $status): string
{
    if ($status === 'ongoing') {
        return 'bg-amber-100 text-amber-800';
    }

    if ($status === 'completed') {
        return 'bg-emerald-100 text-emerald-800';
    }

    return 'bg-sky-100 text-sky-800';
}

function dashboard_format_event_date(?string $date, ?string $fallback = null): string
{
    $value = $date ?: $fallback;
    if (!$value) {
        return 'Date to be announced';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('D, M j, Y', $timestamp) : 'Date to be announced';
}

function dashboard_format_event_time(?string $time): string
{
    if (!$time) {
        return 'Time to be announced';
    }

    $timestamp = strtotime($time);
    return $timestamp ? date('g:i A', $timestamp) : 'Time to be announced';
}

function dashboard_file_extension(string $fileName): string
{
    $extension = strtoupper((string) pathinfo($fileName, PATHINFO_EXTENSION));
    return $extension !== '' ? $extension : 'FILE';
}

function dashboard_next_prayer(array $prayerRow): array
{
    $prayers = [
        'Fajr' => $prayerRow['fajr'] ?? '',
        'Dhuhr' => $prayerRow['dhuhr'] ?? '',
        'Asr' => $prayerRow['asr'] ?? '',
        'Maghrib' => $prayerRow['maghrib'] ?? '',
        'Isha' => $prayerRow['isha'] ?? '',
    ];

    $now = time();
    $today = date('Y-m-d');

    foreach ($prayers as $name => $timeValue) {
        if (!$timeValue) {
            continue;
        }

        $timestamp = strtotime($today . ' ' . $timeValue);
        if ($timestamp !== false && $timestamp >= $now) {
            return [
                'name' => $name,
                'time' => date('g:i A', $timestamp),
                'relative' => 'Today',
            ];
        }
    }

    foreach ($prayers as $name => $timeValue) {
        if (!$timeValue) {
            continue;
        }

        $timestamp = strtotime('+1 day ' . $timeValue);
        if ($timestamp !== false) {
            return [
                'name' => $name,
                'time' => date('g:i A', $timestamp),
                'relative' => 'Tomorrow',
            ];
        }
    }

    return [
        'name' => 'Prayer',
        'time' => 'Schedule unavailable',
        'relative' => '',
    ];
}

$userName = trim((string) ($_SESSION['user']['name'] ?? 'Member'));
$firstNameParts = preg_split('/\s+/', $userName);
$firstName = trim((string) ($firstNameParts[0] ?? 'Member'));
$hour = (int) date('G');
$greeting = 'Good evening';
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 17) {
    $greeting = 'Good afternoon';
}

$announcementBodyColumn = dashboard_has_column($conn, 'announcements', 'content') ? 'content' : 'message';
$activityHasStatus = dashboard_has_column($conn, 'activities', 'status');
$activityHasEventDate = dashboard_has_column($conn, 'activities', 'event_date');
$activityHasEventTime = dashboard_has_column($conn, 'activities', 'event_time');
$activityHasLocation = dashboard_has_column($conn, 'activities', 'location');
$activityHasImage = dashboard_has_column($conn, 'activities', 'image');

$activityFields = ['id', 'title', 'description', 'created_at'];
if ($activityHasStatus) {
    $activityFields[] = 'status';
}
if ($activityHasEventDate) {
    $activityFields[] = 'event_date';
}
if ($activityHasEventTime) {
    $activityFields[] = 'event_time';
}
if ($activityHasLocation) {
    $activityFields[] = 'location';
}
if ($activityHasImage) {
    $activityFields[] = 'image';
}

$activityOrder = [];
if ($activityHasStatus) {
    $activityOrder[] = "CASE status WHEN 'ongoing' THEN 0 WHEN 'upcoming' THEN 1 ELSE 2 END";
}
if ($activityHasEventDate) {
    $activityOrder[] = "COALESCE(event_date, DATE(created_at)) ASC";
} else {
    $activityOrder[] = "created_at DESC";
}
$activityOrder[] = "id DESC";

$activitySql = "SELECT " . implode(', ', $activityFields) . " FROM activities ORDER BY " . implode(', ', $activityOrder) . " LIMIT 10";
$activities = dashboard_fetch_all($conn->query($activitySql));
$announcements = dashboard_fetch_all($conn->query("SELECT title, {$announcementBodyColumn} AS body, created_at FROM announcements ORDER BY created_at DESC, id DESC LIMIT 10"));
$resources = dashboard_fetch_all($conn->query("SELECT title, file, uploaded_at FROM resources ORDER BY uploaded_at DESC, id DESC LIMIT 4"));
$lectures = dashboard_fetch_all($conn->query("SELECT title, content, created_at FROM lectures ORDER BY created_at DESC, id DESC LIMIT 4"));
$notifications = dashboard_fetch_all($conn->query("SELECT message, created_at FROM notifications ORDER BY created_at DESC, id DESC LIMIT 4"));
$latestPrayerResult = $conn->query("SELECT fajr, dhuhr, asr, maghrib, isha FROM prayer ORDER BY id DESC LIMIT 1");
$prayerRow = $latestPrayerResult instanceof mysqli_result ? $latestPrayerResult->fetch_assoc() : null;

$counts = [
    'lectures' => dashboard_count($conn, 'lectures'),
    'activities' => dashboard_count($conn, 'activities'),
    'announcements' => dashboard_count($conn, 'announcements'),
    'resources' => dashboard_count($conn, 'resources'),
    'notifications' => dashboard_count($conn, 'notifications'),
];

$statusCounts = [
    'upcoming' => 0,
    'ongoing' => 0,
    'completed' => 0,
];
if ($activityHasStatus) {
    $statusResult = $conn->query("SELECT status, COUNT(*) AS total FROM activities GROUP BY status");
    if ($statusResult instanceof mysqli_result) {
        while ($row = $statusResult->fetch_assoc()) {
            $status = (string) ($row['status'] ?? '');
            if (array_key_exists($status, $statusCounts)) {
                $statusCounts[$status] = (int) ($row['total'] ?? 0);
            }
        }
    }
}

$featuredActivity = $activities[0] ?? null;
$nextPrayer = $prayerRow ? dashboard_next_prayer($prayerRow) : ['name' => 'Prayer', 'time' => 'Schedule unavailable', 'relative' => ''];
$todayLabel = date('l, F j, Y');
$dashboardDescription = $greeting . ', ' . $firstName . '. Your member operations dashboard is ready for ' . $todayLabel . '.';
portal_refresh_session_user($conn);
$currentUser = portal_current_user() ?? [];
$completionFields = ['name', 'department', 'level', 'bio', 'skills', 'profile_image'];
$completionFilled = 0;
foreach ($completionFields as $field) {
    if (!empty($currentUser[$field])) {
        $completionFilled++;
    }
}
$profileCompletion = (int) round(($completionFilled / count($completionFields)) * 100);
$unreadNotifications = portal_notification_unread_count($conn, portal_user_id() ?? 0);
$notificationCenter = portal_fetch_user_notifications($conn, portal_user_id() ?? 0, 5);
$profileName = trim((string) ($currentUser['name'] ?? $userName));
$profileRegNo = trim((string) ($currentUser['reg_no'] ?? ''));
$profileDepartment = trim((string) ($currentUser['department'] ?? ''));
$profileLevel = trim((string) ($currentUser['level'] ?? ''));
$profileBio = trim((string) ($currentUser['bio'] ?? ''));
$profileSkills = trim((string) ($currentUser['skills'] ?? ''));
$profileImage = trim((string) ($currentUser['profile_image'] ?? ''));
$profileInitial = strtoupper(substr($profileName !== '' ? $profileName : 'M', 0, 1));
$profileMeta = [];
if ($profileRegNo !== '') {
    $profileMeta[] = $profileRegNo;
}
if ($profileDepartment !== '') {
    $profileMeta[] = $profileDepartment;
}
if ($profileLevel !== '') {
    $profileMeta[] = $profileLevel;
}
if ($profileSkills !== '') {
    $profileMeta[] = $profileSkills;
}

user_page_start('Dashboard', 'dashboard', $dashboardDescription);
?>

<section class="overflow-hidden portal-card border-emerald-100" data-reveal>
    <div class="grid gap-0 lg:grid-cols-[1.25fr,0.75fr]">
        <div class="portal-soft-gradient p-7 text-white sm:p-8 lg:p-10">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="max-w-3xl space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="portal-badge border-0 bg-white/15 text-white">Member Command Center</span>
                        <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($todayLabel) ?></span>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-emerald-50/85"><?= e($greeting) ?>, <?= e($firstName) ?></p>
                        <h2 class="mt-3 max-w-3xl text-3xl font-bold leading-tight sm:text-5xl">
                            MSSN Connect keeps your academic, spiritual, and community updates in one enterprise dashboard.
                        </h2>
                        <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/90 sm:text-base">
                            Track announcements, programmes, lectures, resources, prayer times, and notifications through a premium portal built for a large university chapter.
                        </p>
                    </div>
                </div>

                <div class="hidden rounded-[1.75rem] border border-white/15 bg-white/10 p-4 backdrop-blur md:block">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-emerald-100">Live status</p>
                    <p class="mt-2 text-2xl font-bold text-white">Portal online</p>
                    <p class="mt-1 text-sm text-emerald-50/80">Responsive member workspace</p>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="activities.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">Explore programmes</a>
                <a href="announcements.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">Read announcements</a>
                <a href="resources.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">Open resources</a>
                <a href="profile.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">Edit profile</a>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <article class="rounded-[1.5rem] border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-white/15 text-emerald-50"><i class="fa-solid fa-bullhorn"></i></span>
                        <div>
                            <p class="text-xs uppercase tracking-[0.22em] text-emerald-100">Announcements</p>
                            <p class="mt-1 text-2xl font-bold"><?= e($counts['announcements']) ?></p>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-emerald-50/80">Official communication log.</p>
                </article>
                <article class="rounded-[1.5rem] border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-white/15 text-emerald-50"><i class="fa-solid fa-calendar-check"></i></span>
                        <div>
                            <p class="text-xs uppercase tracking-[0.22em] text-emerald-100">Activities</p>
                            <p class="mt-1 text-2xl font-bold"><?= e($counts['activities']) ?></p>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-emerald-50/80">Programmes and event records.</p>
                </article>
                <article class="rounded-[1.5rem] border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-white/15 text-emerald-50"><i class="fa-solid fa-folder-open"></i></span>
                        <div>
                            <p class="text-xs uppercase tracking-[0.22em] text-emerald-100">Resources</p>
                            <p class="mt-1 text-2xl font-bold"><?= e($counts['resources']) ?></p>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-emerald-50/80">Files ready for study and download.</p>
                </article>
            </div>
        </div>

        <div class="bg-white p-6 sm:p-7 lg:p-8">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Today at a glance</p>
                    <h3 class="mt-2 text-2xl font-bold text-slate-950">Live member view</h3>
                </div>
                <span class="portal-badge portal-badge-gold">Active</span>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <article class="rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Clock</p>
                    <p id="dashboard-clock" class="mt-2 text-2xl font-bold text-slate-900" aria-live="polite">--:--</p>
                    <p class="mt-1 text-sm text-slate-500">Local time in Katsina.</p>
                </article>
                <article class="rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Hijri Date</p>
                    <p id="dashboard-hijri" class="mt-2 text-lg font-bold text-slate-900" aria-live="polite">Loading...</p>
                    <p class="mt-1 text-sm text-slate-500">Islamic calendar reference.</p>
                </article>
                <article class="sm:col-span-2 rounded-[1.5rem] border border-emerald-100 bg-emerald-50 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-emerald-700">Next prayer</p>
                            <p class="mt-2 text-2xl font-bold text-emerald-950"><?= e($nextPrayer['name']) ?></p>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-emerald-700"><?= e($nextPrayer['relative'] !== '' ? $nextPrayer['relative'] : 'Today') ?></span>
                    </div>
                    <p class="mt-3 text-sm text-emerald-900/80"><?= e($nextPrayer['time']) ?></p>
                </article>
                <article class="rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Unread alerts</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($unreadNotifications) ?></p>
                    <p class="mt-1 text-sm text-slate-500">Member-specific notifications.</p>
                </article>
                <article class="rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Profile completion</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($profileCompletion) ?>%</p>
                    <div class="mt-3 h-2 rounded-full bg-slate-200">
                        <div class="h-2 rounded-full bg-emerald-600" style="width: <?= e($profileCompletion) ?>%"></div>
                    </div>
                </article>
            </div>

            <div class="mt-6 rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Member snapshot</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Profile overview</p>
                    </div>
                    <span class="portal-badge"><?= e(portal_normalize_role($currentUser['role'] ?? 'user') === 'admin' ? 'Administrator' : 'Student Member') ?></span>
                </div>
                <div class="mt-4 flex items-start gap-4">
                    <div class="flex h-16 w-16 flex-shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-emerald-600 text-lg font-bold text-white shadow-soft">
                        <?php if ($profileImage !== ''): ?>
                            <img src="<?= e(portal_upload_url($profileImage)) ?>" alt="<?= e($profileName) ?>" class="h-full w-full object-cover">
                        <?php else: ?>
                            <?= e($profileInitial) ?>
                        <?php endif; ?>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-lg font-bold text-slate-950"><?= e($profileName) ?></p>
                        <p class="mt-1 text-sm text-slate-500"><?= e($profileRegNo !== '' ? $profileRegNo : 'Matric number not added') ?></p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <?php if ($profileDepartment !== ''): ?>
                                <span class="portal-badge bg-emerald-100 text-emerald-700"><?= e($profileDepartment) ?></span>
                            <?php endif; ?>
                            <?php if ($profileLevel !== ''): ?>
                                <span class="portal-badge bg-sky-100 text-sky-700"><?= e($profileLevel) ?></span>
                            <?php endif; ?>
                            <?php if ($profileSkills !== ''): ?>
                                <span class="portal-badge portal-badge-gold"><?= e($profileSkills) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="mt-4 rounded-2xl bg-white p-4">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Bio</p>
                    <p class="mt-2 text-sm leading-7 text-slate-600"><?= e($profileBio !== '' ? $profileBio : 'No bio has been added to this profile yet.') ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-6" data-reveal>
    <article class="portal-card p-5">
        <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Lectures</p>
        <p class="mt-3 text-3xl font-bold text-slate-950"><?= e($counts['lectures']) ?></p>
        <p class="mt-2 text-sm text-slate-500">Study notes and recorded talks.</p>
    </article>
    <article class="portal-card p-5">
        <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Notifications</p>
        <p class="mt-3 text-3xl font-bold text-slate-950"><?= e($counts['notifications']) ?></p>
        <p class="mt-2 text-sm text-slate-500">System-wide portal messages.</p>
    </article>
    <article class="portal-card p-5">
        <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Resources</p>
        <p class="mt-3 text-3xl font-bold text-slate-950"><?= e($counts['resources']) ?></p>
        <p class="mt-2 text-sm text-slate-500">Documents in the member library.</p>
    </article>
    <article class="portal-card p-5">
        <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Activities</p>
        <p class="mt-3 text-3xl font-bold text-slate-950"><?= e($counts['activities']) ?></p>
        <p class="mt-2 text-sm text-slate-500">Events, meetings, and programmes.</p>
    </article>
    <article class="portal-card p-5">
        <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Unread alerts</p>
        <p class="mt-3 text-3xl font-bold text-slate-950"><?= e($unreadNotifications) ?></p>
        <p class="mt-2 text-sm text-slate-500">Personal notifications waiting.</p>
    </article>
    <article class="portal-card p-5">
        <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Profile</p>
        <p class="mt-3 text-3xl font-bold text-slate-950"><?= e($profileCompletion) ?>%</p>
        <p class="mt-2 text-sm text-slate-500">Member profile completion.</p>
    </article>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[1.2fr,0.8fr]" data-reveal>
    <article class="portal-card overflow-hidden p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Upcoming Events</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-950">What is next on the MSSN calendar</h2>
            </div>
            <a href="calendar.php" class="portal-btn-secondary px-4 py-2.5 text-sm font-semibold">Open calendar</a>
        </div>

        <div class="mt-5 space-y-4">
            <?php if ($activities !== []): ?>
                <?php foreach (array_slice($activities, 0, 4) as $activity): ?>
                    <?php
                    $status = (string) ($activity['status'] ?? 'upcoming');
                    $eventSource = $activity['event_date'] ?? $activity['created_at'] ?? null;
                    $eventStamp = $eventSource ? strtotime((string) $eventSource) : false;
                    ?>
                    <article class="flex gap-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 transition hover:-translate-y-0.5 hover:shadow-soft">
                        <div class="flex h-16 w-16 flex-shrink-0 flex-col items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-soft">
                            <span class="text-[11px] font-semibold uppercase tracking-[0.2em]"><?= e($eventStamp ? date('M', $eventStamp) : 'TBD') ?></span>
                            <span class="text-2xl font-bold leading-none"><?= e($eventStamp ? date('j', $eventStamp) : '--') ?></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="portal-badge <?= e(dashboard_activity_status_class($status)) ?>"><?= e(ucfirst($status)) ?></span>
                                <span class="text-xs text-slate-500"><?= e(dashboard_format_event_time($activity['event_time'] ?? null)) ?></span>
                            </div>
                            <h3 class="mt-2 text-lg font-bold text-slate-950"><?= e($activity['title']) ?></h3>
                            <p class="mt-2 text-sm leading-7 text-slate-600"><?= e(portal_excerpt((string) ($activity['description'] ?? ''), 150)) ?></p>
                            <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                <span><i class="fa-solid fa-location-dot mr-1 text-emerald-600"></i><?= e($activity['location'] ?? 'Venue to be announced') ?></span>
                                <span><i class="fa-regular fa-calendar mr-1 text-emerald-600"></i><?= e(dashboard_format_event_date($activity['event_date'] ?? null, $activity['created_at'] ?? null)) ?></span>
                            </div>
                        </div>
                        <a href="view_activity.php?id=<?= e($activity['id']) ?>" class="portal-btn-primary self-start px-4 py-2 text-xs font-semibold">View</a>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="portal-empty">No upcoming activities have been published yet.</div>
            <?php endif; ?>
        </div>
    </article>

    <aside class="space-y-6">
        <article class="portal-card p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Quick Actions</p>
                    <h2 class="mt-2 text-2xl font-bold text-slate-950">Common tasks</h2>
                </div>
                <span class="portal-badge portal-badge-gold">Fast access</span>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                <a href="announcements.php" class="portal-btn-secondary justify-start px-4 py-3 text-sm font-semibold"><i class="fa-solid fa-bullhorn mr-3 text-emerald-600"></i>Announcements</a>
                <a href="activities.php" class="portal-btn-secondary justify-start px-4 py-3 text-sm font-semibold"><i class="fa-solid fa-calendar-check mr-3 text-emerald-600"></i>Activities</a>
                <a href="lectures.php" class="portal-btn-secondary justify-start px-4 py-3 text-sm font-semibold"><i class="fa-solid fa-book-open-reader mr-3 text-emerald-600"></i>Lectures</a>
                <a href="resources.php" class="portal-btn-secondary justify-start px-4 py-3 text-sm font-semibold"><i class="fa-solid fa-folder-open mr-3 text-emerald-600"></i>Resources</a>
                <a href="notifications.php" class="portal-btn-secondary justify-start px-4 py-3 text-sm font-semibold"><i class="fa-solid fa-bell mr-3 text-emerald-600"></i>Notifications</a>
                <a href="profile.php" class="portal-btn-secondary justify-start px-4 py-3 text-sm font-semibold"><i class="fa-solid fa-id-card mr-3 text-emerald-600"></i>Profile</a>
            </div>
        </article>

        <article class="portal-card p-6">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Prayer Schedule</p>
            <?php if ($prayerRow): ?>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <span class="text-slate-500">Fajr</span>
                        <div class="mt-1 font-bold text-slate-950"><?= e($prayerRow['fajr']) ?></div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <span class="text-slate-500">Dhuhr</span>
                        <div class="mt-1 font-bold text-slate-950"><?= e($prayerRow['dhuhr']) ?></div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <span class="text-slate-500">Asr</span>
                        <div class="mt-1 font-bold text-slate-950"><?= e($prayerRow['asr']) ?></div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <span class="text-slate-500">Maghrib</span>
                        <div class="mt-1 font-bold text-slate-950"><?= e($prayerRow['maghrib']) ?></div>
                    </div>
                    <div class="col-span-2 rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <span class="text-slate-500">Isha</span>
                        <div class="mt-1 font-bold text-slate-950"><?= e($prayerRow['isha']) ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="portal-empty mt-4">Prayer schedule has not been added yet.</div>
            <?php endif; ?>
        </article>

        <article class="portal-card p-6">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Community Pulse</p>
            <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                <div class="rounded-2xl bg-slate-50 px-3 py-4">
                    <p class="text-lg font-bold text-slate-950"><?= e($statusCounts['upcoming']) ?></p>
                    <p class="mt-1 text-[11px] uppercase tracking-wide text-slate-500">Upcoming</p>
                </div>
                <div class="rounded-2xl bg-slate-50 px-3 py-4">
                    <p class="text-lg font-bold text-slate-950"><?= e($statusCounts['ongoing']) ?></p>
                    <p class="mt-1 text-[11px] uppercase tracking-wide text-slate-500">Ongoing</p>
                </div>
                <div class="rounded-2xl bg-slate-50 px-3 py-4">
                    <p class="text-lg font-bold text-slate-950"><?= e($statusCounts['completed']) ?></p>
                    <p class="mt-1 text-[11px] uppercase tracking-wide text-slate-500">Completed</p>
                </div>
            </div>
        </article>
    </aside>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-2" data-reveal>
    <article class="portal-card p-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Announcement Stream</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-950">Latest official updates</h2>
            </div>
            <a href="announcements.php" class="text-sm font-semibold text-emerald-700">View all</a>
        </div>
        <div class="mt-5 space-y-4">
            <?php if ($announcements !== []): ?>
                <?php foreach (array_slice($announcements, 0, 4) as $announcement): ?>
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:shadow-soft">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-lg font-bold text-slate-950"><?= e($announcement['title']) ?></h3>
                            <span class="whitespace-nowrap text-xs text-slate-500"><?= e(format_app_datetime($announcement['created_at'] ?? '')) ?></span>
                        </div>
                        <p class="mt-3 text-sm leading-7 text-slate-600"><?= e(portal_excerpt((string) ($announcement['body'] ?? ''), 190)) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="portal-empty">No announcements available yet.</div>
            <?php endif; ?>
        </div>
    </article>

    <article class="portal-card p-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Notification Desk</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-950">Personal live alerts</h2>
            </div>
            <a href="notifications.php" class="text-sm font-semibold text-emerald-700">Open inbox</a>
        </div>
        <div class="mt-5 space-y-4">
            <?php if ($notificationCenter !== []): ?>
                <?php foreach ($notificationCenter as $notification): ?>
                    <?php $isUnread = (int) ($notification['is_read'] ?? 0) === 0; ?>
                    <article class="rounded-2xl border p-4 <?= $isUnread ? 'border-emerald-200 bg-emerald-50/70' : 'border-slate-200 bg-white' ?>">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="font-semibold text-slate-950"><?= e($notification['title']) ?></h3>
                            <span class="portal-badge <?= $isUnread ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>"><?= e($isUnread ? 'Unread' : 'Read') ?></span>
                        </div>
                        <p class="mt-2 text-sm leading-7 text-slate-600"><?= e($notification['message_excerpt'] ?? portal_excerpt((string) ($notification['message'] ?? ''), 120)) ?></p>
                        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                            <span><?= e($notification['created_label'] ?? format_app_datetime($notification['created_at'] ?? '')) ?></span>
                            <?php if (!empty($notification['type'])): ?>
                                <span class="portal-badge portal-badge-gold"><?= e($notification['type']) ?></span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="portal-empty">No notifications are available yet.</div>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-2" data-reveal>
    <article class="portal-card p-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Knowledge Center</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-950">Resources ready for download</h2>
            </div>
            <a href="resources.php" class="text-sm font-semibold text-emerald-700">Open library</a>
        </div>
        <div class="mt-5 space-y-3">
            <?php if ($resources !== []): ?>
                <?php foreach ($resources as $resource): ?>
                    <?php $extension = dashboard_file_extension((string) $resource['file']); ?>
                    <article class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="portal-badge portal-badge-gold"><?= e($extension) ?></span>
                                <h3 class="font-bold text-slate-950"><?= e($resource['title']) ?></h3>
                            </div>
                            <p class="mt-2 text-sm text-slate-500"><?= e(format_app_datetime($resource['uploaded_at'] ?? '')) ?></p>
                        </div>
                        <a href="<?= e(portal_upload_url((string) $resource['file'])) ?>" download class="portal-btn-primary px-4 py-2.5 text-sm font-semibold">Download</a>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="portal-empty">No resources available yet.</div>
            <?php endif; ?>
        </div>
    </article>

    <article class="portal-card p-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Lecture Highlights</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-950">Recent teaching notes</h2>
            </div>
            <a href="lectures.php" class="text-sm font-semibold text-emerald-700">View all</a>
        </div>
        <div class="mt-5 space-y-4">
            <?php if ($lectures !== []): ?>
                <?php foreach ($lectures as $lecture): ?>
                    <article class="rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <h3 class="text-lg font-bold text-slate-950"><?= e($lecture['title']) ?></h3>
                            <span class="text-xs text-slate-500"><?= e(format_app_datetime($lecture['created_at'] ?? '')) ?></span>
                        </div>
                        <p class="mt-3 text-sm leading-7 text-slate-600"><?= e(portal_excerpt((string) ($lecture['content'] ?? ''), 220)) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="portal-empty">No lecture highlights available yet.</div>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="mt-6 portal-card portal-soft-gradient overflow-hidden p-6 text-white" data-reveal>
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-100">Need to move faster?</p>
            <h2 class="mt-2 text-2xl font-bold sm:text-3xl">Use global search to jump to members, events, documents, or announcements.</h2>
            <p class="mt-3 text-sm leading-7 text-emerald-50/85">
                The portal already supports a full search surface, so you can find what you need without leaving the dashboard flow.
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="<?= e(portal_site_path('search.php')) ?>" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">Open search</a>
            <a href="profile.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">Update profile</a>
            <a href="notifications.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">View alerts</a>
        </div>
    </div>
</section>

<script>
(function () {
    const clock = document.getElementById('dashboard-clock');
    const hijri = document.getElementById('dashboard-hijri');

    function updateClock() {
        if (!clock) {
            return;
        }

        const now = new Date();
        clock.textContent = now.toLocaleTimeString([], {
            hour: 'numeric',
            minute: '2-digit',
            second: '2-digit',
        });
    }

    function updateHijri() {
        if (!hijri) {
            return;
        }

        try {
            const formatter = new Intl.DateTimeFormat('en-NG-u-ca-islamic', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            });
            hijri.textContent = formatter.format(new Date()) + ' AH';
        } catch (error) {
            hijri.textContent = new Date().toLocaleDateString();
        }
    }

    updateClock();
    updateHijri();
    window.setInterval(updateClock, 1000);
})();
</script>

<?php user_page_end(); ?>
