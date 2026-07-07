<?php

require_once __DIR__ . '/../includes/ui.php';

$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? 'all'));
$allowed = ['all', 'upcoming', 'ongoing', 'completed'];
if (!in_array($status, $allowed, true)) {
    $status = 'all';
}

$whereParts = [];
$params = [];
$types = '';
if ($q !== '') {
    $whereParts[] = '(title LIKE ? OR description LIKE ? OR location LIKE ?)';
    $like = '%' . $q . '%';
    $params = array_merge($params, [$like, $like, $like]);
    $types .= 'sss';
}
if ($status !== 'all') {
    $whereParts[] = 'status = ?';
    $params[] = $status;
    $types .= 's';
}
$where = $whereParts !== [] ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$countSql = "SELECT COUNT(*) AS total FROM activities {$where}";
$countStmt = $conn->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);

$stmt = $conn->prepare("
    SELECT id, title, description, status, event_date, event_time, location, category, image
    FROM activities
    {$where}
    ORDER BY COALESCE(event_date, DATE(created_at)) DESC, id DESC
    LIMIT 30
");
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$activities = $stmt->get_result();

portal_render_public_page_start(
    'Activities',
    'Upcoming MSSN programmes, lectures, and chapter events.',
    'events'
);
?>
<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="portal-card p-6 sm:p-8">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Events</p>
                <h1 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white"><?= e($total) ?> activities and programmes</h1>
            </div>
            <form method="GET" class="grid w-full max-w-2xl gap-3 sm:grid-cols-[1fr_13rem_auto]">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search activities..." class="portal-input">
                <select name="status" class="portal-select">
                    <option value="all">All statuses</option>
                    <option value="upcoming" <?= $status === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                    <option value="ongoing" <?= $status === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
                    <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                </select>
                <button class="portal-btn-primary px-5 py-3 text-sm font-semibold">Filter</button>
            </form>
        </div>
    </div>

    <div class="mt-6 grid gap-4">
        <?php while ($activity = $activities->fetch_assoc()): ?>
            <article class="portal-card overflow-hidden" data-reveal>
                <?php if (!empty($activity['image'])): ?>
                    <img src="<?= e(portal_upload_url((string) $activity['image'])) ?>" alt="<?= e($activity['title']) ?>" class="h-64 w-full object-cover">
                <?php endif; ?>
                <div class="p-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="portal-badge"><?= e($activity['status'] ?: 'upcoming') ?></span>
                        <span class="text-xs text-slate-400"><?= e($activity['category'] ?: 'General') ?></span>
                    </div>
                    <h2 class="mt-3 text-2xl font-bold text-slate-950 dark:text-white"><?= e($activity['title']) ?></h2>
                    <p class="mt-4 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= nl2br(e($activity['description'])) ?></p>
                    <div class="mt-5 grid gap-2 text-sm text-slate-500 dark:text-slate-400 sm:grid-cols-3">
                        <div><?= e($activity['event_date'] ?: 'Date TBA') ?></div>
                        <div><?= e($activity['event_time'] ?: 'Time TBA') ?></div>
                        <div><?= e($activity['location'] ?: 'Venue TBA') ?></div>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
        <?php if ($total === 0): ?>
            <div class="portal-empty">No activities match your current filters.</div>
        <?php endif; ?>
    </div>
</section>
<?php portal_render_public_page_end(); ?>
