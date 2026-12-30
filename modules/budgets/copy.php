<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$month = selected_month();
$prev = month_shift($month, -1);
$stmt = db()->prepare('SELECT category_id, limit_amount FROM budgets WHERE month = ?');
$stmt->execute([$prev]);
$ins = db()->prepare('INSERT INTO budgets (category_id, month, limit_amount) VALUES (?,?,?) ON DUPLICATE KEY UPDATE limit_amount = VALUES(limit_amount)');
$n = 0;
foreach ($stmt as $r) {
    $ins->execute([$r['category_id'], $month, $r['limit_amount']]);
    $n++;
}
json_out(['ok' => true, 'message' => $n . ' budgets copied']);
