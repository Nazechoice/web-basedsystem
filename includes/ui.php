<?php

require_once __DIR__ . '/app.php';

function portal_ui_nav_items(string $mode): array
{
    if ($mode === 'admin') {
        return [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => portal_site_path('admin/dashboard.php'), 'icon' => 'fa-gauge-high'],
            ['key' => 'users', 'label' => 'Members', 'href' => portal_site_path('admin/users.php'), 'icon' => 'fa-users'],
            ['key' => 'activities', 'label' => 'Activities', 'href' => portal_site_path('admin/activities.php'), 'icon' => 'fa-calendar-check'],
            ['key' => 'announcements', 'label' => 'Announcements', 'href' => portal_site_path('admin/announcements.php'), 'icon' => 'fa-bullhorn'],
            ['key' => 'lectures', 'label' => 'Lectures', 'href' => portal_site_path('admin/lectures.php'), 'icon' => 'fa-book-open-reader'],
            ['key' => 'resources', 'label' => 'Documents', 'href' => portal_site_path('admin/resources.php'), 'icon' => 'fa-folder-open'],
            ['key' => 'calendar', 'label' => 'Calendar', 'href' => portal_site_path('admin/calendar.php'), 'icon' => 'fa-calendar-days'],
            ['key' => 'prayer', 'label' => 'Prayer', 'href' => portal_site_path('admin/prayer.php'), 'icon' => 'fa-mosque'],
            ['key' => 'logs', 'label' => 'Logs', 'href' => portal_site_path('admin/logs.php'), 'icon' => 'fa-shield-halved'],
        ];
    }

    return [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => portal_site_path('user/dashboard.php'), 'icon' => 'fa-gauge-high'],
        ['key' => 'activities', 'label' => 'Activities', 'href' => portal_site_path('user/activities.php'), 'icon' => 'fa-calendar-check'],
        ['key' => 'announcements', 'label' => 'Announcements', 'href' => portal_site_path('user/announcements.php'), 'icon' => 'fa-bullhorn'],
        ['key' => 'lectures', 'label' => 'Lectures', 'href' => portal_site_path('user/lectures.php'), 'icon' => 'fa-book-open-reader'],
        ['key' => 'resources', 'label' => 'Resources', 'href' => portal_site_path('user/resources.php'), 'icon' => 'fa-folder-open'],
        ['key' => 'prayer', 'label' => 'Prayer', 'href' => portal_site_path('user/prayer.php'), 'icon' => 'fa-mosque'],
        ['key' => 'calendar', 'label' => 'Calendar', 'href' => portal_site_path('user/calendar.php'), 'icon' => 'fa-calendar-days'],
        ['key' => 'notifications', 'label' => 'Alerts', 'href' => portal_site_path('user/notifications.php'), 'icon' => 'fa-bell'],
        ['key' => 'profile', 'label' => 'Profile', 'href' => portal_site_path('user/profile.php'), 'icon' => 'fa-id-card'],
    ];
}

function portal_render_document_start(string $title, string $bodyClass = '', string $description = '', string $pageType = 'portal'): void
{
    $bodyClasses = trim('antialiased overflow-x-hidden ' . $bodyClass);
    $tailwindConfig = <<<HTML
    <script>
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Poppins', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    boxShadow: {
                        soft: '0 18px 60px rgba(15, 23, 42, 0.08)',
                        glow: '0 22px 80px rgba(16, 185, 129, 0.18)',
                    },
                },
            },
        };
    </script>
    HTML;
    ?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title><?= e($title) ?></title>
    <?php if ($description !== ''): ?>
        <meta name="description" content="<?= e($description) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
    <link rel="stylesheet" href="<?= e(portal_asset_path('css/tailwind.css')) ?>">
    <script><?= $tailwindConfig ?></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?= e(portal_asset_path('js/main.js')) ?>" defer></script>
</head>
<body class="<?= e($bodyClasses) ?>" data-page-type="<?= e($pageType) ?>">
    <?php
}

function portal_render_document_end(): void
{
    ?>
    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js" defer></script>
</body>
</html>
    <?php
}

