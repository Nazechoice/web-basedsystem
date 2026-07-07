<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

$type = $_GET['type'] ?? '';
$items = [];

if ($type === 'announcements') {
    $announcementTextColumn = 'content';
    $announcementColumnCheck = $conn->query("SHOW COLUMNS FROM announcements LIKE 'content'");
    if (!$announcementColumnCheck || $announcementColumnCheck->num_rows === 0) {
        $announcementTextColumn = 'message';
    }

    $result = $conn->query("SELECT title, {$announcementTextColumn} AS body, created_at FROM announcements ORDER BY created_at DESC, id DESC LIMIT 6");

    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'title' => $row['title'],
            'content' => $row['body'],
            'date' => date('M j, Y', strtotime($row['created_at'])),
        ];
    }
} elseif ($type === 'activities') {
    $result = $conn->query("
        SELECT title, description, status, event_date, event_time, location, created_at
        FROM activities
        ORDER BY
            CASE WHEN event_date IS NULL THEN 1 ELSE 0 END ASC,
            event_date ASC,
            created_at DESC,
            id DESC
        LIMIT 6
    ");

    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'title' => $row['title'],
            'description' => $row['description'],
            'date' => date('M j, Y', strtotime($row['created_at'])),
            'status' => ucfirst((string) ($row['status'] ?? '')),
            'event_date' => !empty($row['event_date']) ? date('M j, Y', strtotime($row['event_date'])) : '',
            'event_time' => !empty($row['event_time']) ? date('g:i A', strtotime((string) $row['event_time'])) : '',
            'location' => $row['location'] ?? '',
        ];
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Unsupported feed type']);
    exit();
}

echo json_encode(['items' => $items]);
?>
