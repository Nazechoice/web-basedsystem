<?php

require_once __DIR__ . '/../includes/ui.php';

$q = trim((string) ($_GET['q'] ?? ''));
$where = '';
$params = [];
$types = '';
if ($q !== '') {
    $where = 'WHERE title LIKE ? OR content LIKE ? OR category LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
    $types = 'sss';
}

$countSql = "SELECT COUNT(*) AS total FROM announcements {$where}";
$countStmt = $conn->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);

$stmt = $conn->prepare("
    SELECT id, title, category, content, image, created_at
    FROM announcements
    {$where}
    ORDER BY created_at DESC, id DESC
    LIMIT 30
");
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$announcements = $stmt->get_result();

portal_render_public_page_start(
    'Announcements',
    'Official updates from MSSN Al-Qalam University Katsina.',
    'events'
);
?>
<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="portal-card p-6 sm:p-8">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Announcements</p>
                <h1 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white"><?= e($total) ?> public updates</h1>
            </div>
            <form method="GET" class="flex w-full max-w-xl gap-3">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search announcements..." class="portal-input">
                <button class="portal-btn-primary px-5 py-3 text-sm font-semibold">Search</button>
            </form>
        </div>
    </div>

    <div class="mt-6 grid gap-4">
        <?php while ($announcement = $announcements->fetch_assoc()): ?>
            <article class="portal-card overflow-hidden" data-reveal>
                <?php if (!empty($announcement['image'])): ?>
                    <img src="<?= e(portal_upload_url((string) $announcement['image'])) ?>" alt="<?= e($announcement['title']) ?>" class="h-64 w-full object-cover">
                <?php endif; ?>
                <div class="p-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="portal-badge"><?= e($announcement['category'] ?: 'General') ?></span>
                        <span class="text-xs text-slate-400"><?= e(date('M j, Y', strtotime((string) $announcement['created_at']))) ?></span>
                    </div>
                    <h2 class="mt-3 text-2xl font-bold text-slate-950 dark:text-white"><?= e($announcement['title']) ?></h2>
                    <p class="mt-4 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= nl2br(e($announcement['content'])) ?></p>
                </div>
            </article>
        <?php endwhile; ?>
        <?php if ($total === 0): ?>
            <div class="portal-empty">No announcements match your search right now.</div>
        <?php endif; ?>
    </div>
</section>
<?php portal_render_public_page_end(); ?>
