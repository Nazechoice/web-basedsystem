<?php

require_once __DIR__ . '/bootstrap.php';

$userId = portal_user_id();

if (isset($_GET['download'])) {
    $resourceId = (int) $_GET['download'];
    $downloadStmt = $conn->prepare("
        SELECT id, title, file
        FROM resources
        WHERE id = ?
        LIMIT 1
    ");
    $downloadStmt->bind_param('i', $resourceId);
    $downloadStmt->execute();
    $resource = $downloadStmt->get_result()->fetch_assoc();
    $downloadStmt->close();

    if ($resource) {
        $filePath = portal_uploads_directory() . DIRECTORY_SEPARATOR . basename((string) $resource['file']);
        if (is_file($filePath)) {
            $trackStmt = $conn->prepare("INSERT INTO resource_downloads (resource_id, user_id) VALUES (?, ?)");
            $trackStmt->bind_param('ii', $resourceId, $userId);
            $trackStmt->execute();
            $trackStmt->close();

            $incrementStmt = $conn->prepare("UPDATE resources SET download_count = download_count + 1 WHERE id = ?");
            $incrementStmt->bind_param('i', $resourceId);
            $incrementStmt->execute();
            $incrementStmt->close();

            portal_log_audit($conn, 'resource.download', 'resource', $resourceId, 'Downloaded a resource.', ['title' => $resource['title']]);

            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename((string) $resource['file']) . '"');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit();
        }
    }

    http_response_code(404);
    exit('The requested resource could not be downloaded.');
}

function resource_file_extension($fileName)
{
    $extension = pathinfo((string) $fileName, PATHINFO_EXTENSION);
    return $extension !== '' ? strtoupper($extension) : 'FILE';
}

$q = get_search_query();
$page = get_page_number();
$categoryFilter = trim((string) ($_GET['category'] ?? 'all'));
$departmentFilter = trim((string) ($_GET['department'] ?? 'all'));
$dateFilter = trim((string) ($_GET['date'] ?? 'all'));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$whereParts = [];
$params = [];
$types = '';
if ($q !== '') {
    $whereParts[] = '(title LIKE ? OR description LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($categoryFilter !== '' && $categoryFilter !== 'all') {
    $whereParts[] = 'category = ?';
    $params[] = $categoryFilter;
    $types .= 's';
}
if ($departmentFilter !== '' && $departmentFilter !== 'all') {
    $whereParts[] = 'department = ?';
    $params[] = $departmentFilter;
    $types .= 's';
}
if ($dateFilter === 'recent') {
    $whereParts[] = 'uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
}
$where = $whereParts !== [] ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$countSql = "SELECT COUNT(*) AS total FROM resources {$where}";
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

$sql = "
    SELECT id, title, category, description, department, file, file_size, download_count, uploaded_at
    FROM resources
    {$where}
    ORDER BY uploaded_at DESC, id DESC
    LIMIT ? OFFSET ?
";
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
$res = $stmt->get_result();

