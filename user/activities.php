<?php

require_once __DIR__ . '/bootstrap.php';

$q = get_search_query();
$page = get_page_number();
$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
$categoryFilter = trim((string) ($_GET['category'] ?? 'all'));
$departmentFilter = trim((string) ($_GET['department'] ?? 'all'));
$dateFilter = trim((string) ($_GET['date'] ?? 'all'));
$allowedStatus = ['all', 'upcoming', 'ongoing', 'completed'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = 'all';
}

$perPage = 8;
$offset = ($page - 1) * $perPage;

$whereParts = [];
$params = [];
$types = '';
if ($q !== '') {
    $whereParts[] = "(a.title LIKE ? OR a.description LIKE ? OR a.location LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($statusFilter !== 'all') {
    $whereParts[] = 'a.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}
if ($categoryFilter !== '' && $categoryFilter !== 'all') {
    $whereParts[] = 'a.category = ?';
    $params[] = $categoryFilter;
    $types .= 's';
}
if ($departmentFilter !== '' && $departmentFilter !== 'all') {
    $whereParts[] = 'a.department = ?';
    $params[] = $departmentFilter;
    $types .= 's';
}
if ($dateFilter === 'upcoming') {
    $whereParts[] = 'COALESCE(a.event_date, DATE(a.created_at)) >= CURDATE()';
} elseif ($dateFilter === 'recent') {
    $whereParts[] = 'a.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
}
$where = count($whereParts) > 0 ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$countSql = "SELECT COUNT(*) AS total FROM activities a {$where}";
$countStmt = $conn->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalItems = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$listSql = "
    SELECT
        a.id,
        a.title,
        a.description,
        a.category,
        a.department,
        a.created_at,
        a.status,
        a.event_date,
        a.event_time,
        a.location,
        a.allow_registration,
        a.image,
        ar.status AS registration_status
    FROM activities a
    LEFT JOIN activity_registrations ar ON ar.activity_id = a.id AND ar.user_id = ?
    {$where}
    ORDER BY COALESCE(a.event_date, DATE(a.created_at)) DESC, a.id DESC
    LIMIT ? OFFSET ?
";
$listStmt = $conn->prepare($listSql);
$userId = portal_user_id() ?? 0;
if ($types !== '') {
    $typesWithPaging = 'i' . $types . 'ii';
    $paramsWithPaging = array_merge([$userId], $params, [$perPage, $offset]);
    $listStmt->bind_param($typesWithPaging, ...$paramsWithPaging);
} else {
    $listStmt->bind_param('iii', $userId, $perPage, $offset);
}
$listStmt->execute();
$activities = $listStmt->get_result();

$myRegistrationsStmt = $conn->prepare("
    SELECT a.id, a.title, a.event_date, a.event_time, a.location, ar.status, ar.registered_at
    FROM activity_registrations ar
    INNER JOIN activities a ON a.id = ar.activity_id
    WHERE ar.user_id = ? AND ar.status IN ('pending', 'approved')
    ORDER BY COALESCE(a.event_date, DATE(a.created_at)) ASC, ar.registered_at DESC
    LIMIT 5
");
$myRegistrationsStmt->bind_param('i', $userId);
$myRegistrationsStmt->execute();
$myRegistrations = $myRegistrationsStmt->get_result();

$categories = portal_fetch_all($conn->query("SELECT DISTINCT category FROM activities WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC"));
$departments = portal_fetch_all($conn->query("SELECT DISTINCT department FROM activities WHERE department IS NOT NULL AND department <> '' ORDER BY department ASC"));

$summaryCounts = ['upcoming' => 0, 'ongoing' => 0, 'completed' => 0];
$statusResult = $conn->query("SELECT status, COUNT(*) AS total FROM activities GROUP BY status");
if ($statusResult instanceof mysqli_result) {
    while ($row = $statusResult->fetch_assoc()) {
        $status = (string) ($row['status'] ?? '');
        if (array_key_exists($status, $summaryCounts)) {
            $summaryCounts[$status] = (int) ($row['total'] ?? 0);
        }
    }
}

$featuredActivity = null;
if ($activities instanceof mysqli_result) {
    $featuredActivity = $activities->fetch_assoc();
    if ($featuredActivity) {
        $activities->data_seek(0);
    }
}

user_page_start('Activities', 'activities', 'All society activities in one place, with event registration, advanced filters, and your personal event register.');
?>
<section class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card overflow-hidden border-emerald-100">
        <div class="portal-soft-gradient p-7 text-white">
            <div class="flex flex-wrap items-center gap-3">
                <span class="portal-badge border-0 bg-white/15 text-white">Event Hub</span>
                <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($totalItems) ?> listed</span>
            </div>
            <h2 class="mt-5 max-w-3xl text-3xl font-bold leading-tight sm:text-4xl">Discover programs, track event dates, and register early without leaving the portal.</h2>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
                Activities are presented with clear filters, registration states, and the most important event details up front so members can move quickly.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="calendar.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">Open calendar</a>
                <a href="announcements.php" class="portal-btn-secondary border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white">See announcements</a>
            </div>
        </div>

        <div class="grid gap-4 p-7 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Upcoming</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($summaryCounts['upcoming']) ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Ongoing</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($summaryCounts['ongoing']) ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Completed</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($summaryCounts['completed']) ?></p>
            </div>
        </div>
    </article>

    <article class="portal-card p-7">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">My Registrations</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900">Upcoming commitments</h2>
        <div class="mt-5 space-y-3">
            <?php if ($myRegistrations && $myRegistrations->num_rows > 0): ?>
                <?php while ($registration = $myRegistrations->fetch_assoc()): ?>
                    <a href="view_activity.php?id=<?= e((int) $registration['id']) ?>" class="block rounded-2xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:bg-emerald-50/60">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900"><?= e($registration['title']) ?></p>
                                <p class="mt-1 text-xs text-slate-500"><?= e($registration['event_date'] ?: 'TBA') ?><?= !empty($registration['event_time']) ? ' &middot; ' . e($registration['event_time']) : '' ?></p>
                            </div>
                            <span class="portal-badge <?= ($registration['status'] ?? '') === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>"><?= e(ucfirst((string) $registration['status'])) ?></span>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="portal-empty">You have not registered for any activity yet.</div>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="mt-6 portal-card p-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Filters</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">Refine activity results</h2>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php foreach ([
                'all' => 'All',
                'upcoming' => 'Upcoming',
                'ongoing' => 'Ongoing',
                'completed' => 'Completed',
            ] as $key => $label): ?>
                <a href="?<?= e(http_build_query(array_filter([
                    'q' => $q,
                    'status' => $key,
                    'category' => $categoryFilter,
                    'department' => $departmentFilter,
                    'date' => $dateFilter,
                ], static fn ($value) => $value !== '' && $value !== 'all'))) ?>" class="portal-badge border <?= $statusFilter === $key ? 'border-emerald-500 bg-emerald-600 text-white' : 'border-slate-200 bg-white text-slate-600' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="GET" class="mt-6 grid gap-4 xl:grid-cols-5">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search title, description, venue" class="portal-input xl:col-span-2">
        <select name="status" class="portal-select">
            <option value="all">All statuses</option>
            <?php foreach (['upcoming', 'ongoing', 'completed'] as $status): ?>
                <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category" class="portal-select">
            <option value="all">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= e($category['category']) ?>" <?= $categoryFilter === ($category['category'] ?? '') ? 'selected' : '' ?>><?= e($category['category']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="department" class="portal-select">
            <option value="all">All departments</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= e($department['department']) ?>" <?= $departmentFilter === ($department['department'] ?? '') ? 'selected' : '' ?>><?= e($department['department']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="date" class="portal-select xl:col-span-2">
            <option value="all">All dates</option>
            <option value="upcoming" <?= $dateFilter === 'upcoming' ? 'selected' : '' ?>>Upcoming events</option>
            <option value="recent" <?= $dateFilter === 'recent' ? 'selected' : '' ?>>Recently posted</option>
        </select>
        <div class="flex flex-wrap gap-3 xl:col-span-5">
            <button class="portal-btn-primary px-5 py-3 text-sm font-semibold">Apply filters</button>
            <a href="activities.php" class="portal-btn-secondary px-5 py-3 text-sm font-semibold">Reset</a>
        </div>
    </form>
