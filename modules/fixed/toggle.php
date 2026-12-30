<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    json_out(['ok' => false, 'error' => 'Invalid template.'], 422);
}
$stmt = db()->prepare('UPDATE fixed_templates SET is_active = IF(is_active=1,0,1) WHERE id = ?');
$stmt->execute([$id]);
if ($stmt->rowCount() < 1) {
    json_out(['ok' => false, 'error' => 'Template not found.'], 404);
}
json_out(['ok' => true, 'message' => 'Template status updated']);