$recentResources = $conn->query("
    SELECT id, title, file, uploaded_at
    FROM resources
    ORDER BY uploaded_at DESC, id DESC
    LIMIT 3
");
$topResources = $conn->query("
    SELECT id, title, download_count
    FROM resources
    ORDER BY download_count DESC, uploaded_at DESC
    LIMIT 4
");
$categories = portal_fetch_all($conn->query("SELECT DISTINCT category FROM resources WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC"));
$departments = portal_fetch_all($conn->query("SELECT DISTINCT department FROM resources WHERE department IS NOT NULL AND department <> '' ORDER BY department ASC"));

user_page_start('Resources', 'resources', 'Download study materials, documents, and shared files from one organized library with search, filters, and download tracking.');
?>
<section class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card overflow-hidden border-emerald-100">
        <div class="portal-soft-gradient p-7 text-white">
            <div class="flex flex-wrap items-center gap-3">
                <span class="portal-badge border-0 bg-white/15 text-white">Resource Library</span>
                <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($totalItems) ?> items</span>
            </div>
            <h2 class="mt-5 text-3xl font-bold leading-tight sm:text-4xl">Everything members need, organized like a modern document hub.</h2>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
                Search study materials, download tracked files, and browse the newest uploads from a clean library interface.
            </p>
        </div>

        <div class="grid gap-4 p-7 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Total Items</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($totalItems) ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Current Page</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($page) ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Search</p>
                <p class="mt-2 text-sm font-semibold text-slate-900"><?= e($q !== '' ? $q : 'All resources') ?></p>
            </div>
        </div>
    </article>

    <article class="portal-card p-7">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Most downloaded</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900">Popular files this week</h2>
        <div class="mt-5 space-y-3">
            <?php if ($topResources && $topResources->num_rows > 0): ?>
                <?php while ($top = $topResources->fetch_assoc()): ?>
                    <a href="?download=<?= e((int) $top['id']) ?>" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:bg-emerald-50/60">
                        <span class="font-semibold text-slate-900"><?= e($top['title']) ?></span>
                        <span class="portal-badge"><?= e((int) $top['download_count']) ?> downloads</span>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="portal-empty">No download statistics yet.</div>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="mt-6 portal-card p-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Filters</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">Find study materials fast</h2>
        </div>
        <a href="resources.php" class="portal-btn-secondary px-5 py-3 text-sm font-semibold">Clear filters</a>
    </div>

    <form method="GET" class="mt-6 grid gap-4 xl:grid-cols-5">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search title or description..." class="portal-input xl:col-span-2">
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
        <select name="date" class="portal-select">
            <option value="all">All time</option>
            <option value="recent" <?= $dateFilter === 'recent' ? 'selected' : '' ?>>Recent uploads</option>
        </select>
        <div class="flex gap-3 xl:col-span-5">
            <button class="portal-btn-primary px-5 py-3 text-sm font-semibold">Search</button>
        </div>
    </form>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[2fr,1fr]">
    <div class="grid gap-4 md:grid-cols-2">
        <?php while ($r = $res->fetch_assoc()): ?>
            <?php $extension = resource_file_extension($r['file']); ?>
            <article class="portal-card p-6 transition hover:-translate-y-0.5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-slate-900"><?= e($r['title']) ?></h2>
                            <span class="portal-badge portal-badge-gold"><?= e($extension) ?></span>
                        </div>
                        <div class="mt-2 text-sm text-slate-500"><?= e(format_app_datetime($r['uploaded_at'])) ?></div>
                    </div>
                </div>
                <p class="mt-4 text-sm leading-7 text-slate-600"><?= e($r['description'] ?: 'No description provided.') ?></p>
                <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-400">
                    <span class="rounded-full bg-slate-100 px-3 py-1"><?= e($r['category'] ?: 'General') ?></span>
                    <span class="rounded-full bg-slate-100 px-3 py-1"><?= e($r['department'] ?: 'All departments') ?></span>
                    <span class="rounded-full bg-slate-100 px-3 py-1"><?= e((int) ($r['download_count'] ?? 0)) ?> downloads</span>
                </div>
                <div class="mt-5 flex items-center justify-between gap-3">
                    <a href="?download=<?= e((int) $r['id']) ?>" class="portal-btn-primary px-4 py-2.5 text-sm font-semibold">Download</a>
                    <span class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(number_format(((int) ($r['file_size'] ?? 0)) / 1024, 1)) ?> KB</span>
                </div>
            </article>
        <?php endwhile; ?>
        <?php if ($res->num_rows === 0): ?>
            <div class="portal-empty md:col-span-2">No resources match your search.</div>
        <?php endif; ?>
    </div>

    <aside class="space-y-6">
        <article class="portal-card p-6">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Recent uploads</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">Newest additions</h2>
            <div class="mt-4 space-y-3">
                <?php if ($recentResources && $recentResources->num_rows > 0): ?>
                    <?php while ($recent = $recentResources->fetch_assoc()): ?>
                        <a href="?download=<?= e((int) $recent['id']) ?>" class="block rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-emerald-200 hover:bg-emerald-50/60">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-semibold text-slate-800"><?= e($recent['title']) ?></p>
                                <span class="portal-badge bg-slate-100 text-slate-600"><?= e(resource_file_extension($recent['file'])) ?></span>
                            </div>
                            <p class="mt-2 text-xs text-slate-500"><?= e(format_app_datetime($recent['uploaded_at'])) ?></p>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="portal-empty">No recent uploads yet.</div>
                <?php endif; ?>
            </div>
        </article>

        <article class="portal-card portal-soft-gradient p-6 text-white">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-100">Study note</p>
            <h2 class="mt-3 text-2xl font-bold">Keep your materials organized.</h2>
            <p class="mt-3 text-sm leading-7 text-emerald-50/85">
                Save important documents locally, and use the department tags to find the right reference fast during revision or event preparation.
            </p>
        </article>
    </aside>
</section>

<?php render_pagination($page, $totalPages, ['q' => $q, 'category' => $categoryFilter, 'department' => $departmentFilter, 'date' => $dateFilter]); ?>
<?php user_page_end(); ?>