function portal_render_public_header(string $active = 'home'): void
{
    $navItems = [
        ['key' => 'home', 'label' => 'Home', 'href' => '#top'],
        ['key' => 'about', 'label' => 'About', 'href' => '#about'],
        ['key' => 'departments', 'label' => 'Departments', 'href' => '#departments'],
        ['key' => 'events', 'label' => 'Events', 'href' => '#events'],
        ['key' => 'resources', 'label' => 'Documents', 'href' => '#resources'],
        ['key' => 'contact', 'label' => 'Contact', 'href' => '#contact'],
    ];
    ?>
    <header class="portal-public-header sticky top-0 z-50 border-b border-white/50 bg-white/75 backdrop-blur-xl dark:border-slate-800/70 dark:bg-slate-950/75">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="<?= e(portal_site_path('public/index.php')) ?>" class="flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-950 shadow-soft">
                    <img src="<?= e(portal_site_path('assets/images/mssn-logo.png')) ?>" alt="MSSN Logo" class="h-9 w-9 object-contain">
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold tracking-[0.28em] text-emerald-700 uppercase">MSSN Connect</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">Muslim Students' Society of Nigeria</span>
                </span>
            </a>

            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm lg:hidden dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" data-menu-toggle aria-expanded="false" aria-controls="public-nav">
                <i class="fa-solid fa-bars"></i>
            </button>

            <nav id="public-nav" class="hidden lg:flex lg:items-center lg:gap-2" data-menu>
                <?php foreach ($navItems as $item): ?>
                        <a href="<?= e($item['href']) ?>" class="rounded-full px-4 py-2 text-sm font-medium transition <?= $active === $item['key'] ? 'bg-emerald-950 text-white shadow-soft' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white' ?>">
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
                <a href="<?= e(portal_site_path('auth/login.php')) ?>" class="rounded-full px-4 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-white/5">Login</a>
                <a href="<?= e(portal_site_path('auth/register.php')) ?>" class="rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-soft transition hover:bg-emerald-700">Register</a>
                <button type="button" class="portal-theme-toggle inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" data-theme-toggle aria-label="Toggle theme">
                    <i class="fa-regular fa-moon"></i>
                </button>
            </nav>
        </div>
        <div id="public-mobile-nav" class="mx-4 mb-4 hidden rounded-[1.75rem] border border-slate-200 bg-white p-3 shadow-soft lg:hidden dark:border-slate-800 dark:bg-slate-900" data-menu>
            <div class="grid gap-2">
                <?php foreach ($navItems as $item): ?>
                    <a href="<?= e($item['href']) ?>" class="rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 dark:text-slate-200 dark:hover:bg-white/5"><?= e($item['label']) ?></a>
                <?php endforeach; ?>
                <div class="grid grid-cols-2 gap-2 pt-2">
                        <a href="<?= e(portal_site_path('auth/login.php')) ?>" class="rounded-2xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200">Login</a>
                    <a href="<?= e(portal_site_path('auth/register.php')) ?>" class="rounded-2xl bg-emerald-600 px-4 py-3 text-center text-sm font-semibold text-white">Register</a>
                </div>
            </div>
        </div>
    </header>
    <?php
}

function portal_render_public_footer(): void
{
    $year = date('Y');
    ?>
    <footer class="border-t border-slate-200/80 bg-white/80 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-950/80">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[1.2fr,0.8fr,0.8fr]">
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-950 text-white shadow-soft">
                            <img src="<?= e(portal_site_path('assets/images/mssn-logo.png')) ?>" alt="MSSN Logo" class="h-9 w-9 object-contain">
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-emerald-700 uppercase tracking-[0.24em]">MSSN Connect</p>
                            <p class="text-sm text-slate-500 dark:text-slate-400">Muslim Students' Society of Nigeria</p>
                        </div>
                    </div>
                    <p class="max-w-xl text-sm leading-7 text-slate-600 dark:text-slate-300">
                        A premium digital management portal for Al-Qalam University Katsina, built to keep members informed, connected, and organized.
                    </p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">Quick Links</p>
                    <div class="mt-4 grid gap-2 text-sm">
                        <a href="#about" class="text-slate-600 hover:text-emerald-700 dark:text-slate-300">About MSSN</a>
                        <a href="#events" class="text-slate-600 hover:text-emerald-700 dark:text-slate-300">Upcoming events</a>
                        <a href="#faq" class="text-slate-600 hover:text-emerald-700 dark:text-slate-300">FAQ</a>
                        <a href="<?= e(portal_site_path('auth/login.php')) ?>" class="text-slate-600 hover:text-emerald-700 dark:text-slate-300">Member login</a>
                    </div>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">Contact</p>
                    <div class="mt-4 space-y-2 text-sm text-slate-600 dark:text-slate-300">
                        <p>Al-Qalam University, Katsina</p>
                        <p>MSSN Chapter Secretariat</p>
                        <p class="text-emerald-700 dark:text-emerald-300">support@mssnauk.org</p>
                    </div>
                </div>
            </div>
            <div class="mt-8 flex flex-col gap-3 border-t border-slate-200 pt-6 text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; <?= e($year) ?> MSSN Connect. All rights reserved.</p>
                <p>Built for Al-Qalam University Katsina.</p>
            </div>
        </div>
    </footer>
    <?php
}

