<?php

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_name('MSSNSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

if (!isset($_SESSION['portal_session_started_at'])) {
    $_SESSION['portal_session_started_at'] = time();
} elseif (time() - (int) $_SESSION['portal_session_started_at'] > 900) {
    session_regenerate_id(true);
    $_SESSION['portal_session_started_at'] = time();
}

function portal_normalize_role(?string $role): string
{
    $role = strtolower(trim((string) $role));

    return match ($role) {
        'admin', 'super_admin', 'administrator' => 'admin',
        'user', 'student', 'member' => 'user',
        default => $role,
    };
}

if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    $_SESSION['user']['role'] = portal_normalize_role($_SESSION['user']['role'] ?? '');
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/schema.php';

portal_apply_schema($conn);

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

function portal_current_user(): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    $user = $_SESSION['user'];
    $user['role'] = portal_normalize_role($user['role'] ?? '');
    $_SESSION['user'] = $user;

    return $user;
}

function portal_user_id(): ?int
{
    $user = portal_current_user();
    return $user ? (int) ($user['id'] ?? 0) : null;
}

function portal_is_admin(): bool
{
    $user = portal_current_user();
    return $user && portal_normalize_role($user['role'] ?? '') === 'admin';
}

function portal_require_login(): void
{
    if (!portal_current_user()) {
        header('Location: ../auth/login.php');
        exit();
    }
}

function portal_require_role(string $role): void
{
    portal_require_login();
    if (portal_normalize_role(portal_current_user()['role'] ?? '') !== portal_normalize_role($role)) {
        header('Location: ../auth/login.php');
        exit();
    }
}

function portal_normalize_reg_no(string $value): string
{
    return strtoupper(trim($value));
}

function portal_is_valid_reg_no(string $value): bool
{
    return (bool) preg_match('/^[A-Z]{2,5}\/[A-Z]{2,5}\/\d{2}\/\d{4}$/', $value);
}

function portal_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function portal_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(portal_csrf_token()) . '">';
}

function portal_verify_csrf(?string $token): bool
{
    $current = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $token !== '' && is_string($current) && hash_equals($current, $token);
}

function portal_require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!portal_verify_csrf(is_string($token) ? $token : null)) {
        http_response_code(419);
        exit('Security token mismatch. Please refresh the page and try again.');
    }
}

function portal_fetch_all(mysqli_result $result): array
{
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    return $rows;
}

function portal_has_column(mysqli $conn, string $table, string $column): bool
{
    return portal_schema_column_exists($conn, $table, $column);
}

function portal_format_datetime(?string $value, string $fallback = 'Not available'): string
{
    if (!$value) {
        return $fallback;
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : $fallback;
}

function portal_excerpt(string $text, int $limit = 160): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($text) <= $limit ? $text : mb_substr($text, 0, $limit - 3) . '...';
    }

    return strlen($text) <= $limit ? $text : substr($text, 0, $limit - 3) . '...';
}

function portal_project_root_url(): string
{
    if (PHP_SAPI === 'cli') {
        return '/praticalss';
    }

    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $projectRoot = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));

    if ($documentRoot !== '' && str_starts_with($projectRoot, $documentRoot)) {
        $path = substr($projectRoot, strlen($documentRoot));
        return $path !== '' ? $path : '/';
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('#^(.+?)/(admin|user|auth|api|attendance|analytics|notifications|events|logs)(/|$)#', $scriptName, $matches)) {
        return $matches[1];
    }

    return '/praticalss';
}

function portal_site_path(string $path = ''): string
{
    $base = rtrim(portal_project_root_url(), '/');
    return $base . '/' . ltrim($path, '/');
}

function portal_absolute_url(string $path = ''): string
{
    $base = rtrim(portal_project_root_url(), '/');
    $relative = '/' . ltrim($path, '/');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . $base . $relative;
}

function portal_asset_path(string $path = ''): string
{
    return portal_site_path('assets/' . ltrim($path, '/'));
}

function portal_upload_url(string $fileName): string
{
    return portal_site_path('uploads/' . rawurlencode($fileName));
}

function portal_uploads_directory(): string
{
    $path = realpath(__DIR__ . '/../uploads');
    if ($path !== false) {
        return $path;
    }

    $fallback = __DIR__ . '/../uploads';
    if (!is_dir($fallback)) {
        mkdir($fallback, 0775, true);
    }

    return (string) realpath($fallback);
}

function portal_public_upload_path(string $fileName): string
{
    return '../uploads/' . rawurlencode($fileName);
}

