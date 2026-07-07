<?php

require_once __DIR__ . '/../includes/ui.php';

function public_count(mysqli $conn, string $table): int
{
    $allowed = ['announcements', 'activities', 'resources', 'users'];
    if (!in_array($table, $allowed, true)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM {$table}");
    if (!$result instanceof mysqli_result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int) ($row['total'] ?? 0);
}

$counts = [
    'members' => public_count($conn, 'users'),
    'announcements' => public_count($conn, 'announcements'),
    'activities' => public_count($conn, 'activities'),
    'resources' => public_count($conn, 'resources'),
];

$announcements = portal_fetch_all($conn->query("
    SELECT id, title, content, category, image, created_at
    FROM announcements
    ORDER BY created_at DESC, id DESC
    LIMIT 3
"));

$activities = portal_fetch_all($conn->query("
    SELECT id, title, description, category, event_date, event_time, location, status, image
    FROM activities
    ORDER BY COALESCE(event_date, DATE(created_at)) DESC, id DESC
    LIMIT 3
"));

$resources = portal_fetch_all($conn->query("
    SELECT id, title, description, category, department, file, uploaded_at
    FROM resources
    ORDER BY uploaded_at DESC, id DESC
    LIMIT 3
"));

$mediaRows = portal_fetch_all($conn->query("
    SELECT title, image, created_at, 'announcement' AS type
    FROM announcements
    WHERE image IS NOT NULL AND image <> ''
    ORDER BY created_at DESC, id DESC
    LIMIT 2
"));
$activityMediaRows = portal_fetch_all($conn->query("
    SELECT title, image, created_at, 'activity' AS type
    FROM activities
    WHERE image IS NOT NULL AND image <> ''
    ORDER BY COALESCE(event_date, DATE(created_at)) DESC, id DESC
    LIMIT 2
"));
$galleryItems = array_slice(array_merge($mediaRows, $activityMediaRows), 0, 4);

$deptCards = [
    ['title' => "Da'wah", 'copy' => 'Programs for outreach, reminders, and student engagement.'],
    ['title' => 'Education', 'copy' => 'Lectures, seminars, and academic support across campus.'],
    ['title' => 'Sisters Affairs', 'copy' => 'Programs and support systems for female members.'],
    ['title' => 'Welfare', 'copy' => 'Member support, advocacy, and practical assistance.'],
    ['title' => 'Sports', 'copy' => 'Healthy competition, teamwork, and community spirit.'],
    ['title' => 'ICT', 'copy' => 'Digital tools, systems, and portal support.'],
    ['title' => 'Publicity', 'copy' => 'Branding, announcements, media, and communication.'],
    ['title' => 'Finance', 'copy' => 'Transparent records, stewardship, and reporting.'],
];

$faqItems = [
    ['q' => 'How do I join MSSN Connect?', 'a' => 'Create an account using your registration number, then wait for admin review if your chapter requires approval.'],
    ['q' => 'Can I access resources on mobile?', 'a' => 'Yes. The portal is fully responsive and optimized for phones, tablets, and desktops.'],
    ['q' => 'Does the portal support notifications?', 'a' => 'Yes. Members receive in-app notifications and unread counts in the dashboard.'],
    ['q' => 'Can events use QR attendance?', 'a' => 'Yes. Event QR attendance is ready for supported activities and admin workflows.'],
];

$year = date('Y');

portal_render_public_page_start(
    'Home',
    'MSSN Connect is the premium digital management portal for the Muslim Students\' Society of Nigeria, Al-Qalam University Katsina.',
    'home'
);
?>
<section id="top" class="mx-auto max-w-7xl px-4 pb-10 pt-8 sm:px-6 lg:px-8 lg:pt-12">
    <div class="overflow-hidden rounded-[2.5rem] border border-emerald-100 bg-white/90 shadow-soft backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/90">
        <div class="grid gap-8 p-6 lg:grid-cols-[1.15fr,0.85fr] lg:p-10">
            <div class="flex flex-col justify-between gap-8">
                <div class="space-y-6">
                    <span class="inline-flex rounded-full border border-emerald-100 bg-emerald-50 px-4 py-2 text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        Muslim Students' Society of Nigeria
                    </span>
                    <div class="space-y-4">
                        <p class="text-sm font-semibold uppercase tracking-[0.28em] text-slate-500 dark:text-slate-400">Al-Qalam University Katsina</p>
                        <h1 class="max-w-3xl text-4xl font-bold leading-tight text-slate-950 dark:text-white sm:text-5xl lg:text-6xl">
                            The enterprise portal for MSSN operations, member engagement, and Islamic student life.
                        </h1>
                        <p class="max-w-2xl text-base leading-8 text-slate-600 dark:text-slate-300">
                            Manage announcements, events, documents, prayer times, and student profiles through a polished portal designed for modern leadership and community coordination.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="<?= e(portal_site_path('auth/register.php')) ?>" class="portal-btn-primary px-6 py-3 text-sm font-semibold">Join the portal</a>
                    <a href="<?= e(portal_site_path('auth/login.php')) ?>" class="portal-btn-secondary px-6 py-3 text-sm font-semibold">Member login</a>
                    <a href="#events" class="portal-btn-ghost px-6 py-3 text-sm font-semibold">Explore events</a>
                </div>

                <div class="grid gap-4 sm:grid-cols-4">
                    <div class="portal-card p-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Members</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950 dark:text-white"><?= e($counts['members']) ?></p>
                    </div>
                    <div class="portal-card p-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Announcements</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950 dark:text-white"><?= e($counts['announcements']) ?></p>
                    </div>
                    <div class="portal-card p-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Activities</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950 dark:text-white"><?= e($counts['activities']) ?></p>
                    </div>
                    <div class="portal-card p-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Resources</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950 dark:text-white"><?= e($counts['resources']) ?></p>
                    </div>
                </div>
            </div>

            <div class="portal-hero-graphic portal-shadow-strong relative overflow-hidden rounded-[2rem] p-6 text-white">
                <div class="absolute inset-0 bg-gradient-to-br from-emerald-950/20 via-transparent to-gold-500/10"></div>
                <div class="relative z-10 grid h-full gap-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-3xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                            <p class="text-xs uppercase tracking-[0.24em] text-emerald-50/80">Current Session</p>
                            <p class="mt-3 text-2xl font-bold">2025/2026</p>
                            <p class="mt-2 text-sm text-emerald-50/80">Academic and spiritual coordination</p>
                        </div>
                        <div class="rounded-3xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                            <p class="text-xs uppercase tracking-[0.24em] text-emerald-50/80">Portal Status</p>
                            <p class="mt-3 text-2xl font-bold">Live</p>
                            <p class="mt-2 text-sm text-emerald-50/80">Notifications, attendance, and resources online</p>
                        </div>
                    </div>
                    <div class="flex flex-1 items-end">
                        <div class="w-full rounded-[2rem] border border-white/15 bg-slate-950/35 p-6 backdrop-blur">
                            <div class="flex items-center gap-4">
                                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white p-2">
                                    <img src="<?= e(portal_site_path('assets/images/mssn-logo.png')) ?>" alt="MSSN Logo" class="h-full w-full object-contain">
                                </div>
                                <div>
                                    <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">MSSN Connect</p>
                                    <p class="mt-1 text-lg font-semibold">Faith. Knowledge. Brotherhood.</p>
                                </div>
                            </div>
                            <div class="mt-6 grid gap-3 sm:grid-cols-3">
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <p class="text-xs uppercase tracking-[0.24em] text-emerald-50/70">Prayer</p>
                                    <p class="mt-2 text-sm font-semibold">Always visible in dashboard</p>
                                </div>
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <p class="text-xs uppercase tracking-[0.24em] text-emerald-50/70">Events</p>
                                    <p class="mt-2 text-sm font-semibold">Attendance and QR ready</p>
                                </div>
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <p class="text-xs uppercase tracking-[0.24em] text-emerald-50/70">Files</p>
                                    <p class="mt-2 text-sm font-semibold">Document center with downloads</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="about" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="grid gap-6 lg:grid-cols-[0.92fr,1.08fr]">
        <article class="portal-card p-8" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">About MSSN</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">A student society built on worship, leadership, and service.</h2>
            <p class="mt-4 text-sm leading-7 text-slate-600 dark:text-slate-300">
                MSSN at Al-Qalam University Katsina exists to strengthen Islamic identity, support student welfare, and create a disciplined environment for academic excellence.
            </p>
        </article>
        <article class="portal-card portal-card-soft p-8" data-reveal>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-emerald-100 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Mission</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">To nurture a generation of morally upright, academically excellent, and service-oriented Muslim students.</p>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Vision</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">To build a connected campus society where faith, knowledge, and leadership thrive together.</p>
                </div>
            </div>
        </article>
    </div>
</section>

<section id="departments" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex items-end justify-between gap-4" data-reveal>
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Departments</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Structured teams powering chapter life.</h2>
        </div>
        <a href="#contact" class="hidden text-sm font-semibold text-emerald-700 sm:inline">Become part of the work</a>
    </div>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($deptCards as $card): ?>
            <article class="portal-card p-5" data-reveal>
                <h3 class="text-lg font-semibold text-slate-950 dark:text-white"><?= e($card['title']) ?></h3>
                <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= e($card['copy']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section id="events" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="grid gap-6 xl:grid-cols-[0.95fr,1.05fr]">
        <article class="portal-card p-8" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Latest Announcements</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Official updates with immediate relevance.</h2>
            <p class="mt-4 text-sm leading-7 text-slate-600 dark:text-slate-300">Members see chapter notices, academic reminders, and executive communication in one place.</p>
            <div class="mt-6 space-y-4">
                <?php foreach ($announcements as $announcement): ?>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-5 dark:border-slate-800 dark:bg-slate-950/50">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700"><?= e($announcement['category'] ?: 'General') ?></p>
                                <h3 class="mt-2 text-lg font-semibold text-slate-950 dark:text-white"><?= e($announcement['title']) ?></h3>
                            </div>
                            <span class="text-xs text-slate-400"><?= e(date('M j', strtotime((string) $announcement['created_at']))) ?></span>
                        </div>
                        <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= e(portal_excerpt((string) $announcement['content'], 140)) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="portal-card p-8" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Upcoming Events</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Programs, lectures, and campus gatherings.</h2>
            <div class="mt-6 space-y-4">
                <?php foreach ($activities as $activity): ?>
                    <div class="flex items-start gap-4 rounded-2xl border border-slate-200 p-5 dark:border-slate-800">
                        <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <span class="text-xs font-semibold uppercase"><?= e($activity['event_date'] ? date('M', strtotime((string) $activity['event_date'])) : 'Soon') ?></span>
                            <span class="text-lg font-bold"><?= e($activity['event_date'] ? date('d', strtotime((string) $activity['event_date'])) : '--') ?></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-semibold text-slate-950 dark:text-white"><?= e($activity['title']) ?></h3>
                                <span class="portal-badge"><?= e($activity['status'] ?: 'upcoming') ?></span>
                            </div>
                            <p class="mt-2 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= e(portal_excerpt((string) $activity['description'], 120)) ?></p>
                            <p class="mt-3 text-xs text-slate-500 dark:text-slate-400"><?= e($activity['location'] ?: 'Venue to be announced') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
    </div>
</section>

<section id="resources" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="grid gap-6 xl:grid-cols-[1.05fr,0.95fr]">
        <article class="portal-card p-8" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Document Center</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Shared files, study notes, and chapter records.</h2>
            <div class="mt-6 grid gap-4">
                <?php foreach ($resources as $resource): ?>
                    <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 p-5 dark:border-slate-800">
                        <div>
                            <p class="text-sm font-semibold text-slate-950 dark:text-white"><?= e($resource['title']) ?></p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400"><?= e($resource['category'] ?: 'General') ?><?= !empty($resource['department']) ? ' • ' . e($resource['department']) : '' ?></p>
                        </div>
                        <span class="portal-badge"><?= e(strtoupper(pathinfo((string) $resource['file'], PATHINFO_EXTENSION) ?: 'FILE')) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="portal-card p-8" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Gallery Preview</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Moments from the chapter.</h2>
            <div class="mt-6 grid grid-cols-2 gap-4">
                <?php if ($galleryItems !== []): ?>
                    <?php foreach ($galleryItems as $item): ?>
                        <div class="overflow-hidden rounded-[1.5rem] border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?= e(portal_upload_url((string) $item['image'])) ?>" alt="<?= e($item['title']) ?>" class="h-40 w-full object-cover">
                            <?php else: ?>
                                <div class="flex h-40 items-center justify-center bg-emerald-950 text-white">
                                    <img src="<?= e(portal_site_path('assets/images/auk-logo.png')) ?>" alt="Al-Qalam University" class="h-16 w-16 object-contain">
                                </div>
                            <?php endif; ?>
                            <div class="p-4">
                                <p class="text-sm font-semibold text-slate-950 dark:text-white"><?= e($item['title']) ?></p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400"><?= e(ucfirst((string) $item['type'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="portal-empty col-span-2">Gallery highlights will appear after members upload photos and event media.</div>
                <?php endif; ?>
            </div>
        </article>
    </div>
</section>

<section id="testimonials" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div data-reveal>
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Testimonials</p>
        <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Designed for real chapter work, not demo fluff.</h2>
    </div>
    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <article class="portal-card p-6" data-reveal>
            <p class="text-sm leading-7 text-slate-600 dark:text-slate-300">“The dashboard finally feels like an organization-grade system. We can communicate faster and keep records in one place.”</p>
            <p class="mt-5 text-sm font-semibold text-slate-950 dark:text-white">Chapter executive</p>
        </article>
        <article class="portal-card p-6" data-reveal>
            <p class="text-sm leading-7 text-slate-600 dark:text-slate-300">“Announcements, prayer times, and event follow-up are easier to track now. The interface is calm and modern.”</p>
            <p class="mt-5 text-sm font-semibold text-slate-950 dark:text-white">Student member</p>
        </article>
        <article class="portal-card p-6" data-reveal>
            <p class="text-sm leading-7 text-slate-600 dark:text-slate-300">“We can manage attendance and documents without the clutter of a typical school project portal.”</p>
            <p class="mt-5 text-sm font-semibold text-slate-950 dark:text-white">Admin team</p>
        </article>
    </div>
</section>

<section id="faq" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div data-reveal>
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">FAQ</p>
        <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Common questions from members.</h2>
    </div>
    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <?php foreach ($faqItems as $faq): ?>
            <article class="portal-card p-6" data-reveal>
                <h3 class="text-lg font-semibold text-slate-950 dark:text-white"><?= e($faq['q']) ?></h3>
                <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= e($faq['a']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section id="contact" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="portal-shadow-strong rounded-[2.5rem] border border-emerald-100 bg-emerald-950 p-8 text-white">
        <div class="grid gap-8 lg:grid-cols-[1.1fr,0.9fr] lg:items-end">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-200">Contact</p>
                <h2 class="mt-3 text-3xl font-bold">Ready to connect with MSSN Al-Qalam University Katsina?</h2>
                <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
                    Reach the chapter secretariat, log in as a member, or register to join the portal and begin managing your MSSN journey in one place.
                </p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <a href="<?= e(portal_site_path('auth/login.php')) ?>" class="rounded-2xl bg-white px-5 py-4 text-center text-sm font-semibold text-emerald-900">Login</a>
                <a href="<?= e(portal_site_path('auth/register.php')) ?>" class="rounded-2xl border border-white/20 px-5 py-4 text-center text-sm font-semibold text-white">Register</a>
                <div class="rounded-2xl border border-white/10 bg-white/10 p-4 sm:col-span-2">
                    <p class="text-xs uppercase tracking-[0.24em] text-emerald-100">Office</p>
                    <p class="mt-2 text-sm text-emerald-50/85">Muslim Students' Society of Nigeria, Al-Qalam University Katsina</p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
portal_render_public_page_end();
