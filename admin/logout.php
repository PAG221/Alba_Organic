<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
secure_session_start();

$_SESSION = [];
session_destroy();
redirect('admin/login.php');
