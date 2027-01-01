<?php
declare(strict_types=1);
$user = current_user();
$appName = setting('app_name', 'Home Expenses') ?: 'Home Expenses';
$pageTitle = $pageTitle ?? $appName;
$active = $active ?? '';
$month = selected_month();
$theme = $_COOKIE['he_theme'] ?? (setting('theme_default', 'dark') ?: 'dark');
if (!in_array($theme, ['light', 'dark'], true)) {
    $theme = 'dark';
}
$nav = [
    ['modules/dashboard/index.php', 'Dashboard', 'bi-grid-1x2', 'dashboard'],
    ['modules/income/index.php', 'Income', 'bi-graph-up-arrow', 'income'],
    ['modules/expenses/index.php', 'Expenses', 'bi-wallet2', 'expenses'],
    ['modules/fixed/index.php', 'Fixed Bills', 'bi-calendar2-check', 'fixed'],
    ['modules/categories/index.php', 'Categories', 'bi-tags', 'categories'],
    ['modules/budgets/index.php', 'Budgets', 'bi-pie-chart', 'budgets'],
    ['modules/savings/index.php', 'Savings', 'bi-safe', 'savings'],
    ['modules/committee/index.php', 'Committee', 'bi-people', 'committee'],
    ['modules/udhaar/index.php', 'Udhaar Khata', 'bi-arrow-left-right', 'udhaar'],
    ['modules/reports/index.php', 'Reports', 'bi-bar-chart-line', 'reports'],
    ['modules/guide/index.php', 'Setup Guide', 'bi-journal-text', 'guide'],
];
if (is_admin()) {
    $nav[] = ['modules/settings/index.php', 'Settings', 'bi-gear', 'settings'];
    $nav[] = ['modules/backup/index.php', 'Backup', 'bi-cloud-download', 'backup'];
}
$flashes = take_flashes();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · <?= e($appName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/theme.css')) ?>?v=20" rel="stylesheet">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <script>window.HE = { csrf: <?= json_encode(csrf_token()) ?>, base: <?= json_encode(rtrim(url(''), '/')) ?>, month: <?= json_encode($month) ?> };</script>
</head>
<body>
<div class="scene-bg" aria-hidden="true">
  <span class="orb orb-a"></span>
  <span class="orb orb-b"></span>
  <span class="orb orb-c"></span>
</div>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url('modules/dashboard/index.php')) ?>">
      <span class="brand-mark">HE</span>
      <span class="brand-text">
        <strong><?= e($appName) ?></strong>
        <small>Ghar ka hisaab</small>
      </span>
    </a>
    <nav class="side-nav">
      <?php foreach ($nav as [$href, $label, $icon, $key]): ?>
        <a class="side-link <?= $active === $key ? 'active' : '' ?>" href="<?= e(url($href)) ?>">
          <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <form method="post" action="<?= e(url('modules/login/logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="side-link" type="submit"><i class="bi bi-box-arrow-right"></i><span>Logout</span></button>
      </form>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar">
      <button class="icon-btn d-lg-none" type="button" id="sidebarToggle" aria-label="Open menu"><i class="bi bi-list"></i></button>
      <div class="top-title">
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($pageSubtitle ?? 'Welcome back, ' . ($user['name'] ?? '')) ?></p>
      </div>
      <form class="month-switch" method="get">
        <?php foreach ($_GET as $k => $v): if ($k === 'month' || !is_string($v)) continue; ?>
          <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endforeach; ?>
        <a class="icon-btn" href="?<?= e(http_build_query(array_merge($_GET, ['month' => month_shift($month, -1)]))) ?>" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a>
        <select name="month" class="form-select month-select" onchange="this.form.submit()">
          <?php foreach (month_options() as $opt): ?>
            <option value="<?= e($opt) ?>" <?= $opt === $month ? 'selected' : '' ?>><?= e(month_label($opt)) ?></option>
          <?php endforeach; ?>
        </select>
        <a class="icon-btn" href="?<?= e(http_build_query(array_merge($_GET, ['month' => month_shift($month, 1)]))) ?>" aria-label="Next month"><i class="bi bi-chevron-right"></i></a>
      </form>
      <div class="top-actions">
        <button class="icon-btn" type="button" id="themeToggle" aria-label="Toggle theme"><i class="bi bi-moon-stars"></i></button>
        <div class="user-chip">
          <span class="avatar"><?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?></span>
          <span class="d-none d-md-inline"><?= e($user['name'] ?? '') ?></span>
        </div>
      </div>
    </header>

    <main class="page-body">
      <?php foreach ($flashes as $f): ?>
        <div class="alert-soft <?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
