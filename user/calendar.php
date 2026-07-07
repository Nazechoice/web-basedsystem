<?php
require_once __DIR__ . '/bootstrap.php';

$activities = $conn->query("SELECT title, created_at, status, event_date, event_time, location FROM activities ORDER BY COALESCE(event_date, DATE(created_at)) DESC, id DESC LIMIT 200");
$calendarEvents = [];
$firstScheduledDate = null;
if ($activities) {
    while ($row = $activities->fetch_assoc()) {
        $rawDate = !empty($row['event_date']) ? $row['event_date'] : $row['created_at'];
        $dayKey = date('Y-m-d', strtotime($rawDate));
        if (!isset($calendarEvents[$dayKey])) {
            $calendarEvents[$dayKey] = [];
        }
        $calendarEvents[$dayKey][] = [
            'title' => $row['title'],
            'status' => $row['status'] ?: 'upcoming',
            'time' => $row['event_time'] ?: '',
            'location' => $row['location'] ?: '',
        ];
        if ($firstScheduledDate === null) {
            $firstScheduledDate = $dayKey;
        }
    }
}
ksort($calendarEvents);

user_page_start('Calendar', 'calendar', 'Plan and track activities with a full monthly calendar view.');
?>
<section class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card overflow-hidden">
        <div class="portal-soft-gradient p-7 text-white">
            <div class="flex flex-wrap items-center gap-3">
                <span class="portal-badge border-0 bg-white/15 text-white">Calendar</span>
                <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e(count($calendarEvents)) ?> active dates</span>
            </div>
            <h2 class="mt-5 text-3xl font-bold leading-tight sm:text-4xl">Plan your society schedule with a clean monthly overview.</h2>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-emerald-50/85">
                Use the calendar to jump between activity dates and inspect what is happening on each day without leaving the portal shell.
            </p>
        </div>

        <div class="grid gap-4 p-7 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Scheduled dates</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e(count($calendarEvents)) ?></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Focus</p>
                <p class="mt-2 text-sm font-semibold text-slate-900">Monthly activity planning</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Default day</p>
                <p class="mt-2 text-sm font-semibold text-slate-900"><?= e($firstScheduledDate ? date('M j, Y', strtotime($firstScheduledDate)) : 'Today') ?></p>
            </div>
        </div>
    </article>

    <aside class="portal-card p-7">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Day overview</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900">Selected day events</h2>
        <p class="mt-3 text-sm leading-7 text-slate-600">Tap any date in the month grid to inspect the events scheduled for that day.</p>
        <div id="selected-day-events" class="mt-5 space-y-3 text-sm text-slate-700">
            <div class="portal-empty">Click a date to inspect events.</div>
        </div>
    </aside>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
    <article class="portal-card p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 id="calendar-month" class="text-2xl font-bold text-slate-900"></h2>
            <div class="flex flex-wrap items-center gap-2">
                <button id="prev-month" class="portal-btn-secondary px-4 py-2.5 text-sm font-semibold">Previous</button>
                <button id="today-month" class="portal-btn-primary px-4 py-2.5 text-sm font-semibold">Today</button>
                <button id="next-month" class="portal-btn-secondary px-4 py-2.5 text-sm font-semibold">Next</button>
            </div>
        </div>

        <div class="mb-3 grid grid-cols-7 gap-2 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
        </div>
        <div id="calendar-grid" class="grid grid-cols-7 gap-2"></div>
    </article>

    <article class="portal-card p-6">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Legend</p>
        <h2 class="mt-2 text-xl font-bold text-slate-900">How to read the schedule</h2>
        <div class="mt-5 space-y-3">
            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                <span class="text-sm text-slate-600">Upcoming</span>
                <span class="portal-badge bg-sky-100 text-sky-700">Blue</span>
            </div>
            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                <span class="text-sm text-slate-600">Ongoing</span>
                <span class="portal-badge bg-amber-100 text-amber-700">Amber</span>
            </div>
            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                <span class="text-sm text-slate-600">Completed</span>
                <span class="portal-badge bg-emerald-100 text-emerald-700">Green</span>
            </div>
        </div>
    </article>