function portal_render_public_page_start(string $title, string $description = '', string $active = 'home'): void
{
    portal_render_document_start($title . ' | MSSN Connect', 'portal-public min-h-full bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100', $description, 'public');
    portal_render_public_header($active);
    ?>
    <main class="relative">
    <?php
}

function portal_render_public_page_end(): void
{
    ?>
    </main>
    <?php
    portal_render_public_footer();
    portal_render_document_end();
}

function portal_render_auth_page_start(string $title, string $subtitle, string $description = ''): void
{
    portal_render_document_start($title . ' | MSSN Connect', 'portal-auth min-h-full bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100', $description, 'auth');
    ?>
    <main class="relative min-h-screen overflow-hidden px-4 py-6 sm:px-6 lg:px-8">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,_rgba(16,185,129,0.18),_transparent_30%),radial-gradient(circle_at_bottom_right,_rgba(212,175,55,0.14),_transparent_28%)]"></div>
        <div class="mx-auto grid min-h-[calc(100vh-3rem)] max-w-7xl items-stretch gap-6 lg:grid-cols-[0.95fr,1.05fr]">
            <section class="flex flex-col justify-between rounded-[2.25rem] border border-emerald-100/70 bg-emerald-950 p-8 text-white shadow-[0_30px_90px_rgba(6,95,70,0.28)] lg:p-10">
                <div class="space-y-6">
                    <div class="inline-flex items-center gap-3 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.28em] text-emerald-100">
                        MSSN Connect
                    </div>
                    <div>
                        <p class="text-sm font-medium text-emerald-200"><?= e($subtitle) ?></p>
                        <h1 class="mt-4 text-4xl font-bold leading-tight sm:text-5xl"><?= e($title) ?></h1>
                        <p class="mt-4 max-w-xl text-sm leading-7 text-emerald-50/85">
                            <?= e($description !== '' ? $description : 'Secure access for students, executives, and administrators with an enterprise-ready member experience.') ?>
                        </p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">Modern</p>
                        <p class="mt-2 text-sm text-emerald-50/80">Clean member workflows</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">Secure</p>
                        <p class="mt-2 text-sm text-emerald-50/80">Session and CSRF protection</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">Responsive</p>
                        <p class="mt-2 text-sm text-emerald-50/80">Desktop to mobile ready</p>
                    </div>
                </div>
            </section>
            <section class="flex items-center justify-center rounded-[2.25rem] border border-slate-200 bg-white/90 p-6 shadow-soft dark:border-slate-800 dark:bg-slate-900/90">
    <?php
}

function portal_render_auth_page_end(): void
{
    ?>
            </section>
        </div>
    </main>
    <?php
    portal_render_document_end();
}

