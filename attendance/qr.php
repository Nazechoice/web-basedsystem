<?php

require_once __DIR__ . '/../includes/app.php';

portal_require_role('admin');

$activityId = isset($_GET['activity_id']) ? (int) $_GET['activity_id'] : 0;
$stmt = $conn->prepare("SELECT id, title, qr_token FROM activities WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $activityId);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$activity || empty($activity['qr_token'])) {
    http_response_code(404);
    exit('QR code is not available for this activity.');
}

$autoload = __DIR__ . '/../vendor/autoload.php';
$checkInUrl = portal_absolute_url('attendance/checkin.php?token=' . urlencode((string) $activity['qr_token']));

if (!is_file($autoload)) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "QR dependency is not installed yet.\n";
    echo $checkInUrl;
    exit();
}

require_once $autoload;

$renderer = new \BaconQrCode\Renderer\ImageRenderer(
    new \BaconQrCode\Renderer\RendererStyle\RendererStyle(360, 18),
    new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
);
$writer = new \BaconQrCode\Writer($renderer);

header('Content-Type: image/svg+xml; charset=utf-8');
echo $writer->writeString($checkInUrl);
