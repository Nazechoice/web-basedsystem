<?php

require_once __DIR__ . '/../includes/app.php';

portal_require_login();

header('Content-Type: application/json; charset=utf-8');

$userId = portal_user_id();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$notifications = portal_fetch_user_notifications($conn, $userId, 8);
$latestId = 0;
if ($notifications !== []) {
    $latestId = (int) ($notifications[0]['id'] ?? 0);
}

echo json_encode([
    'success' => true,
    'unread_count' => portal_notification_unread_count($conn, $userId),
    'latest_id' => $latestId,
    'notifications' => $notifications,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
