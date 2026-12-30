<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_admin();

$user = current_user();
$pageTitle = 'Settings';
$pageSubtitle = 'App and profile';
$active = 'settings';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="grid-2">
  <form class="lux-card row g-2" method="post" action="<?= e(url('modules/settings/save.php')) ?>">
    <?= csrf_field() ?>
    <h3 style="font-family:var(--serif)">App settings</h3>
    <div class="col-12"><label class="form-label">App name</label><input class="form-control" name="app_name" value="<?= e(setting('app_name', 'Home Expenses')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Opening balance</label><input class="form-control" name="opening_balance" value="<?= e(setting('opening_balance', '0')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Start month</label><input class="form-control" type="month" name="start_month" value="<?= e(setting('start_month', '2027-01')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Currency label</label><input class="form-control" name="currency" value="<?= e(setting('currency', 'Rs')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Theme default</label><select class="form-select" name="theme_default"><option value="light">Light</option><option value="dark" <?= setting('theme_default') === 'dark' ? 'selected' : '' ?>>Dark</option></select></div>
    <div class="col-12"><button class="btn btn-gold">Save settings</button></div>
  </form>
  <form class="lux-card row g-2" method="post" action="<?= e(url('modules/settings/profile.php')) ?>">
    <?= csrf_field() ?>
    <h3 style="font-family:var(--serif)">Profile</h3>
    <div class="col-12"><label class="form-label">Username</label><input class="form-control" name="name" value="<?= e($user['name']) ?>" required></div>
    <div class="col-12"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($user['email']) ?>"></div>
    <div class="col-12"><label class="form-label">New password (optional)</label><input class="form-control" type="password" name="password" autocomplete="new-password"></div>
    <div class="col-12"><button class="btn btn-gold">Update profile</button></div>
  </form>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
