<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    json_out(['ok' => false, 'error' => 'Invalid expense.'], 422);
}

$stmt = db()->prepare('SELECT attachment FROM expenses WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    json_out(['ok' => false, 'error' => 'Expense not found.'], 404);
}

db()->prepare('DELETE FROM expenses WHERE id = ?')->execute([$id]);
if (!empty($row['attachment'])) {
    $p = dirname(__DIR__, 2) . '/uploads/bills/' . basename($row['attachment']);
    if (is_file($p)) {
        @unlink($p);
    }
}
json_out(['ok' => true, 'message' => 'Expense deleted']);
