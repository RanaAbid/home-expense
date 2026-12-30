<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/settings/index.php');
}
require_csrf();

try {
    $appName = trim((string) ($_POST['app_name'] ?? ''));
    if ($appName === '') {
        throw new RuntimeException('App name is required.');
    }
    setting_set('app_name', $appName);
    setting_set('opening_balance', from_paisa(paisa($_POST['opening_balance'] ?? 0)));
    $sm = (string) ($_POST['start_month'] ?? '');
    if (valid_month($sm)) {
        setting_set('start_month', $sm);
    }
    setting_set('currency', trim((string) ($_POST['currency'] ?? '')) ?: 'Rs');
    setting_set('theme_default', ($_POST['theme_default'] ?? 'dark') === 'light' ? 'light' : 'dark');
    flash('success', 'Settings saved.');
} catch (Throwable $e) {
    app_log($e->getMessage());
    flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Could not save settings.');
}
redirect('modules/settings/index.php');
