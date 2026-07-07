<?php
require_once __DIR__ . '/bootstrap.php';

$prayer = $conn->query("SELECT fajr, dhuhr, asr, maghrib, isha FROM prayer ORDER BY id DESC LIMIT 1");
$prayerData = $prayer ? $prayer->fetch_assoc() : null;
$todayLabel = date('l, F j, Y');
$prayerNames = [
    'fajr' => 'Fajr',
    'dhuhr' => 'Dhuhr',
    'asr' => 'Asr',
    'maghrib' => 'Maghrib',
    'isha' => 'Isha',
];

user_page_start('Prayer Times', 'prayer', 'Compare the timetable set by admin with live prayer times from the Aladhan API for Katsina.');
?>
<section class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card overflow-hidden border-emerald-100">
        <div class="portal-soft-gradient p-7 text-white">
            <div class="flex flex-wrap items-center gap-3">
                <span class="portal-badge border-0 bg-white/15 text-white">Prayer Center</span>
                <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($todayLabel) ?></span>
            </div>
            <h2 class="mt-5 text-3xl font-bold leading-tight sm:text-4xl">A calm, readable prayer timetable for the MSSN community.</h2>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
                Review the admin-set timetable at a glance, then compare it with the live Katsina schedule when you need to confirm the current timing.
            </p>
        </div>

        <div class="grid gap-4 p-7 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Location</p>
                <p class="mt-2 font-semibold text-slate-900">Al-Qalam University</p>
                <p class="text-sm text-slate-500">Katsina</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Reference</p>
                <p class="mt-2 font-semibold text-slate-900">Admin timetable</p>
                <p class="text-sm text-slate-500">Latest stored schedule</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Live Source</p>
                <p class="mt-2 font-semibold text-slate-900">Aladhan API</p>
                <p class="text-sm text-slate-500">Katsina, Nigeria</p>
            </div>
        </div>
    </article>

    <article class="portal-card p-7">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Live status</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900">Current prayer watch</h2>
        <p class="mt-3 text-sm leading-7 text-slate-600">A quick visual comparison of the current day and the live timetable source.</p>
        <div id="live-prayer-status" class="portal-skeleton mt-5 h-24 rounded-2xl"></div>
        <div id="live-prayer-grid" class="mt-5 hidden grid-cols-2 gap-4"></div>
    </article>
</section>

<section class="mt-6 grid gap-6 lg:grid-cols-[1.1fr,0.9fr]">
    <article class="portal-card p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Community timetable</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900">Admin-set prayer times</h2>
            </div>
            <span class="portal-badge portal-badge-gold">Local schedule</span>
        </div>

        <?php if ($prayerData): ?>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <?php foreach ($prayerNames as $key => $label): ?>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 transition hover:border-emerald-200 hover:bg-emerald-50/70">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-500"><?= e($label) ?></p>
                        <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($prayerData[$key]) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="mt-6">
                <?php render_empty_state('No prayer times have been set by the admin yet.'); ?>
            </div>
        <?php endif; ?>
    </article>

    <article class="portal-card p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Daily rhythm</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900">Worship-friendly schedule</h2>
            </div>
            <span class="portal-badge">Compare live</span>
        </div>
        <div class="mt-6 space-y-3">
            <?php foreach ([
                ['label' => 'Fajr', 'note' => 'Start the day with a calm reminder.'],
                ['label' => 'Dhuhr', 'note' => 'Midday checkpoint for the campus community.'],
                ['label' => 'Asr', 'note' => 'Afternoon pause before evening activities.'],
                ['label' => 'Maghrib', 'note' => 'A shared moment at sunset.'],
                ['label' => 'Isha', 'note' => 'The final prayer for the night.'],
            ] as $item): ?>
                <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-4">
                    <div>
                        <p class="font-semibold text-slate-900"><?= e($item['label']) ?></p>
                        <p class="text-sm text-slate-500"><?= e($item['note']) ?></p>
                    </div>
                    <i class="fa-solid fa-mosque text-emerald-700"></i>
                </div>
            <?php endforeach; ?>
        </div>
    </article>
</section>

<script>
const prayerLabels = ['Fajr', 'Dhuhr', 'Asr', 'Maghrib', 'Isha'];
const liveStatus = document.getElementById('live-prayer-status');
const liveGrid = document.getElementById('live-prayer-grid');

fetch('https://api.aladhan.com/v1/timingsByCity?city=Katsina&country=Nigeria&method=1')
    .then((response) => response.json())
    .then((payload) => {
        const timings = payload?.data?.timings;
        if (!timings) {
            throw new Error('Prayer data unavailable');
        }

        liveStatus.remove();
        liveGrid.innerHTML = prayerLabels.map((label) => `
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">${label}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">${timings[label] ?? '-'}</p>
            </div>
        `).join('');
        liveGrid.classList.remove('hidden');
        liveGrid.classList.add('grid');
    })
    .catch(() => {
        liveStatus.className = 'rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-700';
        liveStatus.textContent = 'Live prayer times could not be loaded right now.';
    });
</script>
<?php user_page_end(); ?>
