<?php

require_once __DIR__ . '/../includes/app.php';

portal_require_login();
portal_require_csrf();

header('Content-Type: application/json; charset=utf-8');

$userId = portal_user_id();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$notificationId = isset($_POST['notification_id']) ? (int) $_POST['notification_id'] : null;
$markAll = isset($_POST['mark_all']) && $_POST['mark_all'] === '1';

portal_mark_notification_read($conn, $userId, $markAll ? null : $notificationId);

echo json_encode([
    'success' => true,
    'unread_count' => portal_notification_unread_count($conn, $userId),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
