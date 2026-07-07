<?php
require_once __DIR__ . '/bootstrap.php';

$q = get_search_query();
$page = get_page_number();
$perPage = 8;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
$types = '';
if ($q !== '') {
    $where = 'WHERE title LIKE ? OR content LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like];
    $types = 'ss';
}

$countSql = "SELECT COUNT(*) AS total FROM lectures {$where}";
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

$sql = "SELECT title, content, created_at FROM lectures {$where} ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $typesWithPaging = $types . 'ii';
    $paramsWithPaging = $params;
    $paramsWithPaging[] = $perPage;
    $paramsWithPaging[] = $offset;
    $stmt->bind_param($typesWithPaging, ...$paramsWithPaging);
} else {
    $stmt->bind_param('ii', $perPage, $offset);
}
$stmt->execute();
$lectures = $stmt->get_result();

$featuredLecture = null;
if ($lectures instanceof mysqli_result) {
    $featuredLecture = $lectures->fetch_assoc();
    if ($featuredLecture) {
        $lectures->data_seek(0);
    }
}

user_page_start('Lectures', 'lectures', 'Browse every lecture note and learning session shared with members.');
?>
<section class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card overflow-hidden border-emerald-100">
        <div class="portal-soft-gradient p-7 text-white">
            <div class="flex flex-wrap items-center gap-3">
                <span class="portal-badge border-0 bg-white/15 text-white">Lecture Library</span>
                <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($totalItems) ?> notes</span>
            </div>
            <h2 class="mt-5 text-3xl font-bold leading-tight sm:text-4xl">Browse lecture notes and learning sessions in a focused reading layout.</h2>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
                Use this library to revisit spiritual reminders, study sessions, and lecture summaries shared with the members.
            </p>
        </div>

        <div class="grid gap-4 p-7 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Available</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($totalItems) ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Search</p>
                <p class="mt-2 text-sm font-semibold text-slate-900"><?= e($q !== '' ? $q : 'All lectures') ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Latest</p>
                <p class="mt-2 text-sm font-semibold text-slate-900"><?= e($featuredLecture ? format_app_datetime($featuredLecture['created_at']) : 'No lectures yet') ?></p>
            </div>
        </div>
    </article>

    <article class="portal-card p-7">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Featured note</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900">Most recent lecture</h2>
        <?php if ($featuredLecture): ?>
            <div class="mt-5 rounded-[1.5rem] border border-slate-200 bg-slate-50 p-5">
                <p class="text-sm font-semibold text-slate-900"><?= e($featuredLecture['title']) ?></p>
                <p class="mt-2 text-sm leading-7 text-slate-600"><?= e(portal_excerpt((string) ($featuredLecture['content'] ?? ''), 180)) ?></p>
                <p class="mt-4 text-xs uppercase tracking-[0.2em] text-slate-400"><?= e(format_app_datetime($featuredLecture['created_at'])) ?></p>
            </div>
        <?php else: ?>
            <div class="mt-5 portal-empty">No lectures have been posted yet.</div>
        <?php endif; ?>
    </article>
</section>

<section class="mt-6 portal-card p-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Search</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">Filter lecture notes</h2>
        </div>
        <form method="GET" class="flex w-full max-w-2xl gap-3">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search lectures..." class="portal-input">
            <button class="portal-btn-primary px-5 py-3 text-sm font-semibold">Search</button>
        </form>
    </div>
</section>

<section class="mt-6 grid gap-4">
    <?php while ($l = $lectures->fetch_assoc()): ?>
        <article class="portal-card p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-4xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="portal-badge">Lecture</span>
                        <span class="portal-badge portal-badge-gold">Study note</span>
                    </div>
                    <h2 class="mt-4 text-2xl font-bold text-slate-900"><?= e($l['title']) ?></h2>
                    <p class="mt-4 text-sm leading-7 text-slate-600"><?= nl2br(e($l['content'])) ?></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Published</p>
                    <p class="mt-1 font-semibold text-slate-800"><?= e(format_app_datetime($l['created_at'])) ?></p>
                </div>
            </div>
        </article>
    <?php endwhile; ?>
    <?php if ($lectures->num_rows === 0): ?>
        <div class="portal-empty">No lectures match your search.</div>
    <?php endif; ?>
</section>
<?php render_pagination($page, $totalPages, ['q' => $q]); ?>
<?php user_page_end(); ?>
