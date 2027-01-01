<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/init.php';
require_admin();

$tables = ['users', 'categories', 'income', 'fixed_templates', 'expenses', 'budgets', 'savings_goals', 'committee', 'settings', 'udhaar_people', 'udhaar', 'udhaar_payments'];
$dump = ['exported_at' => date('c'), 'tables' => []];
foreach ($tables as $t) {
    $dump['tables'][$t] = db()->query("SELECT * FROM `{$t}`")->fetchAll();
}
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="home-expenses-backup-' . date('Ymd-His') . '.json"');
echo json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
