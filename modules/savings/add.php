<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
$add = paisa($_POST['amount'] ?? 0);
if ($id < 1 || $add <= 0) {
    json_out(['ok' => false, 'error' => 'Amount must be greater than 0.'], 422);
}
$stmt = db()->prepare('UPDATE savings_goals SET saved_amount = saved_amount + ? WHERE id = ?');
$stmt->execute([from_paisa($add), $id]);
if ($stmt->rowCount() < 1) {
    json_out(['ok' => false, 'error' => 'Goal not found.'], 404);
}
json_out(['ok' => true, 'message' => 'Savings updated']);
