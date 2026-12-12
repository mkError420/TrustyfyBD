<?php
declare(strict_types=1);

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . app_url('admin/login.php'));
        exit;
    }
}