function portal_render_member_shell_start(string $mode, string $title, string $currentPage, string $description = ''): void
{
    $navItems = portal_ui_nav_items($mode);
    $user = portal_current_user() ?? [];
    $userName = $user['name'] ?? ($mode === 'admin' ? 'Administrator' : 'Member');
    $userRole = portal_normalize_role($user['role'] ?? ($mode === 'admin' ? 'admin' : 'user'));
    $initial = strtoupper(substr((string) $userName, 0, 1));
    $shellClass = $mode === 'admin'
        ? 'portal-shell portal-shell-admin min-h-full bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100'
        : 'portal-shell portal-shell-user min-h-full bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100';
    portal_render_document_start($title . ' | MSSN Connect', $shellClass, $description, $mode);
    ?>
    <div class="portal-shell-grid min-h-screen xl:grid xl:grid-cols-[18rem_minmax(0,1fr)]">
        <aside class="portal-sidebar fixed inset-y-0 left-0 z-40 flex w-[18rem] -translate-x-full flex-col border-r border-slate-200 bg-white/95 backdrop-blur-xl transition-transform duration-200 xl:sticky xl:top-0 xl:translate-x-0 dark:border-slate-800 dark:bg-slate-950/95" data-sidebar data-sidebar-mode="<?= e($mode) ?>">
            <div class="border-b border-slate-200 px-6 py-6 dark:border-slate-800">
                <a href="<?= e(portal_site_path('public/index.php')) ?>" class="flex items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-950 shadow-soft">
                        <img src="<?= e(portal_site_path('assets/images/mssn-logo.png')) ?>" alt="MSSN Logo" class="h-9 w-9 object-contain">
                    </span>
                    <span>
                        <span class="block text-sm font-semibold tracking-[0.24em] text-emerald-700 uppercase">MSSN Connect</span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400">Muslim Students' Society of Nigeria</span>
                    </span>
                </a>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <?php foreach ($navItems as $item): ?>
                    <?php $active = $currentPage === $item['key']; ?>
                    <a href="<?= e($item['href']) ?>" class="flex items-center gap-3 rounded-2xl px-4 py-3 text-sm font-medium transition <?= $active ? 'bg-emerald-600 text-white shadow-soft' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white' ?>">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl <?= $active ? 'bg-white/15 text-white' : 'bg-slate-100 text-emerald-700 dark:bg-slate-800 dark:text-emerald-300' ?>">
                            <i class="fa-solid <?= e($item['icon']) ?>"></i>
                        </span>
                        <span class="flex-1"><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="border-t border-slate-200 px-4 py-4 dark:border-slate-800">
                <div class="rounded-[1.5rem] bg-slate-950 p-4 text-white shadow-soft">
                    <p class="text-xs uppercase tracking-[0.24em] text-emerald-300">Signed in</p>
                    <div class="mt-3 flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center overflow-hidden rounded-2xl bg-white/10 text-sm font-semibold text-white">
                            <?php if (!empty($user['profile_image'])): ?>
                                <img src="<?= e(portal_upload_url((string) $user['profile_image'])) ?>" alt="<?= e($userName) ?>" class="h-full w-full object-cover">
                            <?php else: ?>
                                <?= e($initial) ?>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate font-semibold"><?= e($userName) ?></p>
                            <p class="truncate text-xs text-slate-300"><?= e($userRole === 'admin' ? 'Administrator' : 'Student Member') ?></p>
                        </div>
                    </div>
                    <div class="mt-4 grid gap-2">
                        <a href="<?= e(portal_site_path('public/index.php')) ?>" class="rounded-2xl border border-white/10 px-4 py-3 text-sm font-semibold text-slate-100 transition hover:bg-white/5">Public site</a>
                        <a href="<?= e(portal_site_path('auth/logout.php')) ?>" class="rounded-2xl bg-rose-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-rose-600">Logout</a>
                    </div>
                </div>
            </div>
        </aside>
        <div class="min-w-0 xl:pl-0">
            <header class="sticky top-0 z-30 border-b border-white/70 bg-white/80 backdrop-blur-xl dark:border-slate-800/70 dark:bg-slate-950/80">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm xl:hidden dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" data-sidebar-toggle aria-controls="portal-sidebar" aria-expanded="false">
                            <i class="fa-solid fa-bars"></i>
                        </button>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">MSSN Connect</p>
                            <h1 class="truncate text-2xl font-bold text-slate-950 dark:text-white"><?= e($title) ?></h1>
                            <?php if ($description !== ''): ?>
                                <p class="mt-1 hidden text-sm text-slate-500 sm:block dark:text-slate-400"><?= e($description) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <form action="<?= e(portal_site_path('search.php')) ?>" method="GET" class="hidden xl:block">
                            <label class="relative block">
                                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400"><i class="fa-solid fa-magnifying-glass text-sm"></i></span>
                                <input type="search" name="q" placeholder="Search members, events, docs..." class="h-11 w-[20rem] rounded-full border border-slate-200 bg-white pl-11 pr-4 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-300 focus:ring-4 focus:ring-emerald-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500">
                            </label>
                        </form>
                        <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" data-theme-toggle aria-label="Toggle theme">
                            <i class="fa-regular fa-moon"></i>
                        </button>
                        <?php portal_render_notification_widget($mode === 'admin' ? portal_site_path('admin/dashboard.php#notification-center') : portal_site_path('notifications/index.php')); ?>
                        <a href="<?= e(portal_site_path('public/index.php')) ?>" class="hidden rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:text-emerald-700 xl:inline-flex dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Public</a>
                    </div>
                </div>
            </header>
            <main class="portal-main mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <section class="portal-page-hero overflow-hidden rounded-[2.25rem] border border-emerald-100 bg-white/90 p-6 shadow-soft backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/90 lg:p-8" data-reveal>
                    <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                        <div class="max-w-3xl">
                            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">MSSN Connect</p>
                            <h2 class="mt-3 text-3xl font-bold leading-tight text-slate-950 dark:text-white sm:text-4xl"><?= e($title) ?></h2>
                            <?php if ($description !== ''): ?>
                                <p class="mt-4 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= e($description) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="<?= e(portal_site_path($mode === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php')) ?>" class="inline-flex items-center rounded-full bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-soft transition hover:bg-emerald-700">Dashboard</a>
                            <a href="<?= e(portal_site_path($mode === 'admin' ? 'admin/resources.php' : 'user/resources.php')) ?>" class="inline-flex items-center rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Open library</a>
                        </div>
                    </div>
                </section>
    <?php
}

function portal_render_member_shell_end(): void
{
    ?>
            </main>
        </div>
    </div>
    <div class="portal-sidebar-backdrop fixed inset-0 z-30 hidden bg-slate-950/40 xl:hidden" data-sidebar-backdrop></div>
    <?php
    portal_render_document_end();
}
