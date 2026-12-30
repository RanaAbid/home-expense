<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    json_out(['ok' => false, 'error' => 'Invalid entry.'], 422);
}
db()->prepare("UPDATE udhaar SET status = 'settled' WHERE id = ?")->execute([$id]);
json_out(['ok' => true, 'message' => 'Marked settled']);
