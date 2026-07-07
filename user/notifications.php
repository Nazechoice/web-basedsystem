<?php

require_once __DIR__ . '/bootstrap.php';

$userId = portal_user_id() ?? 0;
$feedback = '';
$filter = trim((string) ($_GET['filter'] ?? 'all'));
$allowedFilters = ['all', 'unread', 'read'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
    portal_require_csrf();
    portal_mark_notification_read($conn, $userId);
    $feedback = 'All notifications marked as read.';
}

$notifs = portal_fetch_user_notifications($conn, $userId, 50);
$totalNotifications = count($notifs);
$unreadNotifications = array_values(array_filter($notifs, static fn ($row) => (int) ($row['is_read'] ?? 0) === 0));
$readNotifications = array_values(array_filter($notifs, static fn ($row) => (int) ($row['is_read'] ?? 0) === 1));

if ($filter === 'unread') {
    $notifs = $unreadNotifications;
} elseif ($filter === 'read') {
    $notifs = $readNotifications;
}

user_page_start('Notifications', 'notifications', 'A running log of live portal messages, unread alerts, and operational updates from the admin team.');
?>
<section class="grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
    <article class="portal-card portal-soft-gradient overflow-hidden border-emerald-100 p-7 text-white shadow-[0_24px_80px_rgba(5,150,105,0.18)]">
        <div class="flex flex-wrap items-center gap-3">
            <span class="portal-badge border-0 bg-white/15 text-white">Notification Desk</span>
            <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($unreadNotifications !== [] ? count($unreadNotifications) . ' unread' : 'All caught up') ?></span>
        </div>
        <h2 class="mt-5 text-3xl font-bold leading-tight sm:text-4xl">Stay on top of member alerts, approvals, and society updates.</h2>
        <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
            This feed keeps your communication history in one place so you can review new notices without losing track of the older ones.
        </p>
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">Total</p>
                <p class="mt-2 text-2xl font-bold"><?= e($totalNotifications) ?></p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">Unread</p>
                <p class="mt-2 text-2xl font-bold"><?= e(count($unreadNotifications)) ?></p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">Read</p>
                <p class="mt-2 text-2xl font-bold"><?= e(count($readNotifications)) ?></p>
            </div>
        </div>
    </article>

    <article class="portal-card p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Quick Action</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900">Clear your inbox quickly</h2>
                <p class="mt-3 text-sm leading-7 text-slate-600">Use the filter below, then archive everything you have already reviewed.</p>
            </div>
            <div class="rounded-2xl bg-emerald-50 px-4 py-3 text-right">
                <p class="text-xs uppercase tracking-[0.2em] text-emerald-700">Unread badge</p>
                <p class="mt-1 text-2xl font-bold text-emerald-900"><?= e(count($unreadNotifications)) ?></p>
            </div>
        </div>

        <form method="POST" class="mt-6 flex flex-wrap gap-3">
            <?= portal_csrf_field() ?>
            <button type="submit" name="mark_all" value="1" class="portal-btn-primary px-5 py-3 text-sm font-semibold">Mark all as read</button>
            <a href="notifications.php?filter=all" class="portal-btn-secondary px-5 py-3 text-sm font-semibold">View all</a>
        </form>
    </article>
</section>

<section class="mt-6 portal-card p-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Filters</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">Sort alerts by visibility</h2>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php foreach ([
                'all' => 'All',
                'unread' => 'Unread',
                'read' => 'Read',
            ] as $key => $label): ?>
                <a href="notifications.php?filter=<?= e($key) ?>" class="portal-badge border <?= $filter === $key ? 'border-emerald-500 bg-emerald-600 text-white' : 'border-slate-200 bg-white text-slate-600' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-4">
    <?php foreach ($notifs as $n): ?>
        <?php $isUnread = (int) ($n['is_read'] ?? 0) === 0; ?>
        <article class="portal-card p-6 transition hover:-translate-y-0.5 hover:shadow-[0_28px_80px_rgba(15,23,42,0.1)] <?= $isUnread ? 'border-emerald-200 bg-emerald-50/70' : '' ?>">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-4xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-semibold text-slate-900"><?= e($n['title']) ?></h3>
                        <span class="portal-badge <?= $isUnread ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>"><?= e($isUnread ? 'Unread' : 'Read') ?></span>
                        <?php if (!empty($n['type'])): ?>
                            <span class="portal-badge portal-badge-gold"><?= e($n['type']) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="mt-3 text-sm leading-7 text-slate-600"><?= nl2br(e($n['message'])) ?></p>
                    <div class="mt-4 flex flex-wrap items-center gap-4">
                        <span class="text-xs uppercase tracking-[0.2em] text-slate-400"><?= e($n['created_label']) ?></span>
                        <?php if (!empty($n['link'])): ?>
                            <a href="<?= e($n['link']) ?>" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">Open related page</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500 shadow-sm">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Status</p>
                    <p class="mt-1 font-semibold text-slate-800"><?= e($isUnread ? 'Needs attention' : 'Already reviewed') ?></p>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if ($notifs === []): ?>
        <div class="portal-empty">
            No notifications match this filter yet.
        </div>
    <?php endif; ?>
</section>
<?php user_page_end(); ?>
