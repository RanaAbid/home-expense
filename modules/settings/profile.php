<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/settings/index.php');
}
require_csrf();

try {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a valid username and email.');
    }
    $taken = db()->prepare('SELECT id FROM users WHERE (name = ? OR email = ?) AND id <> ? LIMIT 1');
    $taken->execute([$name, $email, current_user()['id']]);
    if ($taken->fetch()) {
        throw new RuntimeException('That username or email is already in use.');
    }
    db()->prepare('UPDATE users SET name=?, email=? WHERE id=?')->execute([$name, $email, current_user()['id']]);
    $_SESSION['user_name'] = $name;
    if (!empty($_POST['password'])) {
        if (strlen((string) $_POST['password']) < 6) {
            throw new RuntimeException('Password must be at least 6 characters.');
        }
        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([
            password_hash((string) $_POST['password'], PASSWORD_DEFAULT),
            current_user()['id'],
        ]);
    }
    flash('success', 'Profile updated.');
} catch (Throwable $e) {
    flash('error', $e->getMessage());
}
redirect('modules/settings/index.php');
