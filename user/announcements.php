<?php
require_once __DIR__ . '/bootstrap.php';

$announcementTextColumn = 'content';
$announcementColumnCheck = $conn->query("SHOW COLUMNS FROM announcements LIKE 'content'");
if (!$announcementColumnCheck || $announcementColumnCheck->num_rows === 0) {
    $announcementTextColumn = 'message';
}

$hasImageColumn = false;
$imageColumnCheck = $conn->query("SHOW COLUMNS FROM announcements LIKE 'image'");
if ($imageColumnCheck && $imageColumnCheck->num_rows > 0) {
    $hasImageColumn = true;
}

$q = get_search_query();
$page = get_page_number();
$perPage = 8;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
$types = '';
if ($q !== '') {
    $where = "WHERE title LIKE ? OR {$announcementTextColumn} LIKE ?";
    $like = '%' . $q . '%';
    $params = [$like, $like];
    $types = 'ss';
}

$countSql = "SELECT COUNT(*) AS total FROM announcements {$where}";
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

$selectImagePart = $hasImageColumn ? ', image' : '';
$sql = "SELECT id, title, {$announcementTextColumn} AS body, created_at{$selectImagePart} FROM announcements {$where} ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?";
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
$announcements = $stmt->get_result();

$featured = null;
if ($announcements instanceof mysqli_result) {
    $featured = $announcements->fetch_assoc();
    if ($featured) {
        $announcements->data_seek(0);
    }
}

user_page_start('Announcements', 'announcements', 'Read every official announcement shared with members.');
?>
<section class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card overflow-hidden border-emerald-100">
        <div class="portal-soft-gradient p-7 text-white">
            <div class="flex flex-wrap items-center gap-3">
                <span class="portal-badge border-0 bg-white/15 text-white">Announcements</span>
                <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($totalItems) ?> updates</span>
            </div>
            <h2 class="mt-5 text-3xl font-bold leading-tight sm:text-4xl">Official updates, pinned notices, and society-wide communication in one stream.</h2>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
                Use search to narrow the feed, then read each notice in a format that feels closer to a modern communication dashboard than a school portal.
            </p>
        </div>

        <div class="grid gap-4 p-7 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Total updates</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($totalItems) ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Search</p>
                <p class="mt-2 text-sm font-semibold text-slate-900"><?= e($q !== '' ? $q : 'All notices') ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Image support</p>
                <p class="mt-2 text-sm font-semibold text-slate-900"><?= e($hasImageColumn ? 'Enabled' : 'Not available') ?></p>
            </div>
        </div>
    </article>

    <article class="portal-card p-7">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Featured notice</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900">Most recent communication</h2>
        <?php if ($featured): ?>
            <div class="mt-5 rounded-[1.5rem] border border-slate-200 bg-slate-50 p-5">
                <p class="text-sm font-semibold text-slate-900"><?= e($featured['title']) ?></p>
                <p class="mt-2 text-sm leading-7 text-slate-600"><?= e(portal_excerpt((string) ($featured['body'] ?? ''), 180)) ?></p>
                <p class="mt-4 text-xs uppercase tracking-[0.2em] text-slate-400"><?= e(format_app_datetime($featured['created_at'])) ?></p>
            </div>
        <?php else: ?>
            <div class="mt-5 portal-empty">No announcements available yet.</div>
        <?php endif; ?>
    </article>
</section>

<section class="mt-6 portal-card p-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Search</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">Find an announcement quickly</h2>
        </div>
        <span class="portal-badge portal-badge-gold">Official channel</span>
    </div>
    <form method="GET" class="mt-6 flex flex-col gap-3 sm:flex-row">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search announcements..." class="portal-input w-full">
        <button class="portal-btn-primary px-5 py-3 text-sm font-semibold">Search</button>
    </form>
</section>

<section class="mt-6 grid gap-4">
    <?php while ($a = $announcements->fetch_assoc()): ?>
        <article class="portal-card overflow-hidden p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-4xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="portal-badge">Announcement</span>
                        <span class="portal-badge portal-badge-gold">Important</span>
                    </div>
                    <h2 class="mt-4 text-2xl font-bold text-slate-900"><?= e($a['title']) ?></h2>
                    <p class="mt-4 text-sm leading-7 text-slate-600"><?= nl2br(e($a['body'])) ?></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Published</p>
                    <p class="mt-1 font-semibold text-slate-800"><?= e(format_app_datetime($a['created_at'])) ?></p>
                </div>
            </div>

            <?php if ($hasImageColumn && !empty($a['image'])): ?>
                <div class="mt-5 overflow-hidden rounded-[1.5rem] border border-slate-200">
                    <img src="<?= e(portal_upload_url((string) $a['image'])) ?>" alt="Announcement image" class="h-64 w-full object-cover">
                </div>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>
    <?php if ($announcements->num_rows === 0): ?>
        <div class="portal-empty">No announcements match your search.</div>
    <?php endif; ?>
</section>
<?php render_pagination($page, $totalPages, ['q' => $q]); ?>
<?php user_page_end(); ?>
