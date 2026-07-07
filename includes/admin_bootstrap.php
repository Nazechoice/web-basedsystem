<?php

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/ui.php';

portal_require_role('admin');

function admin_page_start(string $title, string $currentPage, string $description = ''): void
{
    portal_render_member_shell_start('admin', $title, $currentPage, $description);
}

function admin_page_end(): void
{
    portal_render_member_shell_end();
}
