<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_installed();

if (current_user()) {
    redirect('modules/dashboard/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $lockedUntil = (int) ($_SESSION['login_lock'] ?? 0);
    if ($lockedUntil > time()) {
        $error = 'Too many attempts. Wait a minute and try again.';
    } else {
        $login = trim($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $stmt = db()->prepare('SELECT * FROM users WHERE name = ? OR email = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            unset($_SESSION['login_fails'], $_SESSION['login_lock']);
            login_user($user);
            redirect('modules/dashboard/index.php');
        }
        $_SESSION['login_fails'] = (int) ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 8) {
            $_SESSION['login_lock'] = time() + 60;
            $_SESSION['login_fails'] = 0;
        }
        $error = 'Username or password is incorrect.';
    }
}
$appName = setting('app_name', 'Home Expenses') ?: 'Home Expenses';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · <?= e($appName) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Outfit:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/theme.css')) ?>?v=11" rel="stylesheet">
</head>
<body>
<div class="scene-bg"><span class="orb orb-a"></span><span class="orb orb-b"></span><span class="orb orb-c"></span></div>
<div class="auth-page">
  <div class="auth-card">
    <div class="brand mb-3"><span class="brand-mark">HE</span><span class="brand-text"><strong><?= e($appName) ?></strong><small>Ghar ka hisaab, simple</small></span></div>
    <h1 style="font-family:var(--serif);font-size:2.2rem">Welcome back</h1>
    <p class="muted">Sign in to manage this month’s income and bills.</p>
    <?php if ($error): ?><div class="alert-soft error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Username</label><input class="form-control" type="text" name="email" required autofocus autocomplete="username"></div>
      <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
      <button class="btn btn-gold w-100" type="submit">Login</button>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script>
  if (!matchMedia('(prefers-reduced-motion: reduce)').matches && window.gsap) {
    gsap.from('.auth-card', { y: 30, rotateX: 12, autoAlpha: 0, duration: .7, ease: 'power3.out', transformPerspective: 900 });
  }
</script>
</body>
</html>
