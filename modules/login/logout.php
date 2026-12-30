<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $appName = setting('app_name', 'Home Expenses') ?: 'Home Expenses';
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Logout · <?= e($appName) ?></title>
  <link href="<?= e(asset('css/theme.css')) ?>?v=11" rel="stylesheet">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <h1 style="font-family:var(--serif);font-size:2rem">Logout</h1>
    <p class="muted">Confirm to end this session.</p>
    <form method="post">
      <?= csrf_field() ?>
      <button class="btn btn-gold w-100" type="submit">Logout</button>
    </form>
  </div>
</div>
</body>
</html>
    <?php
    exit;
}

require_csrf();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool) $p['secure'], (bool) $p['httponly']);
}
session_destroy();
header('Location: ' . url('modules/login/login.php'));
exit;
