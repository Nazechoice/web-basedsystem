<?php
$currentPage = $GLOBALS['user_nav_current_page'] ?? '';
$navItems = [
    'dashboard' => ['label' => 'Home', 'href' => portal_site_path('user/dashboard.php')],
    'activities' => ['label' => 'Activities', 'href' => portal_site_path('user/activities.php')],
    'lectures' => ['label' => 'Lectures', 'href' => portal_site_path('user/lectures.php')],
    'prayer' => ['label' => 'Prayer', 'href' => portal_site_path('user/prayer.php')],
    'resources' => ['label' => 'Resources', 'href' => portal_site_path('user/resources.php')],
    'notifications' => ['label' => 'Notifications', 'href' => portal_site_path('user/notifications.php')],
    'announcements' => ['label' => 'Announcements', 'href' => portal_site_path('user/announcements.php')],
    'calendar' => ['label' => 'Calendar', 'href' => portal_site_path('user/calendar.php')],
    'profile' => ['label' => 'Profile', 'href' => portal_site_path('user/profile.php')],
];
$user = portal_current_user() ?? [];
$userName = $user['name'] ?? 'Member';
$profileImage = $user['profile_image'] ?? '';
?>
<nav class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 px-4 py-4 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-950/90 sm:px-6 lg:px-8">
    <div class="mx-auto flex max-w-7xl flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-3">
            <button type="button" id="member-nav-toggle" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm lg:hidden dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" aria-label="Toggle member navigation">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a href="<?= e(portal_site_path('public/index.php')) ?>" class="flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-950 shadow-soft">
                    <img src="<?= e(portal_site_path('assets/images/auk-logo.png')) ?>" alt="Al-Qalam University Logo" class="h-9 w-9 object-contain">
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold tracking-[0.24em] text-emerald-700 uppercase">MSSN Portal</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">Welcome, <?= e($userName) ?></span>
                </span>
            </a>
        </div>

        <div class="flex items-center gap-3">
            <?php portal_render_notification_widget(portal_site_path('user/notifications.php'), '..'); ?>
            <a href="<?= e(portal_site_path('auth/logout.php')) ?>" class="hidden rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 sm:inline-flex">Logout</a>
        </div>
    </div>

    <div id="member-nav-links" class="mx-auto mt-4 hidden max-w-7xl flex-col gap-2 rounded-[1.5rem] border border-slate-200 bg-white p-3 shadow-soft dark:border-slate-800 dark:bg-slate-900 lg:flex lg:flex-row lg:flex-wrap">
        <?php foreach ($navItems as $key => $item): ?>
            <?php $isActive = $key === $currentPage; ?>
            <a href="<?= e($item['href']) ?>" class="rounded-2xl px-4 py-2.5 text-sm font-medium transition <?= $isActive ? 'bg-emerald-600 text-white shadow-soft' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white' ?>">
                <?= e($item['label']) ?>
            </a>
        <?php endforeach; ?>
        <a href="<?= e(portal_site_path('public/index.php')) ?>" class="rounded-2xl px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5">Public Site</a>
        <a href="<?= e(portal_site_path('auth/logout.php')) ?>" class="rounded-2xl px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-slate-100 dark:hover:bg-white/5">Logout</a>
    </div>

    <div class="mx-auto mt-4 hidden max-w-7xl items-center gap-4 rounded-[1.75rem] border border-slate-200 bg-white px-4 py-3 shadow-soft dark:border-slate-800 dark:bg-slate-900 sm:flex">
        <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-emerald-50 dark:bg-emerald-950/50">
            <?php if ($profileImage !== ''): ?>
                <img src="<?= e(portal_upload_url($profileImage)) ?>" alt="<?= e($userName) ?>" class="h-full w-full object-cover">
            <?php else: ?>
                <span class="text-lg font-bold text-emerald-700"><?= e(strtoupper(substr($userName, 0, 1))) ?></span>
            <?php endif; ?>
        </div>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white"><?= e($userName) ?></p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400"><?= e($user['department'] ?? 'Department not added yet') ?></p>
        </div>
        <a href="<?= e(portal_site_path('user/profile.php')) ?>" class="rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">Manage profile</a>
    </div>
</nav>
<script>
(() => {
    const toggle = document.getElementById('member-nav-toggle');
    const links = document.getElementById('member-nav-links');
    if (!toggle || !links) {
        return;
    }

    toggle.addEventListener('click', () => {
        links.classList.toggle('hidden');
        links.classList.toggle('flex');
    });
})();
</script>
