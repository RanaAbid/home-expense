<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/action.php';
require_admin();

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    json_out(['ok' => false, 'error' => 'Invalid category.'], 422);
}
$c1 = db()->prepare('SELECT COUNT(*) FROM expenses WHERE category_id = ?');
$c1->execute([$id]);
$c2 = db()->prepare('SELECT COUNT(*) FROM fixed_templates WHERE category_id = ?');
$c2->execute([$id]);
$c3 = db()->prepare('SELECT COUNT(*) FROM budgets WHERE category_id = ?');
$c3->execute([$id]);
if ((int) $c1->fetchColumn() > 0 || (int) $c2->fetchColumn() > 0 || (int) $c3->fetchColumn() > 0) {
    json_out(['ok' => false, 'error' => 'This category has transactions. Deactivate it instead.'], 422);
}
db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
json_out(['ok' => true, 'message' => 'Category deleted']);
