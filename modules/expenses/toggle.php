<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    json_out(['ok' => false, 'error' => 'Invalid expense.'], 422);
}

$stmt = db()->prepare("UPDATE expenses SET status = IF(status='paid','unpaid','paid'), updated_at=NOW() WHERE id = ?");
$stmt->execute([$id]);
if ($stmt->rowCount() < 1) {
    json_out(['ok' => false, 'error' => 'Expense not found.'], 404);
}
json_out(['ok' => true, 'message' => 'Status updated']);
