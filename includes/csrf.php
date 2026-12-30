<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function require_csrf(): void
{
    if (!csrf_verify()) {
        if (is_ajax()) {
            json_out(['ok' => false, 'error' => 'Security token expired. Refresh the page.'], 403);
        }
        http_response_code(403);
        exit('Security token expired. Please go back and try again.');
    }
}
