<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

secure_session_start();

if (empty($_SESSION['admin_id'])) {
    redirect('admin/login.php');
}

function current_admin(): ?array
{
    static $admin = null;
    if ($admin === null && !empty($_SESSION['admin_id'])) {
        $stmt = db()->prepare('SELECT id, username, full_name FROM admins WHERE id = :id');
        $stmt->execute([':id' => $_SESSION['admin_id']]);
        $admin = $stmt->fetch() ?: null;
        if (!$admin) {
            session_destroy();
            redirect('admin/login.php');
        }
    }
    return $admin;
}