</section>

<script>
const eventMap = <?= json_encode($calendarEvents, JSON_UNESCAPED_SLASHES) ?>;
const monthTitle = document.getElementById('calendar-month');
const grid = document.getElementById('calendar-grid');
const eventsPanel = document.getElementById('selected-day-events');
const initialKey = <?= json_encode($firstScheduledDate) ?>;

let cursor = new Date();
cursor.setDate(1);

function pad(n) {
    return String(n).padStart(2, '0');
}

function dayKey(year, month, day) {
    return `${year}-${pad(month + 1)}-${pad(day)}`;
}

function statusClass(status) {
    if (status === 'ongoing') {
        return 'bg-amber-100 text-amber-700';
    }
    if (status === 'completed') {
        return 'bg-emerald-100 text-emerald-700';
    }
    return 'bg-sky-100 text-sky-700';
}

function renderEvents(key) {
    const events = eventMap[key] || [];
    if (events.length === 0) {
        eventsPanel.innerHTML = `<div class="portal-empty">No activities on ${key}.</div>`;
        return;
    }

    eventsPanel.innerHTML = events.map((event, idx) => `
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-center justify-between gap-3">
                <div class="text-xs uppercase tracking-[0.2em] text-slate-400">Event ${idx + 1}</div>
                <span class="portal-badge ${statusClass(event.status)}">${event.status.charAt(0).toUpperCase() + event.status.slice(1)}</span>
            </div>
            <div class="mt-3 font-semibold text-slate-900">${event.title}</div>
            <div class="mt-2 text-xs text-slate-500">${key}</div>
            <div class="mt-2 text-sm text-slate-600">${event.time ? 'Time: ' + event.time : 'Time: TBA'}</div>
            <div class="text-sm text-slate-600">${event.location ? 'Venue: ' + event.location : 'Venue: TBA'}</div>
        </div>
    `).join('');
}

function renderCalendar() {
    const year = cursor.getFullYear();
    const month = cursor.getMonth();
    const firstWeekday = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const today = new Date();
    const todayKey = dayKey(today.getFullYear(), today.getMonth(), today.getDate());

    monthTitle.textContent = cursor.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
    grid.innerHTML = '';

    for (let i = 0; i < firstWeekday; i++) {
        const filler = document.createElement('div');
        filler.className = 'min-h-28 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70';
        grid.appendChild(filler);
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const key = dayKey(year, month, day);
        const hasEvent = !!eventMap[key];
        const isToday = key === todayKey;
        const cell = document.createElement('button');
        cell.type = 'button';
        cell.className = `min-h-28 rounded-2xl border p-3 text-left transition hover:-translate-y-0.5 ${
            isToday ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200 bg-white hover:bg-slate-50'
        }`;
        cell.innerHTML = `
            <div class="flex items-start justify-between">
                <span class="text-sm font-semibold text-slate-900">${day}</span>
                ${hasEvent ? '<span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-600"></span>' : ''}
            </div>
            <div class="mt-3 text-xs text-slate-500">${hasEvent ? eventMap[key].length + ' event(s)' : 'No event'}</div>
        `;
        cell.addEventListener('click', () => renderEvents(key));
        grid.appendChild(cell);
    }
}

document.getElementById('prev-month').addEventListener('click', () => {
    cursor = new Date(cursor.getFullYear(), cursor.getMonth() - 1, 1);
    renderCalendar();
});

document.getElementById('next-month').addEventListener('click', () => {
    cursor = new Date(cursor.getFullYear(), cursor.getMonth() + 1, 1);
    renderCalendar();
});

document.getElementById('today-month').addEventListener('click', () => {
    cursor = new Date();
    cursor.setDate(1);
    renderCalendar();
});

renderCalendar();
if (initialKey && eventMap[initialKey]) {
    renderEvents(initialKey);
}
</script>
<?php user_page_end(); ?>
