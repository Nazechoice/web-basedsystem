<?php

require_once __DIR__ . '/../includes/ui.php';

$departments = [
    ['title' => "Da'wah", 'copy' => 'Guidance, reminders, and outreach.'],
    ['title' => 'Education', 'copy' => 'Academic support, seminars, and lectures.'],
    ['title' => 'Sisters Affairs', 'copy' => 'Safe, dedicated support for sisters.'],
    ['title' => 'Welfare', 'copy' => 'Care, support, and practical assistance.'],
    ['title' => 'Sports', 'copy' => 'Healthy engagement and student unity.'],
    ['title' => 'ICT', 'copy' => 'Digital systems, communication, and portal support.'],
];

portal_render_public_page_start(
    'About',
    'Learn how MSSN Connect supports the Muslim Students\' Society of Nigeria at Al-Qalam University Katsina.',
    'about'
);
?>
<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="grid gap-6 lg:grid-cols-[1.05fr,0.95fr]">
        <article class="portal-card p-8" data-reveal>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Our Story</p>
            <h1 class="mt-3 text-4xl font-bold text-slate-950 dark:text-white">A modern digital home for a historic student community.</h1>
            <p class="mt-4 text-sm leading-7 text-slate-600 dark:text-slate-300">
                MSSN Connect centralizes communication, records, events, and student participation so the chapter can operate with clarity, dignity, and efficiency.
            </p>
        </article>
        <article class="portal-card portal-card-soft p-8" data-reveal>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-emerald-100 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Mission</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">To nurture disciplined, knowledgeable, and service-oriented Muslim students.</p>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Vision</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">To be the most organized and spiritually vibrant student chapter in the university.</p>
                </div>
            </div>
        </article>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($departments as $department): ?>
            <article class="portal-card p-6" data-reveal>
                <h2 class="text-lg font-semibold text-slate-950 dark:text-white"><?= e($department['title']) ?></h2>
                <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-300"><?= e($department['copy']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php portal_render_public_page_end(); ?>
