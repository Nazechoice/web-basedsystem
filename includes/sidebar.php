<?php
require_once __DIR__ . '/app.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
    <div class="w-64 bg-green-800 text-white min-h-screen p-5">
    <h2 class="text-2xl font-bold mb-6">MSSN Admin</h2>

    <ul class="space-y-3">
        <li><a href="<?= e(portal_site_path('admin/dashboard.php')) ?>" class="block hover:bg-green-700 p-2 rounded">Dashboard</a></li>
        <li><a href="<?= e(portal_site_path('admin/activities.php')) ?>" class="block hover:bg-green-700 p-2 rounded">Activities</a></li>
        <li><a href="<?= e(portal_site_path('admin/announcements.php')) ?>" class="block hover:bg-green-700 p-2 rounded">Announcements</a></li>
        <li><a href="<?= e(portal_site_path('auth/logout.php')) ?>" class="block hover:bg-red-600 p-2 rounded">Logout</a></li>
    </ul>
</div>
    
</body>
</html>
