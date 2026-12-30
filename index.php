<?php
declare(strict_types=1);
require __DIR__ . '/includes/init.php';
require_login();
$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ' . url('modules/dashboard/index.php') . ($qs !== '' ? '?' . $qs : ''));
exit;
