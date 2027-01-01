<?php
declare(strict_types=1);

$root = dirname(__DIR__);

require_once $root . '/includes/functions.php';
require_once $root . '/includes/csrf.php';
require_once $root . '/includes/auth.php';

if (!is_file($root . '/config/config.php')) {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
        header('Location: ' . (function_exists('url') ? url('install.php') : 'install.php'));
        exit;
    }
    return;
}

$GLOBALS['app_config'] = require $root . '/config/config.php';
date_default_timezone_set($GLOBALS['app_config']['timezone'] ?? 'Asia/Karachi');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', $root . '/logs/php-error.log');

set_exception_handler(function (Throwable $e) use ($root): void {
    app_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (function_exists('is_ajax') && is_ajax()) {
        json_out(['ok' => false, 'error' => 'Something went wrong. Please try again.'], 500);
    }
    echo '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:2rem;background:#F6F1E8;color:#3D3428"><h1>Something went wrong</h1><p>Please try again. If this continues, check logs/app.log.</p></body></html>';
    exit;
});

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; style-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com 'unsafe-inline'; font-src https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

if (!is_file($root . '/config/installed.lock') && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
    header('Location: ' . url('install.php'));
    exit;
}
