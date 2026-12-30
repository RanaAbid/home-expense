<?php
declare(strict_types=1);

$root = __DIR__;
$lock = $root . '/config/installed.lock';
$configFile = $root . '/config/config.php';

if (is_file($lock) && is_file($configFile)) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:2rem;background:#F4EEE4;color:#3B3228"><h1>Already installed</h1><p>Delete <code>install.php</code> or <code>config/installed.lock</code> only if you intend to reinstall.</p><p><a href="modules/login/login.php">Go to login</a></p></body></html>';
    exit;
}

$error = '';
$ok = '';

function run_sql_file(PDO $pdo, string $file): void
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException('Could not read ' . basename($file));
    }
    $pdo->exec($sql);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['db_host'] ?? '127.0.0.1');
    $name = trim($_POST['db_name'] ?? '');
    $user = trim($_POST['db_user'] ?? '');
    $pass = (string) ($_POST['db_pass'] ?? '');
    $adminName = trim($_POST['admin_name'] ?? '');
    $email = trim($_POST['admin_email'] ?? '');
    $password = (string) ($_POST['admin_password'] ?? '');
    $password2 = (string) ($_POST['admin_password2'] ?? '');

    try {
        if ($name === '' || $user === '' || $adminName === '' || $email === '' || $password === '') {
            throw new RuntimeException('Please fill all required fields.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid admin email.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Password must be at least 6 characters.');
        }
        if ($password !== $password2) {
            throw new RuntimeException('Passwords do not match.');
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            throw new RuntimeException('Database name may only contain letters, numbers and underscore.');
        }

        $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");
        run_sql_file($pdo, $root . '/database/schema.sql');
        $count = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        if ($count === 0) {
            run_sql_file($pdo, $root . '/database/seed.sql');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "admin")');
        $stmt->execute([$adminName, $email, $hash]);

        $export = var_export([
            'db_host' => $host,
            'db_name' => $name,
            'db_user' => $user,
            'db_pass' => $pass,
            'db_charset' => 'utf8mb4',
            'app_env' => 'local',
            'timezone' => 'Asia/Karachi',
        ], true);
        if (!is_dir($root . '/config')) {
            mkdir($root . '/config', 0755, true);
        }
        if (file_put_contents($configFile, "<?php\nreturn {$export};\n") === false) {
            throw new RuntimeException('Could not write config/config.php. Check folder permissions.');
        }
        file_put_contents($lock, date('c'));
        $ok = 'Installation complete. Delete install.php now, then login.';
    } catch (Throwable $e) {
        $error = $e->getMessage();
        if (str_contains($error, 'SQLSTATE')) {
            $error = 'Database error. Check host, username, password and that MySQL is running.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Install · Home Expenses</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Outfit:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/theme.css" rel="stylesheet">
</head>
<body>
<div class="scene-bg"><span class="orb orb-a"></span><span class="orb orb-b"></span></div>
<div class="auth-page">
  <div class="auth-card tilt-card" style="width:min(640px,100%)">
    <div class="brand mb-3"><span class="brand-mark">HE</span><span class="brand-text"><strong>Home Expenses</strong><small>First-time setup</small></span></div>
    <?php if ($error): ?><div class="alert-soft error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($ok): ?>
      <div class="alert-soft success"><?= htmlspecialchars($ok) ?></div>
      <a class="btn btn-gold" href="modules/login/login.php">Go to login</a>
    <?php else: ?>
    <form method="post" class="row g-3">
      <div class="col-md-6"><label class="form-label">DB Host</label><input class="form-control" name="db_host" value="127.0.0.1" required></div>
      <div class="col-md-6"><label class="form-label">Database name</label><input class="form-control" name="db_name" value="home_expenses" required></div>
      <div class="col-md-6"><label class="form-label">DB User</label><input class="form-control" name="db_user" value="root" required></div>
      <div class="col-md-6"><label class="form-label">DB Password</label><input class="form-control" type="password" name="db_pass" value=""></div>
      <div class="col-12"><hr></div>
      <div class="col-md-6"><label class="form-label">Admin name</label><input class="form-control" name="admin_name" required></div>
      <div class="col-md-6"><label class="form-label">Admin email</label><input class="form-control" type="email" name="admin_email" required></div>
      <div class="col-md-6"><label class="form-label">Password</label><input class="form-control" type="password" name="admin_password" required></div>
      <div class="col-md-6"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="admin_password2" required></div>
      <div class="col-12"><button class="btn btn-gold w-100" type="submit">Install now</button></div>
    </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
