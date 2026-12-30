<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
$amount = (string) ($_POST['amount'] ?? '0');
if ($id < 1) {
    json_out(['ok' => false, 'error' => 'Invalid bill.'], 422);
}
if (paisa($amount) < 0) {
    json_out(['ok' => false, 'error' => 'Amount cannot be negative.'], 422);
}
$stmt = db()->prepare('UPDATE expenses SET amount=?, updated_at=NOW() WHERE id=? AND is_fixed=1');
$stmt->execute([from_paisa(paisa($amount)), $id]);
if ($stmt->rowCount() < 1) {
    $exists = db()->prepare('SELECT id FROM expenses WHERE id=? AND is_fixed=1');
    $exists->execute([$id]);
    if (!$exists->fetch()) {
        json_out(['ok' => false, 'error' => 'Fixed bill not found.'], 404);
    }
}
json_out(['ok' => true, 'message' => 'Amount updated']);
