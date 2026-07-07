<?php
require_once __DIR__ . '/app.php';

if (session_status() === PHP_SESSION_NONE) session_start();
?>
<aside class="w-72 bg-green-900 text-white min-h-screen hidden md:flex md:flex-col">
    <div class="px-5 py-4 border-b border-green-800">
        <div class="text-xl font-bold">MSSN Admin</div>
        <div class="text-xs text-green-200 mt-1">Control center</div>
    </div>

    <nav class="px-3 py-4 space-y-1 text-sm">
           <a href="<?= e(portal_site_path('public/index.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Landing Page</a>
        <a href="<?= e(portal_site_path('admin/dashboard.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Dashboard</a>
        <a href="<?= e(portal_site_path('admin/users.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Members</a>
        <a href="<?= e(portal_site_path('admin/activities.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Activities</a>
        <a href="<?= e(portal_site_path('admin/announcements.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Announcements</a>
        <a href="<?= e(portal_site_path('admin/lectures.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Lectures</a>
        <a href="<?= e(portal_site_path('admin/resources.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Documents</a>
        <a href="<?= e(portal_site_path('admin/calendar.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Calendar</a>
        <a href="<?= e(portal_site_path('admin/prayer.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Prayer Time</a>
        <a href="<?= e(portal_site_path('admin/logs.php')) ?>" class="block rounded-lg px-3 py-2 hover:bg-green-800">Logs</a>
    </nav>

    <div class="mx-3 mt-2 rounded-xl bg-green-800/70 p-3">
        <div class="text-xs uppercase tracking-wide text-green-200">Quick Create</div>
        <div class="mt-3 grid grid-cols-1 gap-2 text-sm">
            <a href="<?= e(portal_site_path('admin/activities.php')) ?>" class="rounded-md bg-green-700 px-3 py-2 hover:bg-green-600">+ Add Activity</a>
            <a href="<?= e(portal_site_path('admin/announcements.php')) ?>" class="rounded-md bg-green-700 px-3 py-2 hover:bg-green-600">+ Add Announcement</a>
            <a href="<?= e(portal_site_path('admin/lectures.php')) ?>" class="rounded-md bg-green-700 px-3 py-2 hover:bg-green-600">+ Add Lecture</a>
            <a href="<?= e(portal_site_path('admin/resources.php')) ?>" class="rounded-md bg-green-700 px-3 py-2 hover:bg-green-600">+ Add Resource</a>
            <a href="<?= e(portal_site_path('admin/prayer.php')) ?>" class="rounded-md bg-green-700 px-3 py-2 hover:bg-green-600">+ Add Prayer Time</a>
        </div>
    </div>

    <div class="mt-auto p-3">
        <a href="<?= e(portal_site_path('auth/logout.php')) ?>" class="block rounded-lg px-3 py-2 text-sm bg-red-700 hover:bg-red-600">Logout</a>
    </div>
</aside>