function portal_store_upload(string $fieldName, array $options): array
{
    $file = $_FILES[$fieldName] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose a file to upload.'];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'The selected file could not be uploaded.'];
    }

    $maxBytes = (int) ($options['max_bytes'] ?? 5 * 1024 * 1024);
    $allowedExtensions = array_map('strtolower', $options['allowed_extensions'] ?? []);
    $allowedMimePrefixes = $options['allowed_mime_prefixes'] ?? [];
    $allowedExactMime = $options['allowed_mime'] ?? [];
    $uploadDir = $options['directory'] ?? portal_uploads_directory();
    $prefix = preg_replace('/[^a-z0-9_-]/i', '', (string) ($options['prefix'] ?? 'upload'));

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));

    if ($maxBytes > 0 && (int) $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'The selected file is larger than the allowed size limit.'];
    }

    if ($allowedExtensions !== [] && !in_array($extension, $allowedExtensions, true)) {
        return ['ok' => false, 'error' => 'This file type is not allowed.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file((string) $file['tmp_name']) ?: 'application/octet-stream';

    if ($allowedExactMime !== [] && !in_array($mimeType, $allowedExactMime, true)) {
        $allowed = false;
        foreach ($allowedMimePrefixes as $prefixMatch) {
            if (str_starts_with($mimeType, $prefixMatch)) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            return ['ok' => false, 'error' => 'The uploaded file content is not permitted.'];
        }
    } elseif ($allowedExactMime === [] && $allowedMimePrefixes !== []) {
        $allowed = false;
        foreach ($allowedMimePrefixes as $prefixMatch) {
            if (str_starts_with($mimeType, $prefixMatch)) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            return ['ok' => false, 'error' => 'The uploaded file content is not permitted.'];
        }
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) pathinfo($originalName, PATHINFO_FILENAME));
    $safeBase = trim($safeBase, '_');
    if ($safeBase === '') {
        $safeBase = 'file';
    }

    $fileName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $safeBase . ($extension !== '' ? '.' . $extension : '');
    $targetPath = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
        return ['ok' => false, 'error' => 'The uploaded file could not be stored on the server.'];
    }

    return [
        'ok' => true,
        'filename' => $fileName,
        'path' => $targetPath,
        'size' => (int) $file['size'],
        'mime' => $mimeType,
        'original_name' => $originalName,
    ];
}

function portal_delete_uploaded_file(?string $fileName): void
{
    if (!$fileName) {
        return;
    }

    $path = portal_uploads_directory() . DIRECTORY_SEPARATOR . basename($fileName);
    if (is_file($path)) {
        unlink($path);
    }
}

function portal_sync_user_notifications(mysqli $conn, int $userId): void
{
    $sql = "
        INSERT IGNORE INTO user_notifications (user_id, notification_id, is_read)
        SELECT ?, n.id, 0
        FROM notifications n
    ";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
}

