<?php
declare(strict_types=1);

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $stmt = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if (!$user) {
            unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['user_name']);
        }
    }
    return $user;
}

function require_login(): void
{
    if (!current_user()) {
        if (is_ajax()) {
            json_out(['ok' => false, 'error' => 'Please login again.'], 401);
        }
        header('Location: ' . url('modules/login/login.php'));
        exit;
    }
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        if (is_ajax()) {
            json_out(['ok' => false, 'error' => 'Admin access required.'], 403);
        }
        flash('error', 'This page is for admin only.');
        header('Location: ' . url('modules/dashboard/index.php'));
        exit;
    }
}

function can_delete(): bool
{
    return is_admin();
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
