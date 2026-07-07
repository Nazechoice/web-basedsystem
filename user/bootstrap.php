<?php

require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/ui.php';

portal_require_login();

function user_page_start($title, $currentPage, $description = '')
{
    $GLOBALS['user_nav_current_page'] = $currentPage;
    $pageDescription = $description !== '' ? $description : $title . ' for your MSSN account.';
    portal_render_member_shell_start('user', $title, $currentPage, $pageDescription);
}

function user_page_end()
{
    portal_render_member_shell_end();
}

function format_app_datetime($value)
{
    return portal_format_datetime($value);
}

function excerpt($text, $limit = 140)
{
    return portal_excerpt((string) $text, (int) $limit);
}

function render_empty_state($message)
{
    ?>
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
        <?= e($message) ?>
    </div>
    <?php
}

function get_page_number($key = 'page')
{
    $raw = $_GET[$key] ?? 1;
    $page = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $page ?: 1;
}

function get_search_query($key = 'q')
{
    return trim((string) ($_GET[$key] ?? ''));
}

function render_pagination($page, $totalPages, $query = [])
{
    if ($totalPages <= 1) {
        return;
    }

    $buildLink = function ($target) use ($query) {
        $params = $query;
        $params['page'] = $target;
        return '?' . http_build_query($params);
    };
    ?>
    <div class="mt-6 flex flex-wrap items-center gap-2">
        <a href="<?= e($buildLink(max(1, $page - 1))) ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm <?= $page === 1 ? 'pointer-events-none opacity-50' : 'hover:bg-slate-50' ?>">Previous</a>
        <span class="text-sm text-slate-600">Page <?= e($page) ?> of <?= e($totalPages) ?></span>
        <a href="<?= e($buildLink(min($totalPages, $page + 1))) ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm <?= $page === $totalPages ? 'pointer-events-none opacity-50' : 'hover:bg-slate-50' ?>">Next</a>
    </div>
    <?php
}
