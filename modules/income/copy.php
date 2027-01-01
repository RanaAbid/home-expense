<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$userId = (int) current_user()['id'];
$month = selected_month();
$prev = month_shift($month, -1);
$stmt = db()->prepare('SELECT * FROM income WHERE income_date BETWEEN ? AND ?');
$stmt->execute([month_start($prev), month_end($prev)]);
$rows = $stmt->fetchAll();
$ins = db()->prepare('INSERT INTO income (user_id, title, source, amount, income_date, income_time, payment_method, is_recurring, note) VALUES (?,?,?,?,?,?,?,?,?)');
$exists = db()->prepare('SELECT id FROM income WHERE title = ? AND source = ? AND amount = ? AND income_date BETWEEN ? AND ? LIMIT 1');
$n = 0;
foreach ($rows as $r) {
    $day = min((int) date('d', strtotime($r['income_date'])), (int) date('t', strtotime($month . '-01')));
    $date = sprintf('%s-%02d', $month, $day);
    $exists->execute([$r['title'], $r['source'], $r['amount'], month_start($month), month_end($month)]);
    if ($exists->fetch()) {
        continue;
    }
    $ins->execute([$userId, $r['title'], $r['source'], $r['amount'], $date, $r['income_time'] ?? null, $r['payment_method'], $r['is_recurring'], $r['note']]);
    $n++;
}
json_out(['ok' => true, 'message' => $n . ' income entries copied']);
