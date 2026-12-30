<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_login();

$file = basename((string) ($_GET['f'] ?? ''));
if ($file === '' || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $file)) {
    http_response_code(404);
    exit('File not found.');
}
$path = dirname(__DIR__, 2) . '/uploads/bills/' . $file;
if (!is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
$allowed = ['image/jpeg' => true, 'image/png' => true, 'image/webp' => true, 'application/pdf' => true];
if (!isset($allowed[$mime])) {
    http_response_code(404);
    exit('File not found.');
}
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . $file . '"');
readfile($path);
exit;