</section>

<section class="mt-6 grid gap-4">
    <?php while ($a = $activities->fetch_assoc()): ?>
        <?php
        $status = $a['status'] ?? 'upcoming';
        $statusClass = 'bg-sky-100 text-sky-700';
        if ($status === 'ongoing') {
            $statusClass = 'bg-amber-100 text-amber-700';
        } elseif ($status === 'completed') {
            $statusClass = 'bg-emerald-100 text-emerald-700';
        }
        $registrationStatus = $a['registration_status'] ?? '';
        ?>
        <article class="portal-card overflow-hidden transition hover:-translate-y-0.5 hover:shadow-[0_28px_80px_rgba(15,23,42,0.1)]">
            <div class="grid gap-0 lg:grid-cols-[0.95fr,1.05fr]">
                <div class="relative min-h-[18rem] bg-slate-100">
                    <?php if (!empty($a['image'])): ?>
                        <img src="<?= e(portal_upload_url((string) $a['image'])) ?>" alt="<?= e($a['title']) ?>" class="h-full w-full object-cover">
                    <?php else: ?>
                        <div class="flex h-full items-center justify-center bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 p-8 text-white">
                            <div class="max-w-sm">
                                <span class="portal-badge border-0 bg-white/15 text-white">Program Highlight</span>
                                <h3 class="mt-4 text-3xl font-bold leading-tight"><?= e($a['title']) ?></h3>
                                <p class="mt-3 text-sm leading-7 text-emerald-50/85"><?= e(portal_excerpt((string) ($a['description'] ?? ''), 120)) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="p-6 lg:p-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="portal-badge <?= e($statusClass) ?>"><?= e(ucfirst($status)) ?></span>
                        <span class="portal-badge bg-emerald-100 text-emerald-700"><?= e($a['category'] ?: 'General') ?></span>
                        <?php if (!empty($registrationStatus) && $registrationStatus !== 'cancelled'): ?>
                            <span class="portal-badge <?= $registrationStatus === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                                <?= e(ucfirst($registrationStatus)) ?> registration
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="mt-4 text-2xl font-bold text-slate-900"><?= e($a['title']) ?></h3>
                    <p class="mt-4 text-sm leading-7 text-slate-600"><?= nl2br(e($a['description'])) ?></p>

                    <div class="mt-6 grid gap-3 rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600 sm:grid-cols-2">
                        <div><span class="font-semibold text-slate-900">Posted:</span> <?= e(format_app_datetime($a['created_at'])) ?></div>
                        <div><span class="font-semibold text-slate-900">Event date:</span> <?= e($a['event_date'] ?: 'TBA') ?></div>
                        <div><span class="font-semibold text-slate-900">Time:</span> <?= e($a['event_time'] ?: 'TBA') ?></div>
                        <div><span class="font-semibold text-slate-900">Venue:</span> <?= e($a['location'] ?: 'TBA') ?></div>
                        <div><span class="font-semibold text-slate-900">Department:</span> <?= e($a['department'] ?: 'Open') ?></div>
                        <div><span class="font-semibold text-slate-900">Registration:</span> <?= e($registrationStatus !== '' ? ucfirst($registrationStatus) : 'Not registered') ?></div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="view_activity.php?id=<?= e((int) $a['id']) ?>" class="portal-btn-primary px-5 py-3 text-sm font-semibold">View details</a>
                        <span class="text-xs uppercase tracking-[0.22em] text-slate-400">Availability updates in real time</span>
                    </div>
                </div>
            </div>
        </article>
    <?php endwhile; ?>
    <?php if ($activities->num_rows === 0): ?>
        <div class="portal-empty">No activities match your search.</div>
    <?php endif; ?>
</section>

<?php render_pagination($page, $totalPages, ['q' => $q, 'status' => $statusFilter, 'category' => $categoryFilter, 'department' => $departmentFilter, 'date' => $dateFilter]); ?>
<?php user_page_end(); ?>