function portal_create_notification(mysqli $conn, string $title, string $message, string $type = 'general', ?string $link = null, ?int $createdBy = null): void
{
    $stmt = $conn->prepare("
        INSERT INTO notifications (title, message, type, link, created_by)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('ssssi', $title, $message, $type, $link, $createdBy);
    $stmt->execute();
    $notificationId = (int) $stmt->insert_id;
    $stmt->close();

    if ($notificationId <= 0) {
        return;
    }

    $insertRecipients = $conn->prepare("
        INSERT IGNORE INTO user_notifications (user_id, notification_id, is_read)
        SELECT id, ?, 0
        FROM users
    ");
    if ($insertRecipients) {
        $insertRecipients->bind_param('i', $notificationId);
        $insertRecipients->execute();
        $insertRecipients->close();
    }
}

function portal_mark_notification_read(mysqli $conn, int $userId, ?int $notificationId = null): void
{
    portal_sync_user_notifications($conn, $userId);

    if ($notificationId) {
        $stmt = $conn->prepare("
            UPDATE user_notifications
            SET is_read = 1, read_at = NOW()
            WHERE user_id = ? AND notification_id = ?
        ");
        if ($stmt) {
            $stmt->bind_param('ii', $userId, $notificationId);
            $stmt->execute();
            $stmt->close();
        }
        return;
    }

    $stmt = $conn->prepare("
        UPDATE user_notifications
        SET is_read = 1, read_at = NOW()
        WHERE user_id = ? AND is_read = 0
    ");
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
    }
}

function portal_notification_unread_count(mysqli $conn, int $userId): int
{
    portal_sync_user_notifications($conn, $userId);

    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM user_notifications WHERE user_id = ? AND is_read = 0");
    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return (int) ($row['total'] ?? 0);
}

function portal_fetch_user_notifications(mysqli $conn, int $userId, int $limit = 8): array
{
    portal_sync_user_notifications($conn, $userId);

    $stmt = $conn->prepare("
        SELECT
            n.id,
            COALESCE(NULLIF(n.title, ''), 'Portal Update') AS title,
            n.message,
            n.type,
            n.link,
            n.created_at,
            un.is_read
        FROM user_notifications un
        INNER JOIN notifications n ON n.id = un.notification_id
        WHERE un.user_id = ?
        ORDER BY n.created_at DESC, n.id DESC
        LIMIT ?
    ");
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result instanceof mysqli_result ? portal_fetch_all($result) : [];
    $stmt->close();

    foreach ($rows as &$row) {
        $row['created_label'] = portal_format_datetime($row['created_at'] ?? null);
        $row['message_excerpt'] = portal_excerpt((string) ($row['message'] ?? ''), 120);
    }
    unset($row);

    return $rows;
}

function portal_log_audit(mysqli $conn, string $action, string $targetType = 'system', ?int $targetId = null, string $summary = '', array $metadata = []): void
{
    $user = portal_current_user();
    $userId = $user ? (int) ($user['id'] ?? 0) : null;
    $userName = $user['name'] ?? null;
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $metadataJson = $metadata !== [] ? json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;

    $stmt = $conn->prepare("
        INSERT INTO audit_logs (user_id, user_name, action, target_type, target_id, summary, metadata, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        return;
    }

    $stmt->bind_param(
        'isssisss',
        $userId,
        $userName,
        $action,
        $targetType,
        $targetId,
        $summary,
        $metadataJson,
        $ipAddress
    );
    $stmt->execute();
    $stmt->close();
}

function portal_refresh_session_user(mysqli $conn): void
{
    $userId = portal_user_id();
    if (!$userId) {
        return;
    }

    $stmt = $conn->prepare("
        SELECT id, name, reg_no, email, role, department, level, bio, skills, social_links, profile_image
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($user) {
        $user['role'] = portal_normalize_role($user['role'] ?? '');
        $_SESSION['user'] = $user;
    }
}

function portal_social_links_from_request(): string
{
    $links = [
        'x' => trim((string) ($_POST['social_x'] ?? '')),
        'linkedin' => trim((string) ($_POST['social_linkedin'] ?? '')),
        'instagram' => trim((string) ($_POST['social_instagram'] ?? '')),
        'website' => trim((string) ($_POST['social_website'] ?? '')),
    ];

    foreach ($links as $key => $value) {
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
            $links[$key] = '';
        }
    }

    return json_encode($links, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
}

function portal_decode_social_links(?string $json): array
{
    if (!$json) {
        return ['x' => '', 'linkedin' => '', 'instagram' => '', 'website' => ''];
    }

    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return ['x' => '', 'linkedin' => '', 'instagram' => '', 'website' => ''];
    }

    return array_merge(['x' => '', 'linkedin' => '', 'instagram' => '', 'website' => ''], $decoded);
}

function portal_render_notification_widget(string $listUrl, string $basePrefix = '..'): void
{
    $feedUrl = portal_site_path('notifications/feed.php');
    $markUrl = portal_site_path('notifications/mark_read.php');
    $csrfToken = portal_csrf_token();
    ?>
    <div class="relative" data-notification-widget data-feed-url="<?= e($feedUrl) ?>" data-mark-url="<?= e($markUrl) ?>" data-list-url="<?= e($listUrl) ?>" data-csrf-token="<?= e($csrfToken) ?>">
        <button type="button" class="notification-toggle relative inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:border-emerald-200 hover:text-emerald-700">
            <span class="text-lg">🔔</span>
            <span class="notification-count absolute -right-1 -top-1 hidden min-w-[1.25rem] rounded-full bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white"></span>
        </button>
        <div class="notification-panel absolute right-0 top-14 hidden w-[22rem] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_24px_80px_rgba(15,23,42,0.18)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4">
                <div>
                    <p class="text-sm font-bold text-slate-900">Notifications</p>
                    <p class="text-xs text-slate-500">Live portal updates</p>
                </div>
                <button type="button" class="mark-all rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Mark all read</button>
            </div>
            <div class="notification-items max-h-96 overflow-y-auto bg-white"></div>
            <a href="<?= e($listUrl) ?>" class="block border-t border-slate-100 px-4 py-3 text-center text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Open notifications</a>
        </div>
    </div>
    <div id="portal-toast-stack" class="pointer-events-none fixed right-4 top-4 z-[100] flex w-full max-w-sm flex-col gap-3"></div>
    <script>
    (() => {
        const root = document.currentScript.previousElementSibling.previousElementSibling;
        if (!root) {
            return;
        }

        const toggle = root.querySelector('.notification-toggle');
        const panel = root.querySelector('.notification-panel');
        const list = root.querySelector('.notification-items');
        const counter = root.querySelector('.notification-count');
        const markAllButton = root.querySelector('.mark-all');
        const toastStack = document.getElementById('portal-toast-stack');
        const feedUrl = root.dataset.feedUrl;
        const markUrl = root.dataset.markUrl;
        const csrfToken = root.dataset.csrfToken;
        let hasLoaded = false;
        let latestId = 0;

        const formatItems = (items) => {
            if (!items.length) {
                list.innerHTML = '<div class="px-4 py-10 text-center text-sm text-slate-500">No notifications yet.</div>';
                return;
            }

            list.innerHTML = items.map((item) => `
                <article class="border-b border-slate-100 px-4 py-4 hover:bg-slate-50">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h4 class="text-sm font-semibold text-slate-900">${escapeHtml(item.title)}</h4>
                                ${item.is_read == 0 ? '<span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>' : ''}
                            </div>
                            <p class="mt-1 text-sm leading-6 text-slate-600">${escapeHtml(item.message_excerpt || item.message || '')}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-slate-400">
                                <span>${escapeHtml(item.created_label)}</span>
                                ${item.link ? `<a href="${escapeHtml(item.link)}" class="font-semibold text-emerald-700">Open</a>` : ''}
                            </div>
                        </div>
                        ${item.is_read == 0 ? `<button type="button" class="mark-one rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-600" data-id="${item.id}">Read</button>` : ''}
                    </div>
                </article>
            `).join('');

            list.querySelectorAll('.mark-one').forEach((button) => {
                button.addEventListener('click', async () => {
                    await markRead(button.dataset.id);
                    await loadNotifications(false);
                });
            });
        };

        const escapeHtml = (value) => {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        };

        const updateCounter = (count) => {
            if (!count) {
                counter.classList.add('hidden');
                counter.textContent = '';
                return;
            }
            counter.classList.remove('hidden');
            counter.textContent = count > 99 ? '99+' : String(count);
        };

        const showToast = (item) => {
            if (!toastStack) {
                return;
            }
            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-lg';
            toast.innerHTML = `
                <div class="flex items-start gap-3 px-4 py-4">
                    <div class="mt-0.5 h-3 w-3 rounded-full bg-emerald-500"></div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900">${escapeHtml(item.title)}</p>
                        <p class="mt-1 text-sm text-slate-600">${escapeHtml(item.message_excerpt || item.message || '')}</p>
                    </div>
                </div>
            `;
            toastStack.prepend(toast);
            window.setTimeout(() => {
                toast.remove();
            }, 5000);
        };

        const markRead = async (notificationId = null) => {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            if (notificationId) {
                formData.append('notification_id', notificationId);
            } else {
                formData.append('mark_all', '1');
            }
            await fetch(markUrl, { method: 'POST', body: formData, credentials: 'same-origin' });
        };

        const loadNotifications = async (notifyOnNew = true) => {
            try {
                const response = await fetch(feedUrl, { credentials: 'same-origin' });
                const payload = await response.json();
                if (!payload || !payload.success) {
                    return;
                }

                updateCounter(payload.unread_count || 0);
                formatItems(payload.notifications || []);

                if (hasLoaded && notifyOnNew && Array.isArray(payload.notifications)) {
                    payload.notifications
                        .filter((item) => Number(item.id) > latestId)
                        .slice()
                        .reverse()
                        .forEach(showToast);
                }

                latestId = Number(payload.latest_id || latestId || 0);
                hasLoaded = true;
            } catch (error) {
                console.error('Notification fetch failed', error);
            }
        };

        toggle.addEventListener('click', async () => {
            panel.classList.toggle('hidden');
            if (!panel.classList.contains('hidden')) {
                await loadNotifications(false);
            }
        });

        markAllButton.addEventListener('click', async () => {
            await markRead();
            await loadNotifications(false);
        });

        document.addEventListener('click', (event) => {
            if (!root.contains(event.target)) {
                panel.classList.add('hidden');
            }
        });

        loadNotifications(false);
        window.setInterval(() => loadNotifications(true), 25000);
    })();
    </script>
    <?php
}
