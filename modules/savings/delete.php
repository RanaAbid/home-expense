<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    json_out(['ok' => false, 'error' => 'Invalid goal.'], 422);
}
db()->prepare('DELETE FROM savings_goals WHERE id = ?')->execute([$id]);
json_out(['ok' => true, 'message' => 'Goal deleted']);
